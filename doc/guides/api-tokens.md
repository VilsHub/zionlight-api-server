# API tokens

A browser stays signed in with a cookie. A mobile app or another server sends a token instead, and `ApiToken` makes and checks it.

## Make the table

Tokens are in the [database](database.md):

```bash
php zlight create:tokens
php zlight build:schema apitokens
```

## Give out a token

After the sign-in worked, make a token for the user and send it once:

```php
$token = ApiToken::create($user["id"], "Ada's phone");
echo json_encode(["token" => $token]);
```

Only a hash is stored, so the token cannot be shown again. Say what it may do and how many days it works, if you want limits:

```php
ApiToken::create($user["id"], "Report script", ["orders:read"], 90);
```

The words are your own. Without them the token may do everything, and without days it works until you remove it.

## Protect a route

The app sends it in a header: `Authorization: Bearer zl_7_...`. Check it at the top of the method:

```php
public function orders(){
    ApiToken::check("orders:read");
    $orders = $this->loader->loadModel("orders")->of(ApiToken::user());
    echo json_encode($orders);
}
```

Without a token that works, `check()` answers 401, and 403 when the token may not do this. Either way the request ends there. Use `check()` alone when any token will do.

## Every call

| Call | Does |
|---|---|
| `ApiToken::create($user, $name, $can, $days)` | Makes a token and returns it |
| `ApiToken::check($can)` | Lets the request go on, or ends it |
| `ApiToken::user()` | The id of the user, after `check()` |
| `ApiToken::allows($can)` | Whether the token may do something more |
| `ApiToken::all($user)` | The user's tokens: `id`, `name`, `can`, `added`, `ends`, `used` |
| `ApiToken::remove($id, $user)` | Removes one of the user's tokens |
| `ApiToken::removeAll($user)` | Removes them all, such as after a new password |

## Good to know

- Remove the tokens of a user you delete or block. `check()` knows the token, not your users table.
- `php zlight clear:tokens` removes those whose days are over. Put it in the [schedule](scheduled-tasks.md).
- Apache with PHP-FPM drops the header unless `CGIPassAuth On` is set. The `.htaccess` of a new project passes it on.
- Limit how often someone may try to sign in, with [rate limiting](rate-limiting.md).
