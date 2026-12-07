<?php
//Cross-site request forgery (CSRF) protection.
//
//When $config['csrf_protection'] is true, every POST, PUT, PATCH and DELETE
//request to a controller must carry the session's token, either in a
//"csrf_token" form field (see csrfField()) or an X-CSRF-Token header (see
//csrfMetaTag()). Requests without a valid token get a 403.

//Starts a session with safe cookie settings if the app hasn't started one already
function startPoochSession(){
	if(session_status() === PHP_SESSION_ACTIVE){
		return true;
	}
	if(session_status() === PHP_SESSION_DISABLED || headers_sent()){
		error_log('Pooch: could not start a session for CSRF protection.');
		return false;
	}

	global $config;

	//Secure when this request came over HTTPS, or when the app's address is https://
	//(covers servers behind a proxy or load balancer that handles HTTPS)
	$secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
		|| (isset($config['address']) && stripos((string)$config['address'], 'https://') === 0);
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
	return session_start();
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
