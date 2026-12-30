<?php
/**
 * What a listener extends. Its handle() runs each time an event it is listed for is fired
 */
abstract class Listener
{
    protected $app, $loader;

    final public function start($app, $data){
        $this->app    = $app;
        $this->loader = $app->loader;
        $this->handle($data);
    }
    abstract public function handle($data);
}
?>