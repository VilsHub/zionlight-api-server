# Scheduled tasks

Some work belongs to a time and not to a visitor: removing old files every night, a report on Monday morning. List it in one file, and one entry in cron runs it all.

## List the tasks

In `config/schedule.php`, write what you would type after `php zlight`, and when:

```php
return [
    "clean:uploads --days=30" => "daily at 03:00",
    "report"                  => "mondays at 08:00",
    "clear:cache --expired"   => ["daily at 01:00", "daily at 13:00"],
];
```

These can be [commands of your own](commands.md) or those of the framework. See what comes next with:

```bash
php zlight show:schedule
```

It shows the next time of each task, and names a command that does not exist.

## Start it with cron

Add one line with `crontab -e`, as the user of the web server:

```cron
* * * * * php /var/www/my-api/zlight run:schedule >/dev/null 2>&1
```

It never changes again, however many tasks you add. Use the full path of `php` if cron does not find it.

## When

| Written as | Runs |
|---|---|
| `every minute` | Each minute |
| `every 5 minutes` | At 0, 5, 10 and so on. The number must divide 60 |
| `every 6 hours` | At 0:00, 6:00, 12:00 and 18:00. The number must divide 24 |
| `hourly`, `hourly at 15` | Every hour, at that minute |
| `daily at 03:00` | Every day |
| `weekdays at 08:00`, `weekends at 10:00` | Monday to Friday, or Saturday and Sunday |
| `mondays at 08:00` | Once a week, for any day |
| `monthly on 1 at 04:00` | Once a month. On 31 it leaves out the shorter months |
| `15 3 * * 1-5` | The five fields of cron, for anything else |

Without `at`, it is midnight. The times are in the time zone of PHP, which `show:schedule` prints.

## The queue too

Without a [worker](queues.md#run-the-worker) that always runs, the schedule can start one:

```php
"work --until-empty --seconds=55" => "every minute",
```

## Good to know

- Tasks of the same minute run at the same time. One that is still running is not started again.
- A task that fails is in the [log](errors-and-logging.md#the-log), with the last it printed.
- A time that passes while the server is off is not made up for.
- When the clock changes for summer time, a task between one and three at night may be left out or run twice. Choose another hour if that matters.
- With several servers, put the line in the cron of only one.
