<?php
//The request being answered, for actions that other services call (webhooks, APIs,
//integrations), where you need the raw body, a header or HTTP Basic credentials:
//
//  $request = PoochRequest::current();     //or $this->request() in a controller
//  $signature = $request->header('X-Signature');
//  $body = $request->body();               //null when larger than the limit
//
//Values from the query string and form are strings or null: a parameter sent as an
//array (?id[]=1) is null, so it can't reach code that expects a string.
//
//Declared only if the app doesn't have a class with this name.

if(!class_exists('PoochRequest', false)){
	class PoochRequest{
		//The largest body body() reads, in bytes, unless you pass another limit
		const MAX_BODY = 1048576;

		private static $current = null;

		//$headers: lower-case names => value
		public function __construct(
			private string $method = 'GET',
			private array $query = array(),
			private array $form = array(),
			private array $headers = array(),
			private ?string $raw_body = null,
			private array $server = array()
		){
			$this->method = strtoupper($method);
			$this->headers = array_change_key_case($headers, CASE_LOWER);
		}

		//This request, from PHP's $_SERVER, $_GET and $_POST. The body is read when you
		//first ask for it.
		public static function current(): self{
			return self::$current ??= self::fromServer($_SERVER, $_GET, $_POST);
		}

		//A request built from $_SERVER-style values, as current() does. Handy in tests.
		public static function fromServer(array $server, array $query = array(), array $form = array(), ?string $body = null): self{
			$headers = array();
			foreach($server as $name => $value){
				if(is_string($name) && strpos($name, 'HTTP_') === 0){
					$headers[strtolower(str_replace('_', '-', substr($name, 5)))] = (string)$value;
				}
			}
			//PHP keeps these two outside HTTP_
			foreach(array('CONTENT_TYPE' => 'content-type', 'CONTENT_LENGTH' => 'content-length') as $name => $header){
				if(isset($server[$name]) && $server[$name] !== ''){
					$headers[$header] = (string)$server[$name];
				}
			}
			//Apache passes Authorization this way after a rewrite (see public/.htaccess)
			if(!isset($headers['authorization'])){
				foreach(array('REDIRECT_HTTP_AUTHORIZATION', 'REDIRECT_REDIRECT_HTTP_AUTHORIZATION') as $name){
					if(isset($server[$name]) && $server[$name] !== ''){
						$headers['authorization'] = (string)$server[$name];
						break;
					}
				}
			}
			return new self((string)($server['REQUEST_METHOD'] ?? 'GET'), $query, $form, $headers, $body, $server);
		}

		//'GET', 'POST'...
		public function method(): string{
			return $this->method;
		}

		//A query string value, or null (also when it was sent as an array)
		public function query(string $name): ?string{
			$value = $this->query[$name] ?? null;
			return is_string($value) ? $value : null;
		}

		//A form field from a POST, or null (also when it was sent as an array)
		public function post(string $name): ?string{
			$value = $this->form[$name] ?? null;
			return is_string($value) ? $value : null;
		}

		//A request header, or null. Names aren't case sensitive.
		public function header(string $name): ?string{
			return $this->headers[strtolower($name)] ?? null;
		}

		//Every request header: lower-case names => value
		public function headers(): array{
			return $this->headers;
		}

		//The raw body, as other services sign it, or null when it's larger than
		//$max_bytes. Read once, up to the limit, and kept.
		public function body(int $max_bytes = self::MAX_BODY): ?string{
			$length = $this->header('content-length');
			if($length !== null && ctype_digit($length) && (int)$length > $max_bytes){
				return null;
			}
			if($this->raw_body === null){
				$this->raw_body = (string)file_get_contents('php://input', false, null, 0, $max_bytes + 1);
			}
			return strlen($this->raw_body) > $max_bytes ? null : $this->raw_body;
		}

		//The body decoded from JSON (objects as arrays), or null when it isn't JSON or is
		//too large
		public function json(int $max_bytes = self::MAX_BODY): mixed{
			$body = $this->body($max_bytes);
			if($body === null || $body === ''){
				return null;
			}
			$data = json_decode($body, true);
			return json_last_error() === JSON_ERROR_NONE ? $data : null;
		}

		//array($username, $password) from HTTP Basic authentication, or null when the
		//request didn't use it
		public function basicAuth(): ?array{
			if(isset($this->server['PHP_AUTH_USER']) && is_string($this->server['PHP_AUTH_USER'])){
				return array($this->server['PHP_AUTH_USER'], is_string($this->server['PHP_AUTH_PW'] ?? null) ? $this->server['PHP_AUTH_PW'] : '');
			}
			//PHP's built-in server and many FastCGI setups don't fill in PHP_AUTH_USER
			$authorization = trim((string)$this->header('authorization'));
			if(preg_match('/^Basic\s+([A-Za-z0-9+\/]+={0,2})$/i', $authorization, $m) === 1){
				$decoded = base64_decode($m[1], true);
				if(is_string($decoded) && strpos($decoded, ':') !== false){
					return explode(':', $decoded, 2);
				}
			}
			return null;
		}

		//The token from an "Authorization: Bearer ..." header, or null
		public function bearerToken(): ?string{
			$authorization = trim((string)$this->header('authorization'));
			return preg_match('/^Bearer\s+(\S+)$/i', $authorization, $m) === 1 ? $m[1] : null;
		}
	}
}
