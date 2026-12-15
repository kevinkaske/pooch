<?php
//Requests to other services (payment providers, webhooks, APIs), with curl.
//
//  $response = PoochHttp::post('https://api.example.com/orders', array(
//      'json' => array('total' => 1200),
//      'headers' => array('Authorization' => 'Bearer '.env('EXAMPLE_KEY')),
//  ));
//  if($response->ok()){ $order = $response->json(); }
//
//A response with any status code (404, 500...) is returned, not thrown. A request that
//gets no response (no connection, a timeout, a response larger than max_bytes, or an
//address the options refuse) throws PoochHttpException.
//
//Each class is only declared if the app doesn't have one with that name.

if(!class_exists('PoochHttpException', false)){
	class PoochHttpException extends RuntimeException{
	}
}

if(!class_exists('PoochHttpResponse', false)){
	class PoochHttpResponse{
		//$headers: lower-case names => value (the last one, if a header came more than once)
		public function __construct(
			public readonly int $status,
			public readonly string $body = '',
			public readonly array $headers = array(),
			public readonly string $url = ''
		){
		}

		//A 2xx status
		public function ok(): bool{
			return $this->status >= 200 && $this->status < 300;
		}

		//The body decoded from JSON (objects as arrays), or null when it isn't JSON
		public function json(): mixed{
			if($this->body === ''){
				return null;
			}
			$data = json_decode($this->body, true);
			return json_last_error() === JSON_ERROR_NONE ? $data : null;
		}

		public function header(string $name): ?string{
			return $this->headers[strtolower($name)] ?? null;
		}
	}
}

