<?php
use PHPUnit\Framework\Assert;
/**
 * The answer to a request of a test. The assert methods return the answer, so that they can be chained
 */
class TestResponse
{
    public $status, $headers, $body, $cookies = [];

    function __construct($headerLines, $body){
        $this->body    = $body;
        $this->headers = [];
        foreach ($headerLines as $line) {
            if (preg_match("#^HTTP/\S+ (\d+)#", $line, $match)){
                $this->status = (int) $match[1];
                continue;
            }
            [$name, $value] = array_map("trim", explode(":", $line, 2) + [1 => ""]);
            $name = strtolower($name);
            $this->headers[$name] = $value;
            if ($name == "set-cookie"){
                [$cookie, $text] = explode("=", explode(";", $value)[0], 2) + [1 => ""];
                $ended = preg_match("/max-age=(-|0\b)/i", $value) || $text === "" || $text === "deleted";
                $this->cookies[$cookie] = $ended ? null : $text;
            }
        }
    }
    public function json(){ //the decoded body
        $data = json_decode($this->body, true);
        Assert::assertSame(JSON_ERROR_NONE, json_last_error(), "The answer is not JSON.".$this->shown());
        return $data;
    }
    public function field($name){ //the value of an input of the page, such as a form token
        $page = new DOMDocument;
        @$page->loadHTML('<?xml encoding="utf-8"?>'.$this->body);
        foreach ($page->getElementsByTagName("input") as $input) {
            if ($input->getAttribute("name") === $name) return $input->getAttribute("value");
        }
        Assert::fail("The page has no input named {$name}.".$this->shown());
    }
    public function assertStatus($status){
        Assert::assertSame($status, $this->status, "The status is {$this->status}.".$this->shown());
        return $this;
    }
    public function assertRedirect($address = null){
        Assert::assertTrue($this->status >= 300 && $this->status < 400 && isset($this->headers["location"]), "The answer is not a redirect, its status is {$this->status}.".$this->shown());
        if ($address !== null) Assert::assertSame($address, $this->headers["location"]);
        return $this;
    }
    public function assertSee($text){ //as text of the page, escaped the way htmlspecialchars() does
        $found = str_contains($this->body, $text) || str_contains($this->body, htmlspecialchars($text));
        Assert::assertTrue($found, "'{$text}' is not in the answer.".$this->shown());
        return $this;
    }
    public function assertDontSee($text){
        $found = str_contains($this->body, $text) || str_contains($this->body, htmlspecialchars($text));
        Assert::assertFalse($found, "'{$text}' is in the answer.".$this->shown());
        return $this;
    }
    public function assertJson($expected){ //the keys given here have these values, others are not looked at
        self::compare($expected, $this->json(), "");
        return $this;
    }
    private static function compare($expected, $actual, $path){
        foreach ($expected as $key => $value) {
            Assert::assertIsArray($actual, "'{$path}' is not a list");
            Assert::assertArrayHasKey($key, $actual, "The JSON has no '{$path}{$key}'");
            if (is_array($value) && $value !== []) self::compare($value, $actual[$key], "{$path}{$key}.");
            else Assert::assertSame($value, $actual[$key], "The JSON has another value at '{$path}{$key}'");
        }
    }
    private function shown(){
        $text = trim(preg_replace("/\s+/", " ", html_entity_decode(strip_tags(preg_replace("#<(style|script)\b.*?</\\1>#is", "", $this->body)))));
        return $text === "" ? " It is empty." : " It says: ".mb_strimwidth($text, 0, 400, " ...");
    }
}
?>