<?php
//The page a new Pooch app shows at its home address. Its styles are here rather
//than in public/assets/css/style.css, so they go away when you delete this folder.
?>
<style>
	body { margin: 0; background: #f6efe7; }
	.pooch-welcome { --ink: #1b2340; --muted: #6f6469; --accent: #b5652a; --card: #fff; --line: #e8ddd2;
		max-width: 760px; margin: 0 auto; padding: 64px 24px 48px; color: var(--ink);
		font: 17px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
	.pooch-welcome .hero { text-align: center; margin-bottom: 48px; }
	.pooch-welcome .paw { width: 64px; height: 64px; color: var(--muted); }
	.pooch-welcome .greeting { margin: 16px 0 0; color: var(--accent); font-size: 20px; font-weight: 700; }
	.pooch-welcome h1 { margin: 4px 0 8px; font-size: 48px; line-height: 1.1; letter-spacing: -0.02em; }
	.pooch-welcome .lead { margin: 0; color: var(--muted); font-size: 20px; }
	.pooch-welcome h2 { margin: 0 0 16px; font-size: 14px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
	.pooch-welcome ol { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
	.pooch-welcome ol li { min-width: 0; background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 18px 20px; }
	.pooch-welcome ol li strong { display: block; margin-bottom: 4px; }
	.pooch-welcome ol li span { color: var(--muted); }
	.pooch-welcome code { font: 0.88em ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
		background: #f3ebe2; border-radius: 4px; padding: 1px 5px; color: var(--ink); overflow-wrap: anywhere; }
	.pooch-welcome .links { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin: 40px 0 0; padding: 0; list-style: none; }
	.pooch-welcome .links a { display: inline-block; padding: 10px 18px; border-radius: 8px; border: 1px solid var(--ink);
		color: var(--ink); text-decoration: none; font-weight: 600; }
	.pooch-welcome .links a.primary { background: var(--ink); color: #fff; }
	.pooch-welcome .links a:hover { border-color: var(--accent); }
	.pooch-welcome .links a.primary:hover { background: var(--accent); }
	.pooch-welcome .footnote { margin: 40px 0 0; text-align: center; font-size: 14px; color: var(--muted); }
	@media (prefers-color-scheme: dark) {
		body { background: #15192b; }
		.pooch-welcome { --ink: #f3ece4; --muted: #b3a9ad; --accent: #e3995e; --card: #1f2438; --line: #2f3550; }
		.pooch-welcome code { background: #2a3048; }
		.pooch-welcome .links a.primary { color: #15192b; }
	}
	@media (max-width: 520px) {
		.pooch-welcome { padding-top: 40px; }
		.pooch-welcome h1 { font-size: 36px; }
	}
</style>

<main class="pooch-welcome">
	<div class="hero">
		<svg class="paw" viewBox="0 0 64 64" aria-hidden="true" fill="currentColor">
			<ellipse cx="12" cy="28" rx="5.5" ry="7.5" transform="rotate(-25 12 28)"/>
			<ellipse cx="25" cy="15" rx="6" ry="8" transform="rotate(-8 25 15)"/>
			<ellipse cx="39" cy="15" rx="6" ry="8" transform="rotate(8 39 15)"/>
			<ellipse cx="52" cy="28" rx="5.5" ry="7.5" transform="rotate(25 52 28)"/>
			<path d="M32 30c-9 0-17 10-17 18 0 6 5 9 10 9 3 0 5-2 7-2s4 2 7 2c5 0 10-3 10-9 0-8-8-18-17-18z"/>
		</svg>
		<p class="greeting"><?php echo h($view_data['greeting']); ?></p>
		<h1>Welcome to Pooch</h1>
		<p class="lead">Your app is up and running.</p>
	</div>

	<h2>Next steps</h2>
	<ol>
		<li>
			<strong>Make this page your own</strong>
			<span>It comes from <code>controllers/welcome_controller.php</code> and <code>views/welcome/index.php</code>.
			The layout around it is <code>views/layouts/application.php</code>.</span>
		</li>
		<li>
			<strong>Add a page</strong>
			<span>Create <code>controllers/dogs_controller.php</code> with a public <code>index()</code> function and a view at
			<code>views/dogs/index.php</code>, then visit <code>/dogs</code>.</span>
		</li>
		<li>
			<strong>Connect a database</strong>
			<span>Put your database settings in <code>config/config.php</code> and <code>phinx.yml</code>, then create tables
			with <code>vendor/bin/phinx</code> migrations.</span>
		</li>
	</ol>

	<ul class="links">
		<li><a class="primary" href="https://github.com/kevinkaske/pooch/blob/master/TUTORIAL.md">Build your first app</a></li>
		<li><a href="https://github.com/kevinkaske/pooch#readme">Documentation</a></li>
		<li><a href="https://kevinkaske.github.io/pooch/">Pooch website</a></li>
	</ul>

	<p class="footnote">To use another page as your home page, change <code>$config['root_controller']</code> in
	<code>config/config.php</code>.</p>
</main>
