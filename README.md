<p align="center">
  <img src="assets/pooch-logo.png" alt="Pooch PHP Framework" width="320">
</p>

<p align="center">
  A simple, lightweight MVC framework for PHP.<br>
  <a href="https://kevinkaske.github.io/pooch/">Pooch project website</a>
</p>

# Pooch
A simple lightweight PHP framework. I created Pooch while building [Where I Give](http://whereigiveapp.com/), an application
to make it easy for non-profit organizations to receive donations online.

**New to Pooch?** [Build a Web App with Pooch](TUTORIAL.md) walks you through a complete app, step by step: a database
table, a controller, views, forms with validation, and adding, editing and deleting records.

## Table of Contents
- [Tutorial: Build a Web App with Pooch](TUTORIAL.md)
- [About](#about)
- [Requirements](#requirements)
- [Installation](#installation)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Routing](#routing)
- [Controllers](#controllers)
- [Views and Layouts](#views-and-layouts)
- [Forms and CSRF Protection](#forms-and-csrf-protection)
- [JSON and XML Responses](#json-and-xml-responses)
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
Applications created before the `public/` folder existed serve their whole folder, including `phinx.yml` and `vendor/`. To
move one over:

1. Create a `public/` folder. Move `index.php`, `.htaccess` and the `assets/css/`, `assets/js/` and `assets/img/` folders into
   `public/` (as `public/assets/css/` and so on). Leave `assets/css.php` and `assets/js.php` where they are.
2. In `public/index.php`, change `define('ROOT', dirname(__FILE__));` to `define('ROOT', dirname(__DIR__));`.
3. Copy the new `router.php`, the root `.htaccess` and `public/.htaccess` from `vendor/kevinkaske/pooch/setup/base/`.
4. Point your web server's document root at `public/`, and have your deploy script write the combined CSS and JavaScript files
   to `public/assets/`.
5. Set `$config['job_key']` to a long random value (for example the output of `php -r 'echo bin2hex(random_bytes(32));'`).
   Jobs no longer run with the old placeholder key, in any environment.
6. Turn on [CSRF protection](#forms-and-csrf-protection): add `<?php echo csrfField(); ?>` to every form that posts to your app
   and `<?php echo csrfMetaTag(); ?>` to your layout's `<head>`, then set `$config['csrf_protection'] = true;`. It stays off
   until you set it, so older forms keep working while you update them.
7. Raise `$config['password_options']` to `['cost' => 12]`. Existing hashes keep working; to upgrade them, call
   `password_needs_rehash()` after a successful `password_verify()` and save a new hash when it returns true.
8. Check calls to `$this->redirect()` that send visitors to another site. They now need `true` as a second argument (see
   [Redirects](#redirects)).
9. Replace `"minimum-stability": "dev"` in your `composer.json` with the requirements shown in
   [Manual Installation](#manual-installation), then run `composer update`.
10. List each action that changes data in its controller's `$post_only_actions`, so it can't be triggered by a link (see
    [Forms and CSRF Protection](#forms-and-csrf-protection)).
11. Copy the current `public/.htaccess` from `vendor/kevinkaske/pooch/setup/base/` again whenever you update Pooch. The
    current one lets Let's Encrypt reach `/.well-known/` and never lists folders.
12. Set `charset: utf8mb4` and `collation: utf8mb4_unicode_ci` in both environments of `phinx.yml`. Pooch now connects with
    `utf8mb4`, but tables created as `utf8` still can't store emoji. Convert each one with
    `ALTER TABLE dogs CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` (back up first).

## Getting Started
This section covers the basics. For a complete walkthrough that builds a working app to list, view, add, edit and delete
records, see [Build a Web App with Pooch](TUTORIAL.md).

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

#### Apache
Set your site's document root to the application's `public/` folder. `public/.htaccess` routes requests through index.php and
removes index.php from the URL.

If your host won't let you change the document root, point it at the application folder instead: the `.htaccess` file there
sends every request into `public/`, so nothing else can be downloaded.

#### Nginx and Other Servers
If you are using a webserver besides Apache, set the document root to `public/` and configure it to rewrite the URL and pass
the request through index.php. Nginx ignores `.htaccess` files, so its configuration also has to block hidden files itself.
Something like the following works with PHP-FPM (adjust the socket path to your server):
```nginx
root /var/www/pound/public;
index index.php;

# Never serve hidden files such as .env or .htaccess, but allow /.well-known/ for Let's Encrypt
location ~ /\.(?!well-known/) {
    deny all;
}

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    try_files $uri =404;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
}
```

### Database Setup
We are now ready to hook the database up. You can either use a GUI tool like MySQL Workbench or the MySQL CLI. To create a DB named
"pound" using the CLI type the following:
```shell
mysql -u root -p
CREATE DATABASE pound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

You will then need to update the config files to point at this new database. Update the database connection details in both
config/config.php and phinx.yml files.

The development settings use MySQL's local `root` account for convenience. For production, create a MySQL user just for your
app, with a strong password and access to only its own database, and put it in the production blocks of both files:
```sql
CREATE USER 'pound_app'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP ON pound.* TO 'pound_app'@'localhost';
```

### Database Migrations
Database migrations give you a way of keeping track of changes to your database schema in source control. This way you can keep your
various database environments in sync.

Let's create a table for our new dog pound app called "dogs". We use the following command to create a migration:
```shell
php vendor/bin/phinx create CreateDogs
```

This will create a file in the migrations folder with a time stamp and the name CreateDogs. This will look something like
20151113201209_create_dogs.php. You will then need to edit the contents of the file. You can find more information on how
the Phinx migration files work [here](https://book.cakephp.org/phinx/0/en/index.html). For now we will just edit the file to look like the
following:
```php
<?php
use Phinx\Migration\AbstractMigration;

class CreateDogs extends AbstractMigration{
  public function change(){
    $dogs = $this->table('dogs');
    $dogs->addColumn('name', 'string')
         ->addColumn('age', 'string')
         ->save();
  }
}
?>
```

Now let's run this migration and add the "dogs" table to the database. Run `php vendor/bin/phinx migrate` from the command line to run
this migration.

### Controllers and Views
We now have a place to store the dogs that are in the dog pound. How are we going to allow people to view, add, and update these dogs?
We need to create a dogs controller and views to go along with it.

Create a blank text document at controllers/dogs_controller.php. In this file put the following code:
```php
<?php
class DogsController extends ApplicationController{
  function index(){
    //Create an array to hold values to pass to view
    $values = array();

    //Get all of the dogs in DB
    $values['dogs'] = $this->db->get("dogs");

    //Send array to view
    $this->values = $values;
  }
}
?>
```

Create a blank text document at views/dogs/index.php with the following code:
```php
<?php
  foreach ($view_data['dogs'] as $dog) {
    echo h($dog['name']).'<br>';
  }
?>
```

Now manually adding a new record (through a tool like Sequel Pro or MySQL Workbench) to the database table will make it appear
when you navigate to http://localhost:8000/dogs.

## Configuration
All application configuration lives in `config/config.php` in the global `$config` array.

| Option | Description |
| --- | --- |
| `$config['env']` | `'dev'` or `'prod'`. Controls asset handling, error display and which address block is used. Error details are only shown on the page in `'dev'`; in any other environment Pooch logs them instead. |
| `$config['address']` | The base URL of your application (e.g. `http://localhost:8000`). Used to build links, asset URLs and redirects. Set separately in the dev and prod blocks. Use `https://` in production. |
| `$config['controller_indent']` | Use when your app does not live at the root of the server (e.g. `http://localhost/example`). Set it to the subdirectory name as a string (`'example'`, or `'apps/example'` for several levels), or to `true` together with `$config['controller_indent_directory']`. Set to `false` when the app is at the server root. |
| `$config['controller_indent_directory']` | The subdirectory name used when `controller_indent` is `true`. |
| `$config['root_controller']` / `$config['root_action']` | The controller and action called for `/`. Defaults to `welcome` / `index`. |
| `$config['404_page']` | Path (relative to the app root) of the page shown when a controller or action can't be found. |
| `$config['job_key']` | Secret key required to run [scheduled jobs](#scheduled-jobs) in every environment. The installer sets a random one; jobs refuse to run while it is empty or still the old placeholder. |
| `$config['password_options']` | Options you can pass to PHP's `password_hash()`. New apps use `['cost' => 12]`; don't go lower. |
| `$config['security_headers']` | Pooch sends headers that stop other sites showing your pages in a frame (clickjacking), stop browsers guessing content types, limit the `Referer` sent to other sites, and remove the `X-Powered-By` header that names your PHP version. Set to `false` to turn them off, for example if your app must be embedded in another site. You can also replace any one of them with your own `header()` call. |
| `$config['csrf_protection']` | When `true`, POST, PUT, PATCH and DELETE requests need a valid CSRF token (see [Forms and CSRF Protection](#forms-and-csrf-protection)). On in new apps; off when the setting is missing. |
| `$config['db_host']`, `db_username`, `db_password`, `db_database` | MySQL connection details, set separately for production and development. Production should use a dedicated MySQL user, never `root` (see [Database Setup](#database-setup)). |
| `$config['db_port']`, `db_socket` | Optional. A port other than 3306, or a Unix socket path, for the MySQL connection. |
| `$config['db_charset']` | Optional. The connection's character set. Defaults to `utf8mb4`, which stores every Unicode character including emoji. MySQL's older `utf8` can't, and saving such text with it fails with an error. |

The config file also sets the timezone, locale and PHP error reporting. You are free to add your own application specific
options under the "Custom Application Specific Options" section; `$config` is available in every controller (`$this->config`) and view.

If you need to load libraries that aren't managed by composer, include them from `lib/autoload.php`.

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

Custom routes are matched exactly against the URL path (trailing slashes are ignored). When `controller_indent` is set, the indent
directory is automatically prepended, so you don't need to include it in your routes.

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
| `$this->query_string` | Parsed query string values. |
| `$this->response_type` | `'html'`, `'json'` or `'xml'` (see [JSON and XML Responses](#json-and-xml-responses)). |
| `$this->redirect($url, $allow_external = false)` | Sends a redirect and stops execution. Flash messages are kept for the next request. See [Redirects](#redirects). |
| `$this->halt($status, $message)` | Sends a status code and message and stops without rendering the view. |
| `$this->notFound()` | Responds with a 404 and stops without rendering the view. HTML requests get your [error page](#error-pages); JSON and XML requests get a short error in that format. Use it when the record a URL asks for doesn't exist. |
| `$this->csrf_exempt_actions` | Actions in this controller that skip the CSRF check (see [Forms and CSRF Protection](#forms-and-csrf-protection)). |
| `$this->post_only_actions` | Actions that change data. They answer only POST, PUT, PATCH or DELETE requests, with a 405 for GET (see [Forms and CSRF Protection](#forms-and-csrf-protection)). |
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

### Redirects
`$this->redirect('/dogs')` sends the visitor to a path in your app. Full URLs on your app's own address
(`$config['address']`) work too.

To protect against open redirects, Pooch won't send visitors to another site unless you pass `true` as the second argument.
Do that only for addresses you chose yourself, never for one taken from the request:
```php
$this->redirect('https://checkout.stripe.com/...', true);
```
A refused redirect goes to your app's home page instead, and a message explaining why is written to the error log.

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
| `renderView()` | Renders the current action's view (call this from your layout). |
| `includePartial($path)` | Includes `views/{$path}.php`. |
| `getAddress()` | Returns the application's base address, including the controller indent directory if one is set. Use it to build links: `<a href="<?php echo getAddress(); ?>/dogs">`. |
| `getPath($path)` | Returns `$config['address']` joined with `$path`. |
| `getImage($name)` | Returns the URL for an image in `assets/img/`. In production a deploy ID is appended for cache busting. |
| `cssTags()` / `jsTags()` | Output the `<link>` and `<script>` tags for your assets. |
| `getValueIfExists($val)` | Returns the value, or an empty string if it isn't set. |

## Forms and CSRF Protection
Cross-site request forgery (CSRF) is when another website makes a visitor's browser send a request to your app, for example a
hidden form that deletes their account. With `$config['csrf_protection']` set to `true` (the default in new apps), every POST,
PUT, PATCH and DELETE request must include a secret token tied to the visitor's session, or Pooch responds with a 403.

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

The token is stored in the PHP session. If your app doesn't start a session in its `ApplicationController` constructor, Pooch
starts one before each action runs, with an `HttpOnly`, `SameSite=Lax` cookie (also `Secure` over HTTPS or when
`$config['address']` starts with `https://`). That session also makes [flash messages](https://github.com/kevinkaske/flash)
work. With CSRF protection off, start the session yourself (`session_start()` in `ApplicationController`) before using flash
messages.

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

## JSON and XML Responses
Pooch can respond with HTML, JSON or XML from the same action. The response type is chosen from (in order):

1. A `response_type` POST parameter (`html`, `json` or `xml`)
2. A `response_type` query string parameter, e.g. `/dogs?response_type=json`
3. The request's `Accept` header (`text/html`, `application/json` or `application/xml`)

Defaults to `html`. For JSON and XML, Pooch sets the correct `Content-Type` header, skips the layout and renders
`views/{controller}/{action}.{type}.php` instead of the normal view:

```php
<?php // views/dogs/index.json.php
echo json_encode($view_data['dogs']);
?>
```

This makes it easy to build an API alongside your HTML pages without writing a second set of controllers.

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

Build them with the command that comes with Pooch. Run it from the app folder on every deploy, after copying the new code:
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

Jobs are run by requesting `/jobs/{job_name}` with your `$config['job_key']`, in every environment. Send it in the `X-Job-Key`
header so it stays out of server logs:

```shell
# crontab: run every night at 2am
0 2 * * * curl -s -H "X-Job-Key: YOUR_JOB_KEY" "https://www.example.com/jobs/send_reminders" > /dev/null
```

A `key` query parameter (`/jobs/send_reminders?key=YOUR_JOB_KEY`) still works, but it ends up in access logs. Pooch checks the
key before loading the job file and responds with a 403 if it's wrong. Jobs refuse to run while `$config['job_key']` is empty or
still the old placeholder.

## Error Pages
When a controller or action can't be found, Pooch responds with a 404 status and the page set in `$config['404_page']`. Call
`$this->notFound()` in an action to send the same response, for example when there's no record with the ID in the URL. A default
page ships with the framework; point the config option at your own file to customize it.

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
