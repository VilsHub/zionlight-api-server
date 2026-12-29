# Sessions and access

A session starts with every request. Use it to remember who signed in, and a middleware to keep others out.

## Session values

```php
Session::set("user_id", 5);
Session::get("user_id");   // 5, or null when it is not set
Session::exist("user_id"); // true
Session::clean();          // ends the session
```

The cookie lasts as long as `sessionExpiry` in `config/app.php`, 12 hours by default.

## Sign in

Store only a hash of the password, made with PHP's `password_hash()`:

```php
$hash = password_hash($password, PASSWORD_DEFAULT);
```

Then check it when the user signs in. This assumes a `UsersModel` with a `findByEmail()` method that returns the row:

```php
public function signIn(){
    $email    = Request::data()->fromStream("email");
    $password = Request::data()->fromStream("password");
    $user     = is_string($email) ? $this->loader->loadModel("users")->findByEmail($email) : null;

    if($user === null || !is_string($password) || !password_verify($password, $user["password"])){
        ErrorHandler::respond(401, "Wrong email or password", 1003);
        return;
    }

    session_regenerate_id(true);
    Session::set("user_id", $user["id"]);
    Session::set("role", $user["role"]);
    echo json_encode(["id" => $user["id"]]);
}
```

- `session_regenerate_id()` gives the session a new id, so one planted before the sign-in is useless.
- [Limit the tries](rate-limiting.md#protect-the-sign-in), or a program can guess passwords all day.
- Use one message for both mistakes. Otherwise it tells a stranger which emails have accounts.

## Keep a route for signed-in users

```bash
php zlight create:middleware Member
```

Give it a method that answers the refusal itself and says whether to go on:

```php
public function check(){
    if(Session::exist("user_id")) return true;
    ErrorHandler::respond(401, "Sign in first", 1004);
    return false;
}
```

Middlewares do not run by themselves. Call one at the start of a method:

```php
public function show(){
    if(!$this->loader->loadMiddleware("member")->check()) return;
    echo json_encode(["id" => Session::get("user_id")]);
}
```

To guard every method of a controller, call it at the top of each. A check in the constructor cannot stop the method from running.

## Roles and permissions

`config/authorization.php` maps each permission to the roles that hold it:

```php
<?php
return [
    "delete-book" => ["admin"],
    "edit-book"   => ["admin", "editor"]
];
```

Add a check to the same middleware:

```php
public function can($permission){
    global $config;
    if(in_array(Session::get("role"), $config->permissions[$permission] ?? [], true)) return true;
    ErrorHandler::respond(403, "You are not allowed to do that", 1005);
    return false;
}
```

A permission that is not listed is refused, so a typing mistake never opens a door.

## The ready-made Auth middleware

A new project has `middlewares/Auth.php`, which does the usual checks for you. Set your table and columns in its constructor:

```php
$this->schemaData["tableName"]           = "users";
$this->schemaData["columns"]["id"]       = "email";
$this->schemaData["columns"]["password"] = "password";
```

The `id` column is the one users sign in with. The password column holds a hash made with `password_hash()`. For a second kind of user, make another one with `php zlight create:middleware Staff --from=auth`.

Sign a user in:

```php
$auth   = $this->loader->loadMiddleware("auth");
$result = $auth->verify(Request::data()->fromStream("email"), Request::data()->fromStream("password"));

if(!$result["status"]){
    ErrorHandler::respond(401, "Wrong email or password", 1003);
    return;
}

session_regenerate_id(true);
$auth->allow(["user_id" => $result["id"], "role" => "editor"]);
```

`allow()` stores each pair in the session. `verify()` gives back the row's column named `id`, or the sign-in value when the table has none. Read the real role from your own model.

Then keep others out:

```php
global $config;
$auth->guard("role", "admin", []);
Auth::authorize($config->permissions, "edit-book", Session::get("role"));
```

| Call | Goes on when | Otherwise |
|---|---|---|
| `guard($key, $value, $urls)` | The session value `$key` equals `$value`, in any letter case | A JSON 403, or a redirect to `$urls[0]` when it is set |
| `Auth::authorize($permissions, $name, $role, $url)` | The role holds the permission | A JSON 403, or a redirect to `$url` when it is set. A permission that is not listed is a 500 |

Both end the request when they refuse, so no `return` is needed.

> `guard()` also ends the session of a signed-in user whose value differs. Use `authorize()` to refuse one action and leave them signed in.

With `$urls[1]` set, `guard()` sends the users who match to that address. Use it on a sign-in route, to skip it for those already signed in.

## Harden the cookie

Set these in `php.ini` on a live server:

```ini
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = Lax
session.use_strict_mode = 1
```

`Lax` stops other sites from sending your users' cookie with a `POST`, `PUT` or `DELETE`. An app on a different site than its API needs `None` instead, and then its own protection against forged requests, such as checking the `Origin` header.

## The other direction: tokens

For mobile apps or other servers, send a token in a header instead and look it up:

```php
$header = $_SERVER["HTTP_AUTHORIZATION"] ?? "";
$token  = str_starts_with($header, "Bearer ") ? substr($header, 7) : null;
```

Store a hash of each token (`hash("sha256", $token)`), never the token itself. Apache needs `CGIPassAuth On` with PHP-FPM, or it drops this header.
