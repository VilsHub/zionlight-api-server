# Mail

`Mail` sends a message through the mail server of your provider. While you build, it writes the message to a file instead.

## Name the mail server

In `.env`, with the details your mail provider gives you:

```ini
MAIL_HOST      =  smtp.example.com
MAIL_PORT      =  587
MAIL_USER      =  site@example.com
MAIL_PASSWORD  =  "the password"
MAIL_FROM      =  site@example.com
MAIL_FROM_NAME =  "My site"
```

Then check it:

```bash
php zlight send:mail you@example.com
```

If it fails, the command says why.

Without `MAIL_HOST` nothing is sent, and every message becomes a file in `logs/mail` that a mail program can open. In production, sending fails instead.

## Send a message

```php
$sent = Mail::to("ada@example.com", "Ada")
    ->subject("Your account is ready")
    ->view("welcome", ["name" => "Ada", "link" => "https://www.example.com/login"])
    ->send();
```

`send()` returns `false` when the message could not be sent, and the [log](errors-and-logging.md#the-log) says why. `true` means that the mail server took it. It can still end up as spam or bounce.

A mistake in your code is thrown instead: a message that does not exist in the folder, a missing attachment, or a mail with neither `view()` nor `text()`.

## Write the message

`view("welcome")` is the file `mails/welcome.php`. The values you pass are its variables:

```php
<p>Hello <?= htmlspecialchars($name) ?>,</p>
<p>Your account is ready. <a href="<?= htmlspecialchars($link) ?>">Sign in</a></p>
```

It is placed in `mails/layout.php`, where `$content` is the message and `$subject` its subject. Delete the layout to do without. Keep styles in `style` attributes, since many mail programs ignore the rest.

A version without HTML is made for you, with the address behind each link. For a short message, `text()` alone is enough:

```php
Mail::to("ada@example.com")->subject("Backup done")->text("The backup finished at 02:14.")->send();
```

## Every call

| Call | Does |
|---|---|
| `Mail::to($address, $name)` | Starts a message. `$address` can be a list |
| `cc($address, $name)`, `bcc($address, $name)` | Copies. Only `bcc` stays hidden from the others |
| `replyTo($address, $name)` | Where answers go, when that is not `MAIL_FROM` |
| `subject($text)` | The subject |
| `view($name, $data)` | The message, from the `mails` folder |
| `text($text)` | The message as plain text |
| `attach($file, $name)` | Adds a file, under another name if you give one |
| `send()` | Sends it. Returns `true` or `false` |
| `deliver()` | Sends it too, but throws when that fails |

> [!WARNING]
> Everyone in a `to` or `cc` list sees the addresses of the others. To write to many people, send each a message of their own.

## A form that mails you

Never use the visitor's address as the sender: your provider may refuse it, and others will take it for spam. Send from your own and set the reply:

```php
Mail::to("hello@example.com")
    ->replyTo($email, $name)
    ->subject("Message from the site")
    ->text($message)
    ->send();
```

Put a [limit](rate-limiting.md) on the form, or someone will use it to send thousands.

## Test it

A test never sends anything. `mails()` lists what would have gone out:

```php
$this->post("/api/contact", ["email" => "ada@example.com", "message" => "Hello"])->assertStatus(200);

$mail = $this->mails()[0];
$this->assertSame(["hello@example.com"], $mail["to"]);
$this->assertStringContainsString("Hello", $mail["text"]);
```

Each has `to`, `cc`, `bcc`, `subject`, `html`, `text` and `files`.

## Good to know

- The connection is encrypted: TLS on port 587, SSL on 465. `MAIL_SECURITY` in `.env` sets it to `tls`, `ssl` or `none`. Use `none` only for a server on the same machine.
- Sending can take seconds, and the visitor waits for it, unless a [job](queues.md) does it. A server that does not answer is given up after 15.
- Files in `logs/mail` hold whole messages, sign-in links included, and are not removed for you.
- It uses [PHPMailer](https://github.com/PHPMailer/PHPMailer), which Composer installs with the framework.
