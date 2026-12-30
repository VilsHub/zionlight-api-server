# Version 2.0.1

## Added
- An "Examples" section in the documentation, with a complete project to run

## Fixed
- The sign-in sample of the rate limiting guide counts the tries by account. It counted by the email as typed, and an accent in it gave new tries. Change your own code if you copied it

# Version 2.0.0

The framework is now a Composer package, `vilshub/zionlight-core`, shared with Zion Light Web. A project holds only its own files, and `composer update` updates the framework. Routes, classes, schemas and commands work as before, but an existing project has to be moved over once.

## Added
- `composer update vilshub/zionlight-core` updates the framework
- Keys missing from `config/app.php` get their defaults, so an update does not need a new config

## Changed
- `app/init.php` and `zlight` only start the package. The folders `app/assets/templates`, `app/misc`, `app/lib/classes/system`, `app/lib/traits/system` and `app/lib/functions/system` are gone
- The display code left over from Zion Light Web is gone: `create:display`, `setPageTitle()`, `getLoadBase()`, `getDisplayBlock()`, `getFragment()` and `getDisplayFile()` of `$app`, the old methods and settings of `$app->router`, `Route::type()`, `Route::block()`, `Route::dynamicInfo()` and `Route::parseRegex()`, and `displayMaps` of a system application
- `php zlight` shows the version of the core

## Fixed
- `seed:db` with an empty seeder and `build:schema` with an empty schema file ended in PHP errors. They now say what is wrong, as do the schema commands without a database
- The files of a system application inside `app/data/` were not found

## Upgrading from 1.x
From a version before 1.1.0, follow its upgrade steps below first.

