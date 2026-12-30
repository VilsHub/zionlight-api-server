<?php
trait MoreCommands {
    //The commands of events, tokens and the shell
    public function showEvents(){
        try {
            $list = Events::all();
        } catch (\Throwable $problem) {
            $this->error([$problem->getMessage(), "", ""]);
        }
        if (!$list) $this->success(["", "No event", " is in config/events.php yet"]);
        $problems = 0;
        foreach ($list as $event => $listeners) {
            echo "\n  ".$this->color($event, "yellow", "black").($listeners ? "" : "  no listeners")."\n";
            foreach ($listeners as $listener) {
                try {
                    if ($listener instanceof Closure) $listener = "a function";
                    else if (strncmp($listener, "job:", 4) === 0) Queue::load(substr($listener, 4));
                    else Events::load($listener);
                    echo "      {$listener}\n";
                } catch (\Throwable $problem) {
                    $problems++;
                    echo "      ".$this->color("{$listener}: ".$problem->getMessage(), "light_red", "black")."\n";
                }
            }
        }
        echo "\n";
        exit($problems ? 1 : 0);
    }
    private function createListener($name){
        $dir   = $this->configs->listenersDir ?? dirname($this->configs->servicesDir)."/listeners";
        $class = $name."Listener";
        $file  = $dir."/".$class.".php";
        if (file_exists($file)) $this->error(["The listener: ", $class, " exists already in the directory: ".$dir]);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        if ($this->executeWrite($file, strtr($this->getTemplate("class", "listener"), ["className" => $class, "listenerName" => $name]))){
            $this->success(["The listener: ", $class, " has been created successfully in the directory: ".$dir.". Name it under its event in config/events.php"]);
        }
    }
    private function createTokens(){
        $schema = $this->configs->schemaDir."/apitokens.sql";
        if (is_file($schema)) $this->error(["The schema: ", "apitokens", " exists already. Make its table with: php zlight build:schema apitokens"]);
        if ($this->executeWrite($schema, $this->getTemplate("others", "apitokens"))) $this->success(["The schema: ", "apitokens", " has been created successfully. Make its table with: php zlight build:schema apitokens"]);
    }
    private function clearTokens(){
        global $argv;
        if (count($argv) > 2) $this->error(["", "clear:tokens", " takes no options, nothing was removed"]);
        try {
            $pdo = $this->configs->pdo;
            if ($pdo === null) throw new RuntimeException("Tokens are kept in the database. Set DB_APP = true in the .env file");
            if ($pdo->query("SHOW TABLES LIKE 'apitokens'")->fetch() === false) throw new RuntimeException("There is no table for the tokens yet. Run: php zlight create:tokens");
        } catch (RuntimeException $problem) {
            $this->error([$problem->getMessage(), "", ""]);
        }
        global $app;
        $app     = $this->app; //ApiToken reads it
        $removed = ApiToken::clean();
        $this->success(["", (string) $removed, " old ".($removed == 1 ? "token" : "tokens")." removed"]);
    }
    private function shell(){
        global $app, $config;
        if (!class_exists("Psy\Shell")) $this->error(["The shell needs PsySH, run: ", "composer require --dev psy/psysh", ""]);
        $app = $this->app; //models, helpers and getAppEnv() read these
        if ($app->loader === null) $app->loader = new Loader;
        if (getAppEnv("ENVIRONMENT") === "production") $this->write("\n  Careful: this is the site in production\n", "yellow", "black");
        $shell = new \Psy\Shell(new \Psy\Configuration(["updateCheck" => "never", "startupMessage" => "\$app, \$config, \$loader and \$db are ready. Leave with exit"]));
        $shell->setScopeVariables(["app" => $app, "config" => $config, "loader" => $app->loader, "db" => $this->configs->db]);
        exit($shell->run());
    }
}
?>