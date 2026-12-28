<?php
/**
 *
 */

use vilshub\helpers\Message;
use vilshub\helpers\Style;
use vilshub\validator\Validator;


/**
  *
  */
function redirect($url){
    //Validate argument
    $msg1 = "Invalid argument value, ".Style::color("redirect(x)", "black")." function argument must be a string";
    Validator::validateString($url,  $msg1);
    header("Location: {$url}");
}

function redirectAndExit($url){
    //For a request that must not go on: it ends here, so its response is not sent with the redirect
    redirect($url);
    while(ob_get_level() && @ob_end_clean()); //nor what was printed before the check
    exit;
}

function httpTerminate($code, $message=null){
  //Sends a JSON error and ends the request
  $defaultMessages = [
    403 => "Error 403: Access denied",
    404 => "Error 404: The target resource is not found",
    415 => "Error 415: The sent resource is not supported"
  ];
  $status = (int) $code;
  if($status < 400 || $status > 599) $status = 500; //not an error status, never answer it as a success

  ErrorHandler::respond($status, $message ?? $defaultMessages[$status] ?? "HTTP error: something went wrong");
  exit;
}
?>