if(!class_exists('PoochHttp', false)){
	class PoochHttp{
		//Every option, with its default
		const DEFAULTS = array(
			//Request headers: name => value
			'headers' => array(),
			//Added to the URL's query string
			'query' => array(),
			//Send this as JSON (and ask for JSON back)
			'json' => null,
			//Send these as a form (application/x-www-form-urlencoded)
			'form' => null,
			//Send this string as it is. Set a Content-Type header for it.
			'body' => null,
			//Seconds to wait for a connection, and for the whole request
			'connect_timeout' => 5,
			'timeout' => 30,
			//Refuse http:// addresses
			'https_only' => false,
			//Refuse addresses on this server's own network (localhost, 10.x, 192.168.x,
			//cloud metadata...). Use it for any URL a user typed in, such as a webhook.
			'public_only' => false,
			//How many redirects to follow. Each new address is checked against these
			//options again.
			'redirects' => 0,
			//The largest response body accepted, in bytes
			'max_bytes' => 10485760,
			'user_agent' => 'Pooch',
		);

		private static $fake = null;

		public static function get(string $url, array $options = array()): PoochHttpResponse{
			return self::request('GET', $url, $options);
		}

		public static function post(string $url, array $options = array()): PoochHttpResponse{
			return self::request('POST', $url, $options);
		}

		public static function request(string $method, string $url, array $options = array()): PoochHttpResponse{
			$unknown = array_diff(array_keys($options), array_keys(self::DEFAULTS));
			if(count($unknown) > 0){
				throw new InvalidArgumentException('PoochHttp: unknown option '.implode(', ', $unknown).'.');
			}
			$options = array_merge(self::DEFAULTS, $options);
			$method = strtoupper($method);
			if(preg_match('/^[A-Z]+$/', $method) !== 1){
				throw new InvalidArgumentException('PoochHttp: not an HTTP method: '.$method);
			}

			list($headers, $body) = self::prepare($options);
			//A "#fragment" is never sent, so drop it, or the new parameters would land after it
			$url = explode('#', $url, 2)[0];
			if(count($options['query']) > 0){
				$url .= (strpos($url, '?') === false ? '?' : '&').http_build_query($options['query']);
			}

			$redirects = max(0, (int)$options['redirects']);
			while(true){
				$response = self::send($method, $url, $headers, $body, $options);
				$location = $response->header('location');
				if($redirects <= 0 || $location === null || !in_array($response->status, array(301, 302, 303, 307, 308), true)){
					return $response;
				}
				$redirects--;
				$next = self::resolve($url, $location);
				//A 303, or a 301/302 after a POST, is followed with a GET (as browsers do)
				if($response->status === 303 || ($method === 'POST' && $response->status <= 302)){
					$method = $method === 'HEAD' ? 'HEAD' : 'GET';
					$body = null;
					unset($headers['Content-Type']);
				}
				//Credentials are only sent to the origin (scheme, host and port) they were meant for
				if(self::origin($next) !== self::origin($url)){
					foreach(array_keys($headers) as $name){
						if(in_array(strtolower($name), array('authorization', 'cookie', 'proxy-authorization'), true)){
							unset($headers[$name]);
						}
					}
				}
				$url = $next;
			}
		}

		//For tests: answer requests with $handler instead of the network, or go back to the
		//network with null. $handler gets array('method', 'url', 'headers', 'body') and
		//returns a PoochHttpResponse or array($status, $body, $headers). It may throw
		//PoochHttpException to act like a failed connection.
		public static function fake(?callable $handler): void{
			self::$fake = $handler;
		}

		//True for an IP address on the public internet: false for this machine, private
		//networks, link-local (cloud metadata at 169.254.169.254), carrier-grade NAT,
		//documentation, multicast and reserved ranges, and IPv6 forms of any of those
		public static function isPublicAddress(string $ip): bool{
			$packed = @inet_pton($ip);
			if($packed === false){
				return false;
			}
			if(strlen($packed) === 16){
				//IPv4 inside IPv6 (mapped ::ffff:a.b.c.d, compatible ::a.b.c.d, NAT64 64:ff9b::a.b.c.d):
				//judge the IPv4 address
				foreach(array('::ffff:0:0/96', '::/96', '64:ff9b::/96', '64:ff9b:1::/48') as $range){
					if(self::inRange($packed, $range)){
						return $packed !== str_repeat("\0", 16) && self::isPublicAddress(inet_ntop(substr($packed, 12)));
					}
				}
				//6to4 carries an IPv4 address in bytes 2-5
				if(self::inRange($packed, '2002::/16')){
					return self::isPublicAddress(inet_ntop(substr($packed, 2, 4)));
				}
				$blocked = array('::1/128', '100::/64', '2001::/23', '2001:db8::/32', 'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8');
			}else{
				$blocked = array('0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
					'192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24',
					'203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4');
			}
			foreach($blocked as $range){
				if(self::inRange($packed, $range)){
					return false;
				}
			}
			return true;
		}

		//Headers and body from the options
		private static function prepare(array $options){
			$headers = array();
			foreach($options['headers'] as $name => $value){
				if(!is_string($name) || preg_match('/^[A-Za-z0-9!#$%&\'*+.^_`|~-]+$/', $name) !== 1){
					throw new InvalidArgumentException('PoochHttp: not a header name: '.json_encode($name));
				}
				if(!is_scalar($value) || preg_match('/[\r\n\0]/', (string)$value) === 1){
					throw new InvalidArgumentException('PoochHttp: the '.$name.' header has a line break or isn\'t text.');
				}
				$headers[$name] = (string)$value;
			}
			$has = function($name) use (&$headers){
				foreach(array_keys($headers) as $key){
					if(strcasecmp($key, $name) === 0){
						return true;
					}
				}
				return false;
			};

			$given = array_filter(array('json', 'form', 'body'), function($key) use ($options){ return $options[$key] !== null; });
			if(count($given) > 1){
				throw new InvalidArgumentException('PoochHttp: use one of json, form and body.');
			}
			$body = null;
			if($options['json'] !== null){
				$body = json_encode($options['json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
				if(!$has('Content-Type')){
					$headers['Content-Type'] = 'application/json';
				}
				if(!$has('Accept')){
					$headers['Accept'] = 'application/json';
				}
			}elseif($options['form'] !== null){
				$body = http_build_query((array)$options['form']);
				if(!$has('Content-Type')){
					$headers['Content-Type'] = 'application/x-www-form-urlencoded';
				}
			}elseif($options['body'] !== null){
				$body = (string)$options['body'];
			}
			return array($headers, $body);
		}

		private static function send($method, $url, array $headers, $body, array $options){
			list($host, $port, $scheme) = self::checkUrl($url, $options);

			if(self::$fake !== null){
				$answer = (self::$fake)(array('method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body));
				if(is_array($answer)){
					$answer = new PoochHttpResponse((int)$answer[0], (string)($answer[1] ?? ''), array_change_key_case((array)($answer[2] ?? array()), CASE_LOWER), $url);
				}
				if(!$answer instanceof PoochHttpResponse){
					throw new UnexpectedValueException('PoochHttp: the fake handler must return a PoochHttpResponse or array($status, $body, $headers).');
				}
				if(strlen($answer->body) > $options['max_bytes']){
					throw new PoochHttpException('The response from '.$host.' is larger than '.$options['max_bytes'].' bytes.');
				}
				return $answer;
			}

			if(!function_exists('curl_init')){
				throw new PoochHttpException('PoochHttp needs PHP\'s curl extension.');
			}
			$curl = curl_init($url);
			$lines = array('Expect:');
			foreach($headers as $name => $value){
				$lines[] = $name.': '.$value;
			}
			$received = '';
			$too_large = false;
			$response_headers = array();
			$protocols = $options['https_only'] ? 'https' : 'http,https';
			curl_setopt_array($curl, array(
				CURLOPT_CUSTOMREQUEST => $method,
				CURLOPT_NOBODY => $method === 'HEAD',
				CURLOPT_HTTPHEADER => $lines,
				CURLOPT_USERAGENT => (string)$options['user_agent'],
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_PROTOCOLS_STR => $protocols,
				CURLOPT_REDIR_PROTOCOLS_STR => $protocols,
				CURLOPT_CONNECTTIMEOUT_MS => (int)round($options['connect_timeout'] * 1000),
				CURLOPT_TIMEOUT_MS => (int)round($options['timeout'] * 1000),
				CURLOPT_ACCEPT_ENCODING => '',
				CURLOPT_HEADERFUNCTION => function($curl, $line) use (&$response_headers){
					if(preg_match('#^HTTP/\S+\s+\d#', $line) === 1){
						//A new response (after a 100 Continue, for example)
						$response_headers = array();
					}elseif(strpos($line, ':') !== false){
						list($name, $value) = explode(':', $line, 2);
						$response_headers[strtolower(trim($name))] = trim($value);
					}
					return strlen($line);
				},
				CURLOPT_WRITEFUNCTION => function($curl, $data) use (&$received, &$too_large, $options){
					if(strlen($received) + strlen($data) > $options['max_bytes']){
						$too_large = true;
						return -1;
					}
					$received .= $data;
					return strlen($data);
				},
			));
			if($body !== null){
				curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
			}
			if($options['public_only']){
				//Connect only to the addresses just checked, so the name can't be pointed
				//somewhere else between the check and the connection, and skip any proxy
				curl_setopt($curl, CURLOPT_RESOLVE, array($host.':'.$port.':'.implode(',', array_map(function($ip){
					return strpos($ip, ':') !== false ? '['.$ip.']' : $ip;
				}, self::publicAddresses($host)))));
				curl_setopt($curl, CURLOPT_PROXY, '');
			}

			$done = curl_exec($curl);
			if($too_large){
				throw new PoochHttpException('The response from '.$host.' is larger than '.$options['max_bytes'].' bytes.');
			}
			if($done === false){
				throw new PoochHttpException('Couldn\'t reach '.$host.': '.curl_error($curl));
			}
			return new PoochHttpResponse((int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $received, $response_headers, $url);
		}

		//array($host, $port, $scheme), or PoochHttpException when the options refuse the URL
		private static function checkUrl($url, array $options){
			$parts = parse_url($url);
			$scheme = strtolower((string)($parts['scheme'] ?? ''));
			$host = strtolower(trim((string)($parts['host'] ?? ''), '[]'));
			if(!is_array($parts) || $host === '' || !in_array($scheme, array('http', 'https'), true) || preg_match('/[\x00-\x20\x7F]/', $url) === 1){
				throw new PoochHttpException('Not a web address: '.$url);
			}
			if(isset($parts['user']) || isset($parts['pass'])){
				throw new PoochHttpException('Leave the user name and password out of the address; send them in a header.');
			}
			if($options['https_only'] && $scheme !== 'https'){
				throw new PoochHttpException('Only https:// addresses are allowed: '.$url);
			}
			if($options['public_only'] && filter_var($host, FILTER_VALIDATE_IP) !== false && !self::isPublicAddress($host)){
				throw new PoochHttpException('Not a public address: '.$host);
			}
			if($options['public_only'] && self::$fake === null){
				//Resolved here too, so a name for a private address is refused before connecting
				self::publicAddresses($host);
			}
			return array($host, (int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80)), $scheme);
		}

		//The host's addresses, when every one is public
		private static function publicAddresses($host){
			if(filter_var($host, FILTER_VALIDATE_IP) !== false){
				$ips = array($host);
			}else{
				$ips = array();
				foreach(@dns_get_record($host, DNS_A | DNS_AAAA) ?: array() as $record){
					$ips[] = $record['ip'] ?? $record['ipv6'] ?? null;
				}
				$ips = array_values(array_filter($ips));
				if(count($ips) === 0){
					$ips = @gethostbynamel($host) ?: array();
				}
			}
			if(count($ips) === 0){
				throw new PoochHttpException('Couldn\'t find the address of '.$host.'.');
			}
			foreach($ips as $ip){
				if(!self::isPublicAddress($ip)){
					throw new PoochHttpException('Not a public address: '.$host.' is '.$ip.'.');
				}
			}
			return $ips;
		}

		//$packed (from inet_pton) is in $range ("10.0.0.0/8", "fc00::/7")
		private static function inRange($packed, $range){
			list($network, $bits) = explode('/', $range);
			$network = inet_pton($network);
			if(strlen($network) !== strlen($packed)){
				return false;
			}
			$bits = (int)$bits;
			$bytes = intdiv($bits, 8);
			if(substr($packed, 0, $bytes) !== substr($network, 0, $bytes)){
				return false;
			}
			$rest = $bits % 8;
			if($rest === 0){
				return true;
			}
			$mask = (0xFF << (8 - $rest)) & 0xFF;
			return (ord($packed[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
		}

		//"https://example.com:443", for comparing where two URLs go
		private static function origin($url){
			$parts = parse_url($url);
			$scheme = strtolower((string)($parts['scheme'] ?? ''));
			return $scheme.'://'.strtolower((string)($parts['host'] ?? '')).':'.(int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
		}

		//$location (from a redirect) as a full URL, relative to $base
		private static function resolve($base, $location){
			if(preg_match('#^[A-Za-z][A-Za-z0-9+.-]*:#', $location) === 1){
				return $location;
			}
			$parts = parse_url($base);
			$origin = $parts['scheme'].'://'.(strpos($parts['host'], ':') !== false ? '['.trim($parts['host'], '[]').']' : $parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
			if(strpos($location, '//') === 0){
				return $parts['scheme'].':'.$location;
			}
			if(strpos($location, '/') === 0){
				return $origin.$location;
			}
			$path = $parts['path'] ?? '/';
			//"?page=2" keeps the path, and "" or "#top" the query as well
			$location = explode('#', $location, 2)[0];
			if($location === ''){
				return $origin.$path.(isset($parts['query']) ? '?'.$parts['query'] : '');
			}
			if($location[0] === '?'){
				return $origin.$path.$location;
			}
			return $origin.substr($path, 0, (int)strrpos($path, '/') + 1).$location;
		}
	}
}
