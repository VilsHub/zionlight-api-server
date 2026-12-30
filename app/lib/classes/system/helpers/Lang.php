<?php
/**
 * The texts of the site in several languages. Each language is a file in the folder lang, and t() reads from the one in use
 */
class Lang
{
    private static $language = null;
    private static $texts    = [];

    public static function use($language){
        if (!in_array($language, self::languages(), true)) throw new InvalidArgumentException("There is no file ".self::dir()."/".(is_string($language) ? preg_replace('/[^\w-]/', "?", $language) : gettype($language)).".php");
        self::$language = $language;
    }
    public static function language(){
        return self::$language ?? self::first();
    }
    public static function languages(){ //the files there are, such as ["en", "fr", "pt-BR"]
        $names = array_map(fn($file) => basename($file, ".php"), glob(self::dir()."/*.php") ?: []);
        return array_values(preg_grep('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/D', $names));
    }
    public static function fromVisitor(){
        //Uses the first language of the visitor's browser that there is a file for, and returns it
        $wanted = [];
        foreach (explode(",", substr($_SERVER["HTTP_ACCEPT_LANGUAGE"] ?? "", 0, 500)) as $n => $item) {
            if (preg_match('/^\s*([a-z]{2,3}(?:-[a-z0-9]{2,8})*)\s*(?:;\s*q\s*=\s*([01](?:\.\d{1,3})?))?\s*$/iD', $item, $found) && (float) ($found[2] ?? 1) > 0) $wanted[$found[1]] = (float) ($found[2] ?? 1) - $n / 100000; //the order counts for equals
        }
        arsort($wanted);
        $there = [];
        foreach (self::languages() as $name) $there[strtolower($name)] = $name;
        foreach (array_keys($wanted) as $name) {
            for ($name = strtolower($name); $name !== ""; $name = substr($name, 0, (int) strrpos($name, "-"))) { //fr-ca, then fr
                if (isset($there[$name])) return self::$language = $there[$name];
            }
        }
        return self::$language = self::first();
    }
    public static function has($key, $language = null){
        return self::find($key, $language ?? self::language()) !== null;
    }
    public static function get($key, $values = [], $language = null){
        /**
         * @param array $values what stands in the text as {name}. "count" also picks the form for one or many
         * @return string the text, from the site's first language when this one lacks it, and the key when both do
         */
        foreach (array_unique([$language ?? self::language(), self::first()]) as $name) {
            $text = self::find($key, $name);
            if (is_array($text)) $text = isset($values["count"]) ? $text[(string) $values["count"]] ?? $text[self::form($name, $values["count"])] ?? $text["other"] ?? null : null;
            if (!is_string($text)) continue;
            $places = [];
            foreach ($values as $place => $value) $places["{".$place."}"] = (string) $value;
            return strtr($text, $places);
        }
        return (string) $key;
    }
    private static function find($key, $language){ //"cart.empty" is written whole, or as empty in the list cart
        if (!isset(self::$texts[$language])){
            $texts = in_array($language, self::languages(), true) ? require(self::dir()."/{$language}.php") : [];
            if (!is_array($texts)) throw new Exception("The file ".self::dir()."/{$language}.php does not return a list of texts");
            self::$texts[$language] = $texts;
        }
        $texts = self::$texts[$language];
        if (isset($texts[$key])) return $texts[$key];
        foreach (explode(".", $key) as $part) {
            if (!is_array($texts) || !isset($texts[$part])) return null;
            $texts = $texts[$part];
        }
        return $texts;
    }
    private static function form($language, $count){
        //The forms of Unicode's CLDR, for whole numbers: zero, one, two, few, many and other
        if (!is_numeric($count) || $count != floor($count)) return "other";
        $n    = (int) abs($count);
        $ten  = $n % 10;
        $rest = $n % 100;
        switch (explode("-", $language)[0]) {
            case "ja": case "zh": case "ko": case "vi": case "th": case "id": case "ms": case "yo": case "ig":
                return "other";
            case "fr": case "pt": case "hi": case "bn": case "am": case "fa": case "zu":
                return $n <= 1 ? "one" : "other";
            case "ru": case "uk": case "be": case "sr": case "hr": case "bs":
                if ($ten == 1 && $rest != 11) return "one";
                return $ten >= 2 && $ten <= 4 && ($rest < 12 || $rest > 14) ? "few" : (in_array(explode("-", $language)[0], ["sr", "hr", "bs"], true) ? "other" : "many");
            case "pl":
                if ($n == 1) return "one";
                return $ten >= 2 && $ten <= 4 && ($rest < 12 || $rest > 14) ? "few" : "many";
            case "cs": case "sk":
                return $n == 1 ? "one" : ($n >= 2 && $n <= 4 ? "few" : "other");
            case "ro":
                return $n == 1 ? "one" : ($n == 0 || ($rest >= 1 && $rest <= 19) ? "few" : "other");
            case "lt":
                if ($ten == 1 && $rest != 11) return "one";
                return $ten >= 2 && ($rest < 11 || $rest > 19) ? "few" : "other";
            case "ar":
                if ($n <= 2) return ["zero", "one", "two"][$n];
                return $rest >= 3 && $rest <= 10 ? "few" : ($rest >= 11 ? "many" : "other");
            case "he":
                return $n == 1 ? "one" : ($n == 2 ? "two" : "other");
            default:
                return $n == 1 ? "one" : "other";
        }
    }
    private static function first(){ //the site's own language, "language" in config/app.php
        global $config;
        return $config->language ?? "en";
    }
    private static function dir(){
        global $config;
        return $config->langDir ?? $config->appRootDir."/lang";
    }
}
?>