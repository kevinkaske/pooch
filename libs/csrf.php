<?php
//Cross-site request forgery (CSRF) protection.
//
//When $config['csrf_protection'] is true, every POST, PUT, PATCH and DELETE
//request to a controller must carry the session's token, either in a
//"csrf_token" form field (see csrfField()) or an X-CSRF-Token header (see
//csrfMetaTag()). Requests without a valid token get a 403.

//True when $config['sessions'] is on: Pooch then starts a session for every request
//to a controller, before the controller is built
function poochSessionsEnabled(){
	global $config;
	return isset($config['sessions']) && $config['sessions'] === true;
}

//Requests that must never get a session cookie: paths in $config['sessionless_paths']
//(such as webhooks called by other services) and, when $config['sessions'] is on, jobs
function poochRequestIsSessionless(){
	global $config, $controller;

	if(poochSessionsEnabled() && ($controller === 'jobs' || poochJobRunFromCommandLine())){
		return true;
	}

	$paths = isset($config['sessionless_paths']) ? $config['sessionless_paths'] : array();
	if(!is_array($paths) || $paths === array() || !isset($_SERVER['REQUEST_URI'])){
		return false;
	}

	$request_path = normalizeRoutePath(rawurldecode((string)parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH)));
	$indent = getControllerIndentDirectoryPath();
	foreach($paths as $prefix){
		if(!is_string($prefix) || trim($prefix, '/') === ''){
			continue;
		}
		$prefix = normalizeRoutePath(($indent !== '' ? '/'.$indent : '').'/'.ltrim($prefix, '/'));
		//"/webhooks" covers /webhooks and /webhooks/stripe, but not /webhooks-admin
		if($request_path === $prefix || str_starts_with($request_path, $prefix.'/')){
			return true;
		}
	}
	return false;
}

//The session cookie's name from $config['session_name'], or null to keep PHP's
//default. On HTTPS it gets the __Host- prefix, which makes browsers accept the cookie
//only if it's Secure, for the whole site (Path=/) and for this host alone (no Domain),
//so a neighboring subdomain can't plant one.
function poochSessionName($secure){
	global $config;

	if(!isset($config['session_name']) || $config['session_name'] === '' || $config['session_name'] === null){
		return null;
	}
	$name = $config['session_name'];
	if(!is_string($name) || preg_match('/^[A-Za-z0-9_-]+$/', $name) !== 1 || ctype_digit($name)){
		error_log('Pooch: ignored $config[\'session_name\']: use letters, numbers, "_" and "-", and not only numbers.');
		return null;
	}
	return $secure ? '__Host-'.$name : $name;
}

//Starts a session with safe cookie settings if the app hasn't started one already
function startPoochSession(){
	if(session_status() === PHP_SESSION_ACTIVE){
		return true;
	}
	if(poochRequestIsSessionless()){
		return false;
	}
	if(session_status() === PHP_SESSION_DISABLED || headers_sent()){
		error_log('Pooch: could not start a session.');
		return false;
	}

	global $config;

	//Secure when this request came over HTTPS, or when the app's address is https://
	//(covers servers behind a proxy or load balancer that handles HTTPS)
	$secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
		|| (isset($config['address']) && stripos((string)$config['address'], 'https://') === 0);

	$name = poochSessionName($secure);
	if($name !== null){
		session_name($name);
	}
	session_set_cookie_params(array(
		'lifetime' => 0,
		'path'     => '/',
		'secure'   => $secure,
		'httponly' => true,
		'samesite' => 'Lax',
	));
	//Refuse session IDs the server didn't create, so an attacker can't plant a
	//session ID in a visitor's browser and take over the session later
	ini_set('session.use_strict_mode', '1');
	//Only accept the session ID from the cookie, never from the URL, where it would
	//leak into logs, bookmarks and Referer headers
	ini_set('session.use_only_cookies', '1');
	return session_start();
}

if(!function_exists('regenerateSession')){
	//Gives the visitor a new session ID and deletes the old one, keeping the session's
	//data. Call it after any change of privilege, such as signing in or out, so a
	//session ID someone learned before can't be used afterwards.
	function regenerateSession(){
		if(session_status() !== PHP_SESSION_ACTIVE || headers_sent()){
			return false;
		}
		return session_regenerate_id(true);
	}
}

//The current session's token, created on first use
function csrfToken(){
	if(!startPoochSession()){
		return '';
	}
	if(empty($_SESSION['pooch_csrf_token']) || !is_string($_SESSION['pooch_csrf_token'])){
		$_SESSION['pooch_csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['pooch_csrf_token'];
}

//Hidden form field to put inside every form that posts to your app
function csrfField(){
	return '<input type="hidden" name="csrf_token" value="'.h(csrfToken()).'">';
}

//Meta tag for the layout's <head>, so JavaScript can send the token in an X-CSRF-Token header
function csrfMetaTag(){
	return '<meta name="csrf-token" content="'.h(csrfToken()).'">';
}

function csrfProtectionEnabled(){
	global $config;
	return !empty($config['csrf_protection']);
}

//GET, HEAD and OPTIONS requests should never change anything, so only the others are checked
function requestNeedsCsrfCheck(){
	$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
	return in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true);
}

function csrfTokenIsValid(){
	if(!startPoochSession()){
		return false;
	}

	$expected = isset($_SESSION['pooch_csrf_token']) ? $_SESSION['pooch_csrf_token'] : '';
	if(!is_string($expected) || $expected === ''){
		return false;
	}

	if(isset($_SERVER['HTTP_X_CSRF_TOKEN'])){
		$given = $_SERVER['HTTP_X_CSRF_TOKEN'];
	}elseif(isset($_POST['csrf_token'])){
		$given = $_POST['csrf_token'];
	}else{
		return false;
	}

	return is_string($given) && hash_equals($expected, $given);
}
?>
