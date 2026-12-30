# Calling other services

`HttpClient` asks another service for something over HTTP: a payment, an exchange rate, a map. It needs PHP's `curl` extension.

```php
$answer = HttpClient::get("https://api.example.com/rates", ["base" => "NGN"]);

if($answer->ok()) $rates = $answer->json();
```

## Send something

`post()`, `put()` and `patch()` send their second value as JSON:

```php
$answer = HttpClient::post("https://api.example.com/orders", ["item" => 5], ["token" => getAppEnv("SHOP_KEY")]);
```

For a form in place of JSON, use `request()`:

```php
HttpClient::request("POST", "https://api.example.com/login", ["form" => ["user" => "ada"]]);
```

| Call | Sends |
|---|---|
| `get($url, $query, $options)` | The query in the address |
| `post($url, $data, $options)`, `put()`, `patch()` | JSON |
| `delete($url, $options)` | No body |
| `request($method, $url, $options)` | What the options say |

## The answer

| Member | What it is |
|---|---|
| `$answer->status` | The status, such as 200 or 404 |
| `$answer->ok()` | Whether it is from 200 to 299 |
| `$answer->json()` | The body as a list, or `null` when it is not JSON |
| `$answer->body` | The body as text |
| `$answer->header("Content-Type")` | One header, or `null` |

A 404 or a 500 is an answer too, so check `ok()`. When there is no answer at all, such as after the time limit, it throws a `RuntimeException`:

```php
try{
    $answer = HttpClient::get("https://api.example.com/rates");
}catch(RuntimeException $problem){
    error_log($problem->getMessage());
}
```

## Options

| Option | Default | Meaning |
|---|---|---|
| `token` | None | Sent as `Authorization: Bearer` |
| `basic` | None | A name and password: `["ada", "secret"]` |
| `headers` | None | More headers: `["X-Shop" => "7"]` |
| `query` | None | Added to the address |
| `json`, `form`, `body` | None | The body, one of the three. `body` is text of your own |
| `timeout` | 10 | Seconds to wait for the answer. Each retry and each redirect gets as long again |
| `retries` | 0 | More tries when there is no answer, or it is 429 or from 500 up |
| `redirects` | 3 | How many redirects a `GET` follows. Another site does not get your token, headers or data |
| `maxSize` | 10000000 | The longest answer it takes, in bytes |

> [!WARNING]
> With `retries`, a `POST` can arrive twice. Use it only when the service recognises a repeated order, such as by an id you send along.

## In your tests

[Tests](testing.md) never reach another service. Say what it would answer, and look at what was sent:

```php
$this->answer("https://api.example.com/orders", ["id" => 9], 201);

$this->post("/api/checkout", ["item" => 5])->assertStatus(200);

$sent = $this->requests();
$this->assertSame("POST", $sent[0]["method"]);
```

`*` in the address stands for anything. Each of `requests()` has `method`, `url`, `headers` and `body`. A call without an answer fails with a message that names it.

## Good to know

- The other service's certificate is always checked.
- The visitor waits as long as the call takes. Put slow ones in a [job](queues.md), and keep results in the [cache](cache.md).
- Never call an address that a visitor typed without checking it against a list. It could reach machines inside your own network.
