# Installation

Create a project with Composer, start the built-in server and check that it answers.

## Requirements

| Needed | Why |
|---|---|
| PHP 8.0 or later | The framework's language level |
| [Composer](https://getcomposer.org) | Installs the project, and refreshes the class list when you add classes |
| The `pdo_mysql` extension and a MySQL server | Only for a project that uses a database |
| The `fileinfo` extension | Only for the `mimeExt` validation rule |
| The `openssl` extension | Only for [encryption](../guides/encryption.md) |

## 1. Create the project

```bash
composer create-project --prefer-dist vilshub/zionlight-api-server tasks-api dev-master
cd tasks-api
```

> [!IMPORTANT]
> Keep `dev-master` at the end. Without it Composer installs v1.0.1, which does not start on Linux and does not match these pages.

## 2. Start the server

Run every `php zlight` command from the project's root folder.

```bash
php zlight shine:@3000
```

It serves the project on `http://localhost:3000` until you press <kbd>Ctrl</kbd> + <kbd>C</kbd>.

## 3. Check it

A new project comes with a few sample routes:

```bash
curl http://localhost:3000/api/sample
```

```json
{"message":"Zion Light API server is running"}
```

A URL without a route answers `{"error":"Route not found","code":404}`. That includes `/`, so an error in the browser at the root address is normal.

## 4. Name your app

Set `appName` in `config/app.php`. It becomes part of the session cookie's name, so two apps on one domain need different names. Use letters, digits, `-` and `_` only.

```php
"appName" => "TasksApi",
```

## Connect a database

Skip this if your API needs none. Run the wizard and answer its questions:

```bash
php zlight initialize:db
```

It connects with your answers, creates the database if it is missing, and then saves them in `.env`. To do it by hand instead, edit `.env`:

```ini
DB_APP       =  true
DB_HOST      =  127.0.0.1
DB_USER      =  root
DB_PASSWORD  =  secret
DB_DATABASE  =  tasks_api
DB_CHARSET   =  utf8mb4
```

Then create the database and check the connection:

```bash
php zlight create:db tasks_api
php zlight current:db
```

With `DB_APP = true`, every command except `initialize:db`, `create:db` and `use:db` connects to the database first, so create it before running the others.

## Next

Write [your first endpoint](first-endpoint.md), or read about every [setting](../guides/configuration.md).
