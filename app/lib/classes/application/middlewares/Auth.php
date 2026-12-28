<?php
/**
* This middleware handles authentication 
* @author Starlyvil
*/ 
class Auth extends Middleware
{
    use AuthTrait; //verify(), guard(), allow() and authorize()

    public $hashType = "passwordHashing";

    function __construct(Loader $loader){
        parent::__construct($loader);
        //Set these to the table that holds your users
        $this->schemaData["tableName"]              = "users";
        $this->schemaData["columns"]["id"]          = "username";
        $this->schemaData["columns"]["password"]    = "password";
    }
}
?>
