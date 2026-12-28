# Reading requests

`Request::data()` reads what the client sent: a JSON body, the query string, a form or files.

## Sources

| Method | Reads | Works on |
|---|---|---|
| `fromStream($key)` | One field of a JSON body | Any method |
| `fromGet($key)` | One value of the query string | `GET` |
| `fromPost($key)` | One form field | `POST` |
| `fromFile($key)` | One uploaded file | `POST` |

```php
use vilshub\http\Request;

Request::post("/api/echo", function(){
    $title = Request::data()->fromStream("title");
    $all   = Request::data()->fromStream();
    echo json_encode(["title" => $title, "all" => $all]);
});
```

- A missing value is `null`. So is every field when the body is not valid JSON.
- Without a key you get everything that was sent.
- JSON keeps its types: a field may be a string, number, boolean or list. Check the type before you use it as text.

A form field that carries JSON can be decoded as you read it:

```php
$tags = Request::data()->fromPost("tags", "array"); // '["a","b"]' becomes ["a", "b"]
```

## Clean text

`Request::data("clean")` escapes HTML characters, so `<b>` becomes `&lt;b&gt;`:

```php
$comment = Request::data("clean")->fromStream("comment");
```

Use it only for text you will print in an HTML page as it is.

> [!WARNING]
> Never read passwords with `"clean"`, nor anything you will hash, compare or send on. The text is changed, so `a&b` would no longer be the password the user typed.

Clean input does not protect your SQL. [Placeholders](database.md) do that.

## Uploads

Check a file before you keep it:

```php
use vilshub\http\Request;
use vilshub\validator\Validator;

Request::post("/api/avatar", function(){
    $file      = Request::data()->fromFile("avatar");
    $validator = new Validator;
    $validator->validateInput("avatar", [
        "file"        => "Choose a picture",
        "mimeExt:png" => "The picture must be a PNG",
        "maxSize:2MB" => "The picture must be 2 MB or smaller"
    ], $file);
    if(!$validator->status){
        http_response_code(422);
        echo $validator->errors;
        return;
    }

    $name  = bin2hex(random_bytes(16)).".png";
    $saved = FileSystem::upload($file["tmp_name"], dirname(__DIR__)."/uploads", $name);
    if(!$saved){
        ErrorHandler::respond(500, "The picture could not be saved", 1002);
        return;
    }
    http_response_code(201);
    echo json_encode(["file" => $name]);
});
```

`FileSystem::upload()` returns `true` when the file was moved. It does not create the folder and never replaces an existing file.

> [!TIP]
> Make up the file name yourself, as above, and keep uploads outside `public/`. A name chosen by the client can hold a path or a dangerous extension.

PHP's own limits come first: raise `upload_max_filesize` and `post_max_size` in `php.ini` if larger files must get through.

## The request itself

`Request::$method` is the method and `Request::$uri` the full path with its query string. For a header, use PHP's `$_SERVER`, such as `$_SERVER["HTTP_AUTHORIZATION"]`.
