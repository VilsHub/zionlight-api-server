<?php
/**
 * Calls other services over HTTP, on PHP's curl extension
 */
class HttpClient
{
    private const OPTIONS = ["query" => [], "json" => null, "form" => null, "body" => null, "headers" => [], "token" => null, "basic" => null, "timeout" => 10, "redirects" => 3, "retries" => 0, "maxSize" => 10000000];

    public static function get($url, $query = [], $options = []){
        return self::request("GET", $url, ["query" => $query] + $options);
    }
    public static function post($url, $data = [], $options = []){ //sent as JSON
        return self::request("POST", $url, ["json" => $data] + $options);
    }
    public static function put($url, $data = [], $options = []){
        return self::request("PUT", $url, ["json" => $data] + $options);
    }
    public static function patch($url, $data = [], $options = []){
        return self::request("PATCH", $url, ["json" => $data] + $options);
    }
    public static function delete($url, $options = []){
        return self::request("DELETE", $url, $options);
    }
    public static function request($method, $url, $options = []){
        /**
         * @param array $options query, json, form, body, headers, token, basic, timeout, redirects, retries, maxSize
         * @return HttpResponse for any status, 404 and 500 included. Without an answer it throws a RuntimeException
         */
        $unknown = array_diff_key($options, self::OPTIONS);
        if ($unknown) throw new InvalidArgumentException("HttpClient has no option '".key($unknown)."'. It knows ".implode(", ", array_keys(self::OPTIONS)));
        $options += self::OPTIONS;
        $method   = strtoupper($method);
        if (!preg_match('/^[A-Z]+$/D', $method)) throw new InvalidArgumentException("'{$method}' is not a method of HTTP");
        if (!is_string($url) || !preg_match('~^https?://[^\s/]~i', $url) || preg_match('/[\x00-\x20\x7f]/', $url)) throw new InvalidArgumentException("HttpClient needs a whole address that begins with https:// or http://");
        foreach (["timeout" => 1, "redirects" => 0, "retries" => 0, "maxSize" => 1] as $name => $least) {
            if (!is_int($options[$name]) || $options[$name] < $least) throw new InvalidArgumentException("The option {$name} is a whole number from {$least}");
        }
        if ($options["query"]) $url = self::withQuery($url, $options["query"]);
        [$body, $headers] = self::content($options);

        for ($try = 0; ; $try++) {
            $problem = null;
            try {
                $response = self::follow($method, $url, $headers, $body, $options);
            } catch (RuntimeException $problem) {
                if ($try >= $options["retries"]) throw $problem;
            }
            //Busy or broken over there may pass. Any other status would only come again
            if ($problem === null && ($try >= $options["retries"] || ($response->status != 429 && $response->status < 500))) return $response;
            usleep(min(5000000, 200000 * 2 ** $try));
        }
    }
    private static function withQuery($url, $query){
        [$address, $fragment] = explode("#", $url, 2) + [1 => null];
        return $address.(strpos($address, "?") === false ? "?" : "&").http_build_query($query, "", "&", PHP_QUERY_RFC3986);
    }
    private static function content($options){ //the body, and the headers with small letters as name => value
        $given = array_filter(["json" => $options["json"], "form" => $options["form"], "body" => $options["body"]], fn($value) => $value !== null);
        if (count($given) > 1) throw new InvalidArgumentException("Give HttpClient one of json, form and body");
        $body    = null;
        $headers = ["accept" => "application/json, */*;q=0.8", "user-agent" => "Zion Light"];
        if (isset($given["json"])){
            $body = json_encode($given["json"], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
            $headers["content-type"] = "application/json";
        }else if (isset($given["form"])){
            $body = http_build_query($given["form"]);
            $headers["content-type"] = "application/x-www-form-urlencoded";
        }else if (isset($given["body"])){
            $body = (string) $given["body"];
            $headers["content-type"] = "text/plain; charset=utf-8";
        }
        if ($options["token"] !== null) $headers["authorization"] = "Bearer ".$options["token"];
        if ($options["basic"] !== null) $headers["authorization"] = "Basic ".base64_encode(implode(":", $options["basic"]));
        foreach ($options["headers"] as $name => $value) $headers[strtolower($name)] = (string) $value;
        foreach ($headers as $name => $value) {
            if (!preg_match('/^[a-z0-9!#$%&\'*+.^_`|~-]+$/D', $name) || preg_match('/[\r\n\0]/', $value)) throw new InvalidArgumentException("The header '".preg_replace('/[^\w-]/', "?", $name)."' cannot be sent, a line break or another sign in it is not allowed");
        }
        return [$body, $headers];
    }
    private static function follow($method, $url, $headers, $body, $options){
        for ($left = $options["redirects"]; ; $left--) {
            [$response, $next] = self::send($method, $url, $headers, $body, $options);
            if ($next === null || $left <= 0 || !in_array($response->status, [301, 302, 303, 307, 308], true) || !in_array($method, ["GET", "HEAD"], true)) return $response;
            if (self::origin($next) !== self::origin($url)){ //keys and data are only for the service they were given for, over TLS when it had that
                $headers = array_intersect_key($headers, ["accept" => 1, "user-agent" => 1]);
                $body    = null;
            }
            $url = $next;
        }
    }
    private static function origin($url){
        $parts  = parse_url($url);
        $scheme = strtolower($parts["scheme"] ?? "");
        return $scheme."://".strtolower($parts["host"] ?? "").":".($parts["port"] ?? ($scheme == "https" ? 443 : 80));
    }
    private static function send($method, $url, $headers, $body, $options){
        if (getenv("ZLIGHT_TESTING")) return [TestServer::answerFor($method, $url, $headers, $body), null]; //a test must not reach other services
        if (!function_exists("curl_init")) throw new RuntimeException("HttpClient needs PHP's curl extension");

        $received = "";
        $answered = [];
        $tooLong  = false;
        $lines    = ["expect:"]; //curl would wait for a go-ahead before a long body
        foreach ($headers as $name => $value) $lines[] = $value === "" ? "{$name};" : "{$name}: {$value}";
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL             => $url,
            CURLOPT_CUSTOMREQUEST   => $method,
            CURLOPT_NOBODY          => $method === "HEAD",
            CURLOPT_HTTPHEADER      => $lines,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_CONNECTTIMEOUT  => min(5, $options["timeout"]),
            CURLOPT_TIMEOUT         => $options["timeout"],
            CURLOPT_NOSIGNAL        => true,
            CURLOPT_ENCODING        => "",
            CURLOPT_HEADERFUNCTION  => function($curl, $line) use (&$answered){
                if (preg_match('~^HTTP/~i', $line)) $answered = []; //a proxy or a 100 Continue came before
                else if (strpos($line, ":") !== false){
                    [$name, $value] = explode(":", $line, 2);
                    $name = strtolower(trim($name));
                    $answered[$name] = isset($answered[$name]) ? $answered[$name].", ".trim($value) : trim($value);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION   => function($curl, $part) use (&$received, &$tooLong, $options){
                $tooLong = strlen($received) + strlen($part) > $options["maxSize"];
                if ($tooLong) return 0; //stops it
                $received .= $part;
                return strlen($part);
            }
        ]);
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        $worked = curl_exec($curl);
        $error  = curl_error($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $next   = curl_getinfo($curl, CURLINFO_REDIRECT_URL) ?: null;
        if ($worked === false){
            //Without the query and the account in it, since this ends up in the log
            $where = self::origin($url).(parse_url($url, PHP_URL_PATH) ?: "/");
            throw new RuntimeException("{$method} {$where} got no answer: ".($tooLong ? "it is longer than {$options["maxSize"]} bytes" : str_replace($url, $where, $error)));
        }
        return [new HttpResponse($status, $received, $answered), $next];
    }
}
?>