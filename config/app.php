<?php
/**********************************************************************/ 
/****** No array keys should be changes to avoid system failure *******/ 
/**********************************************************************/ 

$root               = dirname(__DIR__);
$permissions        = require_once("authorization.php");
$envFile            = $root."/.env";
$mainDir            = $root."/app";
$libDir             = $mainDir."/lib";
$classDir           = $libDir ."/classes/application";
$setupDir           = $root."/setup";
$miscDir            = $mainDir."/misc";
$logsDir            = $root."/logs";
$cacheDir           = $root."/cache";
$mailsDir           = $root."/mails";

$appMainDir         = $mainDir;

//Other Libraries Directories
$traitsDir          = $libDir ."/traits/application";
$functionsDir       = $libDir ."/function/application";

//Classses Directories
$modelsDir          = $classDir."/models";
$controllersDir     = $classDir."/controllers";
$queriesDir         = $classDir."/queries";
$middlewaresDir     = $classDir."/middlewares";
$servicesDir        = $classDir."/services";
$commandsDir        = $classDir."/commands";
$jobsDir            = $classDir."/jobs";
$listenersDir       = $classDir."/listeners";

//Data and Schema Directories
$schemaDir          = $setupDir."/schemas";
$dataDir            = $setupDir."/data";
$seederDir          = $setupDir."/seeders";

//Vendor
$vendorDir          = $mainDir."/lib/vendor";

//System Application
$appsDataDir        = $mainDir."/data";

//Misc Files
$miscFiles          = [
    "db_certificate"    => $miscDir."/certs/DigiCertGlobalRootCA.crt.pem",
    "phpini_production" => $miscDir."/php-ini/production.php",
    "phpini_development"=> $miscDir."/php-ini/development.php",
    "phpini_testing"    => $miscDir."/php-ini/testing.php",
];

//Log file
/**
 *  {value} => dynamic value, to be supplied on runtime for replacement
 *  
 * Example
 * {user}_logs.log => john_logs.log if user is john
 * 
 */
$logFile            = $logsDir."/logdata.log";

return (object) [
    //Env file
    "envFile"           => $envFile,

    // Directories
    "mainDir"           => $mainDir,
    "appRootDir"        => $root,
    "appMainDir"        => $mainDir,
    "modelsDir"         => $modelsDir,
    "controllersDir"    => $controllersDir,
    "queriesBankDir"    => $queriesDir,
    "middlewaresDir"    => $middlewaresDir,
    "servicesDir"       => $servicesDir,
    "commandsDir"       => $commandsDir,
    "jobsDir"           => $jobsDir,
    "scheduleFile"      => __DIR__."/schedule.php", //the tasks
    "eventsFile"        => __DIR__."/events.php", //what happens, and who is told
    "listenersDir"      => $listenersDir,
    "langDir"           => $root."/lang", //the texts
    "cacheDir"          => $cacheDir,
    "mailsDir"          => $mailsDir, //the messages
    "mailLogDir"        => $logsDir."/mail", //where they go without a mail server
    "traitsDir"         => $traitsDir,
    "functionsDir"      => $functionsDir,
    "schemaDir"         => $schemaDir,
    "seederDir"         => $seederDir ,
    "dataDir"           => $dataDir,
    "vendorDir"         => $vendorDir,
    "appsDataDir"       => $appsDataDir,

    // Suffixes
    "modelFileSuffix"   => "Model",
    "queryFileSuffix"   => "Queries",
    "serviceFileSuffix" => "Service",
    "commandFileSuffix" => "Command",
    "dataFileSuffix"    => "Table",
    "traitFileSuffix"   => "Trait",

    //App attributes
    "appName"           => "YourAppName", //Your App name, used for creating unique session name

    //Misc Files
    "miscFiles"         => (object) $miscFiles,

    //Log file
    "logFile"           => $logFile,


    //The first language of the site, a file in lang
    "language"          => "en",

    //API ID
    "apiId"             => "api", //To identify xhr request
    "CSRFName"          => "CSRF_Token", //The name of your CSRF identifier

    //The proxies in front of the site, by address or range, such as "10.0.0.0/8". Only they may say who the visitor is
    "trustedProxies"    => [],

    //Session Expiry
    "sessionExpiry"     => (60*60)*12, // in seconds 

    //permissions   
    "permissions"       => $permissions,

    //Will hold the application environments, defined in the .env files on runtime
    "appEnvs"           => [],

    //Database connections, opened on runtime
    "db"                => null,
    "pdo"               => null,
    "xPDO"              => null
];
?>