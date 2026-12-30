<?php
trait Commands {
    //Commands
    public function startServer(){

        global $argv;

        //get port
        $serverCommand = $this->getAction($argv[1]);

        if(array_key_exists("object", $serverCommand)){
            $port = explode("@", $serverCommand["object"]);
            $total = count($port);
            if($total < 2 || $total > 2 ){
                $this->error(["Specify server port using : " ,"@portNumber"," example: shine:@3000"]);
            }

            //validate port number
            if(!is_int((int) $port[1])){
                $this->error(["The specified port : " ,$port[1]," is invalid, must be a postive initeger"]);
            }

            if((int)  $port[1] < 1){
                $this->error(["The specified port : " ,$port[1]," is invalid, must be greater than 0"]);
            }
            
        }else{
            $this->error(["Specify server port using : " ,"@portNumber ","example: shine:@3000"]);
        }
        

        $command = "php -S localhost:".$port[1]." -t public/";
        $output = shell_exec("php -v");  //Check if php path exist     

        if ($output != ""){
            $this->write("ZLight App ".$this->configs->appName." started at 127.0.0.1:".$port[1]."\n", "green", "black");
            $this->write($this->color("Press ", "blue", "black").$this->color("Ctrl + C", "yellow", "black"). $this->color(" to shutdown server\n", "blue", "black"), "green", "black");
            shell_exec($command);
        }
    }
    public function build($object){

        global $argv;

        //Action name must only be alphabets
        
        switch (strtolower($object)) {
            case 'schema':
                //track setup
                $this->setupCheck();
                if(!isset($argv[2])){// Please specify the build type
                    $this->error(["Please specify the build type: '-new | -n', '-tracked | -t' or  'schemaFileName'","",""]);
                }
                
                //build specific schema, init or new
                $arg2 = strtolower($argv[2]);
                if($arg2 == "-tracked" || $arg2 == "-t"){//build only tracked
                    $mode = "tracked";
                }else if($arg2 == "-new" || $arg2 == "-n"){//build new schema
                    $mode = "new";
                }else{//build specific schema
                    $mode = "file";
                }

                if($mode == "file"){
                    //try build
                    
                    //validate name
                    if(!$this->validate("alphaNum", $argv[2])){
                        $this->error(["Schema name must be alpha numeric only, the name:", $argv[2], " is not all alpha numeric"]);
                    }
                    
                    $buildSchema = $this->buildSchema($argv[2]);

                    if($buildSchema["status"]){//Schema exist
                        if($buildSchema["code"] == 1){//Built successfully
                            $this->success(["The schema: '{$argv[2]}' has been built successfully", "",""], false);
                        }
                    }else{//No build
                        if($buildSchema["code"] == 4){
                            $this->warning(["The schema file: '{$argv[2]}.sql' is empty, found nothing to build", "",""]);
                        }else if($buildSchema["code"] == 2){
                            $this->error(["The schema file : '{$argv[2]}' is not found. Create one using the: ","create:schema"," command"]);
                        }else if($buildSchema["code"] == 3){//Already built
                            $this->warning(["The schema: '{$argv[2]}' has been built already. Use the command: ", "reset:schema"," to reset the schema if you want to build again"]);
                        }
                    }
                }else{
                    $this->autoBuildSchema($mode);
                }                    
                
                break;
        }
    }
    public function reset($object){

        global $argv;

        switch (strtolower($object)) {
            case 'schema':  
                //track setup
                $this->setupCheck();

                $rebuild=false; 
                $schemaFile = "";
                $auto=true;
                if(isset($argv[2])){
                    
                    if(strtolower($argv[2]) != "-r"){// target file given to be reset but not to build
                        //Validate schema name
            
                        if(!$this->validate("alphaNum", $argv[2])){
                            $this->error(["Schema name must be alpha numeric only, the name:", $argv[2], " is not all alpha numeric"]);
                        }

                        $schemaFile = $argv[2];
                        $auto = false;
                        $rebuild = false;
                    }else if(strtolower($argv[2]) == "-r"){//auto rebuilding enable
                        if(isset($argv[3])){ //has specific schema for reseting and building
                            if(!$this->validate("alphaNum", $argv[3])){
                                $this->error(["Schema name must be alpha numeric only, the name:", $argv[3], " is not all alpha numeric"]);
                            }
                            $auto = false;
                            $schemaFile = $argv[3];
                        }
                        $rebuild = true;
                    }    
                }   

                if(!$auto){ //Reset specific schema
                    $schemaFileData = $this->getSchema($schemaFile);
                    if($schemaFileData["status"]){//schema exist
                        if(!$this->resetStatus($schemaFile)){// has not been reset
                            $answered = false;
                            while(!$answered){
                                $dLabel = $rebuild?" and rebuild again":"";
                                $prompt = $this->color(" Are you sure you want to drop the schema: '{$schemaFile}' {$dLabel}? Y or N ", "blue", "yellow");
                                $input =  $this->readAnswer($prompt);
                                
                                if($input != "n" && $input != "y"){
                                    echo "Please press 'Y' for yes and 'N' for no\n";
                                    continue;
                                } 

                                if(strtolower($input) == "y"){
                                    //try reset
                                    $resetSchema = $this->resetSchema($schemaFile, $schemaFileData["tableName"], $rebuild);
                                    if($resetSchema["status"]){//Schema exist
                                        if($resetSchema["code"] == "r2"){
                                            $this->success(["The schema: '{$schemaFile}' has been reset and rebuilt successfully", "",""], false);
                                        }else if($resetSchema["code"] == "r1"){
                                            $this->success(["The schema: '{$schemaFile}' has been reset successfully without rebuilding","",""]);
                                        }
                                    }else{
                                        if($resetSchema["code"] == "r4"){
                                            $this->warning(["The schema: '{$schemaFile}' was not tracked, and cannot be reset","",""]);
                                        }else if($resetSchema["code"] == "r3"){
                                            $this->error(["The schema: '{$schemaFile}' has been reset, but could not be rebuilt","",""]);
                                        }
                                    }
                                    $answered = true;
                                }else{
                                    $answered = true;
                                }
                            }
                            
                        }else{// has been reset
                            $this->warning(["The schema : '{$schemaFile}' has already been reset ","",""]);
                        }
                    }else{//Schema does not exist
                        $this->error(["The schema file: '{$schemaFile}.sql' does not exist. Create is using the: ","create:schema ","command"]);
                    }
                }else{// run auto reset
                    $this->autoResetSchema($rebuild, $rebuild);
                }
                break;
        }
    }
    public function untrack($object){

        global $argv;

        switch (strtolower($object)) {
            case 'schema': 
                //track setup
                $this->setupCheck();

                if(!isset($argv[2])){
                    $this->error(["The Schema name must be supplied, please supply a schema name to be untracked", "", ""]);
                } 

                if(!$this->validate("alphaNum", $argv[2])){
                    $this->error(["Schema name must be alpha numeric only, the name: ", $argv[2], " is not all alpha numeric"]);
                }

                $fileCheck = $this->getSchema($argv[2]);
                
                $answered = false;
                while(!$answered){
                    if($fileCheck["status"]){ //file exist
                        $prompt = $this->color(" The schema file: '{$argv[2]}.sql' exist, are you sure you want to untrack? Y or N ", "blue", "yellow");
                    }else{
                        $prompt = $this->color(" Are you sure you want to untrack the schema: '{$argv[2]}'? Y or N ", "blue", "yellow");
                    }
                    
                    $input =  $this->readAnswer($prompt);  
                    if($input != "n" && $input != "y"){
                        echo "Please press 'Y' for yes and 'N' for no\n";
                        continue;
                    } 

                    if(strtolower($input) == "y"){
                        $untrackSchema = $this->untrackSchema($argv[2]);
                        if($untrackSchema["status"] && $untrackSchema["rowCount"] > 0){//
                            $this->success(["The schema: '{$argv[2]}' has been untracked successfully", "",""], false);
                        }else{
                            $this->warning(["The schema: '{$argv[2]}' was never tracked", "",""]);
                        }
                        $answered = true;
                    }else{
                        $answered = true;
                    }
                }
                break;
        }     
    }
    public function track($object){

        global $argv;

        switch (strtolower($object)) {
            case 'schema': 
                //track setup
                $this->setupCheck();

                if(!isset($argv[2])){
                    $this->error(["The Schema name must be supplied, please supply a schema name to be tracked", "", ""]);
                } 

                if(!$this->validate("alphaNum", $argv[2])){
                    $this->error(["Schema name must be alpha numeric only, the name: ", $argv[2], " is not all alpha numeric"]);
                }
                
                $checkSchema = $this->getSchema($argv[2]);
                
                if($checkSchema["status"]){//schema exist, check if tracked before tracking
                    $isTracked = $this->trackStatus($argv[2], $checkSchema["tableName"]);
                    if(!$isTracked){
                        $trackSchema = $this->trackSchema($argv[2], $checkSchema["tableName"]);
                        if($trackSchema["status"] && $trackSchema["rowCount"] > 0){//tracked successfuly
                            $this->success(["The schema: '{$argv[2]}' has been tracked successfully. Run the command: ", "build:schema {$argv[2]}"," to build the schema"], false);
                        }else{
                            $this->error(["Error tracking the schema: '{$argv[2]}'", "",""], false);
                        }
                    }else{
                        $this->warning(["The schema: '{$argv[2]}' is tracked already", "",""], false);
                    }                    
                }else{//file not exist
                    $this->error(["The schema file: '{$argv[2]}.sql' does not exist", "",""], false);
                }
                break;
        }
    }
    public function delete($object){

        global $argv;

        switch (strtolower($object)) {
            case 'schema':
                //track setup
                $this->setupCheck();

                if(!isset($argv[2])){
                    $this->error(["The Schema name must be supplied, please supply a schema name to be deleted", "", ""]);
                } 

                if(!$this->validate("alphaNum", $argv[2])){
                    $this->error(["Schema name must be alpha numeric only, the name: ", $argv[2], " is not all alpha numeric"]);
                }

                $checkSchema = $this->getSchema($argv[2]);
                
                if($checkSchema["status"]){//schema exist, delete
                    $answered = false;
                    while(!$answered){
                        $prompt = $this->color(" The schema file: '{$argv[2]}.sql' exist, are you sure you want to delete? Y or N ", "blue", "yellow");
                        $input =  $this->readAnswer($prompt);  
                        if($input != "n" && $input != "y"){
                            echo "Please press 'Y' for yes and 'N' for no\n";
                            continue;
                        } 
                        if(strtolower($input) == "y"){
                            if($this->deleteSchema($argv[2], $checkSchema["tableName"])){
                                $this->success(["The schema: '{$argv[2]}' has been deleted successfully", "",""], false); 
                                $answered = true;
                            }                        
                        }else{
                            $answered = true;
                        }
                    }
                }else{
                    $this->error(["The schema file: '{$argv[2]}.sql' does not exist ", "", ""]);
                }
            break;
        }
    }
    public function sendMail(){
        //php zlight send:mail you@example.com
        global $argv;
        $address = $argv[2] ?? "";
        if ($address === "") $this->error(["Say who gets the test message, such as: ", "php zlight send:mail you@example.com", ""]);
        try {
            $file = Mail::to($address)->subject("Test message")->text("Your site can send mail.")->deliver();
        } catch (\Throwable $problem) {
            $this->error(["The message was not sent. ", Mail::oneLine($problem->getMessage()), ""]);
        }
        if ($file !== null) $this->success(["No mail server is used here, so the message is the file ", $file, ""]);
        $this->success(["The mail server took the message for ", $address, ". Check that it arrived, and not among the spam"]);
    }
    public function clear($object){
        if (strtolower($object) == "jobs") return $this->clearJobs();
        if (strtolower($object) == "tokens") return $this->clearTokens();

        //cache
        global $argv;
        $input = array_slice($argv, 2);
        if ($input !== [] && $input !== ["--expired"]) $this->error(["The only option of clear:cache is ", "--expired", ", nothing was removed"]);

        $removed = Cache::clean($input !== []);
        if (Cache::$left > 0) $this->error(["", (string) Cache::$left, " cache ".(Cache::$left == 1 ? "entry" : "entries")." could not be removed. Run this as the user of the web server"]);
        $this->success(["", (string) $removed, " cache ".($removed == 1 ? "entry" : "entries")." removed"]);
    }
    private function createKey(){
        //php zlight create:key [--replace]
        global $argv;
        $input = array_slice($argv, 2);
        if ($input !== [] && $input !== ["--replace"]) $this->error(["The only option of create:key is ", "--replace", ", nothing was changed"]);
        $file = $this->configs->envFile;

        $content = file_get_contents($file);
        $current = $this->envLine($content, "APP_KEY");
        $isKey   = (bool) preg_match('/^[0-9a-f]{64}$/iD', $current); //anything else never encrypted a thing
        if ($isKey && $input === []) $this->error(["There is a key already. A new one would leave what it encrypted unreadable. To change keys and keep the old one for reading, add ", "--replace", ""]);

        if ($isKey) $content = $this->withEnvLine($content, "APP_OLD_KEYS", implode(",", array_filter([$current, $this->envLine($content, "APP_OLD_KEYS")])));
        $content = $this->withEnvLine($content, "APP_KEY", Crypt::newKey());

        //Written beside it and then put in place, so a full disk cannot leave half a .env
        $file = realpath($file);
        $new  = $file.".".bin2hex(random_bytes(4));
        $mode = fileperms($file) & 0777;
        $made = @touch($new) && @chmod($new, $mode);
        if ($made && fileowner($new) !== fileowner($file)) $made = @chown($new, fileowner($file)); //run as root, the web server must still read it
        if ($made && filegroup($new) !== filegroup($file)) $made = @chgrp($new, filegroup($file));
        $made = $made && @file_put_contents($new, $content) === strlen($content) && @rename($new, $file);
        if (!$made){
            @unlink($new);
            $this->error(["The key could not be written in ", $file, ", nothing was changed"]);
        }
        $this->success(["A new ", "APP_KEY", " is in ".$file.". Keep a copy somewhere safe: without it, what it encrypts is lost"]);
    }
    private function envLine($content, $key){ //the last line counts, as when .env is loaded
        return preg_match_all('/^[ \t]*'.$key.'[ \t]*=(.*)$/m', $content, $found) ? parseEnvValue(end($found[1])) : "";
    }
    private function withEnvLine($content, $key, $value){
        $end     = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
        $content = preg_replace('/^[ \t]*'.$key.'[ \t]*=.*(\R|\z)/m', "", $content);
        if ($content !== "" && !preg_match('/\R\z/', $content)) $content .= $end;
        return $content.$key." = ".$value.$end;
    }
    public function create($object){

        global $argv;
        if ($object == "key") return $this->createKey();
        if ($object == "tokens") return $this->createTokens();

        //check for new object name
        if(!isset($argv[2])){
            $this->error(["Please specify the ", $object, " name"]);
        }

        if($object != "db" && $object !=  "display" && $object !=  "schema"){
            //name must only be alphabets
            if(!$this->validate("alpha", $argv[2])){
                $this->error(["The ".ucwords($argv[2])." name must be alphabets only, the name: ", $argv[2], " is not all alphabets"]);
            }
        }
    
        switch (strtolower($object)) {
            case 'controller':
                $this->buildTemplate("controller");
                break;
            case 'model':
                $this->buildTemplate("model");
                break;
            case 'middleware':
                $this->buildTemplate("middleware");
                break;
            case 'queriesbank':
                $this->buildTemplate("queriesbank");
                break;
            case 'service':
                $this->buildTemplate("service");
                break;
            case 'command':
                $this->buildTemplate("command");
                break;
            case 'job':
                $this->buildTemplate("job");
                break;
            case 'listener':
                $this->buildTemplate("listener");
                break;
            case 'test':
                $this->buildTemplate("test");
                break;
            case 'schema':
                // php zlight create:schema schemaName [DDSType] tableName
                if ($this->dbInfo["isDBApp"]){
                    $this->buildTemplate("schema");
                }else{
                    $this->warning(["'DB_APP' config is not set to: ", "true", " in the ".$this->configs->envFile]);
                }
                
                break;
            case 'db':
                if ($this->dbInfo["isDBApp"]){
                    $this->createDatabase();
                }else{
                    $this->warning(["'DB_APP' config is not set to: ", "true", " in the ".$this->configs->envFile]);
                }
                
                break;
            case 'trait':
                $this->buildTemplate("trait");
                break;
            case 'display':
                $this->buildTemplate("display");
                break;
            case 'seeder':
                $this->buildTemplate("seeder");
                break;
            default:
                # code...
                break;
        }
    }
    public function initialize($object){
        switch (strtolower($object)) {
            case 'db':
                $environments = ["development", "testing", "production"];

                do{
                    $prompt = $this->color("Please select the environment to be initialized:\n\t1.Development\n\t2.Testing\n\t3.Production\n\nYour current environment is: '".getAppEnv("ENVIRONMENT")."'", "green", "black");
                    $input  = $this->readLine($prompt);
                    $valid  = in_array($input, ["1", "2", "3"], true);
                    if(!$valid) $this->error(["Please use the range 1 - 3 to select the environment. You supplied '{$input}' which is not in the range", "", ""], false);
                }while(!$valid);

                $values = [
                    "ENVIRONMENT"   => $environments[$input-1],
                    "DB_APP"        => "true",
                    "DB_USER"       => $this->keepOrAsk("database username", $this->dbInfo["user"], "name", " (Alphanumeric, including ['-','_'])"),
                    "DB_DATABASE"   => $this->keepOrAsk("database", $this->dbInfo["db"], "name", " (Alphanumeric, including ['-','_'])"),
                    "DB_PASSWORD"   => $this->askPassword(),
                    "DB_CHARSET"    => $this->keepOrAsk("database character set", $this->dbInfo["charset"], "alphaNum", " (such as utf8mb4)")
                ];

                //Connect with the new values. A refused connection ends here, before anything is written
                foreach ($values as $key => $value) addEnv($key, $value);
                $this->app->DBInit("system");

                $name   = $values["DB_DATABASE"];
                $exist  = $this->databaseExist($name, "system");
                if(!$exist) $this->executeCreateDb($name);

                if(!$this->writeEnvFile($values)){
                    $this->error(["The file ", $this->configs->envFile, " could not be written"]);
                }

                echo "\nDatabase initialized successfully. \n";
                echo "\tEnvironment\t\t = {$values["ENVIRONMENT"]}\n";
                echo "\tDatabase (".($exist ? "Existing" : "New").")\t = {$name}\n";
                echo "\tDatabase username\t = {$values["DB_USER"]}\n";
                echo "\tDatabase character set\t = {$values["DB_CHARSET"]}\n";
            break;
        }
    }
    private function askYesNo($question){
        while(true){
            $input = $this->readAnswer($this->color($question." Y or N", "green", "black"));
            if($input == "y" || $input == "n") return $input == "y";
            echo "Please press 'Y' for yes and 'N' for no\n";
        }
    }
    private function keepOrAsk($label, $current, $rule, $hint){
        if(strlen((string) $current) > 0 && $this->askYesNo("Your {$label} is set to: '{$current}'. Do you want to use it?")) return $current;
        while(true){
            $input = $this->readLine($this->color("Please type in the {$label} you would like to use{$hint}", "green", "black"));
            if(strlen($input) > 0 && $this->validate($rule, $input)) return $input;
            $this->error(["The {$label} ", "'{$input}'", " is not valid"], false);
        }
    }
    private function askPassword(){
        $current = (string) $this->dbInfo["pass"];
        if(strlen($current) > 0){
            if($this->askYesNo("A database password is set. Do you want to use it?")) return $current;
        }else if(!$this->askYesNo("No database password is set. Would you like to set one?")){
            return "";
        }
        while(true){
            $input = $this->readLine($this->color("Please type in the database password you would like to use", "green", "black"));
            if(strlen($input) > 0) return $input;
            $this->error(["You provided an empty password", "", ""], false);
        }
    }
    public function use($object){

        global $argv;

        switch (strtolower($object)) {
            case 'db': 
                if(!isset($argv[2])){
                    $this->error(["The Database name must be supplied, please supply the name of the database name to use", "", ""]);
                } 
                $name = $argv[2];
                if(strlen($name) == 0 || !$this->validate("name", $name)){
                    $this->error(["The supplied database name '{$name}' is invalid. Please specify a valid name", "", ""]);
                }
                
                $exist = $this->databaseExist($name, "system");

                if($exist && $name == getAppEnv("DB_DATABASE")){
                    $this->warning(["The database: ", "'{$name}'", " is already set"]);
                    return;
                }
                if(!$exist){
                    if(!$this->askYesNo("The database '{$name}' does not exist. Do you want to create and use it?")) return;
                    $this->executeCreateDb($name);
                }
                if(!$this->writeEnvFile(["DB_DATABASE" => $name])){
                    $this->error(["The file ", $this->configs->envFile, " could not be written"]);
                }
                $this->success(["The database '{$name}' has been ".($exist ? "" : "created and ")."set for use ","",""]);
            break;
        }
    }
    public function current($object){
        switch (strtolower($object)) {
            case 'db': 
                $this->pcd();
            break;
        }
    }
    public function export($object){

        global $argv;

        switch (strtolower($object)) {
            case 'data': 
                if(!isset($argv[2])){
                    $this->error(["The name of the table to be exported must be supplied, please supply the name of the table.", "", ""]);
                } 
                $name = $argv[2];
                if(!$this->validate("name", $name)){
                    $this->error(["The supplied table name '{$name}' is invalid. Please specify a valid name", "", ""]);
                }

                //check if table exist
                $exist = $this->configs->db->tableExist($name);
                if($exist){//export
                    
                    $exportData = $this->exportData($name);

                    $file = $this->configs->dataDir."/".$name.$this->configs->dataFileSuffix.".zld.sql";
                
                    if($exportData["status"]){
                        $this->success([$exportData["total"]. pluralizer(" record", "s:-1",$exportData["total"])." ".pluralizer("has", "have", $exportData["total"])." been exported to the data file ", $file, ""]);
                    }else{
                        $this->warning(["The table '{$name}' is empty, no data to export", "", ""]);
                    }

                }else{//no table found
                    $this->error(["The table ", $name, " does not exist"]);
                }

            break;
        }
    }
    public function import($object){//from project to database

        global $argv;

        switch (strtolower($object)) {
            case 'data': 
                if(!isset($argv[2])){
                    $this->error(["The name of the table to be filled with data must be supplied, please supply the name of the table.", "", ""]);
                } 

                $names          = $argv[2];

                $allDataFiles   = explode(",", $names);

                $parsedFiles    = []; 

                foreach ($allDataFiles as $dataFileName) {
                    $dataFileName = trim($dataFileName);
                    
                    if(!$this->validate("name", $dataFileName)){
                        $this->error(["The supplied data file name '{$dataFileName}' is invalid. Please specify a valid name", "", ""]);
                    }

                    //Check if datafile for table exist
                    $dataFile = $this->configs->dataDir."/".$dataFileName.$this->configs->dataFileSuffix.".zld.sql";
                    if(!file_exists($dataFile)){
                        $this->error(["The Data file ", $dataFile, " not found"]);
                    }

                    array_push($parsedFiles, $dataFile);
                }

                
                //Begin importing

                foreach ($parsedFiles as $parsedFile) {
                    $importData = $this->importData($parsedFile);

                    if($importData["code"] == "c0"){//imported
                        $this->success([$importData["totalInserted"]." ".pluralizer("record", "s:-1", $importData["totalInserted"])." ".pluralizer("has", "have", $importData["totalInserted"])." been imported succefully to the table: ","","'".$importData["tableName"]."'"], false);
                    }else if($importData["code"] == "c1") {//no table found
                        $this->error(["The table ", $importData["tableName"], " does not exist"], false);
                    }else if($importData["code"] == "c2"){
                        $this->error(["Error occured during data importation","",""], false);
                    }else if($importData["code"] == "c3"){
                        $this->error(["Table for the data file '$parsedFile' is not tracked. Run the command: ","php zlight build:schema tableName",""], false);
                    }
                }

            break;
        }
    }
    public function seed($object){

        global $argv;

        switch (strtolower($object)) {
            case 'db': 
                if(!isset($argv[2])){
                    $this->error(["The seeder name must be supplied, please supply the name of the seeder ", "", ""]);
                } 

                $seederName = $argv[2];
                if(!$this->validate("name", $seederName)){
                    $this->error(["The supplied seeder name '{$seederName}' is invalid. Please specify a valid name", "", ""]);
                }

                //Check if seeder file for table exist
                $seederFile = $this->configs->seederDir."/".$seederName.".php";

                if(!file_exists($seederFile)){
                    $this->error(["The seeder file ", $seederFile, " does not not exist, try creating one with the 'create:seeder' command"]);
                }

                //import the seeder file
                require($seederFile);

                /**
                 * $data        : Holds the data to seed
                 * $recordSize  : Holds the record size to be seeded
                 * $tableName   : Holds the table name to perform seeding on
                 */

                //Execute seeding
                $exec = $this->app->db->seed($tableName)->data($data, $recordSize);
                
                if($exec){
                    $this->success([$recordSize.pluralizer(" record", "s:-1", $recordSize)." ".pluralizer("has", "have", $recordSize)." been seeded succefully to the table: ","","'".$tableName."'"], false);
                }else{
                    $this->error(["Error occured while seeding data to the table: ", $tableName, ""]);
                }
                
            } 
    }
}
?>