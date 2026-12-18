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

//A Content-Disposition header value for a file named $name: an ASCII name every
//browser understands, plus the full UTF-8 name (RFC 6266) for browsers that read it
function poochContentDisposition($name, $inline = false){
	$name = str_replace(array('/', '\\'), '_', (string)$name);
	$name = preg_match('//u', $name) === 1
		? preg_replace('/[\x00-\x1F\x7F]/u', '', $name)
		//Not valid UTF-8: keep the plain ASCII characters
		: preg_replace('/[^\x20-\x7E]/', '_', $name);
	$name = trim((string)$name);
	if($name === '' || $name === '.' || $name === '..'){
		$name = 'download';
	}
	$ascii = preg_replace('/[^A-Za-z0-9._ ()+,=@-]/u', '_', $name);
	$value = ($inline ? 'inline' : 'attachment').'; filename="'.$ascii.'"';
	if($ascii !== $name){
		$value .= "; filename*=UTF-8''".rawurlencode($name);
	}
	return $value;
}

//Set once the response is finished another way (such as the 500 page), so the
//controller doesn't render its view afterwards
function poochRenderingStopped($stop = null){
	static $stopped = false;
	if($stop !== null){
		$stopped = (bool)$stop;
	}
	return $stopped;
}

//Apps often keep their own values on the controller ($this->current_user = ...).
//This lets them do that in PHP 8.2 and later without deprecation warnings (an
//error in future PHP versions). Controllers that extend this class inherit it.
//
//$this->json(), $this->transaction(), $this->sendFile() and $this->request() are provided through
//__call() rather than declared as methods, so an app whose controllers already have a
//method with one of those names keeps working: its own method is used.
/**
 * @method never json(mixed $data, int $status = 200)
 * @method mixed transaction(callable $work)
 * @method never sendFile(string $path, ?string $download_name = null, string $content_type = 'application/octet-stream', bool $inline = false)
 * @method PoochRequest request()
 */
