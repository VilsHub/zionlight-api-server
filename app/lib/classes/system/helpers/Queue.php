<?php
/**
 * Work for later. Jobs wait in the table queuedjobs until php zlight work runs them
 */
class Queue
{
    private static $loads = false;

    public static function add($job, $data = [], $delay = 0){
        /**
         * @param string $job   the name of a class in the jobs folder, without Job at its end
         * @param array  $data  what its handle() gets: text, numbers, true, false, null and lists of these
         * @param int    $delay seconds to wait at least
         * @return int the number of the job
         */
        if (!is_int($delay) || $delay < 0 || $delay > 3153600000) throw new InvalidArgumentException("The delay of a job is a whole number of seconds from 0, and at most 100 years");
        if (!is_array($data) || !self::isPlain($data)) throw new InvalidArgumentException("A job takes a list of texts, numbers, true, false, null and lists of these. Give it an id in place of an object");
        $class    = self::load($job);
        $settings = (new ReflectionClass($class))->getDefaultProperties();
        foreach (["tries" => 1, "wait" => 0, "timeout" => 1] as $name => $least) {
            if (!is_int($settings[$name]) || $settings[$name] < $least) throw new Exception("\${$name} of {$class} is a whole number from {$least}");
        }

        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        if (strlen($json) > 1000000) throw new InvalidArgumentException("The data of a job is at most 1 MB. Store it elsewhere and give the job its id");

        $run = self::db()->run("INSERT INTO `queuedjobs` SET `job` = ?, `data` = ?, `max_tries` = ?, `wait` = ?, `timeout` = ?, `added_at` = UNIX_TIMESTAMP(), `run_at` = UNIX_TIMESTAMP() + ?",
            [$job, $json, $settings["tries"], $settings["wait"], $settings["timeout"], $delay]);
        return (int) $run["lastInsertId"];
    }
    public static function load($job){ //returns the name of the class
        global $config;
        $dir   = $config->jobsDir ?? dirname($config->servicesDir)."/jobs";
        $class = is_string($job) ? $job."Job" : "";
        if ($class === "" || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $job) || !is_file("{$dir}/{$class}.php")) throw new InvalidArgumentException("There is no job '".(is_string($job) ? $job : gettype($job))."' in the folder {$dir}");
        if (!self::$loads){
            self::$loads = true;
            spl_autoload_register(function($name) use ($dir){ //a class that several jobs extend
                if (is_file("{$dir}/{$name}.php")) require_once("{$dir}/{$name}.php");
            });
        }
        require_once("{$dir}/{$class}.php");
        if (!is_subclass_of($class, "Job")) throw new Exception("{$class} does not extend Job");
        return $class;
    }
    public static function db(){
        global $app;
        if ($app->config->db === null) $app->DBInit("app");
        if ($app->config->db === null) throw new RuntimeException("Jobs wait in the database. Set DB_APP = true in the .env file");
        return $app->config->db;
    }
    private static function isPlain($data){
        foreach ($data as $value) {
            if (is_array($value) ? !self::isPlain($value) : ($value !== null && !is_scalar($value))) return false;
        }
        return true;
    }
}
?>