<?php
/**
* This controller handles.......
* @author Your name
*/
use vilshub\validator\Validator;
use vilshub\http\Request;

class Users extends Controller
{
    function __construct(Loader $loader, Request $request,  Session $session, Validator $validator){
        parent::__construct($loader, $request, $session, $validator);
        
        //constructor content here
    }

    public function show($id){
        echo json_encode(["id" => (int) $id]);
    }
}
?>