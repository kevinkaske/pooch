<?php
function getResponseType() {
	global $query_string;

	$values = array();
	if(isset($_POST['response_type'])){
		if($_POST['response_type'] == 'html'){
			return 'html';
		}elseif($_POST['response_type'] == 'xml'){
			return 'xml';
		}elseif($_POST['response_type'] == 'json'){
			return 'json';
		}else{
			return 'html';
		}
	}elseif(isset($query_string['response_type'])){
		if($query_string['response_type'] == 'html'){
			return 'html';
		}elseif($query_string['response_type'] == 'xml'){
			return 'xml';
		}elseif($query_string['response_type'] == 'json'){
			return 'json';
		}else{
			return 'html';
		}
	}elseif(isset($_SERVER['HTTP_ACCEPT'])){
		try {
			$http_accept = $_SERVER['HTTP_ACCEPT'];
			if(!isset($http_accept)){
   			$http_accept = 'text/html';
			}

			$http_accept_array = explode(",", $http_accept);

			//Use the first type listed, without parameters like ";q=0.8"
			$first_type = strtolower(trim(explode(";", $http_accept_array[0])[0]));

			switch ($first_type) {
				case 'application/xml':
				case 'text/xml':
					return 'xml';
				case 'application/json':
					return 'json';
				default:
					//text/html, */* and anything else get HTML
					return 'html';
			}
		} catch (Exception $e) {
		    return 'html';
		}
	}else{
		return 'html';
	}
}

function normalizeRoutePath($path) {
	$path = (string)$path;
	if ($path === '') {
		return '/';
	}

	$path = str_replace('\\', '/', $path);
	if ($path[0] !== '/') {
		$path = '/' . $path;
	}

	$path = preg_replace('#/+#', '/', $path);
	if ($path !== '/') {
		$path = rtrim($path, '/');
	}

	return $path;
}

function getControllerIndentDirectoryPath() {
	global $config;

	$indentDirectory = '';

	// Prefer string-based indent when provided.
	if (isset($config['controller_indent']) && is_string($config['controller_indent'])) {
		$indentDirectory = trim((string)$config['controller_indent']);
	}

	// Legacy/boolean mode uses controller_indent_directory.
	if ($indentDirectory === ''
		&& isset($config['controller_indent'])
		&& $config['controller_indent']
		&& isset($config['controller_indent_directory'])
		&& is_string($config['controller_indent_directory'])) {
		$indentDirectory = trim((string)$config['controller_indent_directory']);
	}

	return trim(str_replace('\\', '/', $indentDirectory), '/');
}

function catchCustomRoute(){
	global $config, $controller, $action;
	$return = false;
	if(isset($config['routes'])){
		$indentDirectory = getControllerIndentDirectoryPath();
		$requestedRoutePath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
		$requestedRoute = normalizeRoutePath(rawurldecode((string)$requestedRoutePath));

		foreach($config['routes'] as $routeArray) {
			$customRoute = normalizeRoutePath((string)$routeArray[0]);
			if ($indentDirectory !== '') {
				$customRoute = normalizeRoutePath('/' . $indentDirectory . $customRoute);
			}

	  	if($requestedRoute === $customRoute){
				$controller = $routeArray[1];
				$action = $routeArray[2];
				$return = true;
			}
		}
	}
	return $return;
}

//The placeholder key that shipped in older config files. Jobs never run with it.
define('POOCH_PLACEHOLDER_JOB_KEY', '123456789123456789123456789');

//Checks the job key sent in the X-Job-Key header (preferred, stays out of
//access logs) or the "key" query string parameter against $config['job_key'].
//Required in every environment.
function jobKeyIsValid(){
	global $config, $query_string;

	$expected = isset($config['job_key']) ? $config['job_key'] : '';
	if(!is_string($expected) || $expected === '' || $expected === POOCH_PLACEHOLDER_JOB_KEY){
		return false;
	}

	if(isset($_SERVER['HTTP_X_JOB_KEY'])){
		$given = $_SERVER['HTTP_X_JOB_KEY'];
	}elseif(isset($_GET['key'])){
		$given = $_GET['key'];
	}elseif(isset($query_string['key'])){
		$given = $query_string['key'];
	}else{
		return false;
	}

	return is_string($given) && hash_equals($expected, $given);
}

function requireValidJobKey(){
	global $config;

	if(!jobKeyIsValid()){
		http_response_code(403);
		$expected = isset($config['job_key']) ? $config['job_key'] : '';
		if(!is_string($expected) || $expected === '' || $expected === POOCH_PLACEHOLDER_JOB_KEY){
			error_log('Pooch: jobs are disabled until $config[\'job_key\'] is set to a secret value.');
		}
		die('Error: Job Key is incorrect');
	}
}

//Controller, action and job names from the URL may only use letters, numbers and underscores
function isSafeRouteName($name){
	return is_string($name) && preg_match('/^[A-Za-z0-9_]+$/', $name) === 1;
}

//An action is routable only if it is a public, non-static method declared in the
//app's own controller (not inherited from Controller or ApplicationController),
//whose name starts with a letter and matches the URL exactly.
function isRoutableAction($controller_class_name, $action){
	if(!is_string($action) || preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $action) !== 1){
		return false;
	}
	if(!method_exists($controller_class_name, $action)){
		return false;
	}

	$method = new ReflectionMethod($controller_class_name, $action);
	if(!$method->isPublic() || $method->isStatic() || $method->isAbstract()){
		return false;
	}
	if($method->getName() !== $action){
		return false;
	}

	$declaring_class = strtolower($method->getDeclaringClass()->getName());
	return !in_array($declaring_class, array('controller', 'applicationcontroller'), true);
}

