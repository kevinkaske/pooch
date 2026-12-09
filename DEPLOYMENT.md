# Deploying a Pooch App

This guide covers putting a Pooch app on a real server: the web server, HTTPS, the database, production settings, and
what to run on every deploy. For running an app on your own computer, see [Getting Started](README.md#getting-started)
in the README.

## Contents
- [What the server needs](#what-the-server-needs)
- [Web server](#web-server)
- [Serving from a folder](#serving-from-a-folder)
- [HTTPS](#https)
- [Database](#database)
- [Production settings](#production-settings)
- [Keeping secrets out of your code](#keeping-secrets-out-of-your-code)
- [Every deploy](#every-deploy)
- [Scheduled jobs](#scheduled-jobs)
- [Checklist](#checklist)

## What the server needs
- PHP 8.3 or newer, with the `mysqli` extension
- MySQL or MariaDB
- [Composer](https://getcomposer.org)
- Apache with `mod_rewrite`, or Nginx with PHP-FPM

## Web server
Only the app's `public/` folder should be reachable from the web. Everything else (`config/config.php` with your database
password, `phinx.yml`, `vendor/`, controllers and views) has to stay out of reach.

### Apache
Set your site's document root to the application's `public/` folder. `public/.htaccess` routes requests through
`index.php` and removes `index.php` from the URL. It also blocks hidden files such as `.env`, except `/.well-known/`, which
Let's Encrypt needs.

If your host won't let you change the document root, point it at the application folder instead: the `.htaccess` file
there sends every request into `public/`, so nothing else can be downloaded.

### Nginx and other servers
If you are using a web server besides Apache, set the document root to `public/` and configure it to rewrite the URL and
pass the request through `index.php`. Nginx ignores `.htaccess` files, so its configuration also has to block hidden files
itself. Something like the following works with PHP-FPM (adjust the socket path to your server):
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

## Serving from a folder
To serve the app from a folder of another site, such as `https://www.example.com/portal`, keep the app outside the site's
web directory and make the folder a symbolic link to the app's `public/` folder:
```shell
ln -s ~/apps/portal/public ~/example.com/portal
```
Don't copy the whole app into the web directory: `.env`, `config/config.php` and your code would be downloadable. Through the
link, only `public/` is reachable, and the bundled `public/.htaccess` works as it is (Apache must allow symbolic links with
`Options FollowSymLinks` or `SymLinksIfOwnerMatch`, which most hosts do).

Then tell Pooch about the folder in `config/config.php`. `address` stays the site's origin, with no path:
```php
$config['address'] = 'https://www.example.com';
$config['controller_indent'] = 'portal';
```
Pooch adds `/portal` to every link, redirect and asset URL, and only answers requests inside the folder. Give the app its own
`$config['session_name']`, since its session cookie is shared with the rest of the host. See
[Serving From a Folder](README.md#serving-from-a-folder) in the README.

## HTTPS
Serve production over HTTPS, so logins and session cookies can't be read in transit.
[Let's Encrypt](https://letsencrypt.org) issues free certificates, and both server setups above let it reach
`/.well-known/`.

Use an `https://` address in `$config['address']` (see [Production settings](#production-settings)). Pooch then marks its
session cookie `Secure`, so browsers never send it over plain HTTP.

## Database
Create the database with `utf8mb4`, so it can store any character, including emoji:
```sql
CREATE DATABASE pound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then create a MySQL user just for the app, with a strong password and access to only its own database. Never use `root`
in production:
```sql
CREATE USER 'pound_app'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP ON pound.* TO 'pound_app'@'localhost';
```

You'll put these details in `config/config.php` and `phinx.yml` in the next step.

## Production settings
On the server, in `config/config.php`:

- set `$config['env'] = 'prod';`
- in the production block (`if($config['env'] == 'prod')`), set `$config['address']` to your site's address, like
  `https://pound.example.com`, and fill in the database settings with the database and user you just created
- check that `$config['job_key']` is a long random value. The installer sets one; to make a new one, run
  `php -r 'echo bin2hex(random_bytes(32));'`

Put the same database details under `production` in `phinx.yml`.

With `env` set to `prod`, Pooch logs errors instead of showing them to visitors, and loads one combined CSS file and one
JavaScript file (see [Every deploy](#every-deploy)).

Keep the production password itself out of these files, as the next section shows.

## Keeping secrets out of your code
`config/config.php` and `phinx.yml` are part of your code, so anything written in them ends up in source control. Put
passwords and API keys in environment variables on the server instead.

New apps already read the production database settings that way: `config/config.php` uses `env('DB_HOST')`,
`env('DB_USERNAME')`, `env('DB_PASSWORD')` and `env('DB_DATABASE')`. Set them in your web server's or PHP-FPM's environment,
or in a `.env` file in the app folder on the server:
```shell
DB_USERNAME=pound_app
DB_PASSWORD="a-long-random-password"
DB_DATABASE=pound
```
Keep `.env` out of git (new apps' `.gitignore` already does) and readable only by the user PHP runs as, for example with
`chmod 600 .env`. Real environment variables take priority over the file. For a setting the app can't run without, use
`envRequired('NAME')`, which stops with an error when it's missing instead of running with a wrong value. See
[Environment Variables](README.md#environment-variables) in the README.

`phinx.yml` doesn't read `.env`, but it replaces `%%PHINX_...%%` with environment variables whose names start with `PHINX_`:
```yaml
    production:
        adapter: mysql
        host: localhost
        name: pound
        user: '%%PHINX_DBUSER%%'
        pass: '%%PHINX_DBPASS%%'
```
```shell
PHINX_DBUSER=pound_app PHINX_DBPASS='a-long-random-password' vendor/bin/phinx migrate -e production
```

## Every deploy
Run these from the app folder on the server, each time you copy new code to it:

```shell
composer install --no-dev
vendor/bin/phinx migrate -e production
vendor/bin/pooch-build
```

1. **`composer install --no-dev`** installs the exact library versions in your `composer.lock`.
2. **`vendor/bin/phinx migrate -e production`** applies any new [migrations](README.md#database-migrations) to the
   production database. Migrations that already ran are skipped.
3. **`vendor/bin/pooch-build`** combines the files listed in `assets/css.php` and `assets/js.php` into one CSS and one
   JavaScript file, and writes `deploy_id.php` with their names. In production the app won't start without
   `deploy_id.php`. See [Assets](README.md#assets-css-javascript-and-images) in the README for details.

## Scheduled jobs
If your app has [jobs](README.md#scheduled-jobs), add them to the crontab of the user the app runs as, with
`vendor/bin/pooch-job`. It needs no job key, and cron can email or log anything a failing job prints:
```shell
# Run every night at 2am
0 2 * * * cd /var/www/pound && vendor/bin/pooch-job send_reminders >> /var/log/pound-jobs.log 2>&1
```

If your host can't run commands from cron, request the job over HTTP with the job key in a header, so it stays out of
access logs:
```shell
0 2 * * * curl -s -H "X-Job-Key: YOUR_JOB_KEY" "https://pound.example.com/jobs/send_reminders" > /dev/null
```

## Checklist
Once, when setting up the server:
- [ ] The document root is `public/` (or Apache serves the app folder and its `.htaccess` sends requests into `public/`, or
      the site's folder is a link to `public/` and `controller_indent` names it)
- [ ] The site is served over HTTPS
- [ ] The database uses `utf8mb4`, with its own MySQL user (not `root`)
- [ ] In `config/config.php`: `env` is `'prod'`, `address` starts with `https://`, the production database settings are
      filled in, and `job_key` is a long random value
- [ ] `phinx.yml` has the same production database settings
- [ ] Production passwords are in environment variables or a `.env` file on the server, not in source control
- [ ] Cron runs any scheduled jobs

On every deploy:
- [ ] `composer install --no-dev`
- [ ] `vendor/bin/phinx migrate -e production`
- [ ] `vendor/bin/pooch-build`

When you update Pooch itself, also see [UPGRADING.md](UPGRADING.md).
