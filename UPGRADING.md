# Upgrading a Pooch App

When you update Pooch, Composer replaces the framework in `vendor/`, but it never changes your app's own files (your
config, layout, `.htaccess` and so on). This guide lists the changes to make yourself. For everything that changed in each
release, see the [Changelog](CHANGELOG.md).

- [Updating to a newer 1.x release](#updating-to-a-newer-1x-release)
- [Moving an app from before 1.0](#moving-an-app-from-before-10)

## Updating to a newer 1.x release
Pooch 1.x releases don't break existing apps. To update, run this in your app folder:
```shell
composer update kevinkaske/pooch
```

Then make the changes for each release you're moving past. Everything below is optional, but recommended.

| Release | What to change in your app |
| --- | --- |
| 1.1.0 | Copy the new `public/.htaccess` from `vendor/kevinkaske/pooch/setup/base/`. It lets Let's Encrypt reach `/.well-known/`. List each action that changes data in its controller's `$post_only_actions` (see [Forms and CSRF Protection](README.md#forms-and-csrf-protection)). |
| 1.2.0 | Copy `public/.htaccess` again: this one also stops Apache listing folders. Use `utf8mb4` for your tables, so they can store emoji (see step 12 [below](#moving-an-app-from-before-10)). |
| 1.3.0 | Nothing required. `$this->notFound()` is new: use it in an action when a record doesn't exist (see [Controllers](README.md#controllers)). |
| 1.4.0 | If your deploy runs its own script to combine CSS and JavaScript, you can replace it with `vendor/bin/pooch-build` (see [DEPLOYMENT.md](DEPLOYMENT.md#every-deploy)). |
| 1.4.1 | Add `<meta charset="utf-8">` and `<meta name="viewport" content="width=device-width, initial-scale=1">` to the `<head>` of your layout, if it doesn't have them. Without them, characters like é can show up garbled, and pages look tiny on phones. |
| 1.5.0 | Nothing required: every new feature is off until you turn it on. Optional, from the new starter app: `$config['sessions'] = true` and `$config['sessionless_paths']` (see [Sessions](README.md#sessions)), `$config['csrf_failure'] = 'redirect'` with `<?php echo flashMessages(); ?>` in your layout (see [Forms and CSRF Protection](README.md#forms-and-csrf-protection)), and running cron jobs with `vendor/bin/pooch-job` instead of `curl` (see [Scheduled Jobs](README.md#scheduled-jobs)). To read secrets with `env()` in `config/config.php`, see [Environment Variables](README.md#environment-variables). Small changes you might notice: a redirect after a form post is now a 303 instead of a 302 (browsers treat both the same); outside development, an uncaught error now shows a 500 page instead of a blank one; the view is now rendered before `routeRequest()` returns, rather than when the script ends; and if two routes in `$config['routes']` match the same URL, the first one now wins instead of the last. |
| 1.5.1 | If you use a `.env` file, check values that contain `#` without quotes: `#` now starts a comment anywhere in an unquoted value, as in [phpdotenv](https://github.com/vlucas/phpdotenv), so `PASSWORD=pa#ss` reads as `pa`. Put such values in quotes. A line like `JOB_KEY=   # note` is now empty, where 1.5.0 wrongly read the note as the value. |
| 1.6.0 | Only if `controller_indent` names a folder: Pooch now adds the folder to redirects, `getPath()`, `cssTags()`, `jsTags()` and `getImage()`, and returns 404 for requests outside it. Remove any workaround for the old behavior, or the folder will appear twice: keep the folder out of `$config['address']`, and out of paths you pass to `redirect()` (`'/library'`, not `'/portal/library'`), including return paths you saved from `$_SERVER['REQUEST_URI']` (use `currentPath()` instead). If you use PHP's built-in server with a folder, copy the new `router.php` from `vendor/kevinkaske/pooch/setup/base/` so it finds your CSS and JavaScript under the folder. Apps at the root of their site need no changes. See [Serving From a Folder](README.md#serving-from-a-folder). |
| 1.7.0 | If your app defines its own `fieldError()`, `fieldErrorAttrs()` or `errorSummary()` function, remove it, or wrap it in `if(!function_exists('fieldError')){ ... }` (with that function's name). Pooch now has these helpers and loads them first, so an unwrapped copy stops every page with a "Cannot redeclare" error. Otherwise nothing required: see [Showing form errors](README.md#showing-form-errors) to use them. |
| 1.8.0 | Nothing required. `$this->sendFile()` is new: use it to send private files such as invoices or downloads (see [Sending Files](README.md#sending-files)). If your app already has its own `sendFile()` method in a controller, it keeps using that. |
| 1.9.0 | If your app reads HTTP Basic credentials or Bearer tokens (`$this->request()->basicAuth()`, `bearerToken()`, or `PHP_AUTH_USER` and the `Authorization` header yourself) and runs on Apache with PHP-FPM, add these two lines to `public/.htaccess`, after the line that blocks dotfiles, or copy the new file from `vendor/kevinkaske/pooch/setup/base/public/`. Without them, Apache doesn't pass the `Authorization` header on to PHP:<br>`RewriteCond %{HTTP:Authorization} .`<br>`RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`<br>Otherwise nothing required. New: `PoochHttp` for requests to other services (see [Requests to Other Services](README.md#requests-to-other-services); it needs PHP's curl extension) and `$this->request()` for webhooks and APIs (see [Webhooks and API Requests](README.md#webhooks-and-api-requests)). Apps with their own class named `PoochHttp`, `PoochHttpResponse`, `PoochHttpException` or `PoochRequest`, or a `request()` method in a controller, keep using theirs. |
| 1.9.1 | Optional: if Phinx warns that `default_database` is deprecated, rename that line in `phinx.yml` to `default_environment: development`. |
| 1.9.2 | Copy the new `router.php` from `vendor/kevinkaske/pooch/setup/base/` over your app's own (used only by `php -S` in development): it refuses hidden folders such as `public/.git/` and finds assets for an app served from a deep folder. Check that links and redirects use each controller's exact lowercase name: `/Dogs` is now a 404 on macOS and Windows too, as it always was on Linux. Accept headers are now weighed by `q`, so a client that ranks JSON above HTML gets JSON. |
| 1.9.3 | Nothing required. If your code catches a database error and keeps using `$this->db` (or a `MysqliDb` it created itself), queries after it now work: Pooch's `$this->db` clears the failed query. A `MysqliDb` you create with `new MysqliDb(...)` still doesn't; use `new PoochDb(...)` instead. |
| 1.10.0 | Nothing required. Custom routes can now name their parts (`/shops/:shop/products/:id`) and end in `*` to match the rest of the path (see [Custom Routes](README.md#custom-routes)). Only if a route in `$config['routes']` contains a literal `:word` other than `:id`: it now captures a value instead of matching that text. |

## Moving an app from before 1.0
Applications created before the `public/` folder existed serve their whole folder, including `phinx.yml` and `vendor/`.
To move one over:

1. Create a `public/` folder. Move `index.php`, `.htaccess` and the `assets/css/`, `assets/js/` and `assets/img/` folders
   into `public/` (as `public/assets/css/` and so on). Leave `assets/css.php` and `assets/js.php` where they are.
2. In `public/index.php`, change `define('ROOT', dirname(__FILE__));` to `define('ROOT', dirname(__DIR__));`.
3. Copy the new `router.php`, the root `.htaccess` and `public/.htaccess` from `vendor/kevinkaske/pooch/setup/base/`.
4. Point your web server's document root at `public/` (see [DEPLOYMENT.md](DEPLOYMENT.md#web-server)). Build the combined
   CSS and JavaScript files with `vendor/bin/pooch-build` on every deploy, which writes them to `public/assets/`.
5. Set `$config['job_key']` to a long random value (for example the output of
   `php -r 'echo bin2hex(random_bytes(32));'`). Jobs no longer run with the old placeholder key, in any environment.
6. Turn on [CSRF protection](README.md#forms-and-csrf-protection): add `<?php echo csrfField(); ?>` to every form that
   posts to your app and `<?php echo csrfMetaTag(); ?>` to your layout's `<head>`, then set
   `$config['csrf_protection'] = true;`. It stays off until you set it, so older forms keep working while you update them.
7. Raise `$config['password_options']` to `['cost' => 12]`. Existing hashes keep working; to upgrade them, call
   `password_needs_rehash()` after a successful `password_verify()` and save a new hash when it returns true.
8. Check calls to `$this->redirect()` that send visitors to another site. They now need `true` as a second argument (see
   [Redirects](README.md#redirects)).
9. Replace `"minimum-stability": "dev"` in your `composer.json` with the requirements shown in
   [Manual Installation](README.md#manual-installation), then run `composer update`.
10. List each action that changes data in its controller's `$post_only_actions`, so it can't be triggered by a link (see
    [Forms and CSRF Protection](README.md#forms-and-csrf-protection)).
11. Copy the current `public/.htaccess` from `vendor/kevinkaske/pooch/setup/base/` again whenever you update Pooch. The
    current one lets Let's Encrypt reach `/.well-known/` and never lists folders.
12. Set `charset: utf8mb4` and `collation: utf8mb4_unicode_ci` in both environments of `phinx.yml`. Pooch now connects
    with `utf8mb4`, but tables created as `utf8` still can't store emoji. Convert each one with
    `ALTER TABLE dogs CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (back up first).
13. Make the changes for 1.1.0 and later in the table [above](#updating-to-a-newer-1x-release) that these steps don't
    already cover: the layout tags from 1.4.1, and the optional settings from 1.5.0.