function renderNotFound(){
	global $config;

	http_response_code(404);
	include(ROOT.$config['404_page']);
	die('');
}

//Never show error details to visitors outside development
function hideErrorsOutsideDev(){
	global $config;

	if(!isset($config['env']) || $config['env'] !== 'dev'){
		ini_set('display_errors', '0');
		ini_set('display_startup_errors', '0');
		ini_set('log_errors', '1');
	}
}

//Headers that make browsers refuse to show the app inside another site's frame
//(clickjacking), stop them guessing content types, and limit what the Referer
//header reveals to other sites, and remove the X-Powered-By header that names the
//PHP version. Turn off with $config['security_headers'] = false.
//An app can still replace any of them by calling header() with the same name.
function sendSecurityHeaders(){
	global $config;

	if(isset($config['security_headers']) && $config['security_headers'] === false){
		return;
	}
	if(headers_sent()){
		return;
	}

	//Don't tell visitors which PHP version is running
	header_remove('X-Powered-By');

	header('X-Frame-Options: SAMEORIGIN');
	header("Content-Security-Policy: frame-ancestors 'self'");
	header('X-Content-Type-Options: nosniff');
	header('Referrer-Policy: strict-origin-when-cross-origin');
}

function routeRequest(){
	global $config, $application, $controller, $action, $id, $query_string;
	hideErrorsOutsideDev();
	sendSecurityHeaders();

	$uri = normalizeRoutePath(rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));

	$urlArray = array_values(array_filter(explode('/', $uri), 'strlen'));

	$a = count($urlArray);

	$controller = '';
	$action     = 'index';
	$id         = '';

	//setup root based on config
	$config['root'] = $config['root_controller'];
	if($config['root_action'] != 'index'){
		$config['root'] = $config['root'].DIRECTORY_SEPARATOR.$config['root_controller'];
	}

	$indent = 0;
	$indentDirectory = getControllerIndentDirectoryPath();
	if ($indentDirectory !== '') {
		$indent = count(array_values(array_filter(explode('/', $indentDirectory), 'strlen')));
	} elseif (isset($config['controller_indent']) && $config['controller_indent'] == true) {
		$indent = 1;
	}

	//Check if this is an exception from the routes.php file
	if(catchCustomRoute()){
		//Don't do anything here... Controller and Action set in catchCustomRoute()

	//Else if this does have a controller passed in the url
	}elseif(count($urlArray) > $indent){
		$controller = $urlArray[$indent];
        
		//change dashes "-" to underscores "_"  since we use underscores for the file names and dashes in the
		$controller = str_replace("-", "_", $controller);

		if(count($urlArray) > ($indent + 1)){
			$action = $urlArray[$indent + 1];
		}

		if(count($urlArray) > ($indent + 2)){
			$id = $urlArray[$indent + 2];
		}
	}else{
		//Call the root controller and action
		$controller = $config['root_controller'];
		$action     = $config['root_action'];
	}

	require(ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.'application_controller.php');

	//special purpose routing (jobs)
	if($controller == 'jobs'){
		//Check the key before loading any job code
		requireValidJobKey();

		$job_file = ROOT.DIRECTORY_SEPARATOR.'jobs'.DIRECTORY_SEPARATOR.$action.'.php';
		if(!isSafeRouteName($action) || !file_exists($job_file)){
			renderNotFound();
		}
		require($job_file);
		$controller_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $action))).'Job';
		if(!class_exists($controller_class_name, false) || !method_exists($controller_class_name, 'index')){
			renderNotFound();
		}

		$application = new $controller_class_name($controller, 'index', '');
		$application->index();
	//else fall back to regular route
	}else{
		$controller_file = ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.$controller.'_controller.php';
		//application_controller.php is the base class, not a routable controller
		if(!isSafeRouteName($controller) || strtolower($controller) === 'application' || !file_exists($controller_file)){
			renderNotFound();
		}
		include_once($controller_file);
		$controller_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $controller))).'Controller';

		if(class_exists($controller_class_name, false)
			&& is_subclass_of($controller_class_name, 'Controller')
			&& isRoutableAction($controller_class_name, $action)){
			$application = new $controller_class_name($controller, $action, $id);

			//After the constructor, so a session the app starts there is used. Otherwise
			//Pooch starts one before the action runs, which also lets flash messages work.
			if(csrfProtectionEnabled()){
				startPoochSession();
			}

			if(in_array($action, (array)$application->post_only_actions, true) && !requestNeedsCsrfCheck()){
				header('Allow: POST, PUT, PATCH, DELETE');
				$application->halt(405, 'Error: This action only accepts POST requests');
			}

			if(csrfProtectionEnabled()
				&& requestNeedsCsrfCheck()
				&& !in_array($action, (array)$application->csrf_exempt_actions, true)
				&& !csrfTokenIsValid()){
				$application->halt(403, 'Error: Invalid or missing CSRF token');
			}

			$application->$action();
		}else{
			renderNotFound();
		}
	}
}
?>
