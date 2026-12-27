<?php
class Model
{
    public $db, $loader;
    function __construct(Loader $loader){
        global $app;
        if(!isset($app->config->db)) $app->DBInit("app"); //connects on first use, only when DB_APP is true
        $this->db       = $app->config->db ?? null;
        $this->loader   = $loader;
    }
}
?>