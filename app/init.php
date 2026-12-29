<?php
use vilshub\http\Request;
use vilshub\router\Router;

//Load required files
require_once(dirname(__DIR__)."/app/lib/vendor/autoload.php");

//register error handler
ErrorHandler::listenForErrors();

//Load config files
$config       = require_once(dirname(__DIR__)."/config/app.php");
setupTesting($config);

//System applications
$systemAppsHandler = require_once(dirname(__DIR__)."/config/applications.php");

//Instantiate App
$app          = new App(new Loader, new Router([], [], $config), $config);

//Configure application router
$app->router->dynamicRoute     = true;

$app->boot(new FileSystem($config->envFile));

//API responses are JSON by default, a handler may send its own Content-Type
header("Content-Type: application/json; charset=utf-8");

//A HEAD request is a GET whose body is not sent
if(Request::$method == "HEAD") Request::$method = "GET";

if(Request::isForApplication($systemAppsHandler->ids)){ //application

  $systemApp    = $systemAppsHandler->{Request::$id};

  if(isset($systemApp->routeFiles->apiHandler)) require_once($systemApp->routeFiles->apiHandler);

}else{ //system
  require_once(dirname(__DIR__)."/http/api.php");
}

//No route answered the request
if(!Route::$matched){
  if(Request::$method == "OPTIONS"){ //CORS preflight, headers are set by the application
    http_response_code(204);
  }else{
    ErrorHandler::respond(404, "Route not found");
  }
}
?>