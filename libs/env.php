<?php
//Read settings such as passwords and API keys from environment variables, so they
//stay out of config/config.php and source control. In development they can come
//from a .env file in the app folder (see loadEnvFile()).
//
//Each function is skipped if the app or another library already defines one with
//the same name, and that one is used instead.

//Values loadEnvFile() read from the .env file, by name
function poochEnvFileValues($name = null, $value = null){
	static $values = array();
	if($name !== null){
		$values[$name] = $value;
	}
	return $values;
}

if(!function_exists('env')){
	//The environment variable $name, or $default when it's missing or empty.
	//Names starting with HTTP_ are only read from the .env file. Web servers pass
	//request headers to PHP under HTTP_ names (in $_SERVER, and with CGI in the
	//environment itself), so a visitor could set those: a Proxy header becomes HTTP_PROXY.
	function env($name, $default = null){
		$name = (string)$name;
		if(str_starts_with(strtoupper($name), 'HTTP_')){
			$from_file = poochEnvFileValues();
			return isset($from_file[$name]) && $from_file[$name] !== '' ? $from_file[$name] : $default;
		}

		if(isset($_ENV[$name]) && is_string($_ENV[$name]) && $_ENV[$name] !== ''){
			return $_ENV[$name];
		}
		$value = getenv($name);
		if($value === false || $value === ''){
			return $default;
		}
		return $value;
	}
}

if(!function_exists('envRequired')){
	//The environment variable $name. Throws when it's missing or empty, so a server
	//without a required secret fails at once instead of running with a wrong value.
	function envRequired($name){
		$value = env($name);
		if($value === null){
			throw new RuntimeException('Missing required environment variable '.$name.'.');
		}
		return $value;
	}
}

if(!function_exists('loadEnvFile')){
	//Loads NAME=value lines from a .env file into $_ENV and $_SERVER. Variables already
	//set in the real environment win, so a server's own settings are never replaced.
	//Returns how many variables it set (0 when the file doesn't exist).
	//
	//Supported: "# comments", blank lines, an optional "export " before the name,
	//"double quoted" values (with \n, \" and \\), 'single quoted' values (taken as
	//they are), and unquoted values, which end at " #".
	function loadEnvFile($path){
		if(!is_file($path) || !is_readable($path)){
			return 0;
		}

		$count = 0;
		foreach(file($path, FILE_IGNORE_NEW_LINES) as $number => $line){
			$line = trim($line);
			if($line === '' || $line[0] === '#'){
				continue;
			}
			if(str_starts_with($line, 'export ')){
				$line = ltrim(substr($line, 7));
			}

			$equals = strpos($line, '=');
			$name = $equals === false ? '' : trim(substr($line, 0, $equals));
			if(preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1){
				error_log('Pooch: skipped line '.($number + 1).' of '.$path.': expected NAME=value.');
				continue;
			}
			$value = trim(substr($line, $equals + 1));

			$quote = $value !== '' ? $value[0] : '';
			if(($quote === '"' || $quote === "'") && strlen($value) >= 2 && substr($value, -1) === $quote){
				$value = substr($value, 1, -1);
				if($quote === '"'){
					$value = strtr($value, array('\\n' => "\n", '\\"' => '"', '\\\\' => '\\'));
				}
			}else{
				$comment = strpos($value, ' #');
				if($comment !== false){
					$value = rtrim(substr($value, 0, $comment));
				}
			}

			if(getenv($name, true) !== false || (isset($_ENV[$name]) && $_ENV[$name] !== '')){
				continue;
			}
			$_ENV[$name] = $value;
			$_SERVER[$name] = $value;
			poochEnvFileValues($name, $value);
			$count++;
		}
		return $count;
	}
}
?>
