<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Something went wrong</title>
<style>
	body { margin: 0; background: #f6efe7; color: #1b2340; font: 17px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
	main { max-width: 520px; margin: 0 auto; padding: 96px 24px; text-align: center; }
	.code { margin: 0; color: #b5652a; font-size: 20px; font-weight: 700; }
	h1 { margin: 4px 0 12px; font-size: 36px; line-height: 1.15; }
	p { margin: 0 0 12px; color: #6f6469; }
	a { color: #1b2340; font-weight: 600; }
	@media (prefers-color-scheme: dark) {
		body { background: #15192b; color: #f3ece4; }
		p { color: #b3a9ad; }
		a { color: #f3ece4; }
	}
</style>
</head>
<body>
<main>
	<p class="code">Error 500</p>
	<h1>Something went wrong</h1>
	<p>Sorry, we couldn't finish that request. The problem has been logged.</p>
	<p>Please try again in a moment, or <a href="<?php echo htmlspecialchars((function_exists('getAddress') ? getAddress() : '').'/', ENT_QUOTES, 'UTF-8'); ?>">go to the home page</a>.</p>
</main>
</body>
</html>
