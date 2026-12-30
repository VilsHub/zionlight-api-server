# Rate limiting

Stop one visitor from trying a thousand passwords, or from calling a slow route all day. A limit says how often something may be done in a number of seconds.

## Limit an API route

Call `RateLimit::check()` at the top of the handler:

```php
Request::get("/api/search", function(){
    RateLimit::check("search", 30, 60);

    echo json_encode(["results" => []]);
});
```

One visitor can now search 30 times in 60 seconds. The next request gets status 429 with the time to wait, and nothing after the check runs. `"search"` names the count, so routes with the same name share one.

To limit every route at once, put a check at the top of `http/api.php`:

```php
RateLimit::check("api", 300, 60);
```

## Protect the sign-in

Limit it per visitor and per account, and forget the counts when the password was right:

```php
RateLimit::check("login", 20, 900);

$user = $this->loader->loadModel("users")->findByEmail($email);
$who  = $user === null ? "email ".strtolower($email) : "id ".$user["id"];
RateLimit::check("login-account", 5, 900, $who);

//check the password here, and return when it is wrong

RateLimit::clear("login-account", $who);
```

The last value says whose count it is. Without it, that is the visitor's address.

Count by the account you found, not by the email as typed. MySQL ignores accents and case when it compares text, so `adá@example.com` finds the account of `ada@example.com`, and each spelling would get its own tries.

> [!NOTE]
> Anyone can use up the tries of an account whose email they know. Keep the time short, so that its owner is not locked out for long.

## Every call

| Call | Does |
|---|---|
| `RateLimit::check($name, $limit, $seconds, $who)` | Counts the request. Past the limit it answers 429 and ends the request, otherwise it returns `true` |
| `RateLimit::allow($name, $limit, $seconds, $who)` | Counts too, but only returns `true` or `false`, so the answer is yours |
| `RateLimit::clear($name, $who)` | Starts again from 0 |
| `RateLimit::visitor()` | The address the counts go by |

The time starts at the first request. When it is over, the count starts again.

Every answer carries `X-RateLimit-Limit` and `X-RateLimit-Remaining`, and a 429 also has `Retry-After`, in seconds.

## Behind a proxy

Behind a load balancer or a service such as Cloudflare, every request comes from the address of that proxy, and all visitors would share one count. Name your proxies in `config/app.php`:

```php
"trustedProxies" => ["10.0.0.0/8"],
```

The visitor's address is then read from the `X-Forwarded-For` header the proxy adds. From any other address that header is ignored, since anyone can make it up. List only proxies you control or trust, by address or range. An entry that is neither is skipped, and the log says so.

## Good to know

- The counts are in the [cache](cache.md), so `clear:cache` resets them, and several servers each count for themselves.
- When the cache cannot be written, requests are let through and the [log](errors-and-logging.md#the-log) says so.
- Visitors of one office or phone network can share an address, so do not set a limit too low.
- All addresses of one IPv6 network count as one visitor.
