<?php
print getPurpleColoredString("");
print getPurpleColoredString("8888888b.                            888     \n");
print getPurpleColoredString("888   Y88b                           888     \n");
print getPurpleColoredString("888    888                           888     \n");
print getPurpleColoredString("888   d88P .d88b.   .d88b.   .d8888b 88888b. \n");
print getPurpleColoredString("8888888P\" d88\"\"88b d88\"\"88b d88P\"    888 \"88b\n");
print getPurpleColoredString("888       888  888 888  888 888      888  888\n");
print getPurpleColoredString("888       Y88..88P Y88..88P Y88b.    888  888\n");
print getPurpleColoredString("888        \"Y88P\"   \"Y88P\"   \"Y8888P 888  888\n");
print "\n";
print getCyanColoredString("Setting up empty project...");

$app_dir = realpath(__DIR__ . '/../../../../');
$skipped = array();
recurse_copy(realpath(__DIR__ . '/base/'), $app_dir, $skipped);
setRandomJobKey($app_dir . '/config/config.php');
print getCyanColoredString(" Finished!\n\n");
if(count($skipped) > 0){
	//composer.json is always there already (the installer downloads it first), so don't mention it
	$skipped = array_values(array_diff($skipped, array('composer.json')));
}
if(count($skipped) > 0){
	print "These files already existed, so they were left unchanged:\n";
	foreach($skipped as $skipped_file){
		print "  ".$skipped_file."\n";
	}
	print "\n";
}
print getLightCyanColoredString("Welcome to the Dog Pound!!!\n");

function getCyanColoredString($string) {
	return getColoredString($string, '0;36');
}

function getLightCyanColoredString($string) {
	return getColoredString($string, '1;36');
}

function getGreenColoredString($string) {
	return getColoredString($string, '0;33');
}

function getPurpleColoredString($string) {
	return getColoredString($string, '0;35');
}

function getColoredString($string, $color_code) {
	$colored_string = "";
	$colored_string .= "\033[".$color_code."m";

	// Add string and end coloring
	$colored_string .=  $string . "\033[0m";

	return $colored_string;
}

//Replace the placeholder job key with a random one so every app gets its own secret
function setRandomJobKey($config_file) {
	$contents = file_get_contents($config_file);
	$contents = str_replace("'123456789123456789123456789'", "'".bin2hex(random_bytes(32))."'", $contents);
	file_put_contents($config_file, $contents);
}

//Copy the skeleton app. Files that already exist are never overwritten, so running
//this again in an existing app can't replace your code or settings.
function recurse_copy($src, $dst, &$skipped, $relative = '') {
	$dir = opendir($src);
	if(!is_dir($dst)){
		mkdir($dst);
	}
	while(false !== ( $file = readdir($dir)) ) {
		if ($file == '.' || $file == '..' || $file == '.DS_Store') {
			continue;
		}
		if ( is_dir($src . '/' . $file) ) {
			recurse_copy($src . '/' . $file, $dst . '/' . $file, $skipped, $relative . $file . '/');
		}elseif(file_exists($dst . '/' . $file)){
			$skipped[] = $relative . $file;
		}else{
			copy($src . '/' . $file, $dst . '/' . $file);
		}
	}
	closedir($dir);
}
?>
