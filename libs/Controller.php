<?php
//Global version of data to use in "view"
$view_data = null;
$view_layout = null;
$controller = null;
$response_type = null;
$action = null;
$id = null;

//True when $url has the same scheme, host and port as $config['address']
function isSameOriginAsApp($url){
	global $config;

	$target = parse_url((string)$url);
	$app = parse_url((string)$config['address']);
	if(!is_array($target) || !is_array($app) || !isset($target['host'], $app['host'], $target['scheme'], $app['scheme'])){
		return false;
	}

	$default_ports = array('http' => 80, 'https' => 443);
	$target_scheme = strtolower($target['scheme']);
	$app_scheme = strtolower($app['scheme']);
	$target_port = isset($target['port']) ? $target['port'] : (isset($default_ports[$target_scheme]) ? $default_ports[$target_scheme] : null);
	$app_port = isset($app['port']) ? $app['port'] : (isset($default_ports[$app_scheme]) ? $default_ports[$app_scheme] : null);

	return $target_scheme === $app_scheme
		&& strtolower($target['host']) === strtolower($app['host'])
		&& $target_port === $app_port
		&& !isset($target['user'])
		&& !isset($target['pass']);
}

//Apps often keep their own values on the controller ($this->current_user = ...).
//This lets them do that in PHP 8.2 and later without deprecation warnings (an
//error in future PHP versions). Controllers that extend this class inherit it.
#[\AllowDynamicProperties]
Class Controller {
	public $config;
	public $db;
	public $layout;
	public $controller;
	public $action;
	public $id;
	public $query_string;
	public $application_data;
	public $response_type;
	public $values;
	//Actions in this controller that skip the CSRF check (for example a webhook
	//called by another service). Override in your controller: public $csrf_exempt_actions = array('webhook');
	public $csrf_exempt_actions = array();
	//Actions that change data and must not run from a plain link or GET request.
	//They only accept POST (or PUT, PATCH or DELETE), so the CSRF check always applies.
	//Override in your controller: public $post_only_actions = array('create', 'delete');
	public $post_only_actions = array();
	private $redirecting = false;
	private $halted = false;

	public function __construct($controller='', $action='', $id=''){
		global $config, $application_data, $query_string, $response_type;

		$application_data = array();

		//Get query string in case they need to be read in controller
		$this->query_string = $query_string;

		//Set the type of response
		$this->response_type = getResponseType();
		$response_type = $this->response_type;

		//Set content type header for non-HTML responses
		if($this->response_type == 'json'){
			header('Content-Type: application/json');
		}elseif($this->response_type == 'xml'){
			header('Content-Type: text/xml');
		}

		//Get config options in case they need to be read in controller
		$this->config = $config;

		//Set what controller and action this is
		$this->controller = $controller;
		$this->action = $action;
		$this->id = $id;

		//validate job key
		if($controller == 'jobs'){
			$this->validateJobKey();
		}

		//Create DB connection. It defaults to utf8mb4: MySQL's "utf8" can't hold emoji
		//and other 4-byte characters, so saving them would throw an exception.
		$db = new MysqliDb(
			$this->config['db_host'],
			$this->config['db_username'],
			$this->config['db_password'],
			$this->config['db_database'],
			isset($this->config['db_port']) ? $this->config['db_port'] : null,
			isset($this->config['db_charset']) ? $this->config['db_charset'] : 'utf8mb4',
			isset($this->config['db_socket']) ? $this->config['db_socket'] : null
		);
		$this->db = $db;

		$this->values = array();

		$this->layout = 'application';
	}

	public function __destruct(){
		$this->render();
	}

	public function validateJobKey(){
		requireValidJobKey();
	}

	private function render(){
		global $view_data, $view_layout, $controller, $action;

		//Stopped early (see halt()) or redirected, so there is nothing to render.
		//Flash messages are kept for the page the redirect goes to.
		if($this->halted || $this->redirecting){
			return;
		}

		$view_data = $this->values;
		$view_layout = $this->layout;
		$controller = $this->controller;
		$action = $this->action;

		renderLayout();
		//The flash messages have been shown, so clear them
		unsetFlash();
	}

	//Send a status code and message and stop, without rendering the view
	public function halt($status_code, $message = ''){
		$this->halted = true;
		http_response_code($status_code);
		echo $message;
		exit();
	}

	//Respond with a 404 and stop, without rendering the view. HTML requests get the
	//page set in $config['404_page']; JSON and XML requests get a short error in
	//that format. Use it when the record a URL asks for doesn't exist.
	public function notFound(){
		$this->halted = true;

		if($this->response_type == 'json'){
			http_response_code(404);
			echo json_encode(array('error' => 'Not found'));
			exit();
		}
		if($this->response_type == 'xml'){
			http_response_code(404);
			echo '<?xml version="1.0" encoding="UTF-8"?><error>Not found</error>';
			exit();
		}

		renderNotFound();
	}

	//Redirect to a path in this app ("/dogs") or a full URL on this app's own address.
	//Other sites are refused unless $allow_external is true, so a URL taken from user
	//input (like ?return_to=) can't send visitors somewhere else.
	public function redirect($url, $allow_external = false){
		global $config;

		$this->redirecting = true;
		//Percent-encode control characters and spaces. A newline would otherwise make
		//PHP refuse the Location header and send a blank page instead of redirecting.
		$url = preg_replace_callback('/[\x00-\x20\x7F]/', function($match){
			return rawurlencode($match[0]);
		}, (string)$url);
		$address = rtrim((string)$config['address'], '/');

		if(preg_match('#^[A-Za-z][A-Za-z0-9+.\-]*:#', $url) === 1){
			//A full URL with a scheme, such as https://...
			if(!$allow_external && !isSameOriginAsApp($url)){
				error_log('Pooch: refused to redirect to another site ('.$url.'). Pass true as the second argument to redirect() to allow it.');
				$url = $address.'/';
			}
		}else{
			//A path in this app. Force exactly one leading slash so "//evil.com" or
			//"@evil.com" can't turn into another host.
			$url = $address.'/'.ltrim($url, '/\\');
		}

		header('Location: '.$url);
		exit();
	}

	public function addToApplicationData($key, $value){
		global $application_data;

		$application_data[$key] = $value;

		$this->application_data = $application_data;
	}

	//Used to send message to built in PHP server. Used for development.
	public function sendMessageToConsole($object_to_debug){
		ob_start();
		var_dump($object_to_debug);
		error_log(ob_get_clean(), 4);
	}
}
?>
