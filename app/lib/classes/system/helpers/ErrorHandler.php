<?php
  class ErrorHandler
  {
    public static function listenForErrors(){
      ob_start(); //lets an error replace the output of a handler that failed halfway. To stream, a handler first runs: while(ob_get_level()) ob_end_clean();
      ini_set("zend.exception_ignore_args", "1"); //keeps passwords and other arguments out of the log
      register_shutdown_function([self::class, "handleFatalError"]);
      set_exception_handler([self::class, "handleException"]);
      set_error_handler([self::class, "throwError"], E_USER_NOTICE);
    }

    public static function respond($status, $message, $code = null, $details = []){
      /**
       * Sends the JSON error body {"error": "...", "code": ...}, in place of any output so far.
       * It does not end the request, return from the handler after it
       * @param int $code application error code, the HTTP status when not given
       */
      while(ob_get_level() && @ob_end_clean());
      if(!headers_sent()){
        http_response_code($status);
        header("Content-Type: application/json; charset=utf-8");
      }
      echo json_encode(["error" => $message, "code" => $code ?? $status] + $details, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    }

    private static function showDetails(){
      //Details are shown only when the environment is known to be safe for it
      return in_array($_SERVER["ENVIRONMENT"] ?? "", ["development", "testing"], true);
    }

    private static function serverError($message, $file, $line, $trace = []){
      if(self::showDetails()){
        self::respond(500, $message, null, ["file" => $file, "line" => $line, "trace" => $trace]);
      }else{
        self::respond(500, "Internal server error");
      }
    }

    public static function handleException($exception){
      error_log((string) $exception);
      self::serverError(get_class($exception).": ".$exception->getMessage(), $exception->getFile(), $exception->getLine(), explode("\n", $exception->getTraceAsString()));
    }

    public static function handleFatalError(){
      $error = error_get_last(); //already logged by PHP
      if($error !== null && in_array($error["type"], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)){
        self::serverError($error["message"], $error["file"], $error["line"]);
      }
    }

    public static function throwError($errorNumber, $errorMessage, $file = null, $lineNumber = null){
      //Framework messages carry HTML markup
      $message = trim(html_entity_decode(strip_tags($errorMessage)));
      error_log($message." in ".$file.":".$lineNumber);

      $trace = [];
      foreach(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $step){
        if(isset($step["file"])) $trace[] = $step["file"].":".$step["line"];
      }
      self::serverError($message, $file, $lineNumber, $trace);
      die();
    }
  }
?>