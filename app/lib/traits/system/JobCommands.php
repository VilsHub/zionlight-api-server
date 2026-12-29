<?php
trait JobCommands {
    //php zlight work, and what goes with it. A taken job has a run_at in the near future, which the worker keeps moving
    //on. When the worker is killed that time comes, and another one takes the job
    private $lease = 60; //seconds

    public function work($object){
        global $argv;
        if ($object === "one") $this->runJob($argv[2] ?? "", $argv[3] ?? "");
        if ((string) $object !== "") $this->error(["The command is ", "work", ", with nothing after it but its options"]);

        $untilEmpty = false;
        $seconds    = null;
        foreach (array_slice($argv, 2) as $option) {
            if ($option === "--until-empty") $untilEmpty = true;
            else if (preg_match('/^--seconds=([1-9][0-9]{0,8})$/D', $option, $found)) $seconds = (int) $found[1];
            else $this->error(["The options of work are ", "--until-empty and --seconds=55", ", not {$option}"]);
        }
        $stop = false;
        if (function_exists("pcntl_async_signals")){ //finishes the job it is at first
            pcntl_async_signals(true);
            foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, function() use (&$stop){ $stop = true; });
        }

        $pdo    = $this->jobsPDO();
        $worker = bin2hex(random_bytes(16));
        $start  = microtime(true);
        $this->say("Waiting for jobs. Stop with Ctrl+C");
        try {
            while (!$stop && ($seconds === null || microtime(true) - $start < $seconds)) {
                $job = $this->takeJob($pdo, $worker);
                if ($job) $this->superviseJob($pdo, $worker, $job);
                else if ($job === false) continue;
                else if ($untilEmpty) break;
                else sleep(1); //a signal ends it early
            }
        } catch (PDOException $problem) { //what keeps the worker alive starts it again, with a new connection
            error_log("The worker stopped: ".$problem->getMessage());
            $this->error(["The worker stopped: ", $problem->getMessage(), ""]);
        }
        $this->say("Stopped");
        exit(0);
    }
    private function takeJob($pdo, $worker){
        //Looks without a lock, then takes one row by its id. Taking the first of a range would lock the rows of other workers
        $waiting = $pdo->query("SELECT `id` FROM `queuedjobs` WHERE `failed_at` IS NULL AND `run_at` <= UNIX_TIMESTAMP() ORDER BY `run_at`, `id` LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($waiting as $id) {
            $taken = $this->changeJobs($pdo, "UPDATE `queuedjobs` SET `taken_by` = ?, `tries` = `tries` + 1, `run_at` = UNIX_TIMESTAMP() + {$this->lease}
                                              WHERE `id` = ? AND `failed_at` IS NULL AND `run_at` <= UNIX_TIMESTAMP()", [$worker, $id]);
            if ($taken == 0) continue; //another worker was first
            $find = $pdo->prepare("SELECT * FROM `queuedjobs` WHERE `id` = ?");
            $find->execute([$id]);
            return $find->fetch(PDO::FETCH_ASSOC);
        }
        return $waiting ? false : null; //false: there were some, look again
    }
    private function changeJobs($pdo, $sql, $values){ //returns how many rows it changed
        for ($try = 1; ; $try++) {
            try {
                $change = $pdo->prepare($sql);
                $change->execute($values);
                return $change->rowCount();
            } catch (PDOException $problem) {
                //MySQL ends one of two statements that wait for each other, or that wait too long. That one is to be run again
                if ($try == 10 || !in_array($problem->errorInfo[1] ?? 0, [1205, 1213], true)) throw $problem;
                usleep(random_int(1000, 20000) * $try);
            }
        }
    }
    private function superviseJob($pdo, $worker, $job){
        $label = "{$job["job"]} {$job["id"]}";
        if ($job["tries"] > $job["max_tries"]){ //the workers that had it were killed
            $this->endJob($pdo, $worker, $job, "The worker was stopped while it ran", $label);
            return;
        }
        //In a process of its own: a crash ends only that, and it always has the present code
        $start   = microtime(true);
        $errors  = tmpfile();
        $process = proc_open([PHP_BINARY, $this->configs->appRootDir."/zlight", "work:one", $job["id"], $worker], [0 => ["file", PHP_OS_FAMILY == "Windows" ? "NUL" : "/dev/null", "r"], 2 => $errors], $pipes); //1 is inherited. Given STDOUT, PHP would rewind a file it goes to
        if ($process === false){
            $this->endJob($pdo, $worker, $job, "PHP could not be started", $label);
            return;
        }
        $renewed = $start;
        $late    = false;
        while (($state = proc_get_status($process))["running"]) {
            $now = microtime(true);
            if (!$late && $now - $start > $job["timeout"]){
                $late = true;
                proc_terminate($process, 9);
            }
            if ($now - $renewed > $this->lease / 3){
                $this->changeJobs($pdo, "UPDATE `queuedjobs` SET `run_at` = UNIX_TIMESTAMP() + {$this->lease} WHERE `id` = ? AND `taken_by` = ?", [$job["id"], $worker]);
                $renewed = $now;
            }
            usleep($now - $start < 1 ? 5000 : 50000);
        }
        $took = number_format(microtime(true) - $start, 1)." s";
        if ($state["exitcode"] === 0 && !$state["signaled"] && !$late){
            $this->changeJobs($pdo, "DELETE FROM `queuedjobs` WHERE `id` = ? AND `taken_by` = ?", [$job["id"], $worker]);
            $this->say("{$label} done in {$took}");
            return;
        }
        if ($state["signaled"] && in_array($state["termsig"], [1, 2, 15], true)){
            //Ctrl+C or a stop of the service reached it while PHP was starting. handle() ignores these, so it had not begun
            $this->changeJobs($pdo, "UPDATE `queuedjobs` SET `tries` = `tries` - 1, `run_at` = UNIX_TIMESTAMP(), `taken_by` = NULL WHERE `id` = ? AND `taken_by` = ?", [$job["id"], $worker]);
            $this->say("{$label} was stopped before it began, and waits again");
            return;
        }
        rewind($errors);
        $said = trim(mb_scrub((string) stream_get_contents($errors, 4000), "UTF-8"));
        if ($late) $said = trim("It took longer than {$job["timeout"]} seconds and was stopped\n{$said}");
        $this->endJob($pdo, $worker, $job, $said === "" ? "It ended with status {$state["exitcode"]}" : $said, $label);
    }
    private function endJob($pdo, $worker, $job, $error, $label){ //a try that failed
        $last = $job["tries"] >= $job["max_tries"];
        $set  = $last ? "`failed_at` = UNIX_TIMESTAMP()" : "`run_at` = UNIX_TIMESTAMP() + `wait` * `tries`";
        $this->changeJobs($pdo, "UPDATE `queuedjobs` SET {$set}, `error` = ?, `taken_by` = NULL WHERE `id` = ? AND `taken_by` = ?", [$error, $job["id"], $worker]);
        $line = "{$label} failed, try ".min($job["tries"], $job["max_tries"])." of {$job["max_tries"]}".($last ? ", and is not tried again" : "").": ".Mail::oneLine(strtok($error, "\r\n"));
        error_log($line);
        $this->say($line);
    }
    private function runJob($id, $worker){
        //php zlight work:one, started by the worker. What goes wrong is written to STDERR, which the worker keeps
        global $app;
        if (function_exists("pcntl_async_signals")) foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, SIG_IGN); //the worker decides
        ini_set("display_errors", "stderr");
        ini_set("zend.exception_ignore_args", "1");
        $app = $this->app;
        if ($app->loader === null) $app->loader = new Loader;
        set_error_handler(function($number, $message, $file, $line){
            throw new ErrorException(trim(html_entity_decode(strip_tags($message))), 0, $number, $file, $line);
        }, E_USER_NOTICE | E_USER_ERROR);
        try {
            $find = $this->jobsPDO()->prepare("SELECT `job`, `data`, `timeout` FROM `queuedjobs` WHERE `id` = ? AND `taken_by` = ?");
            $find->execute([$id, $worker]);
            $job = $find->fetch(PDO::FETCH_ASSOC);
            if (!$job) throw new Exception("The worker runs this command itself. Use: php zlight work");
            if (function_exists("pcntl_alarm")) pcntl_alarm($job["timeout"] + 5); //ends it when the worker that would do so was killed
            $result = (new \Dice\Dice)->create(Queue::load($job["job"]))->start($app, json_decode($job["data"], true, 512, JSON_THROW_ON_ERROR));
        } catch (\Throwable $problem) {
            fwrite(STDERR, $problem->getMessage()."\n".get_class($problem)." in ".$problem->getFile().":".$problem->getLine()."\n");
            exit(1);
        }
        if ($result === false) fwrite(STDERR, "handle() returned false\n");
        exit($result === false ? 1 : 0);
    }
    public function showJobs(){
        $pdo   = $this->jobsPDO();
        $count = $pdo->query("SELECT COALESCE(SUM(`failed_at` IS NULL AND `taken_by` IS NULL AND `run_at` <= UNIX_TIMESTAMP()), 0) AS `waiting`,
            COALESCE(SUM(`failed_at` IS NULL AND `taken_by` IS NULL AND `run_at` > UNIX_TIMESTAMP()), 0) AS `later`, COALESCE(SUM(`taken_by` IS NOT NULL), 0) AS `running`,
            COALESCE(SUM(`failed_at` IS NOT NULL), 0) AS `failed` FROM `queuedjobs`")->fetch(PDO::FETCH_ASSOC);
        echo "\n  Waiting {$count["waiting"]}, for later {$count["later"]}, running {$count["running"]}, failed {$count["failed"]}\n";
        foreach ($pdo->query("SELECT `id`, `job`, `failed_at`, `error` FROM `queuedjobs` WHERE `failed_at` IS NOT NULL ORDER BY `failed_at` DESC, `id` DESC LIMIT 20") as $job) {
            echo "\n  {$job["id"]}  {$job["job"]}  ".date("Y-m-d H:i", (int) $job["failed_at"])."\n      ".implode("\n      ", array_map([Mail::class, "oneLine"], explode("\n", $job["error"])))."\n";
        }
        if ($count["failed"] > 20) echo "\n  These are the last 20 that failed\n";
        exit(0);
    }
    public function retryJobs(){
        [$where, $values] = $this->failedJobs("retry:jobs");
        $count = $this->changeJobs($this->jobsPDO(), "UPDATE `queuedjobs` SET `failed_at` = NULL, `error` = NULL, `tries` = 0, `run_at` = UNIX_TIMESTAMP() WHERE {$where}", $values);
        $this->jobsChanged($count, $values, "will be tried again");
    }
    public function clearJobs(){
        [$where, $values] = $this->failedJobs("clear:jobs");
        $count = $this->changeJobs($this->jobsPDO(), "DELETE FROM `queuedjobs` WHERE {$where}", $values);
        $this->jobsChanged($count, $values, "removed");
    }
    private function failedJobs($command){ //one by its number, or --all
        global $argv;
        $input = array_slice($argv, 2);
        if ($input === ["--all"]) return ["`failed_at` IS NOT NULL", []];
        if (count($input) == 1 && preg_match('/^[1-9][0-9]{0,17}$/D', $input[0])) return ["`failed_at` IS NOT NULL AND `id` = ?", $input];
        $this->error(["Say which failed job, by its number in show:jobs, or all of them: ", "php zlight {$command} 12 or php zlight {$command} --all", ""]);
    }
    private function jobsChanged($count, $values, $what){
        if ($count == 0 && $values) $this->error(["No failed job has the number ", $values[0], ""]);
        $this->success(["", (string) $count, " failed ".($count == 1 ? "job" : "jobs")." {$what}"]);
    }
    private function jobsPDO(){
        global $app;
        $app = $this->app; //Queue and the models read it
        try {
            $pdo = Queue::db()->link;
        } catch (RuntimeException $problem) {
            $this->error(["", $problem->getMessage(), ""]);
        }
        if ($pdo->query("SHOW TABLES LIKE 'queuedjobs'")->fetch() === false) $this->error(["There is no table for the jobs yet. Run: ", "php zlight build:schema queuedjobs", ""]);
        return $pdo;
    }
    private function say($line){
        echo date("[Y-m-d H:i:s] ").$line."\n";
    }
    private function createJob($name){
        $dir   = $this->configs->jobsDir ?? dirname($this->configs->servicesDir)."/jobs";
        $class = $name."Job";
        $file  = $dir."/".$class.".php";
        if (file_exists($file)) $this->error(["The job: ", $class, " exists already in the directory: ".$dir]);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        if (!$this->executeWrite($file, strtr($this->getTemplate("class", "job"), ["className" => $class, "jobName" => $name]))) return;

        $schema = $this->configs->schemaDir."/queuedjobs.sql";
        $more   = "";
        if (!is_file($schema)){ //with the first job
            $this->executeWrite($schema, $this->getTemplate("others", "queuedjobs"));
            $more = ". Make the table the jobs wait in: php zlight build:schema queuedjobs";
        }
        $this->success(["The job: ", $class, " has been created successfully in the directory: ".$dir.$more]);
    }
}
?>