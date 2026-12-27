<?php
//Shown in the terminal only, PHP's own messages would break a JSON response. For the web they go to the log
ini_set('display_errors', PHP_SAPI == "cli" ? 1 : 0);
ini_set('log_errors', 1);
?>