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

//The value part of a NAME=value line, after the "=" and any spaces, or null when
//it can't be read (see loadEnvFile())
function poochParseEnvValue($raw){
	if($raw === ''){
		return '';
	}

	$quote = $raw[0];
	if($quote !== '"' && $quote !== "'"){
		//Unquoted: everything up to a "#" is the value, so an empty value followed by a
		//comment stays empty
		$comment = strpos($raw, '#');
		return rtrim($comment === false ? $raw : substr($raw, 0, $comment));
	}

	//Find the closing quote. In double quotes, a backslash escapes the next character.
	$end = false;
	for($i = 1, $length = strlen($raw); $i < $length; $i++){
		if($quote === '"' && $raw[$i] === '\\'){
			$i++;
		}elseif($raw[$i] === $quote){
			$end = $i;
			break;
		}
	}
	if($end === false){
		return null;
	}
	$rest = trim(substr($raw, $end + 1));
	if($rest !== '' && $rest[0] !== '#'){
		return null;
	}

	$value = substr($raw, 1, $end - 1);
	if($quote === '"'){
		$value = preg_replace_callback('/\\\\(.)/s', function($match){
			$escapes = array('n' => "\n", 't' => "\t", 'r' => "\r", '"' => '"', '\\' => '\\', '$' => '$');
			return isset($escapes[$match[1]]) ? $escapes[$match[1]] : '\\'.$match[1];
		}, $value);
	}
	return $value;
}

if(!function_exists('loadEnvFile')){
	//Loads NAME=value lines from a .env file into $_ENV and $_SERVER. Variables already
	//set in the real environment win, so a server's own settings are never replaced.
	//Returns how many variables it set (0 when the file doesn't exist).
	//
	//Reads lines the way phpdotenv does: "# comments", blank lines, an optional
	//"export " before the name, "double quoted" values (with \n, \t, \", \\ and \$),
	//'single quoted' values (taken as they are), and unquoted values, which end at the
	//first "#". So "KEY=   # note" sets KEY to an empty string, never to the note:
	//quote a value that contains "#". A line whose quotes don't close, or that has
	//something other than a comment after the closing quote, is skipped and logged.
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
			$value = poochParseEnvValue(ltrim(substr($line, $equals + 1)));
			if($value === null){
				error_log('Pooch: skipped line '.($number + 1).' of '.$path.': a quoted value must end with its closing quote, followed only by a comment.');
				continue;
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
