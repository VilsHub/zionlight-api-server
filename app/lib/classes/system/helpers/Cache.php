<?php
/**
 * Keeps values between requests, in files, until their time is up.
 * Losing the cache must never matter: when it cannot be written, the app goes on without it and the log says why
 */
class Cache
{
    public static $left = 0; //entries that the last clean() could not remove
    private static $logged = [];

    //An entry is one file: "<expiry> <length>\n<serialized value>", 0 being no expiry
    public static function get($key, $default = null){
        $entry = self::read($key);
        return $entry === null ? $default : $entry["value"];
    }
    public static function exist($key){
        return self::read($key) !== null;
    }
    public static function set($key, $value, $seconds = null){ //without $seconds it stays until it is deleted
        self::refuseObjects($value);
        $expiry = self::expiry($seconds);
        return self::change($key, fn() => ["value" => $value, "expiry" => $expiry]) !== null;
    }
    public static function remember($key, $seconds, $callBack){
        $entry = self::read($key);
        if ($entry !== null) return $entry["value"];
        $value = $callBack();
        self::set($key, $value, $seconds);
        return $value;
    }
    public static function increment($key, $by = 1, $seconds = null){
        /**
         * Safe when several requests count at once. $seconds starts with the first count, later ones do not extend it
         * @return int|null the new count, null when it could not be written
         */
        if (!is_int($by)) throw new InvalidArgumentException("The cache counts in whole numbers");
        $expiry = self::expiry($seconds);
        $entry  = self::change($key, function($entry) use ($key, $by, $expiry){
            if ($entry === null) return ["value" => $by, "expiry" => $expiry];
            if (!is_int($entry["value"])) throw new InvalidArgumentException("The cache entry '{$key}' is not a whole number, it cannot be counted up");
            if (!is_int($entry["value"] + $by)) throw new InvalidArgumentException("The cache entry '{$key}' cannot be counted any further");
            $entry["value"] += $by;
            return $entry;
        });
        return $entry["value"] ?? null;
    }
    public static function secondsLeft($key){ //null when it is not there, or has no end
        $entry = self::read($key);
        return $entry === null || $entry["expiry"] == 0 ? null : max(1, $entry["expiry"] - time());
    }
    public static function delete($key){
        return self::remove(self::file($key));
    }
    public static function clean($expiredOnly = false){ //returns how many entries were removed
        $removed = 0;
        self::$left = 0;
        foreach (glob(self::dir()."/*/*.cache") ?: [] as $file) {
            if (self::remove($file, $expiredOnly)) $removed++;
        }
        return $removed;
    }

    private static function dir(){
        global $config;
        return $config->cacheDir ?? $config->appRootDir."/cache"; //a config/app.php older than the cache has no such key
    }
    private static function file($key){
        if (!is_string($key) || $key === "") throw new InvalidArgumentException("A cache key must be a text that is not empty");
        $hash = hash("sha256", $key);
        return self::dir()."/".substr($hash, 0, 2)."/".$hash.".cache";
    }
    private static function expiry($seconds){
        if ($seconds === null) return 0;
        if (!is_int($seconds) || $seconds < 1) throw new InvalidArgumentException("The cache takes whole seconds from 1, or null for no end");
        return time() + $seconds;
    }
    private static function refuseObjects($value){
        if (is_object($value) || is_resource($value)) throw new InvalidArgumentException("The cache keeps text, numbers, booleans and lists, not objects");
        if (is_array($value)) array_walk($value, fn($item) => self::refuseObjects($item));
    }
    private static function parse($content){ //null when it is expired, empty or half written
        $parts = explode("\n", (string) $content, 2);
        if (count($parts) != 2 || !preg_match("/^(\d+) (\d+)$/D", $parts[0], $head) || strlen($parts[1]) != $head[2]) return null;
        if ($head[1] != 0 && $head[1] <= time()) return null;
        $value = @unserialize($parts[1], ["allowed_classes" => false]);
        if ($value === false && $parts[1] !== serialize(false)) return self::failed("an entry is damaged", "read");
        return ["value" => $value, "expiry" => (int) $head[1]];
    }
    private static function read($key){
        $handle = @fopen(self::file($key), "rb");
        if ($handle === false) return null;
        flock($handle, LOCK_SH);
        $content = stream_get_contents($handle);
        fclose($handle); //unlocks it too
        return self::parse($content);
    }
    private static function change($key, $callBack){
        //Reads and writes under one lock, so that no count is lost
        $file = self::file($key);
        $dir  = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) return self::failed($dir);
        do {
            $handle = @fopen($file, "c+b");
            if ($handle === false || !flock($handle, LOCK_EX)) return self::failed($file);
            $removed = fstat($handle)["nlink"] === 0; //deleted while waiting for the lock, open the new one
            if ($removed) fclose($handle);
        } while ($removed);

        try {
            $entry   = $callBack(self::parse(stream_get_contents($handle)));
            $value   = serialize($entry["value"]);
            $content = $entry["expiry"]." ".strlen($value)."\n".$value;
            rewind($handle);
            $written = ftruncate($handle, 0) && @fwrite($handle, $content) === strlen($content) && fflush($handle);
        } finally {
            fclose($handle);
        }
        if (!$written) return self::failed($file);

        //Entries that nobody asks for again would stay for ever, so now and then a write clears one folder
        if (random_int(1, 50) == 1) foreach (glob($dir."/*.cache") ?: [] as $other) self::remove($other, true);
        return $entry;
    }
    private static function remove($file, $expiredOnly = false){
        $handle = @fopen($file, "rb");
        if ($handle === false){
            clearstatcache(true, $file);
            if (is_file($file)) self::notRemoved($file);
            return false;
        }
        flock($handle, LOCK_EX);
        $wanted  = !$expiredOnly || self::parse(stream_get_contents($handle)) === null;
        $removed = $wanted && @unlink($file);
        fclose($handle);
        if ($wanted && !$removed) $removed = @unlink($file); //Windows deletes a file only once it is closed
        clearstatcache(true, $file);
        if ($wanted && !$removed && is_file($file)) self::notRemoved($file);
        return $removed;
    }
    private static function notRemoved($file){
        self::$left++;
        self::failed($file, "removed");
    }
    private static function failed($path, $what = "written"){
        if (!isset(self::$logged[$what])) error_log("The cache could not be {$what}: {$path}"); //once per request, not for every entry
        self::$logged[$what] = true;
        return null;
    }
}
?>