1. Commit your project first, so that you can go back. If you changed files of the framework, note the changes: they do not carry over. A class of your own with the name of a [framework class](https://github.com/VilsHub/zionlight-core/tree/master/src) needs another name
2. In `composer.json`, replace `level-2/dice` and `phpmailer/phpmailer` under `require` with `"vilshub/zionlight-core": "^1.0"`. Under `autoload`, remove the `system` folders from `classmap`, and the whole `files` and `exclude-from-classmap` lists
3. Delete `app/assets/templates`, `app/misc`, `app/lib/classes/system`, `app/lib/traits/system` and `app/lib/functions/system`. Keep a certificate or PHP settings of your own from `app/misc` elsewhere
4. Take the new `app/init.php` and `zlight` from the [repository](https://github.com/VilsHub/zionlight-api-server)
5. In `config/app.php`, remove `$miscDir` and the `$miscFiles` list, and set `"miscFiles" => (object) []`. Name only files of your own in it, such as `"db_certificate"`
6. Run `composer update`, then `php zlight`

# Version 1.2.0

## Added
- Your own commands. `php zlight create:command Report` makes a class whose `handle()` runs with `php zlight report`. It reads arguments and options, prints and asks, and ends with a status that cron can read. `php zlight` lists them
- `Cache`: keeps the result of slow work in files for as long as you say, and counts safely when many requests arrive at once. `php zlight clear:cache` empties it
- `RateLimit`: lets a visitor do something only so many times in a while, and answers 429 after that
- `Crypt`: seals text with a key in `.env`, so that a stolen database does not give it away. `php zlight create:key` makes the key
- `Paginator`: reads one page of the rows of a query and counts them all, ready for `json_encode()`
- `Mail`: sends messages through the mail server of `.env`, with a layout, attachments and a plain text version. Without a server they become files in `logs/mail`. `php zlight send:mail` tries it out
- `Queue` and jobs: `Queue::add("SendWelcome", ["id" => 7])` has `php zlight work` do slow work after the visitor got an answer, with new tries when it fails. `php zlight create:job` makes one
- Scheduled tasks: list commands and their times in `config/schedule.php`, and one entry in cron runs them with `php zlight run:schedule`. `php zlight show:schedule` shows what comes next
- `Events`: `Events::fire("order.paid", ["id" => 5])` runs the listeners and jobs that `config/events.php` lists for it. `php zlight create:listener` makes a listener, `php zlight show:events` shows what is missing
- `HttpClient`: calls other services, with a time limit, retries and checked certificates. Tests give the answers themselves and never reach the service
- Translations: `t("welcome", ["name" => "Ada"])` reads the texts of `lang/`, with forms for one or many. `Lang::fromVisitor()` follows the browser
- `ApiToken`: tokens for mobile apps and other servers, stored as hashes, with limits on what they may do and for how long. `php zlight create:tokens` makes the schema
- `SocialLogin`: sign-in with Google, GitHub and others, on the package league/oauth2-client
- `php zlight shell`: runs PHP as you type it, with your project loaded. It needs PsySH
- Tests with PHPUnit: `php zlight create:test Books` and `php zlight test`. They send real requests to a private copy of the API, with the database of `.env.testing`
- Docs for the `Auth` middleware, `create:middleware --from=auth` and `httpTerminate()`
- `zlight` can be called from any folder

## Changed
- A command that fails ends with status 1, where it was 0. This includes `create:db` for a database that exists, `import:data` without its file and a schema that does not build, so check scripts that run these
- `php zlight` no longer starts a session, so a cron job leaves no session files behind

## Fixed
- A project with a package that brings Symfony's `dd()` and `dump()` ended in "Cannot redeclare dd()"
- `redirectAndExit()`, `guard()`, `authorize()` and `CSRF::validateToken()` sending what the handler printed before the check along with the redirect
- `httpTerminate()` leaving out your message for a status other than 403, 404 and 415, and answering 200 for a code that is not a number. A code outside 400 to 599 is now a 500
- `guard()` logging a warning when only one address is given
- `guard()` taking numbers written differently, such as `1e3` and `1000`, for the same value, and crashing on a session value that is a list
- CSRF tokens made from the time, which could be guessed. They are random now

## Upgrading from 1.1.x
1. Take the new `zlight`, `app/init.php`, `app/lib` system files, `app/assets/templates`, `phpunit.xml`, `config/schedule.php` for scheduled tasks, `config/events.php` for events and `lang/` for translations. Add `app/lib/classes/system/testing/` to the `classmap` of `composer.json`, then run `composer dump-autoload -o`. A class of your own named `Command`, `Cache`, `RateLimit`, `Crypt`, `Paginator`, `Mail`, `Queue`, `Job`, `Timetable`, `TaskCommands`, `MoreCommands`, `Events`, `Listener`, `HttpClient`, `HttpResponse`, `Lang`, `ApiToken`, `SocialLogin`, `AppTest`, `Testing`, `OwnCommands`, `JobCommands`, `TestServer` or `TestResponse`, or a function named `t`, needs another name first
2. Take the `cache/` folder with its `.gitignore`, and let the web server's user write to it
3. For the tests, add `.env.testing` and `logs/testing.log` to `.gitignore`, put `"prefer-stable": true` in `composer.json`, and run `composer require --dev "phpunit/phpunit:^9.6 || ^10.5 || ^11.5@stable"`
4. To encrypt, run `php zlight create:key`. It writes `APP_KEY` in `.env`. Keep a copy of the key
5. For mail, run `composer require "phpmailer/phpmailer:^6.10 || ^7.0"`, take the `mails/` folder, add the `MAIL_` keys of `sample.env` to `.env`, and `logs/mail/` to `.gitignore`
6. For API tokens on Apache, take the `Authorization` lines of `public/.htaccess`
7. Optional: add `cacheDir`, `mailsDir`, `mailLogDir`, `jobsDir`, `scheduleFile`, `eventsFile`, `listenersDir`, `langDir`, `language`, `commandsDir` and `commandFileSuffix` to `config/app.php`, as in the sample. Without them the folders are `cache`, `mails`, `logs/mail`, `lang`, and `commands`, `jobs` and `listeners` in `app/lib/classes/application`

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