<?php
trait Testing {
    //php zlight test [--fresh] [options of PHPUnit]
    public function test(){
        global $argv;
        $phpunit = $this->configs->vendorDir."/bin/phpunit";
        if (!is_file($phpunit)) $this->error(["The tests need PHPUnit, run: ", 'composer require --dev "phpunit/phpunit:^9.6 || ^10.5 || ^11.5@stable"', ""]);

        $input = array_slice($argv, 2);
        $fresh = in_array("--fresh", $input, true);
        try {
            $prepared = TestServer::prepareSettings();
            $settings = $prepared["settings"];
            if ($prepared["made"]) $this->write("Made .env.testing from .env. The tests use the database '".($settings["DB_DATABASE"] ?? "")."', and your other keys are left empty in it\n", "yellow", "black");
            if (($settings["DB_APP"] ?? "") === "true" && ($fresh || !TestServer::hasTables())){
                $tables = TestServer::buildTables();
                $this->write("Tables built for the tests: ".($tables ? implode(", ", $tables) : "none")."\n", "green", "black");
            }
        } catch (\Throwable $problem) {
            $this->error([$problem->getMessage(), "", ""]);
        }

        $command = [PHP_BINARY, "-d", "allow_url_fopen=1", $phpunit, ...array_values(array_diff($input, ["--fresh"]))];
        exit($this->runToEnd($command));
    }
    private function runToEnd($command){ //and passes signals on, so that stopping this stops the tests too
        $process = proc_open($command, [], $pipes); //input and output are inherited. Given STDOUT, PHP would rewind a file it goes to
        if ($process === false) return 1;
        if (function_exists("pcntl_async_signals")){
            pcntl_async_signals(true);
            foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, fn($number) => proc_terminate($process, $number));
        }
        while (($state = proc_get_status($process))["running"]) usleep(20000);
        return $state["signaled"] ? 128 + $state["termsig"] : $state["exitcode"];
    }
    private function createTest($name){
        $dir  = $this->configs->appRootDir."/tests";
        $file = $dir."/".$name."Test.php";
        if (file_exists($file)) $this->error(["The test: ", $name."Test", " exists already in the directory: ".$dir]);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        if ($this->executeWrite($file, strtr($this->getTemplate("others", "test"), ["className" => $name."Test"]))){
            $this->success(["The test: ", $name."Test", " has been created successfully in the directory: ".$dir.". Run it with: php zlight test"]);
        }
    }
}
?>