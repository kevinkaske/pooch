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

//The full URL of a path in this app, folder included. Same as appUrl().
function getPath($path){
	return appUrl($path);
}

function getAddress(){
	global $config;

	$address = isset($config['address']) ? rtrim((string)$config['address'], '/') : '';

	//Same rule the router uses: controller_indent as a string, or controller_indent
	//set to true together with controller_indent_directory. When controller_indent
	//is false, controller_indent_directory is ignored.
	$controllerIndent = getControllerIndentDirectoryPath();

	if ($controllerIndent === '') {
		return $address;
	}

	return $address . '/' . $controllerIndent;
}

//The folder the app is served from ($config['controller_indent']), with a leading slash:
//'/portal', or '' at the site root. Put it in front of links in views, such as
//href="/library" written as basePath().'/library'.
if(!function_exists('basePath')){
	function basePath(){
		$indent = getControllerIndentDirectoryPath();
		return $indent === '' ? '' : '/'.$indent;
	}
}

//The full URL of a path in this app, folder included: with address https://www.example.com
//and controller_indent 'portal', appUrl('/library') is https://www.example.com/portal/library
if(!function_exists('appUrl')){
	function appUrl($path = '/'){
		return getAddress().'/'.ltrim((string)$path, '/\\');
	}
}

//The path of this request without the app's folder, query string included: '/portal/library?x=1'
//gives '/library?x=1'. Use it to remember a page to come back to, then redirect() to it.
//Always a path on this site: a request for "//evil.com" gives "/evil.com", so it's safe in a
//link too.
if(!function_exists('currentPath')){
	function currentPath(){
		$uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/';
		//Browsers read a leading "//" or "/\" as another host
		$uri = (string)preg_replace('#^[/\\\\]+#', '/', $uri);
		$path = poochStripBasePath($uri);
		return $path === null || !poochIsSafeLocalPath($path) ? '/' : $path;
	}
}

function getImage($imageName){
	global $config, $deploy_id;

	if($config['env'] == 'prod'){
		return getAddress().'/assets/img/'.$imageName.'?'.$deploy_id;
	}else{
		return getAddress().'/assets/img/'.$imageName;
	}
}

//Form errors. $errors maps a field's name to its message, such as
//array('email' => 'Enter an email address.'). Give each input the id "field-" plus that
//name, so the summary's links can jump to it.

//The error message for one field, or '' when it has none. Put it next to the input.
if(!function_exists('fieldError')){
	function fieldError(array $errors, $name){
		if(!isset($errors[$name])){
			return '';
		}
		return '<p class="field-error" id="'.h($name).'-error">'.h($errors[$name]).'</p>';
	}
}

//aria-invalid and aria-describedby for an input with an error, so screen readers
//announce the message with the field. Echo it inside the input's tag.
if(!function_exists('fieldErrorAttrs')){
	function fieldErrorAttrs(array $errors, $name){
		return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="'.h($name).'-error"' : '';
	}
}

//A summary for the top of a form with errors, each message linking to its field,
//or '' when there are none
if(!function_exists('errorSummary')){
	function errorSummary(array $errors){
		if(count($errors) === 0){
			return '';
		}
		$html = '<div class="error-summary" role="alert" tabindex="-1"><p><strong>Please fix '.(count($errors) === 1 ? 'this problem' : 'these '.count($errors).' problems').':</strong></p><ul>';
		foreach($errors as $name => $message){
			$html .= '<li><a href="#field-'.h($name).'">'.h($message).'</a></li>';
		}
		return $html.'</ul></div>';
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
