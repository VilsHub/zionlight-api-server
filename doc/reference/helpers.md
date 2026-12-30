# Helpers

Small classes and functions available everywhere, with no `use` line.

## Classes

| Call | Does |
|---|---|
| `ErrorHandler::respond($status, $message, $code)` | Sends a JSON error. `return` after it |
| `Session::set($name, $value)` | Stores a session value |
| `Session::get($name)` | Reads it, or `null` |
| `Session::exist($name)` | Whether it is set |
| `Session::id()` | The session's id |
| `Session::clean()` | Ends the session |
| `Cookie::set($name, $value, $options)` | Sends a cookie. The options are those of PHP's `setcookie()` |
| `Cookie::get($name)`, `Cookie::exist($name)` | Read a cookie |
| `Cache::remember($key, $seconds, $function)` | Keeps the result of slow work. The [cache guide](../guides/cache.md) lists every call |
| `RateLimit::check($name, $limit, $seconds)` | Answers 429 to a visitor who asks too often. See [rate limiting](../guides/rate-limiting.md) |
| `Crypt::encrypt($text, $purpose)`, `Crypt::decrypt($sealed, $purpose)` | Seals text with the key of `.env`, and opens it. See [encryption](../guides/encryption.md) |
| `Paginator::read($db, $sql, $values, $perPage)` | One page of the rows of a query. See [pagination](../guides/pagination.md) |
| `Mail::to($address)->subject($text)->view($name, $data)->send()` | Sends a message. See [mail](../guides/mail.md) |
| `Queue::add($job, $data, $delay)` | Has a worker do slow work later. See [queues and jobs](../guides/queues.md) |
| `Events::fire($event, $data)` | Runs the listeners of an event. See [events](../guides/events.md) |
| `HttpClient::get($url, $query, $options)` | Calls another service, as do `post()`, `put()`, `patch()` and `delete()`. See [calling other services](../guides/http-client.md) |
| `ApiToken::check($can)` | Lets a request with a token go on. See [API tokens](../guides/api-tokens.md) |
| `SocialLogin::start($provider, $name)`, `SocialLogin::finish($provider, $name)` | Sign-in through another site. See [the guide](../guides/social-login.md) |
| `FileSystem::upload($tmpFile, $folder, $name)` | Moves an uploaded file. `true` when it worked. It needs an existing folder and never overwrites |
| `(new FileInfo($path))->mimeType()` | The type of a file, such as `image/png`, from its contents |
| `Hasher::passwordHashing()->hash($password)` | Hashes a password with bcrypt, through PHP's `password_hash()` |
| `Hasher::passwordHashing()->verify($password, $hash)` | Checks a password against its hash |
| `DataParser::inText($text)` | Escapes HTML characters, as `"clean"` does |

## Functions

| Call | Does |
|---|---|
| `getAppEnv("KEY")` | Reads a value of `.env` |
| `t($key, $values)` | A text in the language in use. See [translations](../guides/translations.md) |
| `redirect($url)` | Sends a `Location` header. `return` after it, and never pass it unchecked input |
| `redirectAndExit($url)` | The same, and ends the request, for a check that must stop the handler. Output printed before it is dropped, unless it was already sent |
| `httpTerminate($code, $message)` | Sends a JSON error and ends the request. 403, 404 and 415 have a message of their own, and a code outside 400 to 599 is sent as 500 |
| `pluralizer("task", "s:-1", $count)` | `task` for 0 or 1, `tasks` for more |
| `pp($value)` | Prints a value in detail, in development |
| `dd($value)` | The same, then stops |

`pluralizer()` takes the ending and how many letters to take off first, or `-1` for none. `pluralizer("query", "ies:1", 2)` gives `queries`.

## Globals

Inside a closure or function, `global $app;` gives the running app: `$app->loader`, `$app->config` and, once connected, `$app->db`. Controllers and models have these as properties already.
