<?php
/**
* This middleware handles authentication 
* @author Starlyvil
*/ 
trait AuthTrait
{
    private $schemaData = [
        "tableName" => null,
        "columns"   => [
            "id"        => null,
            "password"  => null
        ]
    ];

    private function findUser($id){
        global $app;
        if($app->db == null) $app->DBInit("app"); //a middleware may run before any model is loaded

        return $app->db->getRecord("SELECT * FROM `{$this->schemaData['tableName']}` WHERE `{$this->schemaData['columns']['id']}` = ?", [$id]);
    }
    public function verify($id, $data){ //user authentication
        /**
         * @ param string $id: The unique attribute to be checked for existence. Example username
         * @ param string $data: The raw data to be verified. Example user password (unhashed) 
         */

        if(!is_scalar($id) || !is_string($data)) return ["status" => false]; //JSON input may hold a list

        $user = $this->findUser($id);
        if($user === null || $this->hashType != "passwordHashing") return ["status" => false];

        $hash = (string) $user[$this->schemaData["columns"]["password"]];
        if(!Hasher::passwordHashing()->verify($data, $hash)) return ["status" => false];

        return [
            "status" => true,
            "id"     => $user["id"] ?? $id
        ];
    }
    public function guard($sessionKey, $keyValue, $urls){

        // [$guestRedirectUrl, $userRedirectUrl]
        $urls = (array) $urls; //one address alone is the guest one
        $urls = [$urls[0] ?? null, $urls[1] ?? null]; //both are optional

        if(Session::exist($sessionKey)){
            $value = Session::get($sessionKey);
            if(is_scalar($value) && strtolower((string) $value) === strtolower((string) $keyValue)){
                if($urls[1] != null) redirectAndExit($urls[1]);
            }else{
                Session::clean();
                if($urls[0] != null){
                    redirectAndExit($urls[0]);
                }else{
                    httpTerminate("403");
                } 
            }
        }else{
            if($urls[0] != null){
                redirectAndExit($urls[0]);
            }else{
                httpTerminate("403");
            }
        }
    }
    public function allow($properties){
        foreach ($properties as $name => $value) {
            Session::set($name, $value);
        }
    }
    public static function authorize($permissions, $action, $role, $redirectUrl=null){
        //Returns only when the role holds the permission, otherwise the request ends here
        if(isset($permissions[$action])){
            if(in_array((string) $role, array_map("strval", $permissions[$action]), true)) return;
        }else{ //a mistake in the code: ErrorHandler logs it and answers 500
            trigger_error("The permission {$action} is not defined");
        }

        if($redirectUrl != null){
            redirectAndExit($redirectUrl);
        }else{
            ErrorHandler::respond(403, "Not authorized");
        }
        exit;
    }
}
?>