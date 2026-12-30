<?php
/**
 * The site as the tests see it: a server of its own, the settings of .env.testing, and its own cache, sessions and log
 */
class TestServer
{
    private const COPIED = ["ENVIRONMENT", "DB_APP", "DB_ENGINE", "DB_HOST", "DB_USER", "DB_PASSWORD", "DB_DATABASE", "DB_CHARSET", "DB_SSL", "DB_SETUP_CHECK"];
    private static $address, $process, $dir, $app, $siteDatabase;

    public static function root(){
        return dirname(__DIR__, 5);
    }
    public static function app(){ //the app inside the test itself, for its loader and models
        global $app, $config;
        if (self::$app === null){
            self::prepareSettings();
            self::forgetSiteSettings();
            ini_set("zend.exception_ignore_args", "1"); //no passwords or secrets in a trace
            self::removeLeftovers();
            self::$dir = sys_get_temp_dir()."/zlight-test-".bin2hex(random_bytes(6));
            mkdir(self::$dir."/sessions", 0700, true);
            putenv("ZLIGHT_TESTING=".self::$dir);
            register_shutdown_function([self::class, "stop"]);
            if (function_exists("pcntl_async_signals")){ //Ctrl+C or a time limit would skip the clean-up
                pcntl_async_signals(true);
                foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, function($number){
                    foreach ([SIGINT, SIGTERM, SIGHUP] as $signal) pcntl_signal($signal, SIG_IGN); //a second one must not cut the clean-up short
                    exit(128 + $number);
                });
            }

            $config = require(self::root()."/config/app.php");
            setupTesting($config);
            $app = self::$app = new App(new Loader, null, $config);
            $app->boot(new FileSystem($config->envFile));
        }
        return self::$app;
    }
    public static function prepareSettings(){
        //Makes .env.testing from .env the first time, and refuses to run the tests on the database of the site
        $file = self::root()."/.env.testing";
        $site = self::siteSettings();
        $made = !is_file($file);
        if ($made){
            //Only the database account is copied. A live key of a payment or mail service must not end up in a test
            $content = "";
            foreach (["ENVIRONMENT" => "testing", "DB_APP" => $site["DB_APP"] ?? "false", "DB_DATABASE" => ($site["DB_DATABASE"] ?? "")."_test", "APP_KEY" => ""] + $site as $key => $value) {
                if ($key == "APP_KEY") $value = Crypt::newKey();
                else if (!in_array($key, self::COPIED, true)) $value = "";
                if ($value !== "" && ($value !== trim($value) || strpbrk($value[0].$value[-1], "\"'"))) $value = "\"{$value}\"";
                $content .= "{$key} = {$value}\n";
            }
            file_put_contents($file, $content);
            @chmod($file, 0600);
        }

        $test = self::settings($file);
        if (!isset($test["DB_APP"])) throw new RuntimeException(".env.testing needs a line for DB_APP, true or false");
        self::refuseSiteDatabase($test["DB_DATABASE"] ?? ""); //also with DB_APP off, your own code may read the name
        if ($test["DB_APP"] === "true"){
            if (($test["DB_DATABASE"] ?? "") === "") throw new RuntimeException(".env.testing needs a line for DB_DATABASE, the database of the tests");
            if (strpos($test["DB_DATABASE"], ";") !== false || stripos(($test["DB_HOST"] ?? "").($test["DB_CHARSET"] ?? ""), "dbname") !== false){
                throw new RuntimeException(".env.testing may name a database in DB_DATABASE only");
            }
        }
        return ["made" => $made, "settings" => $test];
    }
    private static function refuseSiteDatabase($name){
        if (self::$siteDatabase === null){ //asked first before the settings of the shell are dropped
            $shell = is_file(self::root()."/.env") ? false : getenv("DB_DATABASE");
            self::$siteDatabase = strtolower($shell ?: (self::siteSettings()["DB_DATABASE"] ?? ""));
        }
        if ((string) $name === "" || strtolower($name) !== self::$siteDatabase) return;
        throw new RuntimeException(".env.testing names the database of .env. Tests empty tables, so give them a database of their own");
    }
    private static function siteSettings(){
        $file = self::root()."/.env";
        return self::settings(is_file($file) ? $file : self::root()."/sample.env");
    }
    private static function forgetSiteSettings(){
        //php zlight reads .env before it starts PHPUnit, and a shell can hold the same keys. A key that .env.testing
        //leaves out would keep that value, here and in the server and the commands started from here
        $keys = array_merge(array_keys(self::siteSettings()), ["APP_KEY", "APP_OLD_KEYS"], preg_grep("/^DB_/", array_keys(getenv())));
        foreach ($keys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }
    private static function settings($file){
        $settings = [];
        foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
            [$key, $value] = explode("=", $line, 2) + [1 => null];
            if ($value !== null && trim($key) !== "" && trim($key)[0] != "#") $settings[trim($key)] = parseEnvValue($value);
        }
        return $settings;
    }
    private static function connect($env){ //to the server, since the database may not exist yet
        global $config;
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if (($env["DB_SSL"] ?? "") === "true") $options[PDO::MYSQL_ATTR_SSL_CA] = $config->miscFiles->db_certificate;
        $charset = $env["DB_CHARSET"] ?? "utf8mb4";
        return new PDO("mysql:host=".($env["DB_HOST"] ?? "").";charset={$charset}", $env["DB_USER"] ?? "", $env["DB_PASSWORD"] ?? "", $options);
    }
    public static function hasTables(){
        $env   = self::prepareSettings()["settings"];
        $query = self::connect($env)->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?");
        $query->execute([$env["DB_DATABASE"]]);
        return $query->fetchColumn() > 0;
    }
    public static function buildTables(){
        //Creates the database of the tests when it is missing, and builds every schema again. Returns the names of the tables
        global $config;
        $env     = self::prepareSettings()["settings"];
        $pdo     = self::connect($env);
        $name    = "`".str_replace("`", "``", $env["DB_DATABASE"])."`";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS {$name}");
        $pdo->exec("USE {$name}");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        $tables = [];
        foreach (glob($config->schemaDir."/*.sql") ?: [] as $file) {
            $sql = file_get_contents($file);
            if (!preg_match("/name:\s*(\S+)/", $sql, $match) || !preg_match("/create\s+table/i", $sql)) continue; //nothing in it yet
            try {
                $pdo->exec("DROP TABLE IF EXISTS `{$match[1]}`");
                $run = $pdo->query($sql);
                while ($run->nextRowset()); //shows a mistake in a later statement of the file
                $run->closeCursor();
            } catch (PDOException $problem) {
                throw new RuntimeException(basename($file).": ".$problem->getMessage());
            }
            $tables[] = $match[1];
        }
        return $tables;
    }
    public static function db(){
        $app = self::app();
        if (getAppEnv("DB_APP") !== "true") throw new RuntimeException("The tests use no database. Set DB_APP = true in .env.testing");
        if ($app->config->db === null){
            if (!self::hasTables()) throw new RuntimeException("The database of the tests has no tables yet. Run: php zlight test --fresh");
            $app->DBInit("app");
        }
        self::refuseSiteDatabase($app->config->db->link->query("SELECT DATABASE()")->fetchColumn()); //what is really connected
        return $app->config->db;
    }
    public static function send($method, $path, $body, $headers){
        if (self::$process === null) self::start();
        $lines   = array_map(fn($name, $value) => "{$name}: {$value}", array_keys($headers), $headers);
        $context = stream_context_create(["http" => ["method" => $method, "header" => $lines, "content" => (string) $body, "ignore_errors" => true, "follow_location" => 0, "protocol_version" => 1.1, "timeout" => 60]]);
        $stream  = @fopen(self::$address."/".ltrim($path, "/"), "rb", false, $context);
        if ($stream === false) throw new RuntimeException("The test server did not answer {$method} {$path}.\n".file_get_contents(self::$dir."/server.log"));
        $answer  = new TestResponse(stream_get_meta_data($stream)["wrapper_data"], stream_get_contents($stream));
        fclose($stream);
        return $answer;
    }
    public static function commandLine($line){
        self::app();
        return escapeshellarg(PHP_BINARY)." ".escapeshellarg(self::root()."/zlight")." ".$line." 2>&1 < ".(DIRECTORY_SEPARATOR == "\\" ? "NUL" : "/dev/null");
    }
    private static function start(){
        self::app();
        $socket = stream_socket_server("tcp://127.0.0.1:0"); //lets the system pick a free port
        $host   = stream_socket_get_name($socket, false);
        fclose($socket);

        $log = ["file", self::$dir."/server.log", "a"];
        self::$process = proc_open([PHP_BINARY, "-d", "session.save_path=".self::$dir."/sessions", "-S", $host, "-t", self::root()."/public"], [["file", DIRECTORY_SEPARATOR == "\\" ? "NUL" : "/dev/null", "r"], $log, $log], $pipes, self::root());
        self::$address = "http://".$host;
        for ($try = 0; $try < 200; $try++) {
            $connection = @stream_socket_client("tcp://".$host, $code, $message, 1);
            if ($connection !== false) return fclose($connection);
            if (!proc_get_status(self::$process)["running"]) break;
            usleep(25000);
        }
        throw new RuntimeException("The test server did not start.\n".file_get_contents(self::$dir."/server.log"));
    }
    public static function mails($empty = false){ //what the site sent in this test, oldest first
        $files = glob(self::$dir."/mail/*.json") ?: [];
        if ($empty) array_map("unlink", $files);
        return $empty ? [] : array_map(fn($file) => json_decode(file_get_contents($file), true), $files);
    }
    //Other services, for HttpClient. Test and site are two processes, so they share files
    public static function answer($url, $body, $status, $headers){
        $file = self::$dir."/http-answers.json";
        $list = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        array_unshift($list, ["url" => $url, "body" => is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR), "status" => $status, "headers" => array_change_key_case($headers) + ["content-type" => is_string($body) ? "text/plain" : "application/json"]]); //the last one given wins
        file_put_contents($file, json_encode($list, JSON_THROW_ON_ERROR), LOCK_EX);
    }
    public static function answerFor($method, $url, $headers, $body){
        $dir = getenv("ZLIGHT_TESTING");
        file_put_contents($dir."/http-requests.jsonl", json_encode(["method" => $method, "url" => $url, "headers" => $headers, "body" => (string) $body], JSON_INVALID_UTF8_SUBSTITUTE)."\n", FILE_APPEND | LOCK_EX);
        $list = is_file($dir."/http-answers.json") ? json_decode(file_get_contents($dir."/http-answers.json"), true) : [];
        foreach ($list as $answer) {
            if (preg_match("~^".str_replace("\\*", ".*", preg_quote($answer["url"], "~"))."$~Ds", $url)) return new HttpResponse($answer["status"], $answer["body"], $answer["headers"]);
        }
        throw new LogicException("A test does not call other services. Say what {$method} {$url} answers, with \$this->answer()");
    }
    public static function requests($empty = false){
        $file = self::$dir."/http-requests.jsonl";
        if ($empty){
            @unlink($file);
            @unlink(self::$dir."/http-answers.json");
        }
        return is_file($file) ? array_map(fn($line) => json_decode($line, true), file($file, FILE_IGNORE_NEW_LINES)) : [];
    }
    public static function stop(){
        if (self::$process !== null){
            proc_terminate(self::$process);
            proc_close(self::$process);
        }
        self::removeFolder(self::$dir);
    }
    private static function removeLeftovers(){ //of runs that were killed
        foreach (glob(sys_get_temp_dir()."/zlight-test-*", GLOB_ONLYDIR) ?: [] as $dir) {
            if (function_exists("posix_geteuid") && @fileowner($dir) !== posix_geteuid()) continue; //of another user
            if (!is_link($dir) && @filemtime($dir) < time() - 86400) self::removeFolder($dir);
        }
    }
    private static function removeFolder($dir){
        try {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) $file->isDir() && !$file->isLink() ? @rmdir($file) : @unlink($file);
        } catch (UnexpectedValueException $problem) {
            return; //of another user
        }
        @rmdir($dir);
    }
}
?>