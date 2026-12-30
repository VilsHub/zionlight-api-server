<?php
trait TaskCommands {
    //php zlight run:schedule, which cron starts every minute, and show:schedule. The tasks are in config/schedule.php
    private function tasks(){ //returns lists of [command, when, Timetable]
        $file = $this->configs->scheduleFile ?? $this->configs->appRootDir."/config/schedule.php";
        if (!is_file($file)) $this->error(["There is no file ", $file, " with the tasks"]);
        try {
            $list = require($file);
        } catch (\Throwable $problem) {
            error_log("{$file}, line ".$problem->getLine().": ".$problem->getMessage()); //cron shows it to nobody
            $this->error(["The file ", $file, " has a mistake: ".$problem->getMessage()]);
        }
        if (!is_array($list)) $this->error(["The file ", $file, " does not return a list of tasks"]);

        $tasks = [];
        foreach ($list as $command => $times) {
            if (!is_string($command) || trim($command) === "") $this->error(["A task in {$file} is written as ", '"command" => "daily at 03:00"', ""]);
            if (!preg_match('/^(?:"[^"]*"|\'[^\']*\'|[^"\'])*$/D', $command)) $this->badTask($file, $command, "a quote is not closed");
            if ($times === null || $times === []) $this->badTask($file, $command, "it has no time");
            foreach ((array) $times as $when) {
                try {
                    $tasks[] = [trim($command), $when, new Timetable($when)];
                } catch (InvalidArgumentException $problem) {
                    $this->badTask($file, $command, $problem->getMessage());
                }
            }
        }
        return $tasks;
    }
    private function badTask($file, $command, $why){
        error_log("{$file}, {$command}: {$why}"); //cron shows it to nobody
        $this->error(["{$command}: ", $why, ""]);
    }
    public function runSchedule(){
        $time = time();
        $due  = [];
        foreach ($this->tasks() as [$command, , $timetable]) if ($timetable->isDue($time)) $due[$command] = true;

        $running = [];
        $failed  = false;
        foreach (array_keys($due) as $command) {
            $lock = $this->lockTask($command, intdiv($time, 60));
            if ($lock === null) continue;
            if ($lock === false){ //the other tasks still run
                $failed = true;
                continue;
            }
            preg_match_all('/(?:"[^"]*"|\'[^\']*\'|[^\s"\'])+/', $command, $words); //as a shell does: --name="two words" is one
            $words   = array_map(fn($word) => preg_replace('/"([^"]*)"|\'([^\']*)\'/', '$1$2', $word), $words[0]);
            $output  = tmpfile();
            $process = $output === false ? false : proc_open([PHP_BINARY, $this->configs->appRootDir."/zlight", ...$words], [["file", PHP_OS_FAMILY == "Windows" ? "NUL" : "/dev/null", "r"], $output, $output], $pipes);
            if ($process === false){
                $failed = true;
                $this->taskFailed($command, $output === false ? "no temporary file could be made" : "PHP could not be started", "");
            }else{
                $running[$command] = [$process, $output, $lock, hrtime(true)]; //not the time of day, which can be set back
            }
        }

        //All at the same time, so that a slow one does not hold up the others
        while ($running) {
            foreach ($running as $command => [$process, $output, $lock, $start]) {
                $state = proc_get_status($process);
                if ($state["running"]) continue;
                flock($lock, LOCK_UN); //closing it is not enough, the tasks started after this one hold it too
                if ($state["exitcode"] === 0 && !$state["signaled"]){
                    $this->say("{$command} done in ".number_format((hrtime(true) - $start) / 1e9, 1)." s");
                }else{
                    $failed = true;
                    fseek($output, -min(4000, fstat($output)["size"]), SEEK_END);
                    $this->taskFailed($command, $state["signaled"] ? "it was stopped by signal {$state["termsig"]}" : "it ended with status {$state["exitcode"]}", stream_get_contents($output));
                }
                unset($running[$command]);
            }
            usleep(20000);
        }
        exit($failed ? 1 : 0);
    }
    private function taskFailed($command, $why, $output){
        $output = trim(preg_replace('/\e\[[0-9;]*m/', "", mb_scrub($output, "UTF-8"))); //without the colours
        error_log("The task {$command} failed, {$why}".($output === "" ? "" : ": ".Mail::oneLine(mb_substr($output, -500, null, "UTF-8"))));
        $this->say("{$command} failed, {$why}".($output === "" ? "" : "\n{$output}"));
    }
    private function lockTask($command, $minute){
        //Held while the task runs, so that it never runs beside itself. The file holds the last minute it was started in
        $dir  = $this->configs->cacheDir ?? $this->configs->appRootDir."/cache";
        $file = "{$dir}/schedule/".md5($command).".lock";
        if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
        $lock = @fopen($file, "c+");
        if ($lock === false){
            $this->taskFailed($command, "the file {$file} cannot be written", "");
            return false;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)){
            $this->say("{$command} is still running, so it is not started again");
            return null;
        }
        if ((int) stream_get_contents($lock) === $minute) return null; //cron started this twice
        ftruncate($lock, 0);
        rewind($lock);
        fwrite($lock, (string) $minute);
        fflush($lock);
        return $lock;
    }
    public function showSchedule(){
        $tasks = $this->tasks();
        if (!$tasks) $this->success(["", "No task", " is in ".($this->configs->scheduleFile ?? "config/schedule.php")." yet"]);
        $own = $this->ownCommands();
        $now = time();
        echo "\n  Now it is ".date("Y-m-d H:i")." (".date_default_timezone_get().")\n";
        foreach ($tasks as [$command, $when, $timetable]) {
            $next = $timetable->next($now);
            $name = strtolower(strtok($command, " "));
            echo "\n  {$command}\n      {$when}, next ".($next === null ? "never" : date("D Y-m-d H:i", $next))."\n";
            if (!isset($own[$name]) && !$this->isBuiltIn($name)) echo "      ".$this->color("There is no command {$name}", "red", "black")."\n";
        }
        echo "\n";
        exit(0);
    }
}
?>