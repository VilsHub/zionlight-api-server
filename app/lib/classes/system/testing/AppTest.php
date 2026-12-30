<?php
/**
 * What the tests of an application extend. Requests go over HTTP to a copy of the site that is started for the test run,
 * with the settings of .env.testing, so a test sees what a visitor would
 */
abstract class AppTest extends PHPUnit\Framework\TestCase
{
    protected $app, $loader;
    private $cookies = [];

    /** @before */
    #[PHPUnit\Framework\Attributes\Before]
    protected function startApp(): void {
        $this->app     = TestServer::app();
        TestServer::mails(true);
        TestServer::requests(true);
        $this->loader  = $this->app->loader;
        $this->cookies = []; //each test is a new visitor
        set_error_handler(function($number, $message, $file, $line){
            //The framework reports its errors, a failed query included, as notices
            throw new ErrorException(trim(html_entity_decode(strip_tags($message))), 0, $number, $file, $line);
        }, E_USER_NOTICE | E_USER_ERROR);
    }
    /** @after */
    #[PHPUnit\Framework\Attributes\After]
    protected function stopApp(): void {
        restore_error_handler();
    }

    //Requests. Cookies are kept during a test, so a visitor who signed in stays signed in
    protected function get($path, $headers = []){
        return $this->request("GET", $path, null, $headers);
    }
    protected function post($path, $fields = [], $files = [], $headers = []){
        //$files: field => path of a file
        if (!$files) return $this->request("POST", $path, http_build_query($fields), $headers + ["Content-Type" => "application/x-www-form-urlencoded"]);

        $boundary = bin2hex(random_bytes(16));
        $body = "";
        foreach ($fields === [] ? [] : explode("&", http_build_query($fields)) as $pair) {
            [$name, $value] = array_map("urldecode", explode("=", $pair, 2));
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"\r\n\r\n{$value}\r\n";
        }
        foreach ($files as $name => $file) {
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$name}\"; filename=\"".basename($file)."\"\r\nContent-Type: application/octet-stream\r\n\r\n".file_get_contents($file)."\r\n";
        }
        return $this->request("POST", $path, $body."--{$boundary}--\r\n", $headers + ["Content-Type" => "multipart/form-data; boundary={$boundary}"]);
    }
    protected function json($method, $path, $data = null, $headers = []){
        return $this->request(strtoupper($method), $path, $data === null ? null : json_encode($data, JSON_THROW_ON_ERROR), $headers + ["Content-Type" => "application/json"]);
    }
    private function request($method, $path, $body, $headers){
        if ($this->cookies) $headers["Cookie"] = implode("; ", array_map(fn($name, $value) => "{$name}={$value}", array_keys($this->cookies), $this->cookies));
        $response = TestServer::send($method, $path, $body, $headers);
        foreach ($response->cookies as $name => $value) {
            if ($value === null) unset($this->cookies[$name]);
            else $this->cookies[$name] = $value;
        }
        return $response;
    }

    //Commands
    protected function command($line){ //what is typed after php zlight. Returns [status, output]
        exec(TestServer::commandLine($line), $output, $status);
        return [$status, implode("\n", $output)];
    }

    protected function mails(){ //the messages sent since the test began, each with to, cc, bcc, subject, html, text and files
        return TestServer::mails();
    }

    //Other services
    protected function answer($url, $body = "", $status = 200, $headers = []){ //what HttpClient gets from this address. * stands for anything, and a list is sent as JSON
        TestServer::answer($url, $body, $status, $headers);
    }
    protected function requests(){ //what HttpClient sent since the test began, each with method, url, headers and body
        return TestServer::requests();
    }
    //Database
    protected function db(){
        return TestServer::db();
    }
    protected function emptyTables(...$tables){
        $db = $this->db();
        $db->disableForeignKeyCheck();
        foreach ($tables as $table) $db->link->exec("TRUNCATE TABLE ".self::quoted($table));
        $db->enableForeignKeyCheck();
    }
    protected function assertRow($table, $values){
        $this->assertGreaterThan(0, $this->countRows($table, $values), "No row of {$table} has ".json_encode($values));
    }
    protected function assertNoRow($table, $values = []){
        $this->assertSame(0, $this->countRows($table, $values), "A row of {$table} has ".json_encode($values));
    }
    protected function countRows($table, $values = []){
        $where = implode(" AND ", array_map(fn($column) => self::quoted($column)." <=> ?", array_keys($values)));
        $query = $this->db()->link->prepare("SELECT COUNT(*) FROM ".self::quoted($table).($where === "" ? "" : " WHERE ".$where));
        $query->execute(array_values($values));
        return (int) $query->fetchColumn();
    }
    private static function quoted($name){
        return "`".str_replace("`", "``", $name)."`";
    }
}
?>