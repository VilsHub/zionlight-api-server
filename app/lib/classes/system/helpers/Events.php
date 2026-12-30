<?php
/**
 * Tells the rest of the site that something happened. config/events.php lists each event with its listeners
 */
class Events
{
    private static $list = null;

    public static function fire($event, $data = []){
        //Runs the listeners in their order, before this returns. What one throws comes out here, and stops the ones after it
        global $app;
        $list = self::all();
        if (!isset($list[$event])) throw new InvalidArgumentException("The event '{$event}' is not in ".self::file());
        foreach ($list[$event] as $listener) {
            if ($listener instanceof Closure) $listener($data, $app);
            else if (strncmp($listener, "job:", 4) === 0) Queue::add(substr($listener, 4), $data);
            else (new \Dice\Dice)->create(self::load($listener))->start($app, $data);
        }
    }
    public static function all(){ //event => list of listeners
        if (self::$list !== null) return self::$list;
        $file = self::file();
        if (!is_file($file)) throw new RuntimeException("There is no file {$file} with the events");
        $read = require($file);
        if (!is_array($read)) throw new RuntimeException("The file {$file} does not return a list of events");
        $list = [];
        foreach ($read as $event => $listeners) {
            if (!is_string($event)) throw new RuntimeException('An event in '.$file.' is written as "order.paid" => ["SendReceipt"]');
            $list[$event] = is_array($listeners) ? array_values($listeners) : [$listeners];
            foreach ($list[$event] as $listener) {
                if (!is_string($listener) && !$listener instanceof Closure) throw new RuntimeException("A listener of {$event} in {$file} is a name or a function");
            }
        }
        return self::$list = $list;
    }
    public static function load($listener){ //returns the name of the class
        global $config;
        $dir   = $config->listenersDir ?? dirname($config->servicesDir)."/listeners";
        $class = $listener."Listener";
        if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', $listener) || !is_file("{$dir}/{$class}.php")) throw new RuntimeException("There is no listener '{$listener}' in the folder {$dir}");
        require_once("{$dir}/{$class}.php");
        if (!is_subclass_of($class, "Listener")) throw new RuntimeException("{$class} does not extend Listener");
        return $class;
    }
    private static function file(){
        global $config;
        return $config->eventsFile ?? $config->appRootDir."/config/events.php";
    }
}
?>