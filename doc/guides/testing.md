# Testing

A test asks the API for something and checks the answer, so that a later change cannot break it unseen. The tests run with PHPUnit against a private copy of the API, with a database of its own.

## The first test

```bash
php zlight create:test Books
```

This writes `tests/BooksTest.php`. For a route that lists the books and one that adds a book, it could hold:

```php
class BooksTest extends AppTest
{
    protected function setUp(): void {
        $this->emptyTables("books");
    }

    public function testABookIsAdded(){
        $this->json("POST", "/api/books", ["title" => "Dune"])->assertStatus(201);

        $this->assertRow("books", ["title" => "Dune"]);
        $this->get("/api/books")->assertStatus(200)->assertSee("Dune");
    }

    public function testATitleIsNeeded(){
        $this->json("POST", "/api/books", ["title" => ""])->assertStatus(422);

        $this->assertNoRow("books");
    }
}
```

```bash
php zlight test
```

Every method whose name starts with `test` is one test. What you type after `test` goes to PHPUnit, such as `php zlight test --filter Books`.

## The settings of the tests

The first run makes `.env.testing` from your `.env`. It has the same database account, and the name of the database with `_test` at the end. That database is created if the account may do so, and the tables are built from your [schemas](schemas-and-seeding.md).

Your other keys are in the file too, but empty, a second database of your own included, so that no test pays or mails with a live key. Only `APP_KEY` is filled in, with a new key. Fill in a test key where a test needs one. A key that is missing from the file has no value in a test.

After you change a schema, build the tables again:

```bash
php zlight test --fresh
```

> [!WARNING]
> Tests empty tables. They refuse to run when `.env.testing` names the same database as `.env`. No other database is protected, so never point it at one you need.

The tests also have their own [cache](cache.md), sessions and log, `logs/testing.log`. The cache and sessions are in a temporary folder that is removed after the run. Leave `.env.testing` out of version control, as a new project does.

## Send requests

| Call | Sends |
|---|---|
| `$this->get($path)` | A `GET` request |
| `$this->post($path, $fields, $files)` | A form. `$files` maps a field to the path of a file |
| `$this->json($method, $path, $data)` | JSON, with any method, such as `"PUT"` |

Each takes a list of headers as its last value, such as `["Authorization" => "Bearer abc"]`. A redirect is returned, not followed.

## Check the answer

| Call | Passes when |
|---|---|
| `assertStatus(200)` | The status is this one |
| `assertSee($text)`, `assertDontSee($text)` | The text is, or is not, in the answer |
| `assertRedirect("/login")` | It sends the client there |
| `assertJson(["id" => 5])` | The JSON has these values. Others are not looked at |

These can follow each other, as above. For anything else, the answer has `status`, `headers`, `body` and `json()`, and all of [PHPUnit's checks](https://docs.phpunit.de/en/10.5/assertions.html) work too. When a check fails, the message shows what the API answered.

## Sign in

Cookies are kept during one test, so a client that signs in stays signed in. The next test starts as a new client:

```php
public function testAMemberSeesTheAccount(){
    $this->json("POST", "/api/login", ["email" => "ada@example.com", "password" => "secret"])->assertStatus(200);

    $this->get("/api/me")->assertStatus(200)->assertJson(["email" => "ada@example.com"]);
}
```

Add the user to the database first, in `setUp()`.

## Check the database

| Call | Does |
|---|---|
| `emptyTables("books", "authors")` | Removes every row |
| `assertRow($table, $values)` | Passes when a row has these values |
| `assertNoRow($table, $values)` | Passes when none has them. Without values, when the table is empty |
| `countRows($table, $values)` | Returns the number of such rows |
| `db()` | The [database](database.md), to add rows or read them |

## Test a class or a command

`$this->loader` loads your models and services, to test them without a request:

```php
$books = $this->loader->loadModel("books")->since(1900);
$this->assertCount(2, $books);
```

`command()` runs what you would type after `php zlight`, and returns the status and the output:

```php
[$status, $output] = $this->command("clean:uploads --days=7");
$this->assertSame(0, $status);
```

`mails()` lists the [messages](mail.md#test-it) the site would have sent since the test began.

`answer()` and `requests()` stand in for [other services](http-client.md#in-your-tests).

> [!NOTE]
> A method that ends the request, such as one that calls `redirectAndExit()`, would end the tests too. Test it with a request.

## Before a deploy

`php zlight test` ends with status 0 only when every test passes, so a deploy script can stop there. PHPUnit is a development package, and is not on a server installed with `composer install --no-dev`.
