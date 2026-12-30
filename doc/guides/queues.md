# Queues and jobs

Some work takes too long for a visitor to wait for: sending mail, resizing pictures, calling another service. Put it in the queue, answer at once, and let a worker do it.

You need a [database](database.md), where the jobs wait.

## Write a job

```bash
php zlight create:job SendWelcome
php zlight build:schema queuedjobs
```

The first command makes the class. The second makes the table the jobs wait in, and you need it only once.

```php
class SendWelcomeJob extends Job
{
    public $tries   = 3;
    public $wait    = 60;
    public $timeout = 60;

    public function handle($data){
        $user = $this->loader->loadModel("users")->find($data["id"]);

        Mail::to($user["email"], $user["name"])
            ->subject("Welcome")
            ->view("welcome", ["name" => $user["name"], "link" => "https://www.example.com/login"])
            ->deliver();
    }
}
```

The job failed when it throws, returns `false`, crashes or takes longer than `$timeout` seconds. It is then tried again after `$wait` seconds, then after twice as long, until it has run `$tries` times.

> [!NOTE]
> Use `deliver()` for mail in a job, not `send()`. It throws when the mail server is down, so the job is tried again.

## Add it to the queue

```php
Queue::add("SendWelcome", ["id" => 7]);

Queue::add("SendReminder", ["id" => 7], 3600); // in an hour at the earliest
```

Give a job ids and not whole rows. It may run much later, and should read what is true by then. The values can be text, numbers, `true`, `false`, `null` and lists of these.

Inside a [transaction](database.md#transactions), the job is added only if the transaction is.

## Run the worker

```bash
php zlight work
```

It runs the jobs one after the other, oldest first, and waits for more. Start several to run more at the same time. Each job is taken by one of them.

On a server, something must start the worker and keep it running. With systemd, in `/etc/systemd/system/my-site-worker.service`:

```ini
[Unit]
Description=Worker of my site
After=network.target mysql.service

[Service]
User=www-data
ExecStart=/usr/bin/php /var/www/my-site/zlight work
Restart=always
RestartSec=5
TimeoutStopSec=90

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl enable --now my-site-worker
```

When it is told to stop, the worker finishes the job it is at, so let `TimeoutStopSec` be longer than your longest `$timeout`.

Without such rights, as on shared hosting, let cron start one every minute:

```cron
* * * * * /usr/bin/php /var/www/my-site/zlight work --until-empty --seconds=55
```

`--until-empty` stops when no job is waiting. `--seconds` takes no new job after that time. The [schedule](scheduled-tasks.md#the-queue-too) can do the same.

You need not restart the worker when you change a job, because each one runs in a new process. Restart it after you take a key out of `.env`.

Two limits to know:

- `$timeout` ends the job itself, but not other programs it started.
- Without PHP's `pcntl` extension, as on Windows, stopping the worker ends its job too. That job is tried again after a minute.

## When a job fails

| Command | Does |
|---|---|
| `php zlight show:jobs` | Counts the jobs, and shows the last that failed for good, with the reason |
| `php zlight retry:jobs 12` | Tries failed job 12 again. `--all` tries all of them |
| `php zlight clear:jobs 12` | Removes failed job 12. `--all` removes all of them |

Every try that fails is in the [log](errors-and-logging.md#the-log) too.

> [!IMPORTANT]
> A job can run twice, when the server or the worker is killed before it is marked as done. The first run can even still be going. Write it so that this does no harm: check first whether the invoice was paid, then pay it.

## Test it

In a [test](testing.md) no worker runs. Start one that does what is waiting:

```php
$this->post("/api/users", ["email" => "ada@example.com"])->assertStatus(201);
$this->command("work --until-empty");

$this->assertSame("Welcome", $this->mails()[0]["subject"]);
```
