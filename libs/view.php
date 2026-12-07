<?php
//True when $path is a safe name for a file under views/: letters, numbers, "_", "-"
//and "." in each part, parts separated by "/", and no part starting with "."
//(so "..", hidden files and absolute paths are refused).
function isSafeViewPath($path){
	return is_string($path)
		&& preg_match('#^[A-Za-z0-9_\-][A-Za-z0-9_.\-]*(/[A-Za-z0-9_\-][A-Za-z0-9_.\-]*)*$#', $path) === 1;
}

function renderLayout(){
	global $controller, $action, $view_layout, $config, $application_data, $view_data, $query_string, $response_type;
	if($view_layout != null && $view_layout != 'none'){
		if(!isSafeViewPath($view_layout)){
			throw new InvalidArgumentException('Pooch: invalid layout name. Use a name like "application" or "admin/main".');
		}
		if($response_type == 'html'){
			if (file_exists(ROOT.'/views/layouts/'.$view_layout.'.php')) {
				include(ROOT.'/views/layouts/'.$view_layout.'.php');
			}
		}else{
			//json and xml don't use layouts
			renderView();
		}
	}else{
		//The renderView function is normally called from the layout file so we will just call it directly
		//since we are skipping the layout with this request.
		renderView();
	}
}

//render view
function renderView(){
	global $controller, $action, $config, $application_data, $view_data, $query_string, $response_type;
	if($response_type == 'html'){
		if (file_exists(ROOT.'/views/'.$controller.'/'.$action.'.php')) {
			include(ROOT.'/views/'.$controller.'/'.$action.'.php');
		}
	}else{
		if (file_exists(ROOT.'/views/'.$controller.'/'.$action.'.'.$response_type.'.php')) {
			include(ROOT.'/views/'.$controller.'/'.$action.'.'.$response_type.'.php');
		}
	}
}

function includePartial($partial_path){
	global $controller, $action, $config, $application_data, $view_data, $query_string;
	//Only files inside views/ can be included, so a path that reaches this from user
	//input can't load other files on the server.
	if(!isSafeViewPath($partial_path)){
		throw new InvalidArgumentException('Pooch: invalid partial path. Use a path under views/ like "dogs/_dog_card".');
	}
	include(ROOT.'/views/'.$partial_path.'.php');
}

function getPath($path){
	global $config;

	//If the path needs a slash
	$slash = '';
	if(substr($path, 0, 1) != '/' && $config['address'] != '/'){
		$slash = '/';
	}

	return $config['address'].$slash.$path;
}

function getAddress(){
	global $config;

	$address = isset($config['address']) ? rtrim((string)$config['address'], '/') : '';
	$controllerIndent = '';

	if (isset($config['controller_indent']) && is_string($config['controller_indent'])) {
		$controllerIndent = trim((string)$config['controller_indent']);
	}

	// Backward-compatible fallback for existing deployments that use controller_indent_directory.
	if ($controllerIndent === '' && isset($config['controller_indent_directory']) && is_string($config['controller_indent_directory'])) {
		$controllerIndent = trim((string)$config['controller_indent_directory']);
	}

	if ($controllerIndent === '') {
		return $address;
	}

	return $address . '/' . ltrim($controllerIndent, '/');
}

function getImage($imageName){
	global $config, $deploy_id;

	if($config['env'] == 'prod'){
		return $config['address'].'/assets/img/'.$imageName.'?'.$deploy_id;
	}else{
		return $config['address'].'/assets/img/'.$imageName;
	}
}

//Escape a value for safe output in HTML (text and attribute values).
//Use it whenever you echo anything that came from a user or the database, e.g. echo h($dog['name']);
if(!function_exists('h')){
	function h($value){
		return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}
}

function getValueIfExists($val){
	if(isset($val)){
		return $val;
	}else{
		return '';
	}
}
?>
