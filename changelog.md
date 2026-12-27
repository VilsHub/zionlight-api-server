# Version 1.1.0

## Added
- JSON error responses, `{"error", "code"}`: 404 for an unknown route, 500 for an error. Details are shown only when `ENVIRONMENT` is `development` or `testing`
- `ErrorHandler::respond($status, $message, $code)` for your own errors, `$code` being an application error code
- Responses are `application/json` by default
- `HEAD` requests are answered by the matching `GET` route
- The database connection opens when the first model is loaded (`DB_APP = true`)

## Fixed
- Boot failure on Linux, caused by the file name case of the `vilshub/*` packages
- Undefined variable warnings on every request, which also stopped the session and CSRF cookie
- Routes not matching when the URL has a query string or a trailing slash
- Dynamic routes matching a URL with one extra segment
- `create:queriesBank` and `create:db` crash
- `create:db` capitalising the name, and refusing the name set in `DB_DATABASE`
- `Request::data()->fromStream($key)` returning the field `name` for every key, and nothing for cleaned numbers, booleans and lists
- `DBAnt` placeholders recognised only after `=`, `VALUES (?)`, `LIKE ?`, `> ?` and `IN (?)` now work
- New classes not visible until `composer dump-autoload` was run by hand
- The `Users` sample controller could not be loaded
- Function arguments, such as passwords, written to the log with an error
- CLI prompts refusing `Y` and `N` in upper case, and looping when input is closed
- `reset:schema` dropping the table without updating the tracker, which also stopped `import:data`
- `export:data` reporting every table as missing
- `Auth` trait and middleware name collision, the trait is now `AuthTrait`

## Changed
- The `vilshub/*` packages (`http`, `dbant`, `validator`, `helpers`, `router`) are now part of the framework, in `app/lib/classes/system/core`. Import their classes in the exact case, such as `vilshub\http\Request`, `vilshub\dbant\DBAnt` and `vilshub\helpers\Style`
- `Router::error()` sends the JSON 404 when no error file is set
- Sample routes work out of the box, and the `zdash` system application is no longer registered by default
- PHP warnings are shown in the terminal only, for the web they go to `logs/logdata.log`

## Upgrading from 1.0.x
- A handler that returns HTML or text must send its own `Content-Type`
- Output is held in memory until the request ends. A handler that streams or sends a large file must first run `while(ob_get_level()) ob_end_clean();`
- A URL without a route, `/` included, is a 404
- A dynamic route does not match a URL with an extra segment anymore
- Remove every `vilshub/*` package from `composer.json`, then run `composer update`. `fromStream($key)` now returns the field asked for, not always `name`
- Take the `db`, `pdo` and `xPDO` keys of `config/app.php`
- In middlewares made with `--from=auth`, change `use Auth;` to `use AuthTrait;`

# Version 1.0.1

Updated composer and readme files

# Version 1.0.0

Forked from ZionLight to become zlight-api-server

## Removed
All Display related features removed, to function as only API server