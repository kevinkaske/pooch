<?php
$config = Array();

//---------------------------------------------
// Job Password
// The installer replaces this with a random key. Jobs refuse to run while
// it is empty or still this placeholder.
//---------------------------------------------
$config['job_key'] = '123456789123456789123456789';

//---------------------------------------------
// Timezone
//---------------------------------------------
date_default_timezone_set('America/Chicago');

//---------------------------------------------
// Money Format
//---------------------------------------------
setlocale(LC_ALL, "en_US.UTF-8");

//---------------------------------------------
// Environment
//---------------------------------------------
$config['env'] = 'dev';

//---------------------------------------------
// Error Reporting
//---------------------------------------------
error_reporting(E_ALL);
if($config['env'] == 'dev'){
	//Show errors on the page while developing
	ini_set("display_errors", "1");
	ini_set("display_startup_errors", "1");
	ini_set("html_errors", "1");
	ini_set("docref_root", "http://www.php.net/");
	ini_set("error_prepend_string", "<div style='color:red; font-family:verdana; border:1px solid red; padding:5px;'>");
	ini_set("error_append_string", "</div>");
}else{
	//Everywhere else, log errors instead of showing them to visitors.
	//(Pooch also enforces this outside dev.)
	ini_set("display_errors", "0");
	ini_set("display_startup_errors", "0");
	ini_set("log_errors", "1");
}

//---------------------------------------------
// Error Pages (Prod only)
//---------------------------------------------
$config['404_page'] = '/vendor/kevinkaske/pooch/pages/404.php';

//---------------------------------------------
// Root
//---------------------------------------------
$config['root_controller'] = 'welcome';
$config['root_action'] = 'index';

//---------------------------------------------
// Password Options
// For password_hash(). Cost 12 makes each guess about 64 times slower
// to crack than cost 6. Raise it if your server can afford it.
//---------------------------------------------
$config['password_options'] = ['cost' => 12];

//---------------------------------------------
// CSRF Protection
// POST, PUT, PATCH and DELETE requests must include the token from
// csrfField() (in forms) or an X-CSRF-Token header (from JavaScript).
//---------------------------------------------
$config['csrf_protection'] = true;

//---------------------------------------------
// Production
//---------------------------------------------
if($config['env'] == 'prod'){
	//Serve production over HTTPS so logins and session cookies can't be read in transit
	$config['address'] = 'https://www.example.com';
	//Get deploy id into a constant
	include(ROOT.'/deploy_id.php');
}

//---------------------------------------------
// Development
//---------------------------------------------
if($config['env'] == 'dev'){
	//Matches PHP's built in server: php -S localhost:8000 router.php
	//Change this if you serve the app from somewhere else.
	$config['address'] = 'http://localhost:8000';
	//Set controller_indent to true if this application is not
	//at the root of the server. Example: if the server address
	//is http://localhost you would set it to false. If the
	//address is something like http://localhost/example you
	//would set it to true.
	$config['controller_indent'] = false;
	$config['controller_indent_directory'] = 'example';
}

//---------------------------------------------
// Custom Application Specific Options
//---------------------------------------------


//---------------------------------------------
// Database
// Development uses a local MySQL server's default root account. In
// production, create a MySQL user just for this app, with a strong
// password and access to only this app's database. Never use root.
// Keep phinx.yml in step with these settings.
//---------------------------------------------
if($config['env'] == 'prod'){
	$config['db_host'] = 'localhost';
	$config['db_username'] = 'your_db_user';
	$config['db_password'] = 'your_db_password';
	$config['db_database'] = 'database_name';
}else{
	$config['db_host'] = 'localhost';
	$config['db_username'] = 'root';
	$config['db_password'] = '';
	$config['db_database'] = 'database_name';
}
?>
