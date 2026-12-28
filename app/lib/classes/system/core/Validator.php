<?php
  namespace vilshub\validator;
  use vilshub\helpers\Message;
  use \Exception;
  use \FileInfo;
  use vilshub\helpers\Get;
  use vilshub\helpers\Style;
  use vilshub\helpers\TextProcessor;
  /**
   *
   */
  class Validator
  {
    const SIZE_PATTERN = "/^\s*(\d+(?:\.\d+)?)\s*(B|KB|MB|GB)?\s*$/i";

    public function __get($propertyName){
      switch ($propertyName) {
        case 'status':
          if(count($this->errorLog["log"]) > 0){ //has error
            return false;
          }else{//no error
            return true;
          }
          break;
        case 'errors':
          return json_encode($this->errorLog);
          break;
        default:
          trigger_error(Message::write("error", " unknown property ".Style::color(__CLASS__."->", "black").Style::color($propertyName, "red")), E_USER_NOTICE) ;
          break;
      }
    }
    private $supportedRules = [
      "required"  => 1, 
      "minLength" => 1, 
      "maxLength" => 1, 
      "alpha"     => 1, 
      "integer"   => 1, 
      "alphaNum"  => 1, 
      "float"     => 1, 
      "ext"       => 1,// done. file name extention
      "mimeExt"   => 1,//done encode file extension
      "minSize"   => 1,
      "maxSize"   => 1,
      "callBack"  => 1, 
      "email"     => 1, 
      "file"      => 1,
      "notIn"     => 1, 
      "trim"      => 1,
      "noSpace"   => 1,
      "fullName"  => 1
    ];
    private $errorLog = [
      "status"=>false,
      "log"=>[]
    ];
    private function getVal($rulesInUse, $key){
      return $rulesInUse[$key] === 1 ? "" : ":".$rulesInUse[$key];
    }
    private function getMessageDetails($msg){
      //an optional prefix, e: w: or s: (also written e:-), gives the type, any other colon belongs to the message
      $ids = [
          "e" => "error",
          "w" => "warning",
          "s" => "success"
      ];
      if(preg_match("/^\s*([ews]):-?\s*/i", $msg, $found)) return [$ids[strtolower($found[1])], substr($msg, strlen($found[0]))];
      return ["error", $msg];
    }
    private function checkRule($rule, &$rulesInUse, $sub, $rules){
      try {
        if (array_key_exists($rule[0], $this->supportedRules)) $this->checkRuleValue($rule[0], $rule[1] ?? null, $rules[implode(":", $rule)]);
        if ($sub == null) { //String and no sub
            if (array_key_exists($rule[0], $this->supportedRules)) {
                $rulesInUse[$rule[0]] = 1;
            } else {
                throw new Exception("This rule " . Style::color($rule[0] , "black") . " is not supported");
            }
        } else if ($sub != null) { //string and has sub
            $fullKey = implode(":", $rule);
            if (array_key_exists($rule[0], $this->supportedRules)) {
                $rulesInUse[$rule[0]] = $rule[1];
            } else {
                throw new Exception("This rule " . Style::color($fullKey , "black") . " is not supported");
            }
        }
      } catch (\Exception $e) {
        trigger_error(Message::write("error", Get::staticMethod(__CLASS__, __FUNCTION__). $e->getMessage()));
      }
    }
    private function minimumLength($data, $min){
      if (strlen($data) < $min) {
          return false;
      } else {
          return true;
      }
    }
    private function maximumLength($data, $max){
      if (strlen($data) > $max) {
          return false;
      } else {
          return true;
      }
    }
    private function isAlpha($data){
      return preg_match("/^[a-zA-Z]+$/D", $data);
    }
    private function logError($name, $message, $errorLocation, $csrfToken=null){
      $this->errorLog["status"] = false;
      $location = $errorLocation??"bottom";
      $this->errorLog["log"][] = ["name"=>$name, "message"=>$message, "location"=>$location];
      if($csrfToken != null){
        $this->errorLog["csrf"] = $csrfToken;
      }
    }
    private function reject($name, $message, $errorLocation){
      //as in vUX, a warning or success message does not make the input invalid
      list($type, $body) = $this->getMessageDetails($message);
      if($type == "error") $this->logError($name, $body, $errorLocation);
    }
    private function hasUpload($data){
      //true when an entry of $_FILES holds at least one chosen file, any other list is not an upload
      if(!isset($data["tmp_name"], $data["name"])) return false;
      $errors = (array) ($data["error"] ?? UPLOAD_ERR_OK);
      foreach ((array) $data["name"] as $key => $name) {
        if(is_string($name) && $name !== "" && ($errors[$key] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_NO_FILE) return true;
      }
      return false;
    }
    private function fullNameStatus($text, $max){
      //true when valid, else the index of the message: 0 too few names, 1 too many, 2 a name too short
      if($text === null) return 0;
      $names = preg_split("/\s+/", trim($text), -1, PREG_SPLIT_NO_EMPTY);
      if(count($names) < 2) return 0;
      if(count($names) > max(2, (int) $max)) return 1;
      foreach ($names as $part) {
        if((function_exists("mb_strlen") ? mb_strlen($part, "UTF-8") : strlen($part)) < 2) return 2;
      }
      return true;
    }
    private function containsAny($text, $words){
      foreach (explode(" ", $words) as $word) {
        if($word !== "" && strpos($text, $word) !== false) return true;
      }
      return false;
    }
    private function runCallBack($name, $rulesInUse, $rules, $data, $errorLocation){
      //returns true when the callBack answered with a message
      if(!array_key_exists("callBack", $rulesInUse)) return false;
      $callBack = $rules["callBack".$this->getVal($rulesInUse, "callBack")];
      $answer = $callBack[0]($this, $data);
      if($answer === false) $answer = 1;
      if(!is_int($answer)) return false;
      $answer = max(1, $answer);
      if(!isset($callBack[$answer])) return false;
      $this->reject($name, $callBack[$answer], $errorLocation);
      return true;
    }
    private function sizeInBytes($size){
      preg_match(self::SIZE_PATTERN, $size, $parts);
      $units = ["B" => 1, "KB" => 1024, "MB" => 1048576, "GB" => 1073741824];
      return (float) $parts[1] * $units[strtoupper($parts[2] ?? "") ?: "B"];
    }
    private function fileSizeAllowed($data, $rule, $limit){
      if(!is_array($data) || !isset($data["tmp_name"])) return false; //not an uploaded file
      $errors = (array) ($data["error"] ?? UPLOAD_ERR_OK);
      foreach ((array) $data["tmp_name"] as $key => $file) {
        $error = $errors[$key] ?? UPLOAD_ERR_OK;
        if($error === UPLOAD_ERR_NO_FILE && $file === "") continue;
        if($error !== UPLOAD_ERR_OK || !is_string($file) || !is_uploaded_file($file)) return false; //includes a file too large for PHP itself
        $size = filesize($file); //measured, not the size reported with the input
        if($rule == "minSize" ? $size < $limit : $size > $limit) return false;
      }
      return true;
    }
    private function checkRuleValue($name, $value, $message){
      //a rule written wrongly must not pass silently
      $hasValue = $value !== null && trim($value) !== "";
      if(($name == "minSize" || $name == "maxSize") && !preg_match(self::SIZE_PATTERN, (string) $value)) throw new Exception("The rule " . Style::color($name, "black") . " needs a size such as 500KB, 2MB or 1024");
      if($name == "notIn" && !$hasValue) throw new Exception("The rule " . Style::color($name, "black") . " needs a list of words, such as notIn:admin root");
      if($name == "callBack" && (!is_array($message) || !is_callable($message[0] ?? null))) throw new Exception("The rule " . Style::color($name, "black") . " value must be an array: [function, message1, message2, ...]");
      if($name == "fullName" && (!is_array($message) || !isset($message[0], $message[1], $message[2]))) throw new Exception("The rule " . Style::color($name, "black") . " value must be an array of 3 messages: [too few names, too many names, a name too short]");
    }
    private function mimeExtensionMatch($data, $extension){
      $fileInfo = new FileInfo($data["tmp_name"]);
      return in_array($extension, $fileInfo->extension());
    }
    private function fileExtensionMatch($data, $extension){
      $fileInfo = pathinfo($data["name"]);
      return strtolower($extension) == strtolower($fileInfo["extension"] ?? "");
    }
    public function error($name, $message, $errorLocation=null, $csrfToken=null){
      $this->logError($name, $message, $errorLocation, $csrfToken);
      return json_encode($this->errorLog);
    }
    public function errorsWithCSRF($csrfToken){
      $this->errorLog["csrf"] = $csrfToken;
      return json_encode($this->errorLog);
    }
    public function validateInput($name, $rules, $data, $errorLocation=null){
      /** @param string $name The name of the input element
       *  @param array $rules An associative array defining the validation rules
       *  Rules: trim, required, minLength:n, maxLength:n, email, alpha, alphaNum, integer (digits only), fullName:n,
       *  float (12.5), noSpace, notIn:word word, callBack, file, mimeExt:png, ext:png, minSize:10KB, maxSize:2MB
       *  fullName takes 3 messages: [too few names, too many names, a name too short]
       *  callBack takes [function($validator, $data), message1, message2, ...], the function returns true, false or a message number
       *  @param mixType $data The data to be validated, an entry of $_FILES for the file rules
       *  @param string $errorLocation Optional, the location to display the error being sent back (vUX compatible only) value are : left, right and bottom
       * 
       */
      $rulesInUse = [];
      $parseRules = array_keys($rules);
      $totalRules = count($parseRules);

      //build available contraints
      for ($x = 0; $x < $totalRules; $x++) {
          //check for sub value
          $check  = explode(":", $parseRules[$x], 2); //the value itself may hold a colon
          $sub    = count($check) == 2 ? "sub" : null;
          $this->checkRule($check, $rulesInUse, $sub, $rules);
      }
      
      //trim first, so that spaces do not satisfy required
      if(array_key_exists("trim", $rulesInUse) && is_string($data)) $data = trim($data);

      if(array_key_exists("required", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "required");
        if(is_array($data)? !$this->hasUpload($data) : strlen((string) $data) == 0) {
            $matchMessage = $this->getMessageDetails($rules["required".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      if(array_key_exists("minLength", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "minLength");
        if (!$this->minimumLength($data, ltrim($keyVal, ":"))) {
            $matchMessage = $this->getMessageDetails($rules["minLength".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      if(array_key_exists("maxLength", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "maxLength");
        if (!$this->maximumLength($data, ltrim($keyVal, ":"))) {
            $matchMessage = $this->getMessageDetails($rules["maxLength".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      if(array_key_exists("email", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "email");
        if (!filter_var($data, FILTER_VALIDATE_EMAIL)) {
            $matchMessage = $this->getMessageDetails($rules["email".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      if(array_key_exists("alpha", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "alpha");
        if (!$this->isAlpha($data)){
            $matchMessage = $this->getMessageDetails($rules["alpha".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      $isEmpty  = $data === null || $data === ""; //an empty optional input skips the text rules, a list never does. A callBack always runs, it may check across inputs
      $text     = is_string($data) || is_int($data) || is_float($data) ? (string) $data : null; //null: not text, fails every text rule
      $isFloat  = is_float($data) && $data >= 0; //a JSON number such as 12.0 loses its point as text
      $checks   = [
        "alphaNum"  => function() use ($text){ return $text !== null && preg_match("/^[A-Za-z0-9 ]+$/D", $text); },
        "integer"   => function() use ($text){ return $text !== null && preg_match("/^[0-9]+$/D", $text); },
        "fullName"  => function($max) use ($text){ return $this->fullNameStatus($text, $max); },
        "float"     => function() use ($text, $isFloat){ return $isFloat || ($text !== null && preg_match("/^[0-9]+\.[0-9]+$/D", $text)); },
        "noSpace"   => function() use ($text){ return $text !== null && strpos($text, " ") === false; },
        "notIn"     => function($words) use ($text){ return $text !== null && !$this->containsAny($text, $words); }
      ];
      foreach ($checks as $rule => $check) {
        if($isEmpty || !array_key_exists($rule, $rulesInUse)) continue;
        $status = $check($rulesInUse[$rule]);
        if($rule == "fullName" ? $status !== true : !$status){
          $message = $rules[$rule.$this->getVal($rulesInUse, $rule)];
          $this->reject($name, $rule == "fullName" ? $message[$status] : $message, $errorLocation);
          return;
        }
      }
      if($this->runCallBack($name, $rulesInUse, $rules, $data, $errorLocation)) return;
      if(array_key_exists("file", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "file");
        if (!is_string($data["tmp_name"] ?? null) || !is_uploaded_file($data["tmp_name"])){
            $matchMessage = $this->getMessageDetails($rules["file".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return;
        }
      }
      if(array_key_exists("mimeExt", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "mimeExt");
        if (!$this->mimeExtensionMatch($data, ltrim($keyVal, ":"))){
            $matchMessage = $this->getMessageDetails($rules["mimeExt".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return ;
        }
      }
      if(array_key_exists("ext", $rulesInUse)){
        $keyVal = $this->getVal($rulesInUse, "ext");
        if (!$this->fileExtensionMatch($data, ltrim($keyVal, ":"))){
            $matchMessage = $this->getMessageDetails($rules["ext".$keyVal]);
            $messageType = $matchMessage[0];
            $messageBody = $matchMessage[1];
            $this->logError($name, $messageBody, $errorLocation);
            return ;
        }
      }
      foreach (["minSize", "maxSize"] as $rule) {
        if($isEmpty || !array_key_exists($rule, $rulesInUse)) continue; //fileSizeAllowed() accepts an upload without a file
        if(!$this->fileSizeAllowed($data, $rule, $this->sizeInBytes($rulesInUse[$rule]))){
          $this->reject($name, $rules[$rule.$this->getVal($rulesInUse, $rule)], $errorLocation);
          return;
        }
      }
    }
    public static function validateArray($value, $msg){
      if(is_array($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateString($value, $msg){
      if(is_string($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateBoolean($value, $msg){
      if(is_bool($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateFunction($value, $msg){
      if(is_callable($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateInteger($value, $msg){
      if(is_long($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateFile($value, $msg){
      if(file_exists($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
    public static function validateObject($value, $msg){
      if(is_Object($value)){
        return true;
      }else{
        trigger_error($msg);
      }
    }
  }
?>
