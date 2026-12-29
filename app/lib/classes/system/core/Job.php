<?php
/**
 * What a job extends. Its handle() does the work, away from the visitor's request
 */
abstract class Job
{
    public $tries   = 3;  //how often it is run at most, when it keeps failing
    public $wait    = 60; //seconds before the second try. The third waits twice as long, and so on
    public $timeout = 60; //seconds a try may take. After that it is stopped, and counts as failed

    protected $app, $loader;

    final public function start($app, $data){
        $this->app    = $app;
        $this->loader = $app->loader;
        return $this->handle($data);
    }
    abstract public function handle($data);
}
?>