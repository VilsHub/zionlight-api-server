<?php
/**
 * What your own commands extend. A command names itself in $name and does its work in handle(),
 * php zlight then runs it by that name
 */
class Command
{
    public $name        = ""; //what is typed after php zlight, such as clean:uploads
    public $description = ""; //shown in the list of commands
    public $app, $loader;
    private $arguments  = [];
    private $options    = [];

    public function start($app, $input){
        $this->app      = $app;
        $this->loader   = $app->loader;
        $this->readInput($input);
        return $this->handle();
    }

    private function readInput($input){
        $optionsEnded = false;
        foreach ($input as $item) {
            if ($optionsEnded || $item === "-" || $item === "" || $item[0] != "-" || is_numeric($item)){
                $this->arguments[] = $item;
            }else if ($item === "--"){ //all that follow are arguments
                $optionsEnded = true;
            }else{ //--days=30, or --force and -f which are true
                $parts = explode("=", ltrim($item, "-"), 2);
                $this->options[$parts[0]] = $parts[1] ?? true;
            }
        }
    }

    //Input
    protected function argument($position, $default = null){ //the first one is 0
        return $this->arguments[$position] ?? $default;
    }
    protected function arguments(){
        return $this->arguments;
    }
    protected function option($name, $default = null){
        return $this->options[$name] ?? $default;
    }
    protected function ask($question, $default = null){
        echo $question.($default === null ? "" : " [{$default}]")." : ";
        $answer = fgets(STDIN);
        if ($answer === false) echo "\n"; //nobody is there to answer, such as in a cron job
        $answer = trim((string) $answer);
        return $answer === "" ? $default : $answer;
    }
    protected function confirm($question){ //anything but y or yes is a no
        return in_array(strtolower((string) $this->ask($question." (y/n)")), ["y", "yes"], true);
    }

    //Output
    protected function line($text = ""){
        echo $text."\n";
    }
    protected function success($text){
        $this->print($text, "0;32", STDOUT);
    }
    protected function warning($text){
        $this->print($text, "1;33", STDOUT);
    }
    protected function error($text){ //does not end the command, return false after it
        $this->print($text, "1;31", STDERR);
    }
    private function print($text, $color, $stream){
        //Colours are for a terminal, not for a file or a cron mail
        fwrite($stream, stream_isatty($stream) ? "\033[{$color}m{$text}\033[0m\n" : $text."\n");
    }
}
?>