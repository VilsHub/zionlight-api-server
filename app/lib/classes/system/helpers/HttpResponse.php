<?php
/**
 * What another service answered to HttpClient
 */
class HttpResponse
{
    public $status, $body, $headers; //the names of the headers are in small letters

    public function __construct($status, $body, $headers = []){
        $this->status  = $status;
        $this->body    = $body;
        $this->headers = array_change_key_case($headers);
    }
    public function ok(){
        return $this->status >= 200 && $this->status < 300;
    }
    public function json(){ //null when the body is not JSON
        return json_decode($this->body, true);
    }
    public function header($name){
        return $this->headers[strtolower($name)] ?? null;
    }
}
?>