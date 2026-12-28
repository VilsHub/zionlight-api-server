# Your first endpoint

Add a route, read a value from the URL, then move the code into a controller.

## 1. A route

Open `http/api.php` and add this at the end:

```php
Request::get("/api/greet", function(){
    $name = Request::data()->fromGet("name") ?? "stranger";
    echo json_encode(["message" => "Hello ".$name]);
});
```

```bash
curl "http://localhost:3000/api/greet?name=Ada"
```

```json
{"message":"Hello Ada"}
```

Whatever the handler prints is the response. The content type is JSON unless you send another one.

## 2. A route with a parameter

A segment in braces is a parameter. Put a regular expression in it to accept only the values you expect:

```php
Request::get("/api/square/{^[0-9]+$}", function($number){
    echo json_encode(["result" => $number * $number]);
});
```

`/api/square/12` answers `{"result":144}`. `/api/square/twelve` does not match, so it is a 404.

## 3. A controller

Closures are fine for a line or two. For anything longer, generate a controller:

```bash
php zlight create:controller Greetings
```

Add a method to the new `app/lib/classes/application/controllers/Greetings.php`:

```php
public function show($name){
    if(strlen($name) > 20){
        ErrorHandler::respond(422, "That name is too long", 1001);
        return;
    }
    echo json_encode(["message" => "Hello ".$name]);
}
```

Then name the class and method in the route:

```php
Request::get("/api/greet/{^[a-zA-Z]+$}", "Greetings@show");
```

`/api/greet/Ada` answers the greeting. A name over 20 letters answers status 422 with `{"error":"That name is too long","code":1001}`.

> [!NOTE]
> `ErrorHandler::respond()` sends the error but does not stop your method. Always `return` after it.

## Next

- [Routing](../guides/routing.md) covers patterns, methods and the order of routes.
- [Tasks API](../tutorials/tasks-api.md) builds a full create, read, update and delete API with a database.
