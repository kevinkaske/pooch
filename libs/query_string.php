<?php
//Parse the query string from REQUEST_URI into the global $query_string array.
//
//If the same key appears more than once, the last value wins.
//Example: given the query string "id=2&id=3", $query_string['id'] is "3".
//A key without "=" (such as "?debug") gets an empty string as its value.
function getQueryString(){
	global $query_string;
	$query_string = array();

	if(!isset($_SERVER['REQUEST_URI'])){
		return;
	}

	$parts = explode('?', (string)$_SERVER['REQUEST_URI'], 2);
	if(count($parts) < 2 || $parts[1] === ''){
		return;
	}

	//Ignore a fragment if one was sent
	$query = explode('#', $parts[1], 2)[0];

	foreach(explode('&', $query) as $pair){
		if($pair === ''){
			continue;
		}

		//Split on the first "=" only, so values like "abc==" stay intact
		$key_value = explode('=', $pair, 2);
		$key = urldecode($key_value[0]);
		if($key === ''){
			continue;
		}

		$query_string[$key] = isset($key_value[1]) ? urldecode($key_value[1]) : '';
	}
}

getQueryString();
?>
