<?php
trait OwnCommands {
    //The commands of the application, one class per file in app/lib/classes/application/commands
    private $commandProblems = [];

    private function commandsDir(){ //a config/app.php older than this feature has no such key
        return $this->configs->commandsDir ?? dirname($this->configs->servicesDir)."/commands";
    }
    private function commandSuffix(){
        return $this->configs->commandFileSuffix ?? "Command";
    }
    private function isBuiltIn($name){
        $parts = explode(":", strtolower($name), 2);
        if (!isset($this->commands[$parts[0]])) return false;
        if (!is_array($this->commands[$parts[0]])) return true; //takes any object, such as shine:@3000
        return ($parts[1] ?? "") === "" || in_array($parts[1], $this->commands[$parts[0]], true);
    }
    private function ownCommands(){
        //Returns name => [class, file, description]. The files are only read here, never run, so that one with a mistake,
        //or a copy left behind, cannot stop the other commands. It is left out and named in $commandProblems
        $found = [];
        $this->commandProblems = [];
        foreach (glob($this->commandsDir()."/*.php") ?: [] as $file) {
            $class = basename($file, ".php");
            try {
                if (!is_readable($file)) throw new Exception("cannot be read by this user");
                $command = $this->readCommandFile($file, $class);
                if ($command["class"] === null) throw new Exception("has no class named {$class}");
                if ($command["abstract"]) continue; //shared by other commands

                $name = $command["name"];
                if ($name === null || !preg_match("/^[a-z0-9]+([:\-][a-z0-9]+)*$/D", $name)) throw new Exception("needs a \$name written out in small letters, digits, : and -, such as clean:uploads");
                if ($this->isBuiltIn($name)) throw new Exception("is named {$name}, which is a command of the framework");
                if (isset($found[$name])) throw new Exception("is named {$name}, as {$found[$name]["class"]} is");
                $found[$name] = ["class" => $class, "file" => $file, "description" => $command["description"] ?? ""];
            } catch (\Throwable $problem) {
                $where = $problem instanceof ParseError ? "has a mistake on line ".$problem->getLine().": " : "";
                $this->commandProblems[] = basename($file)." ".$where.$problem->getMessage();
            }
        }
        return $found;
    }
    private function readCommandFile($file, $class){
        //Finds the class in a file and the texts of its $name and $description, throws ParseError for a syntax error
        $result = ["class" => null, "abstract" => false, "name" => null, "description" => null];
        $tokens = array_values(array_filter(token_get_all(file_get_contents($file), TOKEN_PARSE), fn($token) => !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $braces = 0; $brackets = 0; $outside = 0; //the braces around the class, those of a namespace
        foreach ($tokens as $n => $token) {
            $type = $token[0];
            if ($type === "{" || $type === T_CURLY_OPEN || $type === T_DOLLAR_OPEN_CURLY_BRACES) $braces++;
            else if ($type === "}" && --$braces == $outside && $result["class"] !== null) break; //the class ends here
            else if ($type === "(") $brackets++;
            else if ($type === ")") $brackets--;
            else if ($type === T_CLASS && $result["class"] === null && is_array($tokens[$n+1] ?? null) && $tokens[$n+1][1] === $class && $tokens[$n-1][0] !== T_DOUBLE_COLON){
                $outside            = $braces;
                $result["class"]    = $class;
                $result["abstract"] = $tokens[$n-1][0] === T_ABSTRACT;
            }else if ($type === T_VARIABLE && $braces == $outside + 1 && $brackets == 0 && $result["class"] !== null){
                $property = substr($token[1], 1);
                $isText   = ($tokens[$n+1] ?? null) === "=" && ($tokens[$n+2][0] ?? null) === T_CONSTANT_ENCAPSED_STRING && in_array($tokens[$n+3] ?? null, [";", ","], true);
                if ($isText && ($property == "name" || $property == "description")){
                    $text = $tokens[$n+2][1];
                    $result[$property] = $text[0] == '"' ? stripcslashes(substr($text, 1, -1)) : strtr(substr($text, 1, -1), ["\\\\" => "\\", "\\'" => "'"]);
                }
            }
        }
        return $result;
    }
    private function showCommandProblems(){
        foreach ($this->commandProblems as $problem) {
            fwrite(STDERR, "\n  ".$this->color("Command skipped: ".$problem, "light_red", "black"));
        }
        if ($this->commandProblems) fwrite(STDERR, "\n");
    }
    private function showOwnCommands(){
        $commands = $this->ownCommands();
        if ($commands) echo "\n".$this->color(" YOUR COMMANDS", "light_purple", "black");
        foreach ($commands as $name => $command) {
            echo "\n\t".$this->color(" ".str_pad($name, 24), "green", "black")." ".$command["description"];
        }
        if ($commands) echo "\n";
        $this->showCommandProblems();
    }
    private function runOwnCommand($name){
        //Ends the script with the status of the command when there is one by that name
        global $argv, $app;

        $commands = $this->ownCommands();
        if (!isset($commands[$name])){
            $this->showCommandProblems(); //it may be one of these
            return;
        }

        $app = $this->app; //models, helpers and getAppEnv() read these
        if ($app->loader === null) $app->loader = new Loader;
        ini_set("zend.exception_ignore_args", "1"); //keeps passwords and other arguments out of the log
        set_error_handler(function($number, $message, $file, $line){
            //The framework reports its errors, a failed query included, as notices. They must stop the command
            throw new ErrorException(trim(html_entity_decode(strip_tags($message))), 0, $number, $file, $line);
        }, E_USER_NOTICE | E_USER_ERROR);
        register_shutdown_function(function() use ($name){
            //PHP ends the script at once for some mistakes, and says nothing where errors are not displayed
            $error = error_get_last();
            if ($error === null || !in_array($error["type"], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) || ini_get("display_errors")) return;
            fwrite(STDERR, "\n{$name} failed: ".$error["message"]."\n  ".$error["file"].":".$error["line"]."\n");
        });
        spl_autoload_register(function($class){ //a class that several commands share
            $file = $this->commandsDir()."/".$class.".php";
            if (is_file($file)) require_once($file);
        });

        try {
            $class = $commands[$name]["class"];
            require_once($commands[$name]["file"]);
            if (!is_subclass_of($class, "Command")) throw new Exception("{$class} does not extend Command");
            if (!method_exists($class, "handle")) throw new Exception("{$class} has no handle() method");
            $result = (new \Dice\Dice)->create($class)->start($app, array_slice($argv, 2));
        } catch (\Throwable $problem) {
            error_log((string) $problem);
            fwrite(STDERR, "\n{$name} failed: ".$problem->getMessage()."\n  ".$problem->getFile().":".$problem->getLine()."\n");
            exit(1);
        }
        if (is_int($result)) exit($result < 0 ? 1 : min(255, $result));
        exit($result === false ? 1 : 0);
    }
    private function createCommand($name){
        $dir    = $this->commandsDir();
        $class  = $name.$this->commandSuffix();
        $file   = $dir."/".$class.".php";
        if (file_exists($file)) $this->error(["The command: ", $class, " exists already in the directory: ".$dir]);
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        //CleanOldUploads is run as clean:old-uploads
        $words      = explode(" ", strtolower(preg_replace("/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/", " ", $name)));
        $typedName  = array_shift($words).($words ? ":".implode("-", $words) : "");
        if ($this->isBuiltIn($typedName)) $typedName = "app:".str_replace(":", "-", $typedName);

        $content = strtr($this->getTemplate("class", "command"), ["className" => $class, "commandName" => $typedName]);
        if ($this->executeWrite($file, $content)){
            $this->success(["The command: ", $class, " has been created successfully in the directory: ".$dir.". Run it with: php zlight ".$typedName]);
        }
    }
}
?>