# Routing

Routes live in `http/api.php`. Each one names a method, a URL pattern and what answers it, and the first match wins.

## Methods

```php
Request::get("/api/books", "Books@index");
Request::post("/api/books", "Books@create");
Request::put("/api/books/{^[0-9]+$}", "Books@update");
Request::delete("/api/books/{^[0-9]+$}", "Books@remove");
```

A `HEAD` request is answered by the matching `get` route, without the body. There is no helper for `PATCH`: use `PUT`.

The handler is a closure, or `"Controller@method"`. A controller is created only when its route matches.

## Parameters

A segment in braces is a parameter, passed to the handler in order:

```php
Request::get("/api/shelves/{^[a-z]+$}/books/{^[0-9]+$}", function($shelf, $book){
    echo json_encode(["shelf" => $shelf, "book" => (int) $book]);
});
```

| Pattern | Matches |
|---|---|
| `{^[0-9]+$}` | Digits only |
| `{^[a-z]{2}$}` | Exactly two small letters |
| `{slug}` | Any value. A plain name is only a label |

> [!IMPORTANT]
> Start the expression with `^` and end it with `$`. Without them it only has to match somewhere: `{[0-9]+}` accepts `abc1`.

An expression cannot contain `/`, because each parameter is one segment of the URL.

### Encoded values

Parameters arrive as they are in the URL, still encoded, with HTML characters escaped. Decode one that may hold spaces or accents:

```php
Request::get("/api/tags/{tag}", function($tag){
    echo json_encode(["tag" => rawurldecode($tag)]);
});
```

`/api/tags/two%20words` answers `{"tag":"two words"}`.

## Order matters

Only the first matching route runs. Put fixed paths before patterns that would also match them:

```php
Request::get("/api/users/me", function(){ echo json_encode("you"); });
Request::get("/api/users/{name}", function($name){ echo json_encode($name); });
```

The other way round, `/api/users/me` would reach the second route with `me` as the name.

## What counts as a match

- The query string is ignored: `/api/books?page=2` matches `/api/books`.
- A slash at the end is ignored.
- The number of segments must be the same.
- Letter case counts.

## Splitting the file

`http/api.php` is plain PHP, so a large API can keep its routes in several files:

```php
require_once(__DIR__."/books.php");
require_once(__DIR__."/users.php");
```

Each file needs its own `use vilshub\http\Request;` line.

## Calls from another origin (CORS)

A browser app on another domain needs permission. Send the headers at the top of `http/api.php`, so they are on every answer, errors included:

```php
header("Access-Control-Allow-Origin: https://app.example.com");
header("Access-Control-Allow-Credentials: true"); //only when you use sessions
if(Request::$method == "OPTIONS"){
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
    header("Access-Control-Allow-Headers: Content-Type");
}
```

The browser's `OPTIONS` check needs no route: it answers 204 with these headers.
