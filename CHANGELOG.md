# Changelog

What changed in each Pooch release. To update an app, see [UPGRADING.md](UPGRADING.md), which lists what to change
for each release.

Pooch follows [semantic versioning](https://semver.org): 1.x releases don't break existing apps.

## [1.10.0] - 2026-12-20
### Added
- Custom routes can name their parts, as in `/shops/:shop/products/:id`, and end in `*` to match the rest of the path, as in
  `/plugins/:plugin/*`. Controllers find what matched in `$this->route_params`. `:id` still sets `$this->id`. The rest of the
  path never matches a `.` or `..` part or control characters.

### Documentation
- The README's new Raw SQL section explains how MysqliDb rewrites the text of `rawQuery()` SQL: it squeezes whitespace
  and wraps the word after `from`, `into`, `update`, `join` or `describe` in backticks, even inside quoted text and in
  names like `sessions_from`. Pass every value as a bound parameter, and use `/* */` comments, not `--`.

## [1.9.3] - 2026-12-14
### Fixed
- A database query that throws (a duplicate key, a value too long for its column...) no longer breaks the queries after
  it. MysqliDb only clears a query's `where()`, `orderBy()` and values once it succeeds, so after an app caught such an
  error, every later query on `$this->db` failed, or ran with the failed query's conditions added to its own. `$this->db`
  is now always a `PoochDb`, which clears them when a query throws. It's still a `MysqliDb`, so type hints keep working.

## [1.9.2] - 2026-12-14
### Security
- A request for a path starting with `//` (such as `//login`) is routed by its real path. It used to be read as a host
  name and land on a different page, and `currentPath()` could return `//evil.com`, which browsers treat as another site.
  `currentPath()` now always returns a path on this site.
- Controller and job names must match their file's case exactly. On macOS and Windows, `/Webhooks/receive` used to load
  `webhooks_controller.php` while missing a lowercase `sessionless_paths` entry, so it started a session. Every system
  now answers 404, as Linux always did.
- The development router (`router.php`) refuses files in hidden folders under `public/`, such as `.git/config`, as well
  as hidden files. `/.well-known/` is still served.

### Fixed
- `PoochHttp`: the `query` option drops a `#fragment` from the URL, so its parameters are sent. A redirect to `?page=2`
  keeps the current path.
- The `Accept` header is weighed by `q`: `application/json;q=0, text/html` gives HTML. The first type listed wins a tie,
  as before.
- Jobs run over HTTP no longer print the layout after their output, the same as from `vendor/bin/pooch-job`.
- In development, an exception nothing catches answers with a 500 status instead of 200. The error and its stack trace
  are still shown.
- The development router finds assets for an app served from a folder more than three levels deep.
- Existing apps get both `router.php` fixes by copying `vendor/kevinkaske/pooch/setup/base/router.php` over their own.

### Documentation
- `env()` and `envRequired()` treat an empty value as missing. `getValueIfExists()` can't stop the warning for a
  variable that doesn't exist; use `$name ?? ''`.

## [1.9.1] - 2026-12-13
### Fixed
- The starter `phinx.yml` uses `default_environment` instead of `default_database`, which Phinx has deprecated since 0.12
  and warns about on every command.

### Documentation
- The tutorial uses the form error helpers from 1.7, adds `novalidate` so its error steps reach the app's own checks,
  keeps the production database password in `.env`, and points to the features and plugins added since 1.5.

## [1.9.0] - 2026-12-13
### Added
- `PoochHttp` for requests to other services, with curl: JSON and form bodies, timeouts, `https_only`, optional
  redirects (with credentials dropped for other sites), a response size limit, and `fake()` for tests. `public_only` refuses
  addresses on the server's own network, including names that point there and redirects to them, for URLs users enter.
  See [Requests to Other Services](README.md#requests-to-other-services).
- `$this->request()` (or `PoochRequest::current()`) for actions other services call: headers (including `Content-Type`),
  the raw body with a size limit, JSON, HTTP Basic credentials and Bearer tokens. Query and form values are strings or
  `null`, never arrays. See [Webhooks and API Requests](README.md#webhooks-and-api-requests).

### Changed
- The starter `public/.htaccess` passes the `Authorization` header on to PHP, which Apache drops when PHP runs through
  PHP-FPM.

## [1.8.0] - 2026-12-13
### Added
- `$this->sendFile($path, $download_name, $content_type, $inline)` sends a file as the response: streamed (so large files
  are fine), with a download name that works for non-ASCII names, `nosniff`, no caching, no body for HEAD, a sandbox
  policy for files shown inline, and a 404 for a missing file. It stops without rendering the view. With
  `$config['send_file_header']`, Apache (X-Sendfile) or nginx (X-Accel-Redirect) sends the file instead.

## [1.7.0] - 2026-12-12
### Added
- Form error helpers: `errorSummary($errors)` lists a form's errors at the top, each linking to its field;
  `fieldError($errors, $name)` shows one field's message; and `fieldErrorAttrs($errors, $name)` adds `aria-invalid` and
  `aria-describedby` so screen readers announce the message with the field. Messages are escaped.

## [1.6.0] - 2026-12-08
Apps at the root of their site behave exactly as before.

### Added
- `basePath()`, `appUrl($path)` and `currentPath()`, for apps served from a folder (`$config['controller_indent']`):
  the folder, a full URL in the app, and the current path without the folder.
- DEPLOYMENT.md explains serving an app from a folder of another site, through a link to `public/`.

### Changed
- An app served from a folder now works fully from it. `redirect()`, `getPath()`, `cssTags()`, `jsTags()` and
  `getImage()` add the folder, as `getAddress()` already did, so `redirect('/library')` goes to `/portal/library`
  instead of `/library`, and stylesheets, scripts and images no longer 404.
- An app in a folder only answers requests inside it: `/other/library` gets a 404 instead of reaching the library page.
- After a failed CSRF check in `'redirect'` mode, the visitor goes back to the right page in a folder, instead of a path
  with the folder twice. A Referer outside the app goes to the app's home page.
- PHP's built-in server router (`router.php` in new apps) also finds files in `public/` under a folder.
- The starter config describes `controller_indent` as the folder name, and drops the unused
  `controller_indent_directory` line.

## [1.5.1] - 2026-12-07
### Fixed
- **Security:** `loadEnvFile()` read a line such as `JOB_KEY=    # fill this in` as the comment text instead of an empty
  value. An unfilled job key from an example file could then be a string anyone could read, letting them run jobs over
  HTTP. `.env` files are now read the same way as by [phpdotenv](https://github.com/vlucas/phpdotenv):
  - In an unquoted value, `#` starts a comment wherever it appears. Quote values that contain `#`.
  - A quoted value may be followed by a comment, and its quotes are removed.
  - Double-quoted values understand `\n`, `\t`, `\r`, `\"`, `\\` and `\$`.
  - A line whose quotes don't close, or with something other than a comment after the closing quote, is skipped and
    logged.

## [1.5.0] - 2026-12-07
Requires kevinkaske/flash 1.1. Every new setting is off until an app turns it on.

### Added
- `vendor/bin/pooch-job <name>` runs a job from cron, through the same code as `/jobs/<name>`, without the job key. It
  exits with 1 when the job throws. Jobs requested over HTTP still need the key.
- Custom routes can use `:id`, which matches one part of the URL and becomes `$this->id`:
  `array('/products/:id', 'products', 'show')`.
- `$config['sessions']` starts a session for every request to a controller, before the controller is built.
  `$config['sessionless_paths']` lists paths, such as webhooks, that never get a session cookie. With `sessions` on, jobs
  never get one either.
- `$config['session_name']` names the session cookie, with the `__Host-` prefix on HTTPS.
- `regenerateSession()`, to call after a visitor signs in or out.
- `$config['csrf_failure'] = 'redirect'` sends a visitor whose form token is missing or wrong back to the form with a
  flash error, instead of a 403 page. The message is set with `$config['csrf_failure_message']`. Only the path of the
  `Referer` header is used. JSON, XML and JavaScript requests still get a 403.
- `$config['security_headers']` can be an array of header name => value, merged over the defaults. `null` leaves a
  header out.
- A 500 page outside development: an uncaught exception is logged, and the visitor gets `$config['500_page']` (Pooch's
  own `pages/500.php` by default), or a short error for JSON and XML requests.
- `$this->json($data, $status)` and `$this->transaction($work)` in controllers. An app's own methods with these names
  keep working.
- `env()`, `envRequired()` and `loadEnvFile()`, for reading secrets from environment variables and `.env` files.
- `$config['db_timezone']` sets MySQL's time zone for the connection. `$config['db_strict_errors']` makes every MySQL
  error throw.
- New apps:
  - turn on `sessions` and `csrf_failure = 'redirect'`
  - print `flashMessages()` in the layout
  - read the production database settings from environment variables
  - ship with `.env.example` and a `.gitignore`
- `DEPLOYMENT.md`, a guide to putting an app on a server, and `UPGRADING.md`, which lists what to change in an app for
  each release.

### Changed
- `redirect()` answers 303 instead of 302 after a POST, PUT, PATCH or DELETE request, so the browser loads the next page
  with a GET. A 3xx status the app set itself is kept.
- The view is rendered when `routeRequest()` finishes rather than when the script ends, so an error in a view can still
  be answered with a clean 500 page.
- When two custom routes match the same URL, the first one wins instead of the last.
- Sessions Pooch starts accept the session ID only from the cookie (`session.use_only_cookies`).
- New apps load `vendor/autoload.php` before `lib/autoload.php`, so `config/config.php` can use `env()`.

## [1.4.1] - 2026-12-06
### Changed
- New apps get a styled welcome page, with next steps and links to the tutorial and documentation. It supports dark mode
  and phones.
- The starter layout has `charset`, `viewport` and `lang` tags. Without them, characters like é could show up garbled,
  and pages looked tiny on phones.
- The tutorial has screenshots of each page, and adds its styles before building the pages.

## [1.4.0] - 2026-12-06
### Added
- `vendor/bin/pooch-build` builds production assets: it combines the files listed in `assets/css.php` and
  `assets/js.php` and writes `deploy_id.php`. If a listed file is missing, it stops without writing anything.

## [1.3.0] - 2026-12-06
### Added
- `$this->notFound()` responds with a 404 from inside an action, without rendering the view. JSON and XML requests get
  a short error in that format.
- `TUTORIAL.md`, a step-by-step guide that builds a complete app to list, view, add, edit and delete records.

## [1.2.0] - 2026-12-06
### Added
- `$config['db_port']`, `db_socket` and `db_charset`, for databases on another port or a Unix socket.

### Fixed
- `vendor/bin/phinx migrate` failed in every new app with "Missing yaml parser". Pooch now requires `symfony/yaml`.
- Saving emoji or other 4-byte characters threw an exception. Pooch now connects with `utf8mb4`, and `phinx.yml` uses it
  too.
- **Security:** Apache could list folders on servers with `Options Indexes`. `public/.htaccess` now sends folders through
  `index.php`.
- **Security:** the `X-Powered-By` header, which named the PHP version, is removed.

## [1.1.0] - 2026-12-06
### Added
- `$post_only_actions` in controllers: those actions answer GET with a 405, so a link or image on another site can't
  trigger them.
- **Security:** headers that stop other sites showing your pages in a frame, stop browsers guessing content types, and
  limit the `Referer` sent to other sites. Turn them off with `$config['security_headers'] = false`.

### Changed
- Controllers allow properties the app sets itself, such as `$this->current_user`, without deprecation warnings on PHP
  8.2 and later.
- With CSRF protection on, Pooch starts the session before the action runs, so flash messages work without extra setup.
- The session cookie is `Secure` when the app's address starts with `https://`, which covers apps behind a proxy that
  handles HTTPS.
- **Security:** sessions Pooch starts use strict mode, so session IDs planted by an attacker are refused.

### Fixed
- `public/.htaccess` blocked `/.well-known/`, so Let's Encrypt couldn't issue or renew certificates.
- `getAddress()` added `controller_indent_directory` even when `controller_indent` was off, so new apps built links to
  `/example/...`.
- `redirect()` rendered the page after sending the redirect.
- A newline in a redirect target made PHP send a blank page instead of redirecting.
- PHP's built-in server crashed on a URL containing `%00`.
- `cssTagsForDeploy()` and `jsTagsForDeploy()` warned about an undefined variable.
- The installer overwrote existing files. It now skips them and lists them.
- The README's Nginx example passed nothing to PHP and served hidden files such as `.env`.

## [1.0.1] - 2026-12-06
### Changed
- **Security:** `includePartial()` and layout names only accept paths inside `views/`. Other paths throw an
  `InvalidArgumentException`.
- New apps use an `https://` production address, and separate production database settings with a placeholder for a
  dedicated MySQL user instead of `root`.

### Fixed
- The query string parser warned on keys without `=` (`?debug`) and cut values at a second `=`.

## [1.0.0] - 2026-12-06
The first tagged release, after a security review of the framework.

### Added
- CSRF protection: with `$config['csrf_protection']` on (the default in new apps), POST, PUT, PATCH and DELETE requests
  need the token from `csrfField()` or an `X-CSRF-Token` header (`csrfMetaTag()`). Controllers can exempt actions with
  `$csrf_exempt_actions`.
- `h()` escapes values for HTML output.
- `$this->halt($status, $message)` stops with a status code without rendering the view.
- The installer generates a random job key.

### Changed
- Requires PHP 8.3.
- **Security:** only a new `public/` folder is served, so `phinx.yml`, config files and `vendor/` can't be downloaded or
  run directly. A root `.htaccess` sends requests into `public/` on hosts that can't change the document root.
- **Security:** only public, non-static methods declared on the app's own controller can be reached from a URL.
  Controller, action and job names may only use letters, numbers and underscores.
- **Security:** the job key is required in every environment, checked before the job file loads, compared in constant
  time, and accepted in an `X-Job-Key` header. Empty keys and the old placeholder are refused.
- **Security:** error details are shown only in development, and logged everywhere else.
- **Security:** `redirect()` only goes to paths or URLs on the app's own address. Other sites need
  `redirect($url, true)`.
- New apps hash passwords with bcrypt cost 12 instead of 6.
- Pooch depends on tagged releases (kevinkaske/flash ^1.0, Phinx ^0.16), and new apps require kevinkaske/pooch ^1.0.

[1.10.0]: https://github.com/kevinkaske/pooch/compare/v1.9.3...v1.10.0
[1.9.3]: https://github.com/kevinkaske/pooch/compare/v1.9.2...v1.9.3
[1.9.2]: https://github.com/kevinkaske/pooch/compare/v1.9.1...v1.9.2
[1.9.1]: https://github.com/kevinkaske/pooch/compare/v1.9.0...v1.9.1
[1.9.0]: https://github.com/kevinkaske/pooch/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/kevinkaske/pooch/compare/v1.7.0...v1.8.0
[1.7.0]: https://github.com/kevinkaske/pooch/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/kevinkaske/pooch/compare/v1.5.1...v1.6.0
[1.5.1]: https://github.com/kevinkaske/pooch/compare/v1.5.0...v1.5.1
[1.5.0]: https://github.com/kevinkaske/pooch/compare/v1.4.1...v1.5.0
[1.4.1]: https://github.com/kevinkaske/pooch/compare/v1.4.0...v1.4.1
[1.4.0]: https://github.com/kevinkaske/pooch/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/kevinkaske/pooch/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/kevinkaske/pooch/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/kevinkaske/pooch/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/kevinkaske/pooch/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/kevinkaske/pooch/releases/tag/v1.0.0
