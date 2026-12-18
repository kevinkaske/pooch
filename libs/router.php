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

			//The format with the highest weight (";q=0.5"; 1 when there is none). On a tie the
			//type listed first wins. A type with q=0 is refused, and when nothing listed is
			//JSON, XML or HTML (or */*), the page is HTML.
			$formats = array('application/json' => 'json', 'application/xml' => 'xml', 'text/xml' => 'xml',
				'text/html' => 'html', 'application/xhtml+xml' => 'html', 'text/*' => 'html', '*/*' => 'html');
			$best = 'html';
			$best_weight = 0.0;
			foreach(explode(',', (string)$http_accept) as $range){
				$params = explode(';', $range);
				$type = strtolower(trim(array_shift($params)));
				if(!isset($formats[$type])){
					continue;
				}
				$weight = 1.0;
				foreach($params as $param){
					$pair = explode('=', $param, 2);
					if(strtolower(trim($pair[0])) === 'q' && isset($pair[1]) && is_numeric(trim($pair[1]))){
						$weight = max(0.0, min(1.0, (float)trim($pair[1])));
					}
				}
				if($weight > $best_weight){
					$best = $formats[$type];
					$best_weight = $weight;
				}
			}
			return $best;
		} catch (Exception $e) {
		    return 'html';
		}
	}else{
		return 'html';
	}
}

