<p align="center">
  <img src="assets/pooch-logo.png" alt="Pooch PHP Framework" width="320">
</p>

<p align="center">
  A simple, lightweight MVC framework for PHP.<br>
  <a href="https://kevinkaske.github.io/pooch/">Pooch project website</a>
</p>

# Pooch
A simple lightweight PHP framework.

**New to Pooch?** [Build a Web App with Pooch](TUTORIAL.md) walks you through a complete app, step by step: a database
table, a controller, views, forms with validation, and adding, editing and deleting records.

**Other guides:** [Deploying a Pooch App](DEPLOYMENT.md) covers putting an app on a server,
[Upgrading a Pooch App](UPGRADING.md) covers updating Pooch and moving older apps over, and the
[Changelog](CHANGELOG.md) lists what changed in each release.

## Table of Contents
- [Tutorial: Build a Web App with Pooch](TUTORIAL.md)
- [Deploying a Pooch App](DEPLOYMENT.md)
- [Upgrading a Pooch App](UPGRADING.md)
- [Changelog](CHANGELOG.md)
- [About](#about)
- [Requirements](#requirements)
- [Installation](#installation)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Serving From a Folder](#serving-from-a-folder)
- [Environment Variables](#environment-variables)
- [Routing](#routing)
- [Controllers](#controllers)
- [Views and Layouts](#views-and-layouts)
- [Forms and CSRF Protection](#forms-and-csrf-protection)
- [Sessions](#sessions)
- [JSON and XML Responses](#json-and-xml-responses)
- [Requests to Other Services](#requests-to-other-services)
- [Webhooks and API Requests](#webhooks-and-api-requests)
- [Assets (CSS, JavaScript and Images)](#assets-css-javascript-and-images)
- [Scheduled Jobs](#scheduled-jobs)
- [Error Pages](#error-pages)
- [Debugging](#debugging)
- [In Memory of Emma](#in-memory-of-emma)
- [License](#license)

## About
Pooch is a simple, small PHP framework. Pooch is able to stay tiny by being built to use the amazing
[MysqliDb](https://github.com/ThingEngineer/PHP-MySQLi-Database-Class) database class and built in PHP functionality (for templating).
This framework focuses on convention over configuration. It abuses global variables as a necessary evil to keep code as light and
simple as possible. It works great for prototyping small to medium sized web applications and getting your idea into a functioning
product.

Who should use this framework? Anyone that wants to get an application up and running quickly and focus on their code and not the
framework. If you want a small, light, quick framework and don't mind being tied to MySQL, this framework could be what you have been
looking for.

Pooch is built on a handful of small, well-known pieces:

| Package | Purpose |
| --- | --- |
| [thingengineer/mysqli-database-class](https://github.com/ThingEngineer/PHP-MySQLi-Database-Class) | Database access (available as `$this->db` in every controller) |
| [robmorgan/phinx](https://phinx.org) | Database migrations |
| [kevinkaske/flash](https://github.com/kevinkaske/flash) | Flash messages that survive a redirect |

## Requirements
- PHP 8.3 or newer
- MySQL (or a MySQL-compatible database such as MariaDB)
- [Composer](https://getcomposer.org)
- A web server that can rewrite URLs to `index.php` (Apache with `mod_rewrite`, Nginx, or PHP's built in server for development)
- PHP's curl extension, only to [make requests to other services](#requests-to-other-services)

## Installation
### Quick Install (macOS or Linux)
Run this command from the folder you want your new application to live in:
```shell
curl -fsSL https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/install.sh | bash
```

It asks what to name your application's folder, creates the folder, downloads Pooch with Composer and sets up a skeleton
application inside it. To skip the question, pass the folder name at the end:
```shell
curl -fsSL https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/install.sh | bash -s -- pound
```

When it finishes, start your application:
```shell
cd pound
php -S localhost:8000 router.php
```

The installer checks that PHP 8.3 or newer, Composer and curl are installed, and stops without changing anything if a folder with
that name already exists. You can [read the script](setup/install.sh) before running it.

### Manual Installation
Installation of pooch is through [composer](https://getcomposer.org). You simply need to create a directory and create a composer.json
file with the following contents:
```json
{
	"require": {
		"kevinkaske/pooch": "^1.0",
		"thingengineer/mysqli-database-class": "dev-master#5db63a6888439a00b4a9bacc21cbd0e24f9ac113"
	}
}
```
`^1.0` installs the newest tagged Pooch 1.x release, and `composer update` moves you to later 1.x releases, never to an
untagged change. The database library has no recent release, so it's pinned to a reviewed commit: a new push to its `master`
branch can't change your app without you choosing to update. Composer only honors commit pins in your app's own
`composer.json`, which is why it's listed here. Everything else installs from stable releases. Commit the `composer.lock` file
Composer creates.

To follow Pooch's latest unreleased changes instead, require `"kevinkaske/pooch": "dev-master"`.

Alternatively you can simply download the contents of [this file](https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/base/composer.json)
to your application dir.

Then run `composer install`. Composer will then install the dependent libraries.

Now we need to setup the project. Run the following command `php vendor/kevinkaske/pooch/setup/new_application.php`. This copies a
skeleton application into your project directory. Congratulations... Your project is now ready to go.

Welcome to pooch!

### Manual Installation Example (macOS or Linux)
The following commands will create a pooch application for an application named "pound". This is what the quick install
script does for you.
```shell
mkdir pound
cd pound
curl -fLO https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/base/composer.json
composer install
php vendor/kevinkaske/pooch/setup/new_application.php
```

## Project Structure
The setup script creates the following structure in your application directory:

```
pound/
├── public/                    # The web root: the only folder visitors can reach
│   ├── .htaccess              # Apache rewrite rules (routes everything through index.php)
│   ├── index.php              # Application entry point
│   └── assets/
│       ├── css/style.css
│       ├── js/scripts.js
│       └── img/               # Application images
├── .htaccess                  # Fallback that sends every request into public/
├── .env.example               # Settings to keep out of config.php (copy to .env)
├── .gitignore                 # Keeps .env, vendor/ and built assets out of git
├── router.php                 # Router for PHP's built in web server
├── phinx.yml                  # Database connection details for migrations
├── composer.json
├── assets/
│   ├── css.php                # List of CSS files to load
│   └── js.php                 # List of JavaScript files to load
├── config/
│   ├── config.php             # Application configuration
│   └── routes.php             # Custom route exceptions
├── controllers/
│   ├── application_controller.php   # Base controller for your app
│   └── welcome_controller.php       # Default root controller
├── jobs/                      # Scheduled tasks (called from cron)
├── lib/
│   └── autoload.php           # Include libraries not managed by composer
├── migrations/                # Phinx migration files
└── views/
    ├── layouts/application.php     # Default layout
    └── welcome/index.php           # View for WelcomeController::index
```

Only `public/` should be served by your web server. Everything else (config files, `phinx.yml`, `vendor/`, controllers and
views) stays out of reach, so database passwords and PHP files outside `public/` can't be downloaded or run directly.

### Upgrading an Older Application
To update Pooch, or to move an app made before Pooch 1.0 into the `public/` folder layout, see
[Upgrading a Pooch App](UPGRADING.md).

## Getting Started
This section covers running your app on your own computer and connecting it to a database. To build your first pages,
follow [Build a Web App with Pooch](TUTORIAL.md), which makes a working app to list, view, add, edit and delete records.

### Servers
#### Built in PHP Server
A router.php file is included to let you serve your application from PHPs built in server. Simply run the following command
from the application's root directory:
```shell
php -S localhost:8000 router.php
```

The router serves files from `public/` as-is and sends every other request through the application.

New applications are already set up for this: in development, `$config['address']` defaults to `http://localhost:8000` and
`$config['controller_indent']` to `false`. If you serve the app from a different address or port, change these in
`config/config.php` (see [Configuration](#configuration)).

#### Apache, Nginx and Production Servers
To serve your app with Apache or Nginx, and everything else about putting it on a real server, see
[Deploying a Pooch App](DEPLOYMENT.md).

### Database Setup
We are now ready to hook the database up. You can either use a GUI tool like MySQL Workbench or the MySQL CLI. To create a DB named
"pound" using the CLI type the following:
```shell
mysql -u root -p
CREATE DATABASE pound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

You will then need to update the config files to point at this new database. Update the database connection details in both
config/config.php and phinx.yml files.

The development settings use MySQL's local `root` account for convenience. Production should use a MySQL user made just
for your app (see [Deploying a Pooch App](DEPLOYMENT.md#database)).

### Database Migrations
Migrations keep track of changes to your database tables in source control, so every copy of your app (yours, a
teammate's, the server's) has the same tables. Pooch uses [Phinx](https://book.cakephp.org/phinx/0/en/index.html) for them.

Create a migration, then edit the file it makes in `migrations/`:
```shell
vendor/bin/phinx create CreateDogs
```

Apply every migration that hasn't run yet:
```shell
vendor/bin/phinx migrate
```

The tutorial's [Create the dogs table](TUTORIAL.md#3-create-the-dogs-table) step shows a complete migration. The
[Phinx documentation](https://book.cakephp.org/phinx/0/en/migrations.html) covers columns, indexes and changing existing
tables.

## Configuration
All application configuration lives in `config/config.php` in the global `$config` array.

| Option | Description |
| --- | --- |
| `$config['env']` | `'dev'` or `'prod'`. Controls asset handling, error display and which address block is used. Error details are only shown on the page in `'dev'`; in any other environment Pooch logs them instead. |
| `$config['address']` | Your site's origin: scheme, host and port, with no path and no trailing slash (e.g. `http://localhost:8000`). Used to build links, asset URLs and redirects. Set separately in the dev and prod blocks. Use `https://` in production. For an app in a folder, put the folder in `controller_indent`, not here. |
| `$config['controller_indent']` | The folder the app is served from, when it isn't at the root of the site: `'portal'` for `https://www.example.com/portal`, or `'apps/portal'` for more than one level. `false` at the site root. Pooch adds the folder to every URL it builds, so paths in your code leave it out (see [Serving From a Folder](#serving-from-a-folder)). Setting it to `true` together with `$config['controller_indent_directory']` still works. |
| `$config['controller_indent_directory']` | The subdirectory name used when `controller_indent` is `true`. |
| `$config['root_controller']` / `$config['root_action']` | The controller and action called for `/`. Defaults to `welcome` / `index`. |
| `$config['404_page']` | Path (relative to the app root) of the page shown when a controller or action can't be found. |
| `$config['500_page']` | Path (relative to the app root) of the page shown outside development when the app hits an error it didn't catch (see [Error Pages](#error-pages)). Pooch's own page is used when it's unset. |
| `$config['job_key']` | Secret key required to run [scheduled jobs](#scheduled-jobs) in every environment. The installer sets a random one; jobs refuse to run while it is empty or still the old placeholder. |
| `$config['password_options']` | Options you can pass to PHP's `password_hash()`. New apps use `['cost' => 12]`; don't go lower. |
| `$config['security_headers']` | Pooch sends headers that stop other sites showing your pages in a frame (clickjacking), stop browsers guessing content types, limit the `Referer` sent to other sites, and remove the `X-Powered-By` header that names your PHP version. Set to `false` to turn them off, for example if your app must be embedded in another site. Set it to an array of header name => value to change, add or (with `null`) leave out headers; see [Security Headers](#security-headers). |
| `$config['csrf_protection']` | When `true`, POST, PUT, PATCH and DELETE requests need a valid CSRF token (see [Forms and CSRF Protection](#forms-and-csrf-protection)). On in new apps; off when the setting is missing. |
| `$config['csrf_failure']` | What happens when that token is missing or wrong: `'403'` (the default) answers 403 Forbidden; `'redirect'` sends the visitor back to the form with a flash message. New apps use `'redirect'`. |
| `$config['csrf_failure_message']` | The flash message for `'redirect'`. Defaults to "Your session expired. Please try again." |
| `$config['sessions']` | When `true`, Pooch starts a session for every request to a controller, before the controller is built (see [Sessions](#sessions)). On in new apps; off when the setting is missing. |
| `$config['sessionless_paths']` | Paths that never get a session cookie, such as `array('/webhooks')`. Each one covers the path and everything under it. |
| `$config['session_name']` | The session cookie's name. Gets the `__Host-` prefix on HTTPS. Unset keeps PHP's default (`PHPSESSID`). Changing it signs everyone out once. |
| `$config['db_host']`, `db_username`, `db_password`, `db_database` | MySQL connection details, set separately for production and development. Production should use a dedicated MySQL user, never `root` (see [Deploying a Pooch App](DEPLOYMENT.md#database)). |
| `$config['db_port']`, `db_socket` | Optional. A port other than 3306, or a Unix socket path, for the MySQL connection. |
| `$config['db_strict_errors']` | Optional. When `true`, every MySQL error throws an exception. PHP 8.1 and later already do this unless something turned it off. |
| `$config['db_timezone']` | Optional. The time zone MySQL uses for this app's connection, such as `'+00:00'` for UTC, set as soon as Pooch connects. `NOW()` and `TIMESTAMP` columns then use it. |
| `$config['db_charset']` | Optional. The connection's character set. Defaults to `utf8mb4`, which stores every Unicode character including emoji. MySQL's older `utf8` can't, and saving such text with it fails with an error. |

The config file also sets the timezone, locale and PHP error reporting. You are free to add your own application specific
options under the "Custom Application Specific Options" section; `$config` is available in every controller (`$this->config`) and view.

If you need to load libraries that aren't managed by composer, include them from `lib/autoload.php`.

### Security Headers
To send a stricter set, give `$config['security_headers']` an array. It's merged over Pooch's defaults: a value replaces the
header with that name, a new name adds a header, and `null` leaves that header out.
```php
$config['security_headers'] = array(
  'X-Frame-Options' => 'DENY',
  'Content-Security-Policy' => "default-src 'self'; frame-ancestors 'none'; base-uri 'self'",
  'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
  'Referrer-Policy' => null,
);
```

## Serving From a Folder
An app can live in a folder of a site, such as `https://www.example.com/portal`. Set:
```php
$config['address'] = 'https://www.example.com'; //the origin only: no path, no trailing slash
$config['controller_indent'] = 'portal';         //the folder ('apps/portal' for more than one level)
```

Paths inside the app never include the folder: routes, `sessionless_paths`, `$this->redirect('/library')`, return paths, and
the paths you pass to `appUrl()` and `getPath()`. Pooch adds the folder wherever it builds a URL, including links to your CSS,
JavaScript and images, and only answers requests inside the folder: `/portal/library` reaches the library page, and
`/library` or `/other/library` get a 404.

In views, build links with `appUrl()` (the full URL) or `basePath()` (just the folder):
```php
<a href="<?php echo appUrl('/library'); ?>">Library</a>
<form method="post" action="<?php echo basePath(); ?>/library/save">
```

To come back to the current page later (after signing in, for example), remember `currentPath()`, which leaves the folder
out, and pass it to `redirect()`:
```php
$_SESSION['return_to'] = currentPath(); // '/library?page=2', not '/portal/library?page=2'
```

The session cookie is set for the whole host: the `__Host-` prefix Pooch uses on HTTPS requires that, so it can't be limited
to the folder. If other apps run on the same host, give this one its own `$config['session_name']` (see
[Sessions](#sessions)), and make sure the other apps don't read or overwrite it.

To set up the web server, see [Serving from a folder](DEPLOYMENT.md#serving-from-a-folder) in DEPLOYMENT.md.

## Environment Variables
Passwords and API keys are safer in environment variables than in `config/config.php`, where they end up in source control.
Read them in `config/config.php` with `env()`:
```php
$config['db_password'] = env('DB_PASSWORD', '');      //'' when it isn't set
$config['stripe_key'] = envRequired('STRIPE_KEY');    //stops with an error when it isn't set
```

A variable set to an empty string counts as not set: `env()` returns the default, and `envRequired()` stops with an error.
So `DB_PASSWORD=` with `env('DB_PASSWORD', 'secret')` gives `'secret'`. Use `''` as the default when an empty value is
allowed.

New apps also read a `.env` file in the app folder, if there is one, with lines like `DB_PASSWORD="a-long-password"` (see
`.env.example`). It's read the same way as by [phpdotenv](https://github.com/vlucas/phpdotenv): `#` starts a comment
anywhere in an unquoted value, so `KEY=   # fill this in` leaves `KEY` empty. Put a value in quotes if it contains `#` or
spaces. Real environment variables take priority over the file. New apps' `.gitignore` keeps `.env` out of git.

To use `env()` in an older app's `config/config.php`, load `vendor/autoload.php` before `lib/autoload.php` in
`public/index.php`, and add `loadEnvFile(ROOT.'/.env');` at the top of `lib/autoload.php` if you want a `.env` file.

## Routing
### Conventional Routes
How does the application know what controller and view to call? The application takes apart the URL and uses its components
to determine the Controller, Action and an optional ID:

```
http://localhost/dogs/show/12
                 │    │    └─ $this->id      = '12'
                 │    └────── action         = show()
                 └─────────── controller     = DogsController (controllers/dogs_controller.php)
```

- If there is no action passed in via the URL, it defaults to `index`. Example: http://localhost/dogs would call the index function in the
dogs controller.
- Requesting `/` calls the `root_controller` and `root_action` from the config.
- Dashes in the controller segment are converted to underscores, so `/dog-walkers` loads `controllers/dog_walkers_controller.php`
and the `DogWalkersController` class.
- If the controller file or action doesn't exist, a 404 is returned.

Is this limiting? Yes. It does, however, make it very fast and easy to keep track of your routes. You will always know what controller
and action is being called.

### Custom Routes
For the times when a URL needs to break the convention, add an exception to `config/routes.php`. Each route is an array of
`path`, `controller`, `action`:

```php
<?php
$config['routes'] = array(
  array('/login',  'sessions', 'login'),
  array('/logout', 'sessions', 'logout')
);
?>
```

A `:id` in the path matches one part of the URL and becomes `$this->id`, just as the ID does in `/controller/action/id`:
```php
<?php
$config['routes'] = array(
  array('/products/new', 'products', 'new'),
  array('/products/:id', 'products', 'show'),   // /products/stanley-cup → show(), $this->id = 'stanley-cup'
  array('/orders/:id',   'orders',   'show')
);
?>
```

Any other name works the same way, for a route with more than one value. What each part matched is in
`$this->route_params`, by name (`:id` is there too):
```php
array('/shops/:shop/products/:id', 'products', 'show'),   // /shops/7/products/9 → $this->route_params['shop'] = '7', $this->id = '9'
```
Names are lowercase letters, digits and underscores.

A `*` at the end matches the rest of the path, one part or more, as `$this->route_params['path']`. Give it a name, such as `*file`,
to store it under that name instead:
```php
array('/plugins/:plugin/*', 'plugins', 'endpoint'),   // /plugins/stripe/webhooks/charge → 'plugin' => 'stripe', 'path' => 'webhooks/charge'
```
It doesn't match the path with nothing after it (`/plugins/stripe` here), so add a separate route for that if you need one. The rest
of the path is URL-decoded, so `%2F` arrives as `/`. A route never matches when that part of the path contains `.` or `..` as a
part, or control characters. Even so, check it against what you expect before using it to find a file
(see [Sending Files](#sending-files)).

Routes are checked in order and the first match wins, so list fixed paths like `/products/new` before `/products/:id`. Trailing
slashes are ignored, and the query string is available as usual. When `controller_indent` is set, the folder is
added for you, so leave it out of your routes (see [Serving From a Folder](#serving-from-a-folder)).

### Query Strings
Query string values are parsed into the `$query_string` array (available as `$this->query_string` in controllers and `$query_string` in
views):

```php
// http://localhost/dogs?breed=pitbull
$breed = $this->query_string['breed'];
```

Note: if the same key appears more than once (`?id=2&id=3`), only the last value is kept. A key without a value (`?debug`) is set
to an empty string.

## Controllers
Controllers live in `controllers/` and are named `{name}_controller.php` with a class named `{Name}Controller` that extends
`ApplicationController`. Each public function declared in the controller is an action.

These can't be reached from a URL: methods inherited from `Controller` or `ApplicationController`, static methods, and methods
whose names start with an underscore. The URL must also match the method name exactly, including case. Keep helper methods
`private` or `protected` so they never become actions.

### ApplicationController
`controllers/application_controller.php` is the base class for all of your controllers. Put code that should run on every request
(authentication checks, loading the current user, etc.) in its constructor.

### What's Available in a Controller
| Property / Method | Description |
| --- | --- |
| `$this->db` | A connected [MysqliDb](https://github.com/ThingEngineer/PHP-MySQLi-Database-Class) instance. |
| `$this->values` | Array of data to send to the view (available there as `$view_data`). |
| `$this->layout` | Layout to render with. Defaults to `'application'`. Set to `'none'` to render the view without a layout. |
| `$this->config` | The `$config` array. |
| `$this->controller`, `$this->action`, `$this->id` | The current controller name, action name and ID from the URL. |
| `$this->route_params` | What a [custom route](#custom-routes)'s `:name` and `*` parts matched, by name. Empty for conventional routes. |
| `$this->query_string` | Parsed query string values. |
| `$this->response_type` | `'html'`, `'json'` or `'xml'` (see [JSON and XML Responses](#json-and-xml-responses)). |
| `$this->redirect($url, $allow_external = false)` | Sends a redirect and stops execution. Flash messages are kept for the next request. See [Redirects](#redirects). |
| `$this->halt($status, $message)` | Sends a status code and message and stops without rendering the view. |
| `$this->json($data, $status = 200)` | Sends `$data` as JSON, with `Cache-Control: no-store`, and stops without rendering the view. Handy for API actions that don't need a `.json.php` view. |
| `$this->transaction($work)` | Runs the function `$work` inside a database transaction: committed if it returns, rolled back if it throws (and the exception is passed on). Returns what `$work` returns. |
| `$this->sendFile($path, $download_name = null, $content_type = 'application/octet-stream', $inline = false)` | Sends a file on the server as the response and stops without rendering the view. See [Sending Files](#sending-files). |
| `$this->request()` | The request being answered: its headers, raw body and credentials. See [Webhooks and API Requests](#webhooks-and-api-requests). |
| `$this->notFound()` | Responds with a 404 and stops without rendering the view. HTML requests get your [error page](#error-pages); JSON and XML requests get a short error in that format. Use it when the record a URL asks for doesn't exist. |
| `$this->csrf_exempt_actions` | Actions in this controller that skip the CSRF check (see [Forms and CSRF Protection](#forms-and-csrf-protection)). |
| `$this->post_only_actions` | Actions that change data. They answer only POST, PUT, PATCH or DELETE requests, with a 405 for GET (see [Forms and CSRF Protection](#forms-and-csrf-protection)). |
| `currentPath()` | This request's path and query string, without the app's folder (see [Serving From a Folder](#serving-from-a-folder)). Remember it to come back to this page with `redirect()`. |
| `$this->addToApplicationData($key, $value)` | Adds data to `$application_data`, which is available in layouts, views and partials. Handy for things like the current user's name in a navigation bar. |
| `$this->sendMessageToConsole($var)` | `var_dump`s a value to the PHP built in server's console. See [Debugging](#debugging). |

### Example
```php
<?php
class DogsController extends ApplicationController{
  //Only accept create from a form post, never from a link
  public $post_only_actions = array('create');

  function show(){
    $this->db->where('id', $this->id);
    $this->values['dog'] = $this->db->getOne('dogs');
  }

  function create(){
    $this->db->insert('dogs', array(
      'name' => $_POST['name'],
      'age'  => $_POST['age']
    ));
    $this->redirect('/dogs');
  }
}
?>
```

The view is rendered automatically once the action finishes, so there's no need to call a render function.

### Raw SQL
For queries the builder can't express, `$this->db->rawQuery($sql, $values)` runs SQL you write. Always pass values as
the second argument, with a `?` for each:
```php
$this->values['dogs'] = $this->db->rawQuery(
  'SELECT dogs.* FROM dogs JOIN owners ON owners.id = dogs.owner_id WHERE owners.city = ?',
  array($city)
);
```
MysqliDb rewrites the SQL text (but not the values) before running it, so:
- Put every value in the values array, not in the SQL. MysqliDb squeezes runs of spaces and line breaks into one space,
  even inside quoted text. It also wraps the word after `from`, `into`, `update`, `join` or `describe` in backticks,
  even inside quotes, so `WHERE note = 'sent from home'` fails.
- Don't use `--` comments. Line breaks are removed, so everything after the comment becomes part of it. Use `/* */`.
- Avoid column and table names that end in one of those words followed by a space, such as `sessions_from`. The word
  after them gets wrapped in backticks, which breaks `CREATE TABLE` and other statements. Name them `sessions_start`,
  for example.

`rawQueryOne()` and `rawQueryValue()` work the same way.

### Redirects
`$this->redirect('/dogs')` sends the visitor to a path in your app. Full URLs on your app's own address
(`$config['address']`) work too. If the app is in a folder, Pooch adds it: with `controller_indent` set to `'portal'`,
`redirect('/dogs')` goes to `/portal/dogs`.

To protect against open redirects, Pooch won't send visitors to another site unless you pass `true` as the second argument.
Do that only for addresses you chose yourself, never for one taken from the request:
```php
$this->redirect('https://checkout.stripe.com/...', true);
```
A refused redirect goes to your app's home page instead, and a message explaining why is written to the error log.

After a POST (or PUT, PATCH or DELETE), the redirect is a 303, so the browser loads the next page with a GET instead of
sending the form again. Redirects from GET requests are 302s.

### Transactions
```php
$order_id = $this->transaction(function($db){
  $db->insert('orders', array('customer_id' => 5));
  $order_id = $db->getInsertId();
  $db->insert('order_items', array('order_id' => $order_id, 'product_id' => 9));
  return $order_id;
});
```
If anything inside throws, neither insert is kept.

Apps written before Pooch 1.5 that already have their own `json()` or `transaction()` method keep using theirs.

### Sending Files
Keep private files (invoices, exports, purchased downloads) outside `public/`, check that the visitor may have one, then
send it with `$this->sendFile()`:
```php
function invoice(){
  $invoice = $this->db->where('id', $this->id)->where('user_id', $this->current_user['id'])->getOne('invoices');
  if(!$invoice){
    $this->notFound();
  }
  $this->sendFile(ROOT.'/storage/invoices/'.$invoice['file'], 'Invoice '.$invoice['number'].'.pdf', 'application/pdf');
}
```
- The browser saves the file under `$download_name`, or the file's own name when it's `null`. Names with accents or
  other non-ASCII characters work in every browser.
- With `$inline` set to `true` the browser shows the file instead, when it can (a PDF or an image). Inline files are sent
  with `Content-Security-Policy: sandbox`, so an uploaded HTML or SVG file can't run scripts as your app.
- The file is streamed, so large files don't use up PHP's memory. A HEAD request gets the headers without the file.
- Anything already echoed is dropped, and the session is closed first, so a long download doesn't hold up the
  visitor's other pages.
- Responses aren't cached (`Cache-Control: private, no-store`), and don't send their address on to other sites.
- A missing file gets a 404, and the path is written to the error log.

Build `$path` from your own records, such as a stored file name. Never use a path or file name from the request: a
visitor could ask for `../config/config.php`.

For very large files or many downloads, the web server can send the file instead of PHP. Apache with
[mod_xsendfile](https://tn123.org/mod_xsendfile/), or lighttpd:
```php
$config['send_file_header'] = 'X-Sendfile';
```
nginx, with an [internal location](https://nginx.org/en/docs/http/ngx_http_core_module.html#internal) for each folder
files are sent from:
```php
$config['send_file_header'] = 'X-Accel-Redirect';
$config['send_file_accel_paths'] = array(ROOT.'/storage' => '/protected-storage/');
```
```nginx
location /protected-storage/ {
  internal;
  alias /var/www/example/storage/;
}
```
A file outside those folders is sent by PHP as usual.

Apps that already have their own `sendFile()` method keep using theirs.

## Views and Layouts
Once the correct action/function has been called everything will be displayed using first the layout and then the view.

- The layout defaults to `views/layouts/application.php`. Change it per action with `$this->layout = 'admin';` to use
`views/layouts/admin.php`, or `$this->layout = 'none';` to skip the layout entirely.
- The layout decides where the view goes by calling `renderView()`.
- The view defaults to `views/{controller}/{action}.php`. Example: http://localhost/dogs/show would use the `views/dogs/show.php` view file.

Views are plain PHP files. The following variables are available inside layouts, views and partials:

| Variable | Description |
| --- | --- |
| `$view_data` | The array set in `$this->values` in the controller. |
| `$application_data` | Data added with `addToApplicationData()`. |
| `$config` | The application configuration. |
| `$query_string` | Parsed query string values. |
| `$controller`, `$action` | The current controller and action names. |

RESTful routes are a good way to keep your application organized. Pooch, however, does not force your application to be RESTful.
If you would like to call an action function display instead of show, go for it.

### Escaping Output
Views print exactly what you echo. Wrap anything that came from a visitor or the database in `h()`, so it can't inject HTML or
JavaScript into your page (cross-site scripting):
```php
<p>Hello, <?php echo h($view_data['user']['name']); ?></p>
<input type="text" name="name" value="<?php echo h($dog['name']); ?>">
```
This includes flash messages: `getFlash()` returns the message exactly as it was set, so print it with
`<?php echo h(getFlash('notice')); ?>`.

### Partials
Reuse snippets of markup with `includePartial()`. The path is relative to the `views` directory. Each part of the path may use
letters, numbers, `_`, `-` and `.`, but can't start with `.`. Anything else (such as `../` or an absolute path) throws an
`InvalidArgumentException`, so a partial can never load a file outside `views/`. Layout names follow the same rule.
```php
<?php includePartial('dogs/_dog_card'); ?>   // includes views/dogs/_dog_card.php
```

### View Helpers
| Helper | Description |
| --- | --- |
| `h($value)` | Escapes a value for safe output in HTML text and attributes. |
| `csrfField()` | Hidden form field with the CSRF token. Put it in every form that posts to your app. |
| `csrfMetaTag()` | `<meta name="csrf-token">` tag for your layout, so JavaScript can read the token. |
| `flashMessages()` | The `notice` and `error` [flash messages](https://github.com/kevinkaske/flash), escaped, as `<div class="flash flash-notice">` and `<div class="flash flash-error">`. Put it in your layout; new apps already have it. |
| `renderView()` | Renders the current action's view (call this from your layout). |
| `includePartial($path)` | Includes `views/{$path}.php`. |
| `getAddress()` | Returns the application's base address, including the controller indent directory if one is set. Use it to build links: `<a href="<?php echo getAddress(); ?>/dogs">`. |
| `appUrl($path)` | The full URL of a path in your app, folder included: `appUrl('/dogs')`. |
| `getPath($path)` | The same as `appUrl($path)`. |
| `basePath()` | The folder the app is served from, such as `/portal`, or an empty string at the site root. Put it in front of paths: `basePath().'/dogs'`. |
| `getImage($name)` | Returns the URL for an image in `assets/img/`. In production a deploy ID is appended for cache busting. |
| `cssTags()` / `jsTags()` | Output the `<link>` and `<script>` tags for your assets. |
| `getValueIfExists($val)` | Returns the value, or an empty string if it's `null`. For a variable or array key that may not exist, use `$name ?? ''` instead: PHP warns about a missing one before the function is called. |
| `errorSummary($errors)` | A summary of a form's errors, each linking to its field, or an empty string. See [Showing form errors](#showing-form-errors). |
| `fieldError($errors, $name)` | One field's error message, or an empty string. |
| `fieldErrorAttrs($errors, $name)` | `aria-invalid` and `aria-describedby` for a field with an error, so screen readers read the message with it. |

## Forms and CSRF Protection
Cross-site request forgery (CSRF) is when another website makes a visitor's browser send a request to your app, for example a
hidden form that deletes their account. With `$config['csrf_protection']` set to `true` (the default in new apps), every POST,
PUT, PATCH and DELETE request must include a secret token tied to the visitor's session.

Add the token to every form:
```php
<form method="post" action="<?php echo getAddress(); ?>/dogs/create">
  <?php echo csrfField(); ?>
  <input type="text" name="name">
  <button>Save</button>
</form>
```

For JavaScript requests, put `<?php echo csrfMetaTag(); ?>` in your layout's `<head>` (new apps already have it) and send the
token in an `X-CSRF-Token` header:
```js
fetch('/dogs/create', {
  method: 'POST',
  headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
  body: new FormData(form)
});
```

When a request's token is missing or wrong, Pooch stops it before the action runs. What the visitor sees depends on
`$config['csrf_failure']`:

- `'403'`, the default: a 403 Forbidden error.
- `'redirect'`, used by new apps: the visitor goes back to the page they came from (a 303), with the flash error "Your session
  expired. Please try again." (set your own with `$config['csrf_failure_message']`). The usual cause is a form left open until
  the session expired, and this lets the visitor simply submit it again. Only the path of the `Referer` header is used,
  never its host, and anything unusual sends the visitor to `/` instead. JSON, XML and JavaScript requests (those sending
  `X-CSRF-Token` or `X-Requested-With`) still get a 403, so your code sees the error.

New apps show flash messages with `<?php echo flashMessages(); ?>` in the layout.

The token is stored in the PHP session (see [Sessions](#sessions)). If no session has started yet, Pooch starts one before the
action runs.

Actions called by other services, such as a payment webhook, can't send a token. List them in the controller and check those
requests another way (for example, by verifying the webhook's signature):
```php
class PaymentsController extends ApplicationController{
  public $csrf_exempt_actions = array('webhook');
  ...
}
```

GET requests are never checked, and every action answers GET by default. So list each action that changes data in
`$post_only_actions`. Otherwise another site could trigger it with a plain link or image, such as
`<img src="https://your-app/dogs/delete/5">`:
```php
class DogsController extends ApplicationController{
  public $post_only_actions = array('create', 'update', 'delete');
  ...
}
```
A GET request to one of those actions gets a 405 response, and the action never runs.

### Showing form errors
Collect a form's errors in an array keyed by field name, and pass it to the view:
```php
$errors = array();
if(trim($_POST['name']) === ''){
	$errors['name'] = 'Enter a name.';
}
if(count($errors) > 0){
	$this->values['errors'] = $errors;
	return;
}
```

In the view, show a summary at the top and each message next to its field. Give each input the id `field-` plus its
key in `$errors`, so the summary's links jump to it:
```php
<?php $errors = isset($view_data['errors']) ? $view_data['errors'] : array(); ?>
<?php echo errorSummary($errors); ?>

<label for="field-name">Name</label>
<input id="field-name" type="text" name="name"<?php echo fieldErrorAttrs($errors, 'name'); ?>>
<?php echo fieldError($errors, 'name'); ?>
```
Messages are escaped for you. Style them with the `error-summary` and `field-error` classes.

## Sessions
Pooch starts PHP sessions with a safe cookie: `HttpOnly` (JavaScript can't read it), `SameSite=Lax` (other sites' forms don't
send it), and `Secure` over HTTPS or when `$config['address']` starts with `https://`. It only accepts a session ID from that
cookie, never from the URL, and refuses IDs the server didn't create.

By default Pooch starts a session only when it needs one: for CSRF protection, or when a view prints `csrfField()`. With
`$config['sessions'] = true` (the default in new apps), it starts one for every request to a controller, before the controller
is built, so `ApplicationController`'s constructor and sign-in libraries can use `$_SESSION`. If your app starts its own session
first, Pooch uses that one.

Some requests should never get a session cookie, such as webhooks that payment services call. List their paths:
```php
$config['sessionless_paths'] = array('/webhooks');
```
Each path covers itself and everything under it (`/webhooks/stripe`, but not `/webhooks-admin`). With `sessions` on, jobs
never get a session either.

To name the session cookie yourself, set `$config['session_name']`. On HTTPS, Pooch adds the `__Host-` prefix, which makes
browsers accept the cookie only from your exact host, over HTTPS, for the whole site, so a neighboring subdomain can't set
it. Changing the name signs everyone out once. An app in a folder shares the host with whatever else runs there, so give it a
name of its own (see [Serving From a Folder](#serving-from-a-folder)).

After a visitor's privileges change (they sign in, sign out, or confirm a second factor), call `regenerateSession()`. It
gives them a new session ID and keeps their session's data, so a session ID someone learned before stops working.

## JSON and XML Responses
Pooch can respond with HTML, JSON or XML from the same action. The response type is chosen from (in order):

1. A `response_type` POST parameter (`html`, `json` or `xml`)
2. A `response_type` query string parameter, e.g. `/dogs?response_type=json`
3. The request's `Accept` header: of `text/html`, `application/json` and `application/xml`, the one with the highest `q` weight
   (the first listed on a tie). A type with `q=0` is never chosen.

Defaults to `html`. For JSON and XML, Pooch sets the correct `Content-Type` header, skips the layout and renders
`views/{controller}/{action}.{type}.php` instead of the normal view:

```php
<?php // views/dogs/index.json.php
echo json_encode($view_data['dogs']);
?>
```

This makes it easy to build an API alongside your HTML pages without writing a second set of controllers.

For an action that only ever answers with JSON, skip the view and call `$this->json($data)` (see
[Controllers](#whats-available-in-a-controller)).

## Requests to Other Services
`PoochHttp` calls other services, such as a payment provider's API or a webhook endpoint:
```php
$response = PoochHttp::post('https://api.example.com/v1/orders', array(
  'json' => array('total' => 1200),
  'headers' => array('Authorization' => 'Bearer '.env('EXAMPLE_API_KEY')),
  'https_only' => true,
));
if($response->ok()){
  $order = $response->json();
}else{
  error_log('Example API said '.$response->status.': '.$response->body);
}
```
`PoochHttp::get($url, $options)`, `PoochHttp::post($url, $options)` and `PoochHttp::request($method, $url, $options)`
return a `PoochHttpResponse`:

| | |
| --- | --- |
| `$response->status` | The status code. Any status (404, 500...) is returned, not thrown. |
| `$response->ok()` | `true` for a 2xx status. |
| `$response->body` | The body, as a string. |
| `$response->json()` | The body decoded from JSON (objects as arrays), or `null` when it isn't JSON. |
| `$response->header('Content-Type')` | A response header, or `null`. |

When there's no response at all (the service can't be reached, a timeout, a response larger than `max_bytes`, or an address
the options refuse), it throws `PoochHttpException`. Catch it wherever a failed call shouldn't stop the page.

| Option | Default | |
| --- | --- | --- |
| `headers` | `array()` | Request headers: name => value. |
| `query` | `array()` | Added to the URL's query string. |
| `json` | | Sent as JSON, with `Content-Type` and `Accept` set to `application/json`. |
| `form` | | Sent as a form (`application/x-www-form-urlencoded`). |
| `body` | | Sent as it is. Set a `Content-Type` header for it. |
| `connect_timeout` | `5` | Seconds to wait for a connection. |
| `timeout` | `30` | Seconds to wait for the whole request. |
| `https_only` | `false` | Refuse `http://` addresses. |
| `public_only` | `false` | Refuse addresses on your server's own network. See below. |
| `redirects` | `0` | How many redirects to follow. By default a redirect is returned as it is. |
| `max_bytes` | `10485760` | The largest response accepted (10 MB). |
| `user_agent` | `Pooch` | The `User-Agent` header. |

Only `http://` and `https://` addresses are accepted, and never with a user name and password in them: send credentials in
a header. When a redirect goes to another site, `Authorization` and `Cookie` headers aren't passed on.

### Addresses users enter
If users can enter the address (a webhook URL, a feed, an image to import), set `public_only`. Otherwise someone could make
your server request `http://localhost/...`, a database on your private network, or the cloud metadata service at
`169.254.169.254`, which hands out credentials. With `public_only`, every address the name points to must be on the public
internet, the connection is made only to those addresses (so the name can't be changed to point elsewhere in between),
and each redirect is checked again. `PoochHttp::isPublicAddress($ip)` checks an IP address the same way.

### In tests
`PoochHttp::fake()` answers requests without the network:
```php
PoochHttp::fake(function($request){
  //$request has 'method', 'url', 'headers' and 'body'
  return array(201, '{"id":7}', array('Content-Type' => 'application/json'));
});
//... run the code that makes the request ...
PoochHttp::fake(null);
```
Throw a `PoochHttpException` from the function to act like a service that can't be reached.

Apps that already have their own `PoochHttp`, `PoochHttpResponse` or `PoochHttpException` class keep using theirs.

## Webhooks and API Requests
Actions that other services call (a payment provider's webhook, an integration that signs in with a password) need more
of the request than a form does. `$this->request()` in a controller, or `PoochRequest::current()` anywhere, has it:
```php
class WebhooksController extends ApplicationController{
  //Other services can't send your CSRF token
  public $csrf_exempt_actions = array('payments');
  public $post_only_actions = array('payments');

  function payments(){
    $request = $this->request();
    $body = $request->body();
    $expected = hash_hmac('sha256', (string)$body, env('PAYMENTS_WEBHOOK_SECRET'));
    if($body === null || !hash_equals($expected, (string)$request->header('X-Signature'))){
      $this->halt(400, 'Bad signature');
    }
    $event = $request->json();
    //...
    $this->halt(200, 'OK');
  }
}
```

| | |
| --- | --- |
| `method()` | `'GET'`, `'POST'`... |
| `query($name)`, `post($name)` | A query string value or form field, or `null`. A parameter sent as an array (`?id[]=1`) is `null` too, so it can't reach code that expects a string. |
| `header($name)` | A request header, or `null`. Names aren't case sensitive, and `Content-Type` and `Content-Length` work too. |
| `headers()` | Every header: lower-case names => value. |
| `body($max_bytes = 1048576)` | The raw body, exactly as sent (what services sign), or `null` when it's larger than `$max_bytes`. |
| `json($max_bytes = 1048576)` | The body decoded from JSON (objects as arrays), or `null`. |
| `basicAuth()` | `array($username, $password)` from HTTP Basic authentication, or `null`. |
| `bearerToken()` | The token from an `Authorization: Bearer` header, or `null`. |

Compare secrets, signatures and passwords with `hash_equals()`, not `==` or `===`, so the time a comparison takes doesn't
give them away.

`basicAuth()` and `bearerToken()` need the `Authorization` header to reach PHP. PHP's built-in server passes it on; under
Apache with PHP-FPM, the `public/.htaccess` from Pooch 1.9 and later passes it on (see [UPGRADING.md](UPGRADING.md)). On nginx,
`fastcgi_params` already does.

`PoochRequest::fromServer($server, $query, $form, $body)` builds a request from `$_SERVER`-style values, for tests.
Apps that already have their own `PoochRequest` class, or a `request()` method in a controller, keep using theirs.

## Assets (CSS, JavaScript and Images)
List your stylesheets and scripts (without extensions) in `assets/css.php` and `assets/js.php`. The files themselves live in
`public/assets/css/` and `public/assets/js/`:

```php
<?php // assets/css.php
$css_files = array(
  'reset',
  'style'
);
?>
```

Then output them in your layout:
```php
<?php echo cssTags(); ?>
<?php echo jsTags(); ?>
```

In **development** each file gets its own tag so you can debug them individually. In **production**, `cssTags()` and `jsTags()` output a
single combined file (`public/assets/css/master{$css_md5}.css` and `public/assets/js/master{$js_md5}.js`), and reads their
names from a `deploy_id.php` file in the app folder. Production won't start without that file.

Build them with the command that comes with Pooch. Run it from the app folder on every deploy, after copying the new code
(see [Deploying a Pooch App](DEPLOYMENT.md#every-deploy)):
```shell
vendor/bin/pooch-build
```
```
Built public/assets/css/master4d89043ea3c12d9a196d171ec0544d1b.css from 1 file
Built public/assets/js/master013d5e43ab7f02c3f6dc6d6e30888da9.js from 1 file
Wrote deploy_id.php
```
It combines the files in the order they're listed in `assets/css.php` and `assets/js.php`, and writes `deploy_id.php` with
their names and a new `$deploy_id`, which `getImage()` adds to image URLs so browsers fetch fresh copies. If a listed file is
missing, it stops with an error and changes nothing. Old combined files are left in place, so pages already open in a
browser keep working; delete them whenever you like.

If you'd rather build assets your own way, `cssTagsForDeploy()` and `jsTagsForDeploy()` print the list of files in load
order.

Images go in `public/assets/img/` and are referenced with `getImage('logo.png')`.

## Scheduled Jobs
Jobs are tasks meant to be run on a schedule (for example, from cron). Put them in the `jobs/` directory. A job named
`send_reminders` lives at `jobs/send_reminders.php` and defines a `SendRemindersJob` class with an `index()` function:

```php
<?php
class SendRemindersJob extends ApplicationController{
  function index(){
    // do the work here
  }
}
?>
```

### Running jobs from cron
Run a job from the app folder with the command that comes with Pooch:
```shell
vendor/bin/pooch-job send_reminders
```

It runs the job exactly as a web request would, without needing the job key, since anyone who can run commands on the server
is trusted. It exits with 0 when the job finishes, and with 1 if the job throws an exception, which it prints (and logs, if PHP
logs to a file). Run it from another folder with `--root=/path/to/app`.

```shell
# crontab: run every night at 2am
0 2 * * * cd /var/www/pound && vendor/bin/pooch-job send_reminders >> /var/log/pound-jobs.log 2>&1
```

### Running jobs over HTTP
If your host can't run commands from cron, request `/jobs/{job_name}` with your `$config['job_key']` instead. Send the key in the
`X-Job-Key` header so it stays out of server logs:

```shell
0 2 * * * curl -s -H "X-Job-Key: YOUR_JOB_KEY" "https://www.example.com/jobs/send_reminders" > /dev/null
```

A `key` query parameter (`/jobs/send_reminders?key=YOUR_JOB_KEY`) still works, but it ends up in access logs. Pooch checks the
key before loading the job file and responds with a 403 if it's wrong. Jobs refuse to run over HTTP while `$config['job_key']`
is empty or still the old placeholder.

## Error Pages
When a controller or action can't be found, Pooch responds with a 404 status and the page set in `$config['404_page']`. Call
`$this->notFound()` in an action to send the same response, for example when there's no record with the ID in the URL. A default
page ships with the framework; point the config option at your own file to customize it.

Outside development, an error your code doesn't catch is written to the error log, and the visitor gets a 500 status with the
page set in `$config['500_page']` (Pooch's own when it's unset). Anything the page had printed before the error is thrown away.
JSON and XML requests get `{"error":"Server error"}` or its XML equivalent instead. In development, PHP's own error output is
shown as before.

## Debugging
When using PHP's built in server, `$this->sendMessageToConsole($anything)` will `var_dump` a value into the terminal running the server
instead of the browser. This is great for inspecting data without breaking your page's output.

In development, `config/config.php` turns on full error reporting and displays errors on the page. In every other environment
errors are logged rather than displayed; Pooch enforces this even if an older config file turns `display_errors` on.

## More to Come
This is just an overview of the inner workings of the Pooch framework. We are working on more detailed documentation.

## In Memory of Emma
<p align="center">
  <img src="assets/pooch-emma.png" alt="Emma" width="160">
</p>

The dog in the Pooch logo is Emma. She was the goodest dog, and passed away in 2024. Pooch is dedicated to her memory.

## License
Pooch is open source software licensed under the [MIT license](LICENSE).
