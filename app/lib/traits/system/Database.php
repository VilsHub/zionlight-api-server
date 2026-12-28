<?php
trait Database{
    // Database starts
    private function databaseCheck($name, $target="app"){
        if(!$this->databaseExist($name, $target)){
            $msg = $this->getMargin(105)."\n";
            $msg .= "  Database initialization has not been executed. Please run the command: ";
            $this->write($msg, "white", "red");
            $msg = "php zlight initialize:db  \n";
            $this->write($msg, "yellow", "red");
            $msg = $msg = $this->getMargin(105)."\n";
            $this->write($msg, "white", "red");
            die;
        }
    }
    private function databaseExist($name, $target="app"){
        if(strlen($name) == 0){
            return false;
        }else{
            $link   = $target == "app" ? $this->configs->pdo : $this->configs->xPDO;
            $run    = $link->query("SHOW DATABASES WHERE `Database` = ".$link->quote($name)); //LIKE would read _ as any character
            return $run->rowCount() > 0;
        }
    }
    private function executeCreateDb($name){
        $sql = "CREATE DATABASE `{$name}`";
        try {
            $run = $this->configs->xPDO->query($sql);
        } catch (\PDOException $e) { //such as an account without the right to create databases
            $this->error(["The database ", "'{$name}'", " could not be created: ".$e->getMessage()]);
        }
        return $run->rowCount() > 0;
    }
    private function createDatabase(){
        $name = $this->argv[2]; //as typed, database names are case-sensitive on Linux
    
        if(!$this->validate("name", $name)){
            $this->error(["The supplied database name '{$name}' is invalid. Please specify a valid name", "", ""]);
        }

        $exist = $this->databaseExist($name, "system");
    
        if(!$exist){ // create it
            
            $createDb = $this->executeCreateDb($name);
            if($createDb){
                $this->success(["The database: ", $name, " has been created successfully"]);
            }else{
                $this->error(["Error encountered while creating the database: ", "'{$name}'", ""]);
            }
        }else{
            $this->error(["The database ", "'{$name}'", " already exists"]);
        }
    }
    private function writeEnvFile($values){
        //Replaces the value of each key, keeping the rest of the file as it is. A missing key is added
        $contents = file_get_contents($this->configs->envFile);
        if($contents === false) return false;

        foreach ($values as $key => $value) {
            //Quoted only when reading it back would change it, see writeEnvValues()
            $text       = parseEnvValue($value) === $value ? $value : '"'.$value.'"';
            $contents   = preg_replace_callback("/^([ \\t]*{$key}[ \\t]*=[ \\t]*)[^\\r\\n]*/m", fn($match) => $match[1].$text, $contents, -1, $count);
            if($count == 0) $contents = rtrim($contents, "\r\n")."\n{$key} = {$text}\n";
        }

        if(!$this->executeWrite($this->configs->envFile, $contents)) return false;
        foreach ($values as $key => $value) addEnv($key, $value);
        return true;
    }
    private function pcd(){
        $this->info(["Your current database is: ",getAppEnv("DB_DATABASE"),""]);
    }
    // Database ends
}
?>