#[\AllowDynamicProperties]
Class Controller {
	public $config;
	public $db;
	public $layout;
	public $controller;
	public $action;
	public $id;
	//Values a custom route captured, by name: see Custom Routes in the README
	public $route_params = array();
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
	private $rendered = false;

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
		global $route_params;
		$this->route_params = is_array($route_params) ? $route_params : array();

		//validate job key
		if($controller == 'jobs'){
			$this->validateJobKey();
		}

		//Make every MySQL error throw an exception instead of being reported and skipped.
		//(PHP 8.1 and later already do this unless something turned it off.)
		if(!empty($this->config['db_strict_errors'])){
			mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		}

		//Create DB connection. It defaults to utf8mb4: MySQL's "utf8" can't hold emoji
		//and other 4-byte characters, so saving them would throw an exception.
		//PoochDb is MysqliDb that recovers from a failed query, and sets the time zone in
		//$config['db_timezone'] when it connects (see libs/db.php). It connects on the
		//first query, as MysqliDb does.
		$time_zone = isset($this->config['db_timezone']) && is_string($this->config['db_timezone']) ? $this->config['db_timezone'] : '';
		$db = new PoochDb(
			$this->config['db_host'],
			$this->config['db_username'],
			$this->config['db_password'],
			$this->config['db_database'],
			isset($this->config['db_port']) ? $this->config['db_port'] : null,
			isset($this->config['db_charset']) ? $this->config['db_charset'] : 'utf8mb4',
			isset($this->config['db_socket']) ? $this->config['db_socket'] : null
		);
		$db->pooch_time_zone = $time_zone;
		$this->db = $db;

		$this->values = array();

		$this->layout = 'application';
	}

	//The view is normally rendered by routeRequest() through poochRender(). This
	//catches every other way a request ends, such as jobs.
	public function __destruct(){
		$this->render();
	}

	//Called by routeRequest() right after the action. Not an action itself: methods
	//declared in Controller can't be reached from a URL.
	public function poochRender(){
		$this->render();
	}

	public function validateJobKey(){
		requireValidJobKey();
	}

	private function render(){
		global $view_data, $view_layout, $controller, $action;

		//Stopped early (see halt()) or redirected, so there is nothing to render.
		//Flash messages are kept for the page the redirect goes to.
		if($this->halted || $this->redirecting || $this->rendered || poochRenderingStopped()){
			return;
		}
		//Set first, so a view that throws isn't rendered a second time by the destructor
		$this->rendered = true;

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
		//303 after a form post (or PUT, PATCH, DELETE), so the browser follows it with a
		//GET instead of sending the form again. GET and HEAD keep 302. A 3xx the app set
		//itself (such as 307 to keep the method) is left alone.
		$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
		$status = http_response_code();
		if($method !== 'GET' && $method !== 'HEAD' && !headers_sent() && ($status === false || $status < 300 || $status >= 400)){
			http_response_code(303);
		}
		//Percent-encode control characters and spaces. A newline would otherwise make
		//PHP refuse the Location header and send a blank page instead of redirecting.
		$url = preg_replace_callback('/[\x00-\x20\x7F]/', function($match){
			return rawurlencode($match[0]);
		}, (string)$url);
		//The app's own address, with its folder (controller_indent) if it has one
		$address = getAddress();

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

	//$this->json($data, $status), $this->transaction($work), $this->sendFile(...) and
	//$this->request(). See the note above the class.
	public function __call($name, $arguments){
		$method = strtolower($name);
		if($method === 'json'){
			$this->poochJson(...$arguments);
		}
		if($method === 'sendfile'){
			$this->poochSendFile(...$arguments);
		}
		if($method === 'request'){
			return PoochRequest::current();
		}
		if($method === 'transaction'){
			return $this->poochTransaction(...$arguments);
		}
		throw new Error('Call to undefined method '.static::class.'::'.$name.'()');
	}

	//Send $data as JSON with this status code and stop, without rendering the view.
	//no-store keeps browsers and proxies from caching it, since API answers are
	//often specific to the signed-in visitor.
	private function poochJson($data, $status = 200){
		$body = json_encode($data, JSON_UNESCAPED_SLASHES);
		if($body === false){
			error_log('Pooch: json() could not encode the response: '.json_last_error_msg());
			$status = 500;
			$body = '{"error":"Could not encode the response"}';
		}
		if(!headers_sent()){
			header('Content-Type: application/json');
			header('Cache-Control: no-store');
		}
		$this->halt($status, $body);
	}

	//Send a file on the server as the response and stop, without rendering the view.
	//$path must come from your own code (a stored file name), never straight from the
	//request. The visitor's browser saves it as $download_name (the file's own name if
	//null); with $inline true it shows it instead, when it can. A missing file is a 404.
	//
	//The file is streamed, not read into memory, so large files are fine. With
	//$config['send_file_header'] set, the web server sends it instead: 'X-Sendfile'
	//(Apache mod_xsendfile, lighttpd) or 'X-Accel-Redirect' (nginx, with
	//$config['send_file_accel_paths'] mapping folders to internal locations).
	private function poochSendFile($path, $download_name = null, $content_type = 'application/octet-stream', $inline = false){
		$this->halted = true;
		//The response is the file: nothing may be rendered after it
		poochRenderingStopped(true);

		$file = is_string($path) && $path !== '' ? realpath($path) : false;
		if($file === false || !is_file($file) || !is_readable($file)){
			error_log('Pooch: sendFile() could not read '.(is_string($path) ? $path : gettype($path)));
			$this->notFound();
		}
		if(headers_sent($sent_file, $sent_line)){
			error_log('Pooch: sendFile() could not send '.$file.': output already started at '.$sent_file.':'.$sent_line);
			exit();
		}

		//Drop anything echoed or buffered before, and let other requests from this
		//visitor run while the file downloads
		while(ob_get_level() > 0){
			ob_end_clean();
		}
		if(session_status() === PHP_SESSION_ACTIVE){
			session_write_close();
		}
		ini_set('zlib.output_compression', 'Off');

		$name = $download_name === null ? basename($file) : (string)$download_name;
		$type = is_string($content_type) && preg_match('#^[A-Za-z0-9!\#$&^_.+-]+/[A-Za-z0-9!\#$&^_.+-]+(\s*;\s*[A-Za-z0-9_.-]+=[A-Za-z0-9_.-]+)*$#', trim($content_type)) === 1
			? trim($content_type) : 'application/octet-stream';
		$size = filesize($file);

		http_response_code(200);
		header('Content-Type: '.$type);
		header('Content-Disposition: '.poochContentDisposition($name, (bool)$inline));
		header('X-Content-Type-Options: nosniff');
		//Files sent this way are usually private, and their links often hold a token
		header('Cache-Control: private, no-store');
		header('Referrer-Policy: no-referrer');
		if($inline){
			//A file shown in the browser (such as HTML or SVG someone uploaded) can't run
			//scripts as this app. Sent as a second policy, so the app's own still applies.
			header('Content-Security-Policy: sandbox', false);
		}

		$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
		$offload = isset($this->config['send_file_header']) ? (string)$this->config['send_file_header'] : '';
		if(strcasecmp($offload, 'X-Sendfile') === 0){
			header('X-Sendfile: '.$file);
			exit();
		}
		if(strcasecmp($offload, 'X-Accel-Redirect') === 0){
			$paths = isset($this->config['send_file_accel_paths']) && is_array($this->config['send_file_accel_paths']) ? $this->config['send_file_accel_paths'] : array();
			foreach($paths as $folder => $location){
				$folder = rtrim((string)realpath((string)$folder), '/');
				if($folder !== '' && strpos($file, $folder.'/') === 0){
					$rest = implode('/', array_map('rawurlencode', explode('/', substr($file, strlen($folder) + 1))));
					header('X-Accel-Redirect: '.rtrim((string)$location, '/').'/'.$rest);
					exit();
				}
			}
			error_log('Pooch: sendFile() is sending '.$file.' itself: it is in no folder in $config[\'send_file_accel_paths\']');
		}

		if($size !== false){
			header('Content-Length: '.$size);
		}
		if($method === 'HEAD'){
			exit();
		}
		$handle = fopen($file, 'rb');
		if($handle !== false){
			while(!feof($handle) && connection_status() === CONNECTION_NORMAL){
				$chunk = fread($handle, 1048576);
				if($chunk === false){
					break;
				}
				echo $chunk;
				flush();
			}
			fclose($handle);
		}
		exit();
	}

	//Run $work inside a database transaction: committed if it returns, rolled back
	//(and the exception rethrown) if it throws. Returns what $work returns.
	private function poochTransaction(callable $work){
		$this->db->startTransaction();
		try {
			$result = $work($this->db);
			$this->db->commit();
			return $result;
		} catch (Throwable $e) {
			$this->db->rollback();
			throw $e;
		}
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
