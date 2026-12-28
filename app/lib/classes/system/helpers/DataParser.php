<?php
/**
 *
 */
  /**
  *
  */
  class DataParser
  {
    public static function inText($value){
      if(is_string($value)){
        return htmlentities($value, ENT_QUOTES, 'utf-8');
      }
    }
  }
?>