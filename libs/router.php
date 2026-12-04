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

function routeRequest(){
	global $config, $application, $controller, $action, $id, $query_string;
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
		require(ROOT.DIRECTORY_SEPARATOR.'jobs'.DIRECTORY_SEPARATOR.$action.'.php');
		$controller_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $action))).'Job';

		$application = new $controller_class_name($controller, 'index', '');
		$application->index();
	//else fall back to regular route
	}else{
		if (file_exists(ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.$controller.'_controller.php')) {
			include(ROOT.DIRECTORY_SEPARATOR.'controllers'.DIRECTORY_SEPARATOR.$controller.'_controller.php');
		}else{
			http_response_code(404);
			include(ROOT.$config['404_page']);
			die('');
		}
		$controller_class_name = str_replace(" ", "", ucwords(str_replace("_", " ", $controller))).'Controller';

		$avalible_functions = get_class_methods($controller_class_name);

		if(in_array($action, $avalible_functions)){
			$application = new $controller_class_name($controller, $action, $id);
			$application->$action();
		}else{
			http_response_code(404);
			include(ROOT.$config['404_page']);
			die('');
		}
	}
}
?>
