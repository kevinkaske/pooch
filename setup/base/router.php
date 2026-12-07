<?php
//Router for PHP's built in server: php -S localhost:8000 router.php
//
//Only files inside public/ are served as-is. Everything else goes through the
//application, so config files, phinx.yml, vendor/ and the rest of the app
//folder can't be downloaded or run directly.
$public_dir = realpath(__DIR__ . '/public');
$request_path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
//realpath() throws on a null byte (%00), so treat such a path as "not a file"
$file = str_contains($request_path, "\0") ? false : realpath($public_dir . '/' . ltrim($request_path, '/'));

if ($file !== false
	&& is_file($file)
	&& str_starts_with($file, $public_dir . DIRECTORY_SEPARATOR)
	&& $file !== $public_dir . DIRECTORY_SEPARATOR . 'index.php'
	&& substr(basename($file), 0, 1) !== '.'
	&& strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {

	$types = array(
		'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json',
		'map' => 'application/json', 'html' => 'text/html', 'htm' => 'text/html', 'txt' => 'text/plain',
		'xml' => 'application/xml', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
		'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
		'otf' => 'font/otf', 'pdf' => 'application/pdf', 'mp4' => 'video/mp4', 'webm' => 'video/webm',
		'mp3' => 'audio/mpeg', 'wasm' => 'application/wasm',
	);
	$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
	$type = $types[$extension] ?? null;
	if ($type === null && function_exists('mime_content_type')) {
		$type = mime_content_type($file) ?: null;
	}

	header('Content-Type: ' . ($type ?? 'application/octet-stream'));
	header('Content-Length: ' . filesize($file));
	readfile($file);
	return true;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/public/index.php';
