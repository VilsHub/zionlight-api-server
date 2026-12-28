# Version 1.1.1

## Fixed
- `redirectAndExit()`, `guard()`, `authorize()` and `CSRF::validateToken()` sending what the handler printed before the check along with the redirect
- `httpTerminate()` leaving out your message for a status other than 403, 404 and 415, and answering 200 for a code that is not a number. A code outside 400 to 599 is now a 500
- `guard()` logging a warning when only one address is given
- `guard()` taking numbers written differently, such as `1e3` and `1000`, for the same value, and crashing on a session value that is a list
- CSRF tokens made from the time, which could be guessed. They are random now

## Added
- Docs for the `Auth` middleware, `create:middleware --from=auth` and `httpTerminate()`

# Version 1.1.0

## Added
- JSON error responses, `{"error", "code"}`: 404 for an unknown route, 500 for an error. Details are shown only when `ENVIRONMENT` is `development` or `testing`
- `ErrorHandler::respond($status, $message, $code)` for your own errors, `$code` being an application error code
- Responses are `application/json` by default
- `redirectAndExit($url)`, redirects and ends the request. `redirect($url)` still lets it go on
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
- `Validator` rules `alphaNum`, `integer`, `fullName`, `float`, `noSpace`, `notIn`, `callBack`, `minSize` and `maxSize` were accepted but never checked. They now work as in vUX `FormValidator`, with these server differences: `callBack` is called with `($validator, $data)`, and sizes are measured from the uploaded file. A `w:` or `s:` message leaves the input valid under these nine rules only
- `Validator` trims before the other rules, so spaces do not satisfy `required`. For a list, `required` needs an upload with a chosen file
- `Validator` file rules accept only a real upload, and `alpha` refuses a line break at the end
- `Validator` messages cut at a colon, "Use digits: 0 to 9" is now kept whole
- `minLength:1` and `maxLength:1` misread as rules without a value
- `DBAnt::batchRun()` leaving its transaction open when a row fails, failing inside a transaction of the caller, and failing on an empty list
- Cleaned input encoded twice, `<b>` is now `&lt;b&gt;` and not `&amp;lt;b&amp;gt;`
- Every route matching a URL was run, now only the first one registered
- `initialize:db` crash. It now connects with the details you give, creates the database when it is missing, and writes `.env` only once that worked, `ENVIRONMENT` and `DB_APP = true` included
- `use:db` crash when the database has to be created, and `use:db` failing when the database in `.env` does not exist
- `use:db` and `create:db` taking `my_app` for an existing `myXapp`
- `DB_PASSWORD = ""` read as two quote characters. One pair of quotes around a whole `.env` value is now left out
- `AuthTrait::verify()` crash. A failed check returns `["status" => false]` only
- `verify()` of the sample `Auth` middleware needing a `Users` model that is not part of the framework. The sample now uses `AuthTrait`, so `verify($id, $password)` works once its table and column names are set
- `Hasher::passwordHashing()->hash()` crash on PHP builds without Argon2
- `authorize()` refusing with plain text and status 200, now a JSON 403, and letting the request go on after its redirect
- `guard()` of the `Auth` middleware and of `AuthTrait` letting the request go on after its redirect, so the protected response was sent to visitors without access. The `Auth` sample answers 403 when no guest address is given
- `httpTerminate()` answering with plain text, now a JSON error
- `.env` is in `.gitignore`, so a new project does not commit its passwords

## Changed
- The `vilshub/*` packages (`http`, `dbant`, `validator`, `helpers`, `router`) are now part of the framework, in `app/lib/classes/system/core`. Import their classes in the exact case, such as `vilshub\http\Request`, `vilshub\dbant\DBAnt` and `vilshub\helpers\Style`
- `Router::error()` sends the JSON 404 when no error file is set
- Sample routes work out of the box, and the `zdash` system application is no longer registered by default
- PHP warnings are shown in the terminal only, for the web they go to `logs/logdata.log`

## Upgrading from 1.0.x
- A handler that returns HTML or text must send its own `Content-Type`
- Output is held in memory until the request ends. A handler that streams or sends a large file must first run `while(ob_get_level()) ob_end_clean();`
- Input that breaks one of the `Validator` rules listed above is now rejected
- Cleaned text is encoded once. Text stored by an earlier version stays encoded twice, so convert it if you compare it with new input, and do not decode cleaned text before printing it in HTML
- Read passwords, and anything you hash or sign, without `"clean"`. A password that was cleaned before hashing and holds `&`, `<`, `>`, a quote or an accented letter does not match its old hash anymore: check the old form too, `htmlspecialchars(htmlentities($password, ENT_QUOTES, "utf-8"))`, or reset it
- Register `/api/user/me` before `/api/user/{id}`, the first matching route answers
- A URL without a route, `/` included, is a 404
- A `.env` value that really starts and ends with a quote needs one more pair around it
- Add `.env` to the `.gitignore` of your project. If it was committed before, run `git rm --cached .env` and change its passwords
- In middlewares copied from the sample `Auth`, replace `guard()` and `authorize()` with the ones in `AuthTrait`, the old ones send the protected response to visitors without access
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