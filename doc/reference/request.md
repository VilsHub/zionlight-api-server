# Request and Route

The full list of what `Request` offers. [Routing](../guides/routing.md) and [Reading requests](../guides/requests.md) show it in use.

```php
use vilshub\http\Request;
```

## Routes

```php
Request::get($pattern, $handler);
Request::post($pattern, $handler);
Request::put($pattern, $handler);
Request::delete($pattern, $handler);
```

| Argument | Meaning |
|---|---|
| `$pattern` | The full path, such as `/api/books/{^[0-9]+$}` |
| `$handler` | A closure, or `"Controller@method"` |

The route's parameters are passed to the handler in order, as strings.

`Route::$matched` is `true` once a route has run. Code after your last route can use it.

## Request data

`Request::data()` returns a reader. `Request::data("clean")` returns one that escapes HTML characters in text.

| Method | Returns |
|---|---|
| `fromStream($key)` | A field of the JSON body |
| `fromStream()` | The whole decoded body, never cleaned |
| `fromGet($key)` | A query string value, on `GET` requests |
| `fromGet()` | The whole query string, never cleaned |
| `fromPost($key)` | A form field, on `POST` requests |
| `fromPost($key, "array")` | A form field holding JSON, decoded |
| `fromPost()` | The whole form, never cleaned |
| `fromFile($key)` | One entry of PHP's `$_FILES` |
| `fromFile()` | All of `$_FILES` |

A missing value is `null`.

## Properties

| Property | Holds |
|---|---|
| `Request::$method` | `GET`, `POST` and so on. A `HEAD` request reads as `GET` |
| `Request::$uri` | The path with its query string |
| `Request::$id` | The first segment of the path, such as `api` |
