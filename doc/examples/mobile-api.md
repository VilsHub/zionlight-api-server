# Backend of a mobile app

An API for an app that keeps track of expenses. People sign up, stay signed in on each phone with a token, and see only their own rows.

[Get the code](https://github.com/VilsHub/zionlight-examples/tree/master/mobile-api)

## What it shows

| Part | Where |
|---|---|
| A token for each phone, and a list to sign one out | `controllers/Accounts.php`, `controllers/Devices.php` |
| Limits on all requests, and stricter ones on signing in | `http/api.php`, `controllers/Accounts.php` |
| Rows that only their owner can reach | `queries/ExpensesQueries.php` |
| JSON that is checked before it is stored | `controllers/Expenses.php` |
| A list that comes in pages | `models/ExpensesModel.php` |
| Old tokens removed every night | `config/schedule.php` |
| Tests of all this | `tests/MobileTest.php` |

The class folders are in `app/lib/classes/application`.

## Run it

You need PHP 8.0 or later with `pdo_mysql`, Composer and a MySQL server. In the folder `mobile-api`:

```bash
composer install
cp sample.env .env
```

Put your database account in `.env`, then make the database and its tables:

```bash
php zlight create:db mobile_api
php zlight build:schema -n
php zlight shine:@3000
```

## Try it

Sign up as the app would, in another terminal:

```bash
curl -X POST -d '{"name":"Ada","email":"ada@example.com","password":"correct horse","device":"Tablet"}' http://localhost:3000/api/users
```

```json
{"token":"zl_1_93f3d949..."}
```

The app stores the token and sends it with every request. Put yours in place of `TOKEN`:

```bash
curl -X POST -H "Authorization: Bearer TOKEN" -d '{"cents":450,"note":"Coffee","spent_on":"2026-12-30"}' http://localhost:3000/api/expenses
curl -H "Authorization: Bearer TOKEN" http://localhost:3000/api/expenses
```

```json
{"data":[{"id":1,"cents":450,"note":"Coffee","spent_on":"2026-12-30"}],"page":1,"pages":1,"perPage":20,"total":1}
```

| Request | Does | Answers |
|---|---|---|
| `POST /api/users` | Signs up and gives a token | 201, 422 or 429 |
| `POST /api/login` | Gives a token to another phone | 200, 401 or 429 |
| `POST /api/logout` | Ends this token | 204 |
| `GET /api/me` | Says who is signed in | 200 |
| `GET /api/devices` | Lists the phones that are signed in | 200 |
| `DELETE /api/devices/1` | Signs one of them out | 204, or 404 |
| `GET /api/expenses?page=2` | Lists the expenses, newest first | 200 |
| `POST /api/expenses` | Adds one | 201, or 422 |
| `DELETE /api/expenses/1` | Removes one | 204, or 404 |

All but the first two answer 401 without a token that works. Any request answers 429 after 120 in a minute from one visitor.

## A token for each phone

Signing up and signing in both end here:

```php
private function giveToken($user){
    $device = mb_substr($this->text("device"), 0, 25) ?: "Unknown device"; //a name holds 100 bytes
    echo json_encode(["token" => ApiToken::create((int) $user, $device, ["*"], self::DAYS)]);
}
```

It works for 90 days, then the app asks for the password again. The token carries the name of the phone, so its owner can tell them apart and sign out the one that was lost:

```php
public function remove($id){
    ApiToken::check();
    if(!ApiToken::remove($id, ApiToken::user())){
        ErrorHandler::respond(404, "Device not found", 1002);
        return;
    }
    http_response_code(204);
}
```

`ApiToken::remove()` takes the user too. The number of someone else's phone answers 404, as if it did not exist.

## Only your own rows

Every statement asks for the user as well as the row:

```php
<?php
class ExpensesQueries
{
    //every statement asks for the user too, so nobody reaches the rows of someone else
    public static function all(){
        return "SELECT `id`, `cents`, `note`, `spent_on` FROM `expenses` WHERE `user_id` = ? ORDER BY `spent_on` DESC, `id` DESC";
    }
    public static function find(){
        return "SELECT `id`, `cents`, `note`, `spent_on` FROM `expenses` WHERE `id` = ? AND `user_id` = ?";
    }
    public static function add(){
        return "INSERT INTO `expenses` SET `user_id` = ?, `cents` = ?, `note` = ?, `spent_on` = ?";
    }
    public static function remove(){
        return "DELETE FROM `expenses` WHERE `id` = ? AND `user_id` = ?";
    }
}
```

The user comes from the token, never from what the app sends:

```php
public function remove($id){
    ApiToken::check();
    if(!$this->loader->loadModel("expenses")->remove($id, ApiToken::user())){
        ErrorHandler::respond(404, "Expense not found", 1003);
        return;
    }
    http_response_code(204);
}
```

## Checking what arrives

JSON can hold any type, so the check looks at the type as well as the value:

```php
public function create(){
    ApiToken::check();

    $cents = Request::data()->fromStream("cents");
    $note  = $this->text("note");
    $day   = $this->text("spent_on");

    $this->validator->validateInput("cents", [
        "callBack" => [fn($validator, $value) => is_int($value) && $value > 0 && $value <= 100000000, "Enter an amount in cents, as a whole number"]
    ], $cents);
    $this->validator->validateInput("note", [
        "required"      => "Say what it was for",
        "maxLength:120" => "Use 120 characters or fewer"
    ], $note);
    $this->validator->validateInput("spent_on", [
        "callBack" => [fn($validator, $value) => $this->isDay($value), "Enter a day, such as 2026-12-30"]
    ], $day);
    if(!$this->validator->status) return $this->invalid();

    http_response_code(201);
    echo json_encode($this->loader->loadModel("expenses")->add(ApiToken::user(), $cents, $note, $day));
}
```

Amounts are whole cents, since a number such as `4.5` cannot always be stored exactly. A mistake answers 422 with one line for each field:

```json
{"status":false,"log":[{"name":"cents","message":"Enter an amount in cents, as a whole number","location":"bottom"}]}
```

## The tests

```bash
php zlight test
```

They run on a database of their own. This one makes sure that nobody reaches the rows of someone else:

```php
public function testEveryoneSeesOnlyTheirOwn(){
    $ada   = $this->signUp();
    $grace = $this->signUp("grace@example.com");
    $id    = $this->spend($ada)->json()["id"];

    $this->get("/api/expenses", $grace)->assertJson(["total" => 0]);
    $this->json("DELETE", "/api/expenses/{$id}", [], $grace)->assertStatus(404);
    $this->assertSame(1, $this->countRows("expenses"));
}
```

## Before you use it for real

- Run it over HTTPS only. Whoever has the token has the account.
- Keep the token in the secure storage of the phone, not in plain settings.
- Five wrong tries close an account for 15 minutes, also for its owner. Keep that time short.
- Confirm the email address, and add a way to choose a new password. Then end all tokens with `ApiToken::removeAll()`.
- Let cron run the [schedule](../guides/scheduled-tasks.md), or old tokens stay in the table.

## Read more

[API tokens](../guides/api-tokens.md), [rate limiting](../guides/rate-limiting.md), [requests](../guides/requests.md), [validation](../guides/validation.md), [pagination](../guides/pagination.md) and [testing](../guides/testing.md).