//The path of this request, decoded, without the query string: '/dogs/show/5'. Read from
//REQUEST_URI directly, not with parse_url(), which takes a path starting with "//" (as in
//"//login") for a host name and would route the request somewhere else.
function poochRequestPath() {
	$uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/';
	$path = explode('#', explode('?', $uri, 2)[0], 2)[0];
	return normalizeRoutePath(rawurldecode($path));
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

//Matches the request against $config['routes'], where each route is
//array(path, controller, action). A ":id" part of the path matches one part of the
//URL and becomes $id, the same value an action gets from /controller/action/id.
//URLs are split on "/" after decoding, so $id can never contain a "/". The first
//matching route wins.
function catchCustomRoute(){
	global $config, $controller, $action, $id, $route_params;
	if(!isset($config['routes']) || !is_array($config['routes'])){
		return false;
	}

	$indentDirectory = getControllerIndentDirectoryPath();
	$requestedParts = explode('/', poochRequestPath());

	foreach($config['routes'] as $routeArray) {
		$customRoute = normalizeRoutePath((string)$routeArray[0]);
		if ($indentDirectory !== '') {
			$customRoute = normalizeRoutePath('/' . $indentDirectory . $customRoute);
		}

		$params = poochMatchRoute(explode('/', $customRoute), $requestedParts);
		if($params === null){
			continue;
		}

		$controller = $routeArray[1];
		$action = $routeArray[2];
		if(isset($params['id'])){
			$id = $params['id'];
		}
		$route_params = $params;
		return true;
	}
	return false;
}

//Matches a custom route's segments against the request's. Returns the values it captured
//(an empty array for a route without any), or null if the route doesn't match.
//  :name   one segment, as $params['name'] (and :id also becomes $this->id)
//  *name   at the end only: the rest of the path, one or more segments, joined with "/".
//          A bare * is saved as 'path'. It never matches "." or ".." segments or control
//          characters, since the path is already URL-decoded and may be used for a file.
function poochMatchRoute(array $routeParts, array $requestedParts){
	$params = array();
	$last = count($routeParts) - 1;
	$rest = null;
	if(preg_match('/^\*([a-z_][a-z0-9_]*)?$/D', $routeParts[$last], $m)){
		$rest = isset($m[1]) && $m[1] !== '' ? $m[1] : 'path';
		array_pop($routeParts);
		if(count($requestedParts) <= count($routeParts)){
			return null;
		}
	}elseif(count($routeParts) !== count($requestedParts)){
		return null;
	}

	foreach($routeParts as $i => $part){
		if(preg_match('/^:([a-z_][a-z0-9_]*)$/D', $part, $m) && $requestedParts[$i] !== ''){
			$params[$m[1]] = $requestedParts[$i];
		}elseif($part !== $requestedParts[$i]){
			return null;
		}
	}

	if($rest !== null){
		$segments = array_slice($requestedParts, count($routeParts));
		foreach($segments as $segment){
			if($segment === '' || $segment === '.' || $segment === '..' || preg_match('/[\x00-\x1F\x7F]/', $segment)){
				return null;
			}
		}
		$params[$rest] = implode('/', $segments);
	}
	return $params;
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

//True only inside vendor/bin/pooch-job, which defines POOCH_CLI_JOB before running
//a job. A web request can't define a constant or change PHP_SAPI, so jobs requested
//over HTTP always need the key.
function poochJobRunFromCommandLine(){
	return PHP_SAPI === 'cli' && defined('POOCH_CLI_JOB') && POOCH_CLI_JOB === true;
}

function requireValidJobKey(){
	global $config;

	//Whoever can run commands on the server doesn't need the key
	if(poochJobRunFromCommandLine()){
		return;
	}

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

//True when $folder holds a file named exactly $file, in the same case. macOS and Windows
//ignore case when opening files, so without this /Dogs would load dogs_controller.php there
//but not on a Linux server, and slip past settings that match paths, such as sessionless_paths.
function poochFileExistsExactly($folder, $file){
	static $listings = array();
	if(!isset($listings[$folder])){
		$names = is_dir($folder) ? scandir($folder) : false;
		$listings[$folder] = $names === false ? array() : array_flip($names);
	}
	return isset($listings[$folder][$file]);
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
//header reveals to other sites.
//
//$config['security_headers'] can be:
//  - unset or true: send these defaults
//  - false: send none of them
//  - an array of header name => value, merged over the defaults. A null value
//    leaves that header out.
function poochSecurityHeaders(){
	global $config;

	$headers = array(
		'X-Frame-Options' => 'SAMEORIGIN',
		'Content-Security-Policy' => "frame-ancestors 'self'",
		'X-Content-Type-Options' => 'nosniff',
		'Referrer-Policy' => 'strict-origin-when-cross-origin',
	);

	$setting = isset($config['security_headers']) ? $config['security_headers'] : true;
	if($setting === false){
		return array();
	}
	if(!is_array($setting)){
		return $headers;
	}

	foreach($setting as $name => $value){
		if(!is_string($name) || preg_match('/^[A-Za-z0-9-]+$/', $name) !== 1){
			error_log('Pooch: ignored $config[\'security_headers\'] entry with an invalid header name.');
			continue;
		}
		//Header names aren't case-sensitive, so "x-frame-options" replaces the default too
		foreach(array_keys($headers) as $existing){
			if(strcasecmp($existing, $name) === 0){
				unset($headers[$existing]);
			}
		}
		if($value === null){
			continue;
		}
		//A line break in a value could add headers of its own
		if(!is_string($value) || preg_match('/[\r\n\x00]/', $value) === 1){
			error_log('Pooch: ignored $config[\'security_headers\'][\''.$name.'\']: the value must be a single line of text.');
			continue;
		}
		$headers[$name] = $value;
	}

	return $headers;
}

//Also removes the X-Powered-By header that names the PHP version. Turned off with
//$config['security_headers'] = false. Sent before the controller runs, so an app can
//still replace any of them by calling header() with the same name.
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

	foreach(poochSecurityHeaders() as $name => $value){
		header($name.': '.$value);
	}
}

//Outside development, an exception nothing caught is logged and the visitor gets
//the page set in $config['500_page'] (Pooch's own if that's unset), or a short
//error for JSON and XML requests. Development shows the error and stack trace, with a 500 status.
function poochInstallErrorPage(){
	global $config;

	if(isset($config['env']) && $config['env'] === 'dev'){
		set_exception_handler('poochShowUncaughtExceptionInDev');
		return;
	}
	set_exception_handler('poochHandleUncaughtException');
}

//In development, show the error and its stack trace as PHP would, but with a 500 status, so
//API clients and tests see that the request failed
function poochShowUncaughtExceptionInDev($exception){
	error_log('Pooch: uncaught '.(string)$exception);
	poochRenderingStopped(true);
	if(!headers_sent()){
		http_response_code(500);
	}
	if(ini_get('html_errors')){
		echo '<br>'."\n".'<b>Fatal error</b>: Uncaught <pre>'.htmlspecialchars((string)$exception, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</pre>';
	}else{
		echo "\nFatal error: Uncaught ".(string)$exception."\n";
	}
}

function poochHandleUncaughtException($exception){
	global $config, $response_type;

	error_log('Pooch: uncaught '.(string)$exception);

	//Don't render the action's view after the error page
	poochRenderingStopped(true);

	//Throw away whatever the page had printed so far
	while(ob_get_level() > 0){
		ob_end_clean();
	}

	$type = $response_type;
	if(!in_array($type, array('html', 'json', 'xml'), true)){
		try {
			$type = getResponseType();
		} catch (Throwable $e) {
			$type = 'html';
		}
	}

	if(!headers_sent()){
		http_response_code(500);
		if($type == 'json'){
			header('Content-Type: application/json');
		}elseif($type == 'xml'){
			header('Content-Type: text/xml');
		}else{
			header('Content-Type: text/html; charset=UTF-8');
		}
	}

	if($type == 'json'){
		echo json_encode(array('error' => 'Server error'));
	}elseif($type == 'xml'){
		echo '<?xml version="1.0" encoding="UTF-8"?><error>Server error</error>';
	}else{
		$page = isset($config['500_page']) && is_string($config['500_page']) ? ROOT.$config['500_page'] : '';
		if($page === ROOT || !is_file($page)){
			$page = dirname(__DIR__).'/pages/500.php';
		}
		include($page);
	}
}

//Loads jobs/{name}.php and runs its {Name}Job class's index(). Used for /jobs/{name}
//requests and by vendor/bin/pooch-job, so both run jobs the same way.
function poochRunJob($name){
	global $application;

	require_once(ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.'application_controller.php');

	$job_file = ROOT.DIRECTORY_SEPARATOR.'jobs'.DIRECTORY_SEPARATOR.$name.'.php';
	if(!isSafeRouteName($name) || !poochFileExistsExactly(ROOT.DIRECTORY_SEPARATOR.'jobs', $name.'.php')){
		poochJobNotFound($name);
	}
	require_once($job_file);
	$job_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $name))).'Job';
	if(!class_exists($job_class_name, false) || !method_exists($job_class_name, 'index')){
		poochJobNotFound($name);
	}

	$application = new $job_class_name('jobs', 'index', '');
	//A job has no page to show, so don't print the layout, from cron or over HTTP
	$application->layout = 'none';
	$application->index();
}

function poochJobNotFound($name){
	if(poochJobRunFromCommandLine()){
		throw new RuntimeException('No job named "'.$name.'": jobs/'.$name.'.php must define a class with an index() function.');
	}
	renderNotFound();
}

//What to do when a form arrives without a valid CSRF token, set by $config['csrf_failure']:
//  - '403' (the default): answer 403 Forbidden
//  - 'redirect': flash $config['csrf_failure_message'] as an error and send the visitor
//    back to the page they came from, so a form left open until the session expired
//    doesn't end on an error page. JSON, XML and JavaScript requests still get a 403.
function poochCsrfFailure($application){
	global $config;

	$mode = isset($config['csrf_failure']) ? (string)$config['csrf_failure'] : '403';
	$from_javascript = isset($_SERVER['HTTP_X_CSRF_TOKEN']) || isset($_SERVER['HTTP_X_REQUESTED_WITH']);

	if($mode === 'redirect' && $application->response_type === 'html' && !$from_javascript){
		$message = isset($config['csrf_failure_message']) && is_string($config['csrf_failure_message']) && $config['csrf_failure_message'] !== ''
			? $config['csrf_failure_message']
			: 'Your session expired. Please try again.';
		flash('error', $message);
		http_response_code(303);
		$application->redirect(poochSafeRefererPath());
	}

	$application->halt(403, 'Error: Invalid or missing CSRF token');
}

//The path of the page the visitor came from, if it's a plain path on this site, or "/".
//Only the path is used: the Referer's host is never trusted.
function poochSafeRefererPath(){
	$referer = isset($_SERVER['HTTP_REFERER']) && is_string($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
	$path = $referer !== '' ? parse_url($referer, PHP_URL_PATH) : null;
	if(!poochIsSafeLocalPath($path)){
		return '/';
	}
	//redirect() adds the app's folder, so take it off here. A page outside the app goes home.
	$path = poochStripBasePath($path);
	return $path === null ? '/' : $path;
}

//$path without the app's folder ('/portal/library?x=1' gives '/library?x=1'), or null when
//$path is outside the folder. Unchanged when the app has no folder.
function poochStripBasePath($path){
	$path = (string)$path;
	$base = basePath();
	if($base === ''){
		return $path;
	}
	if($path === $base || str_starts_with($path, $base.'/') || str_starts_with($path, $base.'?')){
		$rest = substr($path, strlen($base));
		return ($rest === '' || $rest[0] === '?') ? '/'.$rest : $rest;
	}
	return null;
}

//A path that can only mean a page on this site: one leading "/", and no "//", "\" or
//control characters that browsers could read as another host
function poochIsSafeLocalPath($path){
	return is_string($path)
		&& $path !== ''
		&& $path[0] === '/'
		&& !str_starts_with($path, '//')
		&& !str_contains($path, '\\')
		&& preg_match('/[\x00-\x1F\x7F]/', $path) !== 1;
}

function routeRequest(){
	global $config, $application, $controller, $action, $id, $query_string, $route_params;
	$route_params = array();
	hideErrorsOutsideDev();
	poochInstallErrorPage();
	sendSecurityHeaders();

	$uri = poochRequestPath();

	//An app in a folder (controller_indent) only answers paths in that folder
	if(poochStripBasePath($uri) === null){
		renderNotFound();
	}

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

	require_once(ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.'application_controller.php');

	//special purpose routing (jobs)
	if($controller == 'jobs'){
		//Check the key before loading any job code
		requireValidJobKey();
		poochRunJob($action);
	//else fall back to regular route
	}else{
		$controller_file = ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.$controller.'_controller.php';
		//application_controller.php is the base class, not a routable controller
		if(!isSafeRouteName($controller) || strtolower($controller) === 'application'
			|| !poochFileExistsExactly(ROOT.DIRECTORY_SEPARATOR.'controllers', $controller.'_controller.php')){
			renderNotFound();
		}
		include_once($controller_file);
		$controller_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $controller))).'Controller';

		if(class_exists($controller_class_name, false)
			&& is_subclass_of($controller_class_name, 'Controller')
			&& isRoutableAction($controller_class_name, $action)){
			//With $config['sessions'] on, start the session before the controller is built,
			//so its constructor (and sign-in libraries) can use $_SESSION
			if(poochSessionsEnabled()){
				startPoochSession();
			}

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
				poochCsrfFailure($application);
			}

			$application->$action();

			//Render now, while public/index.php is still buffering the output, so an
			//error in the view can still be answered with a clean 500 page
			$application->poochRender();
		}else{
			renderNotFound();
		}
	}
}
?>
