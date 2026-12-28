# Controllers and services

A controller answers the request. A service holds work that more than one controller needs, or that has nothing to do with HTTP.

## Controllers

```bash
php zlight create:controller Books
```

A controller extends `Controller`, which gives every method:

| Property | What it is |
|---|---|
| `$this->loader` | Loads models, services and middlewares |
| `$this->validator` | A fresh [validator](validation.md) |
| `$this->appConfig` | The settings of `config/app.php` |
| `$this->session` | The [session](sessions-and-access.md) helper |
| `$this->request` | The request helper, the same as the `Request` class |

A public method named in a route receives the route's parameters:

```php
public function show($id){
    $book = $this->loader->loadModel("books")->find($id);
    if($book === null){
        ErrorHandler::respond(404, "Book not found", 1001);
        return;
    }
    echo json_encode($book);
}
```

Set the status with PHP's own `http_response_code()`. Without it the answer is 200.

## Services

```bash
php zlight create:service Mailer
```

This makes `MailerService`. Give it a method:

```php
public function welcome($email){
    $headers = ["From" => getAppEnv("MAIL_FROM")];
    return mail($email, "Welcome", "Your account is ready.", $headers);
}
```

Load it by its short name, without the suffix:

```php
$mailer = $this->loader->loadService("mailer");
$mailer->welcome("ada@example.com");
```

## The loader

| Call | Loads |
|---|---|
| `loadModel("books")` | `BooksModel` |
| `loadQueriesBank("books")` | `BooksQueries` |
| `loadService("mailer")` | `MailerService` |
| `loadMiddleware("member")` | `Member` |

Only the first letter is raised, so a name with two words is written `loadModel("bookLoans")` for `BookLoansModel`. Each call makes a new object.

### What a constructor can ask for

The framework builds your classes and fills in their constructors by type. `Loader`, `Request`, `Session` and `Validator` work anywhere, and so do your own controllers, models and middlewares. Services and queries banks are not in the class list, so load those through the loader.

## Traits

`php zlight create:trait Slug` makes `SlugTrait` in `app/lib/traits/application/`. Use it in any class with `use SlugTrait;`.
