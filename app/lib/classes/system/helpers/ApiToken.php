<?php
/**
 * Tokens with which an app or another server calls the API in the name of a user. They are rows of the table apitokens, which holds only a hash
 */
class ApiToken
{
    private static $current = null;

    public static function create($user, $name = "", $can = ["*"], $days = null){
        /**
         * @param array    $can  what it may do, in words of your own such as "orders:read". ["*"] is everything
         * @param int|null $days how long it works, null for always
         * @return string the token. It cannot be shown again, only its hash is kept
         */
        if ((!is_int($user) && !is_string($user)) || $user === "" || strlen((string) $user) > 64) throw new InvalidArgumentException("A token needs the id of its user, of at most 64 characters");
        if (!is_string($name) || strlen($name) > 100) throw new InvalidArgumentException("The name of a token is a text of at most 100 characters");
        if (!is_array($can) || !$can || array_filter($can, fn($word) => !is_string($word) || $word === "")) throw new InvalidArgumentException("What a token may do is a list of words, or [\"*\"] for everything");
        if ($days !== null && (!is_int($days) || $days < 1 || $days > 36500)) throw new InvalidArgumentException("The days of a token are a whole number from 1, or null");
        $secret = bin2hex(random_bytes(32));
        $run = self::db()->run("INSERT INTO `apitokens` SET `user_id` = ?, `name` = ?, `can` = ?, `hash` = ?, `added_at` = UNIX_TIMESTAMP(), `ends_at` = UNIX_TIMESTAMP() + ?",
            [(string) $user, $name, json_encode(array_values($can), JSON_THROW_ON_ERROR), hash("sha256", $secret), $days === null ? null : $days * 86400]);
        if (empty($run["lastInsertId"])) throw new RuntimeException("The token could not be stored"); //where a failed query is only a notice
        return "zl_".$run["lastInsertId"]."_".$secret;
    }
    public static function check($can = null){
        //Lets the request go on, and returns true, when it carries a token that works. Otherwise it answers 401 or 403 and ends the request
        self::$current = self::find(self::sent());
        if (self::$current === null){
            if (!headers_sent()) header("WWW-Authenticate: Bearer");
            ErrorHandler::respond(401, "A valid token is needed");
            exit;
        }
        if ($can !== null && !self::allows($can)){
            ErrorHandler::respond(403, "This token does not allow that");
            exit;
        }
        return true;
    }
    public static function user(){ //the id of the user, after check()
        return self::$current["user"] ?? null;
    }
    public static function current(){ //the token, after check(): id, user, name, can, added, ends, used
        return self::$current;
    }
    public static function allows($can){
        return self::$current !== null && (in_array("*", self::$current["can"], true) || in_array($can, self::$current["can"], true));
    }
    public static function find($token){ //null when it is wrong, removed or too old
        if (!is_string($token) || !preg_match('/^zl_([1-9]\d{0,18})_([0-9a-f]{64})$/D', $token, $found)) return null;
        $row = self::db()->getRecord("SELECT *, UNIX_TIMESTAMP() AS `now` FROM `apitokens` WHERE `id` = ?", [$found[1]]);
        if ($row === null || !hash_equals($row["hash"], hash("sha256", $found[2]))) return null;
        if ($row["ends_at"] !== null && $row["ends_at"] <= $row["now"]) return null;
        if ($row["used_at"] === null || $row["used_at"] < $row["now"] - 60) self::db()->run("UPDATE `apitokens` SET `used_at` = UNIX_TIMESTAMP() WHERE `id` = ?", [$row["id"]]); //not at every request
        return self::shown($row);
    }
    public static function all($user){ //the tokens of a user, newest first, to show them in a list
        $run = self::db()->run("SELECT * FROM `apitokens` WHERE `user_id` = ? ORDER BY `id` DESC", [(string) $user]);
        return array_map([self::class, "shown"], is_array($run["data"]) ? $run["data"] : []);
    }
    public static function remove($id, $user){ //the user too, so that nobody removes a token of someone else. True when there was one
        return self::db()->run("DELETE FROM `apitokens` WHERE `id` = ? AND `user_id` = ?", [(int) $id, (string) $user])["rowCount"] > 0;
    }
    public static function removeAll($user){ //such as after a new password
        return self::db()->run("DELETE FROM `apitokens` WHERE `user_id` = ?", [(string) $user])["rowCount"];
    }
    public static function clean(){ //php zlight clear:tokens
        return self::db()->run("DELETE FROM `apitokens` WHERE `ends_at` <= ?", [time()])["rowCount"];
    }
    private static function shown($row){
        $number = fn($value) => $value === null ? null : (int) $value;
        return ["id" => (int) $row["id"], "user" => $row["user_id"], "name" => $row["name"], "can" => json_decode($row["can"], true) ?: [], "added" => (int) $row["added_at"], "ends" => $number($row["ends_at"]), "used" => $number($row["used_at"])];
    }
    private static function sent(){
        $header = $_SERVER["HTTP_AUTHORIZATION"] ?? $_SERVER["REDIRECT_HTTP_AUTHORIZATION"] ?? ""; //Apache renames it after a rewrite
        return preg_match('/^Bearer +(\S+)$/iD', trim($header), $found) ? $found[1] : null;
    }
    private static function db(){
        global $app;
        if ($app->config->db === null) $app->DBInit("app");
        if ($app->config->db === null) throw new RuntimeException("Tokens are kept in the database. Set DB_APP = true in the .env file");
        return $app->config->db;
    }
}
?>