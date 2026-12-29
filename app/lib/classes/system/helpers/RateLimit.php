<?php
/**
 * Lets a visitor do something only so many times in a while. The counts are in the Cache
 */
class RateLimit
{
    private static $logged = [];

    public static function check($name, $limit, $seconds, $who = null){
        /**
         * Counts this request and lets it go on. Past the limit it answers 429 and ends the request.
         * It returns true, so it can stand alone as the guard of a page
         */
        if (self::allow($name, $limit, $seconds, $who)) return true;

        global $app;
        $wait = Cache::secondsLeft(self::key($name, $who)) ?? 1;
        if (!headers_sent()) header("Retry-After: {$wait}");
        if (property_exists("ErrorHandler", "json") && !ErrorHandler::$json) $app->router->showError(429); //a page, the API server has none. Ends the request
        ErrorHandler::respond(429, "Too many requests, try again in {$wait} ".($wait == 1 ? "second" : "seconds"));
        exit;
    }
    public static function allow($name, $limit, $seconds, $who = null){ //the same count, but the answer is up to you
        if (!is_int($limit) || $limit < 1) throw new InvalidArgumentException("A rate limit is a whole number from 1");
        $count = Cache::increment(self::key($name, $who), 1, $seconds);
        if ($count === null) return true; //the cache cannot be written, which is in the log. That must not close the site

        if (PHP_SAPI != "cli" && !headers_sent()){
            header("X-RateLimit-Limit: {$limit}");
            header("X-RateLimit-Remaining: ".max(0, $limit - $count));
        }
        return $count <= $limit;
    }
    public static function clear($name, $who = null){ //starts again from 0, such as after a sign-in that worked
        Cache::delete(self::key($name, $who));
    }
    public static function visitor(){
        /**
         * @return string the address of the visitor. X-Forwarded-For can be made up by anyone, so it only counts when the request comes
         * from one of the trustedProxies of config/app.php, and is then read from its end, the part those proxies wrote
         */
        global $config;
        $proxies = $config->trustedProxies ?? [];
        $bytes   = self::bytes($_SERVER["REMOTE_ADDR"] ?? "");
        $before  = explode(",", $_SERVER["HTTP_X_FORWARDED_FOR"] ?? "");
        while ($bytes !== null && self::within($bytes, $proxies) && ($next = self::bytes((string) array_pop($before))) !== null) $bytes = $next;

        if ($bytes === null) return "unknown";
        //One IPv6 visitor has a whole network of addresses, its first 64 bits
        return strlen($bytes) == 4 ? inet_ntop($bytes) : inet_ntop(substr($bytes, 0, 8).str_repeat("\0", 8))."/64";
    }
    private static function bytes($address){ //null when it is not an address. Some proxies add a port to it
        $address = trim($address);
        if (preg_match('/^\[(.+)\](:\d+)?$/', $address, $found) || preg_match('/^([\d.]+):\d+$/', $address, $found)) $address = $found[1];
        $bytes = @inet_pton($address);
        if ($bytes === false) return null;
        return self::isMapped($bytes) ? substr($bytes, 12) : $bytes;
    }
    private static function isMapped($bytes){ //IPv4 written as IPv6
        return strlen($bytes) == 16 && substr($bytes, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xff\xff";
    }
    private static function within($bytes, $ranges){
        foreach ($ranges as $range) { //10.0.0.5 or 10.0.0.0/8
            [$text, $bits] = explode("/", trim($range), 2) + [1 => null];
            $start = @inet_pton($text);
            $size  = $start === false ? 0 : strlen($start) * 8;
            if ($start === false || ($bits !== null && (!ctype_digit($bits) || $bits > $size))){
                self::badRange($range); //skipped. Read as a number, "10.0.0.0/" would trust every address
                continue;
            }
            $bits = $bits === null ? $size : (int) $bits;
            if (self::isMapped($start) && $bits >= 96){
                $start = substr($start, 12);
                $bits -= 96;
            }
            if (strlen($start) != strlen($bytes)) continue;
            $whole = intdiv($bits, 8);
            $mask  = (0xff00 >> ($bits % 8)) & 0xff;
            if (substr($bytes, 0, $whole) === substr($start, 0, $whole) && ($mask == 0 || (ord($bytes[$whole]) & $mask) === (ord($start[$whole]) & $mask))) return true;
        }
        return false;
    }
    private static function badRange($range){
        if (!isset(self::$logged[$range])) error_log("trustedProxies in config/app.php has '{$range}', which is not an address or a range. It is ignored");
        self::$logged[$range] = true;
    }
    private static function key($name, $who){
        return "rate-limit {$name} ".($who ?? self::visitor());
    }
}
?>