<?php
/**
 * Seals text with the APP_KEY of .env, so that only this site can read it and a changed copy is refused.
 * AES-256-GCM, with a key of its own for every text. Not for passwords: hash those
 */
class Crypt
{
    private const VERSION = "z1.";

    public static function encrypt($text, $purpose = ""){
        /**
         * @param string $purpose what the text is for, such as "bank account 7". It only opens again with the same purpose
         * @return string letters, digits, "-", "_" and a dot, safe in a database, a cookie or an address
         */
        if (!is_string($text)) throw new InvalidArgumentException("Only text can be encrypted. Turn anything else into text first, such as with json_encode()");
        $salt = random_bytes(32);
        [$key, $nonce] = self::derive(self::keys()[0], $salt);
        $sealed = openssl_encrypt($text, "aes-256-gcm", $key, OPENSSL_RAW_DATA, $nonce, $tag, self::VERSION.$purpose, 16);
        if ($sealed === false) throw new RuntimeException("The text could not be encrypted");
        return self::VERSION.rtrim(strtr(base64_encode($salt.$tag.$sealed), "+/", "-_"), "=");
    }
    public static function decrypt($sealed, $purpose = ""){
        //Returns null for a text that was changed, that has another purpose, or that none of the keys can open
        $keys = self::keys(); //first, so that a missing key is never taken for a bad text
        if (!is_string($sealed) || strncmp($sealed, self::VERSION, strlen(self::VERSION)) !== 0) return null;
        $encoded = substr($sealed, strlen(self::VERSION));
        $bytes   = base64_decode(strtr($encoded, "-_", "+/"), true);
        if ($bytes === false || strlen($bytes) < 48 || rtrim(strtr(base64_encode($bytes), "+/", "-_"), "=") !== $encoded) return null;

        foreach ($keys as $appKey) {
            [$key, $nonce] = self::derive($appKey, substr($bytes, 0, 32));
            $text = openssl_decrypt(substr($bytes, 48), "aes-256-gcm", $key, OPENSSL_RAW_DATA, $nonce, substr($bytes, 32, 16), self::VERSION.$purpose);
            if ($text !== false) return $text;
        }
        return null;
    }
    public static function newKey(){
        return bin2hex(random_bytes(32));
    }
    private static function derive($appKey, $salt){
        $bytes = hash_hkdf("sha256", $appKey, 44, "zlight-crypt", $salt);
        return [substr($bytes, 0, 32), substr($bytes, 32)];
    }
    private static function keys(){ //the key in use first, then the old ones, which only decrypt
        global $config;
        $current = trim((string) getAppEnv("APP_KEY"));
        $file    = basename($config->envFile);
        $remedy  = $file == ".env.testing" ? "Add a line APP_KEY = with 64 characters, 0 to 9 and a to f, or delete the file and php zlight test makes a new one" : "Make one with: php zlight create:key";
        if ($current === "") throw new RuntimeException("There is no APP_KEY in {$file}. {$remedy}");
        $keys = [];
        foreach (array_merge([$current], explode(",", (string) getAppEnv("APP_OLD_KEYS"))) as $key) {
            $key = trim($key);
            if ($key === "") continue;
            if (!preg_match('/^[0-9a-f]{64}$/iD', $key)) throw new RuntimeException("APP_KEY and APP_OLD_KEYS in {$file} hold keys of 64 characters, 0 to 9 and a to f, and one of them does not");
            $keys[] = hex2bin($key);
        }
        return $keys;
    }
}
?>