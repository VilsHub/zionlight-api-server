<?php
use vilshub\http\Request;

//Sample routes, replace with yours. A handler is a closure or "Controller@method"
Request::get("/api/sample", function(){
    echo json_encode(["message" => "Zion Light API server is running"]);
});
Request::get("/api/sample/{^[0-9]+$}", function($id){
    echo json_encode(["id" => (int) $id]);
});
Request::get("/api/users/{^[0-9]+$}", "Users@show");
?>