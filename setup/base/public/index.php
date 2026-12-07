<?php
//Application entry point. Only the public/ folder should be reachable from the web.
ob_start();

//ROOT is the application folder, one level above public/
define('ROOT', dirname(__DIR__));

//Composer's libraries (Pooch included) first, so config.php can use env()
include(ROOT.'/vendor/autoload.php');
include(ROOT.'/lib/autoload.php');

if($config['env'] == 'dev'){
	include(ROOT.'/assets/css.php');
	include(ROOT.'/assets/js.php');
}

routeRequest();
ob_end_flush();
?>
