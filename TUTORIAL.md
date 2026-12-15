# Build a Web App with Pooch

This guide walks you through building a complete app with Pooch: a **Dog Pound** that keeps track of the dogs in a
shelter. By the end you'll have an app that can:

- **list** every dog
- **show** one dog's details
- **add** a dog, with form validation
- **edit** a dog
- **delete** a dog
- return the dogs as **JSON** for other programs

Along the way you'll use everything a typical Pooch app needs: a database migration, a controller, views, a layout, a
partial, flash messages, and Pooch's protection against cross-site request forgery (CSRF) and cross-site scripting (XSS).
The last section covers putting the app on a real server.

Every file in this guide is shown in full, so you can copy each one as you go.

## Contents
- [What you need](#what-you-need)
- [1. Create the application](#1-create-the-application)
- [2. Set up the database](#2-set-up-the-database)
- [3. Create the dogs table](#3-create-the-dogs-table)
- [4. Make dogs the home page](#4-make-dogs-the-home-page)
- [5. Add some style](#5-add-some-style)
- [6. The layout](#6-the-layout)
- [7. The controller](#7-the-controller)
- [8. The views](#8-the-views)
- [9. Try it out](#9-try-it-out)
- [10. A JSON API for free](#10-a-json-api-for-free)
- [11. How the app stays safe](#11-how-the-app-stays-safe)
- [12. Put it on a server](#12-put-it-on-a-server)
- [Where to go next](#where-to-go-next)

## What you need
- PHP 8.3 or newer, [Composer](https://getcomposer.org) and curl
- MySQL (or MariaDB) running on your computer

This guide assumes MySQL's local `root` account has no password, which is the default for a fresh install on a
development machine. If yours has one, put it in the two files you'll edit in [step 2](#2-set-up-the-database).

## 1. Create the application
Run the installer from the folder you keep your projects in, and give it the name `pound`:

```shell
curl -fsSL https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/install.sh | bash -s -- pound
```

It creates a `pound` folder, installs Pooch with Composer and copies in a starter app. Start it:

```shell
cd pound
php -S localhost:8000 router.php
```

Open http://localhost:8000 and you'll see Pooch's welcome page:

<img src="assets/tutorial/welcome.png" alt="Pooch's welcome page: a paw print, a greeting, Welcome to Pooch, three next steps and links to this tutorial and the documentation" width="720">

You'll replace it with the list of dogs in [step 4](#4-make-dogs-the-home-page).

Leave the server running in its own terminal window and use a second window for the commands in the rest of this guide.

The [project structure](README.md#project-structure) section of the README explains each folder. The ones you'll work in
are `controllers/`, `views/`, `migrations/`, `config/` and `public/assets/`.

## 2. Set up the database
Create a database called `pound`. Use `utf8mb4` so names can contain any character, including emoji:

```shell
mysql -u root -e "CREATE DATABASE pound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Now tell the app about it. Pooch reads database settings from two files: `config/config.php` for the app, and
`phinx.yml` for migrations.

In `config/config.php`, find the **Database** section at the bottom and change `database_name` to `pound` in the
development settings (the `else` block):

```php
}else{
	$config['db_host'] = 'localhost';
	$config['db_username'] = 'root';
	$config['db_password'] = '';
	$config['db_database'] = 'pound';
}
```

In `phinx.yml`, change `name: database_name` to `name: pound` under `development`:

```yaml
    development:
        adapter: mysql
        host: localhost
        name: pound
        user: root
        pass: ''
        port: 3306
        charset: utf8mb4
        collation: utf8mb4_unicode_ci
```

Leave the production settings alone for now. You'll fill them in at [step 12](#12-put-it-on-a-server).

## 3. Create the dogs table
Pooch uses [Phinx](https://phinx.org) migrations to create and change tables, so every copy of the app (yours, a
teammate's, the server's) gets the same database. Create one:

```shell
vendor/bin/phinx create CreateDogs
```

Phinx creates a file in `migrations/` named with the current date and time, like
`migrations/20261207015429_create_dogs.php`. Open it and replace its contents with:

```php
<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateDogs extends AbstractMigration
{
    public function change(): void
    {
        $this->table('dogs')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('breed', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('age', 'integer', ['null' => true])
            ->addColumn('notes', 'text', ['null' => true])
            ->addTimestamps()
            ->create();
    }
}
```

Each dog has a name, an optional breed, age and notes, and two timestamps (`created_at` and `updated_at`) that
`addTimestamps()` adds and MySQL fills in. Phinx adds an `id` column automatically. Run the migration:

```shell
vendor/bin/phinx migrate
```

## 4. Make dogs the home page
In `config/config.php`, change the root controller so http://localhost:8000 shows the list of dogs instead of the
welcome page:

```php
$config['root_controller'] = 'dogs';
$config['root_action'] = 'index';
```

You won't need the welcome page any more, so delete `controllers/welcome_controller.php` and the `views/welcome/`
folder.

## 5. Add some style
Start with the styles, so each page looks right as soon as you build it (and matches the screenshots in this guide). The
starter app's stylesheet is `public/assets/css/style.css`, already loaded by `cssTags()` in the layout. Replace it with:

```css
body { margin: 0; font-family: system-ui, sans-serif; color: #222; background: #faf8f5; }
header { padding: 16px 24px; background: #5b3a8e; }
header .logo { color: #fff; font-weight: 700; font-size: 20px; text-decoration: none; }
main { max-width: 760px; margin: 0 auto; padding: 24px; }
a { color: #5b3a8e; }
.title { display: flex; align-items: center; justify-content: space-between; }
table { width: 100%; border-collapse: collapse; background: #fff; }
th, td { padding: 10px; border-bottom: 1px solid #e5e0da; text-align: left; }
dt { font-weight: 700; margin-top: 12px; }
dd { margin: 4px 0 0; }
label { display: block; margin-top: 16px; font-weight: 600; }
input, textarea { width: 100%; box-sizing: border-box; padding: 8px; font: inherit; }
.actions { display: flex; gap: 12px; align-items: center; margin-top: 20px; }
.actions form { margin: 0; }
.button, button { padding: 8px 16px; border: 0; border-radius: 6px; background: #5b3a8e; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
button.danger { background: #b3261e; }
.flash { margin: 16px 0; padding: 12px; border-radius: 6px; }
.flash-notice { background: #e3f4e5; }
.flash-error { background: #fbe4e2; }
.error-summary { margin: 16px 0; padding: 12px 16px; border-radius: 6px; background: #fbe4e2; }
.error-summary p { margin: 0 0 8px; }
.error-summary ul { margin: 0; padding-left: 20px; }
.error-summary a { color: #b3261e; }
.field-error { margin: 4px 0 0; color: #b3261e; font-weight: 600; }
input[aria-invalid="true"], textarea[aria-invalid="true"] { border: 2px solid #b3261e; border-radius: 4px; }
```

To add more stylesheets or scripts later, list them in `assets/css.php` and `assets/js.php` (see
[Assets](README.md#assets-css-javascript-and-images)).

## 6. The layout
The layout wraps every page: the `<head>`, a header with the app's name, and any flash message. Replace
`views/layouts/application.php` with:

```php
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Dog Pound</title>
	<?php echo csrfMetaTag(); ?>

	<?php echo cssTags(); ?>
	<?php echo jsTags(); ?>
</head>
<body>
	<header>
		<a class="logo" href="<?php echo getAddress(); ?>/dogs">Dog Pound</a>
	</header>

	<main>
		<?php echo flashMessages(); ?>

		<?php renderView(); ?>
	</main>
</body>
</html>
```

<img src="assets/tutorial/layout-flash.png" alt="The layout around a dog's page: the purple header, and a green flash message after adding a dog" width="720">

*The layout wraps every page. Here it shows the header and the flash message left after adding a dog.*

A few things to notice:

- `csrfMetaTag()` puts the visitor's CSRF token in the page, for JavaScript that needs to send it. Forms get their own
  copy from `csrfField()`, as you'll see.
- `flashMessages()` prints any one-time message the controller left before redirecting, such as "Emma was added to the
  pound." (a `notice`) or "Your session expired. Please try again." (an `error`). Pooch clears them once the page is
  shown. The text is escaped, because a message can include a dog's name, which a visitor typed.
- `renderView()` is where the current page's view goes.
- `getAddress()` returns the app's address (`http://localhost:8000`), so links keep working if the app moves.

## 7. The controller
A controller is a class whose public functions are the pages of your app. Pooch maps each URL to one of them:

| URL | Method | Action | What it does | View |
| --- | --- | --- | --- | --- |
| `/dogs` | GET | `index()` | List all dogs | `views/dogs/index.php` |
| `/dogs/show/5` | GET | `show()` | Show dog 5 | `views/dogs/show.php` |
| `/dogs/new` | GET | `new()` | Empty form | `views/dogs/new.php` |
| `/dogs/create` | POST | `create()` | Save a new dog | `views/dogs/create.php` (only shown if the form has errors) |
| `/dogs/edit/5` | GET | `edit()` | Filled-in form for dog 5 | `views/dogs/edit.php` |
| `/dogs/update/5` | POST | `update()` | Save changes to dog 5 | `views/dogs/update.php` (only shown if the form has errors) |
| `/dogs/delete/5` | POST | `delete()` | Delete dog 5 | none (always redirects) |

The last part of the URL (`5`) is the ID, available as `$this->id`. Create `controllers/dogs_controller.php`:

```php
<?php
class DogsController extends ApplicationController{
	//These actions change data, so they only answer form posts, never links.
	//Pooch also checks the CSRF token on every post.
	public $post_only_actions = array('create', 'update', 'delete');

	//GET /dogs: list every dog
	function index(){
		$this->db->orderBy('name', 'asc');
		$this->values['dogs'] = $this->db->get('dogs');
	}

	//GET /dogs/show/5: one dog
	function show(){
		$this->values['dog'] = $this->findDog();
	}

	//GET /dogs/new: an empty form
	function new(){
		$this->values['dog'] = array('name' => '', 'breed' => '', 'age' => '', 'notes' => '');
		$this->values['errors'] = array();
	}

	//POST /dogs/create: save the new dog
	function create(){
		$dog = $this->dogFromForm();
		$errors = $this->validate($dog);

		if(count($errors) == 0){
			$id = $this->db->insert('dogs', $dog);
			flash('notice', $dog['name'].' was added to the pound.');
			$this->redirect('/dogs/show/'.$id);
		}

		//Something was wrong, so show the form again (views/dogs/create.php)
		$this->values['dog'] = $dog;
		$this->values['errors'] = $errors;
	}

	//GET /dogs/edit/5: the form, filled in
	function edit(){
		$this->values['dog'] = $this->findDog();
		$this->values['errors'] = array();
	}

	//POST /dogs/update/5: save the changes
	function update(){
		$dog = $this->findDog();
		$changes = $this->dogFromForm();
		$errors = $this->validate($changes);

		if(count($errors) == 0){
			$this->db->where('id', $dog['id']);
			$this->db->update('dogs', $changes);
			flash('notice', $changes['name'].' was updated.');
			$this->redirect('/dogs/show/'.$dog['id']);
		}

		//Show the form again with the visitor's changes (views/dogs/update.php)
		$this->values['dog'] = array_merge($dog, $changes);
		$this->values['errors'] = $errors;
	}

	//POST /dogs/delete/5: remove the dog
	function delete(){
		$dog = $this->findDog();

		$this->db->where('id', $dog['id']);
		$this->db->delete('dogs');

		flash('notice', $dog['name'].' was removed from the pound.');
		$this->redirect('/dogs');
	}

	//Private helpers like the ones below can't be reached from a URL

	//The dog whose ID is in the URL, or a 404 if there isn't one
	private function findDog(){
		$this->db->where('id', (int)$this->id);
		$dog = $this->db->getOne('dogs');

		if(!$dog){
			$this->notFound();
		}
		return $dog;
	}

	//The submitted form fields, trimmed. Empty age is stored as NULL.
	private function dogFromForm(){
		$age = $this->postValue('age');

		return array(
			'name'  => $this->postValue('name'),
			'breed' => $this->postValue('breed'),
			'age'   => $age === '' ? null : $age,
			'notes' => $this->postValue('notes'),
		);
	}

	//A text field from the posted form, or '' if it's missing or not text
	private function postValue($key){
		if(isset($_POST[$key]) && is_string($_POST[$key])){
			return trim($_POST[$key]);
		}
		return '';
	}

	//The problems with the dog, keyed by field name. Empty when it can be saved.
	private function validate($dog){
		$errors = array();

		if($dog['name'] === ''){
			$errors['name'] = 'Enter the dog\'s name.';
		}elseif(mb_strlen($dog['name']) > 100){
			$errors['name'] = 'Name must be 100 characters or fewer.';
		}

		if(mb_strlen($dog['breed']) > 100){
			$errors['breed'] = 'Breed must be 100 characters or fewer.';
		}

		if($dog['age'] !== null && (!ctype_digit($dog['age']) || (int)$dog['age'] > 30)){
			$errors['age'] = 'Age must be a whole number from 0 to 30.';
		}

		return $errors;
	}
}
?>
```

How it works:

- **`$post_only_actions`** lists the actions that change data. Pooch refuses GET requests for them with a 405 error, so a
  link or image on another site can't delete a dog. Every POST also has to carry a valid CSRF token. If it's missing or
  wrong (usually because the form sat open until the visitor's session expired), Pooch sends them back to the form with
  "Your session expired. Please try again." Both checks happen before your action runs.
- **Reading:** `$this->db` is a [MysqliDb](https://github.com/ThingEngineer/PHP-MySQLi-Database-Class) connection.
  `where()`, `get()` and `getOne()` build the query, and send values separately from the SQL, so form input can't change
  the query (no SQL injection).
- **Sending data to a view:** anything you put in `$this->values` is available in the view as `$view_data`.
- **Saving:** `create()` and `update()` check the form with `validate()`. If it's fine, they save, leave a flash message
  and redirect, which stops the action. If not, the action carries on and Pooch shows `create.php` or `update.php` with
  the errors and what the visitor typed. `validate()` keys each message by its field's name (`'name'`, `'age'`), so the
  form can show it next to that field.
- **Not found:** `findDog()` calls `$this->notFound()` when there's no dog with that ID. That stops the action and shows
  the 404 page (or a JSON error for JSON requests).
- **Private helpers:** `findDog()`, `dogFromForm()`, `postValue()` and `validate()` are `private`, so they can never be
  reached from a URL. Only public functions are actions.
- **Form input:** `postValue()` only accepts text, so a crafted request that sends an array (`name[]=x`) gets an empty
  value instead of an error.

## 8. The views
Views are plain PHP files that print HTML. Wrap every value that came from a visitor or the database in `h()`, which
escapes it so it can't inject HTML or JavaScript into the page.

### The list
Create `views/dogs/index.php`:

```php
<div class="title">
	<h1>Dogs</h1>
	<a class="button" href="<?php echo getAddress(); ?>/dogs/new">Add a dog</a>
</div>

<?php if(count($view_data['dogs']) == 0){ ?>
	<p>The pound is empty. Add the first dog.</p>
<?php }else{ ?>
	<table>
		<thead>
			<tr><th>Name</th><th>Breed</th><th>Age</th><th></th></tr>
		</thead>
		<tbody>
			<?php foreach($view_data['dogs'] as $dog){ ?>
				<tr>
					<td><a href="<?php echo getAddress(); ?>/dogs/show/<?php echo h($dog['id']); ?>"><?php echo h($dog['name']); ?></a></td>
					<td><?php echo h($dog['breed']); ?></td>
					<td><?php echo h($dog['age']); ?></td>
					<td><a href="<?php echo getAddress(); ?>/dogs/edit/<?php echo h($dog['id']); ?>">Edit</a></td>
				</tr>
			<?php } ?>
		</tbody>
	</table>
<?php } ?>
```

<img src="assets/tutorial/index.png" alt="The list of dogs: a table of names, breeds and ages with Edit links, and an Add a dog button" width="720">

### One dog
Create `views/dogs/show.php`:

```php
<?php $dog = $view_data['dog']; ?>

<h1><?php echo h($dog['name']); ?></h1>

<dl>
	<dt>Breed</dt>
	<dd><?php echo $dog['breed'] === '' ? 'Unknown' : h($dog['breed']); ?></dd>

	<dt>Age</dt>
	<dd><?php echo $dog['age'] === null ? 'Unknown' : h($dog['age']).' years'; ?></dd>

	<dt>Notes</dt>
	<dd><?php echo nl2br(h($dog['notes'])); ?></dd>

	<dt>Arrived</dt>
	<dd><?php echo h(date('F j, Y', strtotime($dog['created_at']))); ?></dd>
</dl>

<div class="actions">
	<a class="button" href="<?php echo getAddress(); ?>/dogs/edit/<?php echo h($dog['id']); ?>">Edit</a>

	<form method="post" action="<?php echo getAddress(); ?>/dogs/delete/<?php echo h($dog['id']); ?>"
		onsubmit="return confirm('Remove this dog from the pound?');">
		<?php echo csrfField(); ?>
		<button type="submit" class="danger">Delete</button>
	</form>

	<a href="<?php echo getAddress(); ?>/dogs">Back to all dogs</a>
</div>
```

<img src="assets/tutorial/show.png" alt="Emma's page: her breed, age, notes and arrival date, with Edit, Delete and Back to all dogs" width="720">

Deleting is a small form rather than a link, because it changes data: it sends a POST with the CSRF token from
`csrfField()`. `onsubmit` asks the visitor to confirm first. `nl2br(h(...))` keeps the line breaks in the notes while
still escaping them.

### The form
The add and edit pages share one form, so put it in a partial: a view other views include. Partials' names start with
`_` by convention. Create `views/dogs/_form.php`:

```php
<?php
$dog = $view_data['dog'];
$errors = $view_data['errors'];

//A dog with an ID already exists, so the form updates it. Otherwise it creates one.
if(isset($dog['id'])){
	$form_action = getAddress().'/dogs/update/'.$dog['id'];
	$cancel_link = getAddress().'/dogs/show/'.$dog['id'];
	$button_text = 'Save changes';
}else{
	$form_action = getAddress().'/dogs/create';
	$cancel_link = getAddress().'/dogs';
	$button_text = 'Add dog';
}
?>

<?php echo errorSummary($errors); ?>

<form method="post" action="<?php echo h($form_action); ?>" novalidate>
	<?php echo csrfField(); ?>

	<label for="field-name">Name</label>
	<input type="text" id="field-name" name="name" maxlength="100" required value="<?php echo h($dog['name']); ?>"<?php echo fieldErrorAttrs($errors, 'name'); ?>>
	<?php echo fieldError($errors, 'name'); ?>

	<label for="field-breed">Breed</label>
	<input type="text" id="field-breed" name="breed" maxlength="100" value="<?php echo h($dog['breed']); ?>"<?php echo fieldErrorAttrs($errors, 'breed'); ?>>
	<?php echo fieldError($errors, 'breed'); ?>

	<label for="field-age">Age (years)</label>
	<input type="number" id="field-age" name="age" min="0" max="30" value="<?php echo h($dog['age']); ?>"<?php echo fieldErrorAttrs($errors, 'age'); ?>>
	<?php echo fieldError($errors, 'age'); ?>

	<label for="field-notes">Notes</label>
	<textarea id="field-notes" name="notes" rows="4"><?php echo h($dog['notes']); ?></textarea>

	<div class="actions">
		<button type="submit"><?php echo h($button_text); ?></button>
		<a href="<?php echo h($cancel_link); ?>">Cancel</a>
	</div>
</form>
```

<img src="assets/tutorial/create-errors.png" alt="The add form after submitting it with no name and an age of 99: a red box above the fields lists both problems, and each message also appears in red under its field, which has a red border" width="720">

*When the form has errors, they're listed at the top and shown under each field.*

The form works out whether it's adding or editing from whether the dog has an `id`. `csrfField()` adds a hidden field with
the visitor's CSRF token, which Pooch checks when the form is posted.

Pooch's form error helpers show the errors from `validate()`:

- `errorSummary($errors)` lists every problem at the top. Each one links to its field, so the visitor can jump straight
  to it. That's why each input's `id` is `field-` plus its name.
- `fieldError($errors, 'name')` shows that field's message under it.
- `fieldErrorAttrs($errors, 'name')` marks the input as invalid and connects the message to it, so screen readers read
  the message along with the field.

They escape the messages for you, and print nothing for a field without an error.

`novalidate` on the form turns off the browser's own checks, which would otherwise stop the form with a pop-up about one
field at a time. The visitor sees the app's messages instead: every problem at once, in the page's style. The `required`,
`maxlength`, `min` and `max` attributes are still worth keeping. Screen readers announce `required`, and `maxlength` still
stops typing at 100 characters.

### Adding and editing
Each page includes the partial. Create `views/dogs/new.php`:

```php
<h1>Add a dog</h1>

<?php includePartial('dogs/_form'); ?>
```

<img src="assets/tutorial/new.png" alt="The empty Add a dog form with Name, Breed, Age and Notes fields" width="720">

Then create `views/dogs/create.php` with **exactly the same contents**. When an added dog has errors, the `create()`
action doesn't redirect, so Pooch shows `create.php`: the same form, now with the errors and the visitor's input.

Create `views/dogs/edit.php`:

```php
<h1>Edit <?php echo h($view_data['dog']['name']); ?></h1>

<?php includePartial('dogs/_form'); ?>
```

<img src="assets/tutorial/edit.png" alt="The Edit Emma form, filled in with her current details, with Save changes and Cancel" width="720">

And `views/dogs/update.php` with **exactly the same contents**, for the same reason.

## 9. Try it out
Open http://localhost:8000 and:

1. The list is empty. Click **Add a dog**.
2. Click **Add dog** without typing anything. The form comes back with "Enter the dog's name." at the top and under the
   Name field. Click the message at the top, and the cursor jumps to the field.
3. Add a dog called `Emma 🐶`, breed `Pittie`, age `4`. You land on her page with a green "was added" message.
   Refresh, and the message is gone. Flash messages show once.
4. Click **Edit**, enter `99` as the age and save. The form shows the error under Age and keeps what you typed.
5. Fix the age and save.
6. Add a dog named `<script>alert(1)</script>`. No alert appears: `h()` shows the name as plain text.
7. Delete that dog from its page.
8. Try http://localhost:8000/dogs/show/999. You get a 404.
9. Try http://localhost:8000/dogs/delete/1 in the address bar. You get a 405 ("This action only accepts POST
   requests"), and Emma is safe.
10. Open **Add a dog**, then delete the `PHPSESSID` cookie in your browser's developer tools, as if your session had
    expired. Submit the form: you're sent back to it with a red "Your session expired. Please try again." and nothing is
    saved.

## 10. A JSON API for free
Pooch can answer the same action with JSON. For JSON, it looks for a view named `{action}.json.php` and skips the layout.
Create `views/dogs/index.json.php`:

```php
<?php echo json_encode($view_data['dogs'], JSON_UNESCAPED_UNICODE); ?>
```

And `views/dogs/show.json.php`:

```php
<?php echo json_encode($view_data['dog'], JSON_UNESCAPED_UNICODE); ?>
```

`JSON_UNESCAPED_UNICODE` keeps characters like 🐶 readable in the output instead of writing them as `\ud83d\udc36`.

Ask for JSON with a `response_type` parameter or an `Accept` header:

```shell
curl "http://localhost:8000/dogs?response_type=json"
curl -H "Accept: application/json" http://localhost:8000/dogs/show/1
```

```json
[{"id":1,"name":"Emma 🐶","breed":"Pittie","age":5,"notes":"","created_at":"2026-12-06 19:55:54","updated_at":"2026-12-06 19:57:30"}]
```

The same actions, database code and 404 handling serve both the web pages and the API.

## 11. How the app stays safe
Most of this is already in place from the code above. Here's what each part protects against:

| Risk | What protects the app |
| --- | --- |
| Another site making a visitor's browser add, change or delete dogs (CSRF) | `csrfField()` in each form and Pooch's token check on every POST. `$post_only_actions` stops GET requests to those actions. |
| A dog's name containing HTML or JavaScript (XSS) | `h()` around every value printed in a view |
| SQL injection through form fields | MysqliDb's `where()`, `insert()` and `update()` send values separately from the SQL |
| Visitors calling helper functions through a URL | Helpers are `private`. Pooch only routes to your controller's public functions. |
| Your config files, `phinx.yml` and `vendor/` being downloaded | Only `public/` is served to visitors |
| Other sites showing your pages in a frame (clickjacking) | Pooch's default security headers |
| Error details leaking to visitors | Pooch only shows errors in development |

## 12. Put it on a server
This step covers the essentials. [Deploying a Pooch App](DEPLOYMENT.md) has more detail and a checklist.

**Web server.** Point the site's document root at the app's `public/` folder. The deployment guide has the details for
[Apache](DEPLOYMENT.md#apache) and [Nginx](DEPLOYMENT.md#nginx-and-other-servers). Use HTTPS.

**A database user for the app.** On the server, create the database and a MySQL user that can only use it. Never use
`root` in production:

```sql
CREATE DATABASE pound CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'pound_app'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP ON pound.* TO 'pound_app'@'localhost';
```

**Production settings.** On the server, in `config/config.php`:

- set `$config['env'] = 'prod';`
- set `$config['address']` in the production block to your site's address, like `https://pound.example.com`

Keep the database password out of your code, where it would end up in git. The production database settings already
read it from the environment (`env('DB_PASSWORD')` and so on), so put them in a `.env` file in the app folder on the
server:

```shell
DB_USERNAME=pound_app
DB_PASSWORD="a-long-random-password"
DB_DATABASE=pound
```

Put a value in quotes if it contains `#` or spaces: without quotes, `#` starts a comment. New apps' `.gitignore` already
leaves `.env` out of git. Make it readable only by the user PHP runs as, for example with `chmod 600 .env`.

Migrations read `phinx.yml`, not `.env`. Set `name: pound` under `production` there, and the user and password to
`'%%PHINX_DBUSER%%'` and `'%%PHINX_DBPASS%%'`, which Phinx fills in from environment variables. Then create the tables:

```shell
PHINX_DBUSER=pound_app PHINX_DBPASS='a-long-random-password' vendor/bin/phinx migrate -e production
```

[Keeping secrets out of your code](DEPLOYMENT.md#keeping-secrets-out-of-your-code) has more on both.

**Combined CSS and JavaScript.** In production, Pooch loads one combined CSS file and one JavaScript file instead of
each file separately, and reads their names from a `deploy_id.php` file in the app folder. The app won't start without
it. Pooch comes with a command that builds them. Run it on every deploy, after copying the new code to the server:

```shell
vendor/bin/pooch-build
```

See [Assets](README.md#assets-css-javascript-and-images) in the README for what it does.

## Where to go next
- The [README](README.md) covers everything Pooch can do, including [custom routes](README.md#custom-routes) (for
  example `/login` instead of `/sessions/login`), [scheduled jobs](README.md#scheduled-jobs) and
  [layouts and partials](README.md#views-and-layouts).
- To add more pages, add another controller and its views the same way. For something like owners who adopt dogs, start
  with a new migration (`vendor/bin/phinx create CreateOwners`) for its table.
- To run the app under a folder of a bigger site, such as `https://example.com/pound`, see
  [Serving From a Folder](README.md#serving-from-a-folder).
- For private files people download, such as adoption papers, see [Sending Files](README.md#sending-files).
- To call other services' APIs, see [Requests to Other Services](README.md#requests-to-other-services). To receive
  their webhooks, see [Webhooks and API Requests](README.md#webhooks-and-api-requests).
- Plugins add more:
  - [pooch_mail](https://github.com/kevinkaske/pooch_mail) sends email.
  - [pooch_images](https://github.com/kevinkaske/pooch_images) handles photo uploads, such as a picture of each dog.
  - [pooch_s3](https://github.com/kevinkaske/pooch_s3) stores private files in S3 or R2.
  - [pooch_signin](https://github.com/kevinkaske/pooch_signin) gives people accounts they can sign in to in more than
    one way. Each way comes from its own plugin:
    [pooch_signin_password](https://github.com/kevinkaske/pooch_signin_password) uses an email address and password,
    [pooch_signin_passwordless](https://github.com/kevinkaske/pooch_signin_passwordless) emails a sign-in link, and
    [pooch_signin_google](https://github.com/kevinkaske/pooch_signin_google) signs in with Google.
  - [pooch_auth0](https://github.com/kevinkaske/pooch_auth0) signs people in with Auth0.
