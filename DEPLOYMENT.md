# Deploying a Pooch App

This guide covers putting a Pooch app on a real server: the web server, HTTPS, the database, production settings, and
what to run on every deploy. For running an app on your own computer, see [Getting Started](README.md#getting-started)
in the README.

## Contents
- [What the server needs](#what-the-server-needs)
- [Web server](#web-server)
- [HTTPS](#https)
- [Database](#database)
- [Production settings](#production-settings)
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

These two files hold your production password. Don't commit it to source control, and make sure your deploy doesn't
overwrite the server's copies. For example, leave them out of what you copy to the server.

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
If your app has [jobs](README.md#scheduled-jobs), add them to the server's crontab. Send the job key in a header, so it
stays out of access logs:
```shell
# Run every night at 2am
0 2 * * * curl -s -H "X-Job-Key: YOUR_JOB_KEY" "https://pound.example.com/jobs/send_reminders" > /dev/null
```

## Checklist
Once, when setting up the server:
- [ ] The document root is `public/` (or Apache serves the app folder and its `.htaccess` sends requests into `public/`)
- [ ] The site is served over HTTPS
- [ ] The database uses `utf8mb4`, with its own MySQL user (not `root`)
- [ ] In `config/config.php`: `env` is `'prod'`, `address` starts with `https://`, the production database settings are
      filled in, and `job_key` is a long random value
- [ ] `phinx.yml` has the same production database settings
- [ ] Production passwords aren't in source control
- [ ] Cron runs any scheduled jobs

On every deploy:
- [ ] `composer install --no-dev`
- [ ] `vendor/bin/phinx migrate -e production`
- [ ] `vendor/bin/pooch-build`

When you update Pooch itself, also see [UPGRADING.md](UPGRADING.md).
