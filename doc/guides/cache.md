# Cache

Keep the result of slow work, such as a heavy query, and use it again for a while. The values are files in the `cache/` folder of the project, so there is nothing to install.

## Remember a result

```php
$top = Cache::remember("top-books", 600, function(){
    return $this->db->run($this->queries::topBooks(), [10])["data"] ?: [];
});
```

The function runs when there is no value yet, or when the last one is older than 600 seconds. In between, everyone gets the kept value without a query. No `use` line is needed.

When the data changes, delete the entry. The next request then makes a fresh one:

```php
Cache::delete("top-books");
```

## Every call

| Call | Does |
|---|---|
| `Cache::remember($key, $seconds, $function)` | Returns the kept value, or runs the function and keeps what it returns |
| `Cache::set($key, $value, $seconds)` | Keeps a value. Without seconds it stays until you delete it |
| `Cache::get($key, $default)` | Returns the value, or the default, which is `null` unless you give one |
| `Cache::exist($key)` | Whether there is a value |
| `Cache::delete($key)` | Removes it |
| `Cache::increment($key, $by, $seconds)` | Adds to a number and returns the new one. The seconds start at the first count, and later counts do not extend them |
| `Cache::secondsLeft($key)` | How long the value still has. `null` when it has no end or is not there |
| `Cache::clean()` | Removes everything. `Cache::clean(true)` removes only what has expired |

A value can be text, a number, a boolean, `null` or a list of these. An object is an error: keep the row, not the model.

## Choose the key

A key is any text. Put into it all that the result depends on:

```php
$orders = Cache::remember("orders-{$userId}-page-{$page}", 60, fn() => $this->ordersOf($userId, $page));
```

> [!WARNING]
> Leave the user out of that key, and one visitor sees the orders of another.

## Count safely

`increment()` loses no count when many requests arrive at once. This counts the failed sign-ins of one address for 15 minutes:

```php
$fails = Cache::increment("failed-login-".$_SERVER["REMOTE_ADDR"], 1, 900);
```

It returns `null` when the count could not be written.

## Empty it

```bash
php zlight clear:cache
php zlight clear:cache --expired
```

Do this after a deploy that changes the form of a kept value. Expired entries are also cleared little by little as new ones are written.

## Good to know

- The cache may be emptied at any time, so never keep the only copy of something in it.
- When the folder cannot be written, the app works on without a cache and the [log](errors-and-logging.md#the-log) says so. The web server's user needs to write to `cache/`, and [commands](commands.md) should run as that same user.
- Each server has its own files. With several servers behind one address, they do not share values or counts.
- It is meant for small results, such as the rows of one page. Reading a value takes about four times its size in memory.
- When a value runs out, two requests at the same moment may both make a new one.
- The folder is set by `cacheDir` in `config/app.php`. Keep it outside `public/`.
