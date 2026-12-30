# Your own commands

Work that no visitor should wait for, such as a cleanup or a report, goes in a command. You run it with `php zlight`, by hand or from a cron job.

## Make one

```bash
php zlight create:command CleanUploads
```

This writes `app/lib/classes/application/commands/CleanUploadsCommand.php`. Give it a description and the work to do:

```php
class CleanUploadsCommand extends Command
{
    public $name        = "clean:uploads";
    public $description = "Deletes uploads that are older than --days (30)";

    public function handle(){
        $days = $this->option("days", "30");
        if(!is_string($days) || !ctype_digit($days)){
            $this->error("--days needs a whole number, such as --days=30");
            return false;
        }

        $removed = 0;
        foreach(glob($this->app->config->appRootDir."/uploads/*") as $file){
            if(is_file($file) && filemtime($file) < time() - $days * 86400 && unlink($file)) $removed++;
        }
        $this->success("Removed {$removed} files");
    }
}
```

```bash
php zlight clean:uploads --days=7
```

`$name` is what you type. Write it out as plain text, in small letters, digits, `:` and `-`. Declare it without a type, as above. It cannot be the name of a [command of the framework](../reference/cli.md). `php zlight` without a command lists yours at the end, with their descriptions.

## Read what was typed

```bash
php zlight report:send ada@example.com --month=6 --test
```

| Call | Gives |
|---|---|
| `$this->argument(0)` | `"ada@example.com"`, the first value after the name |
| `$this->arguments()` | All such values, as a list |
| `$this->option("month")` | `"6"` |
| `$this->option("test")` | `true`, since it has no value |
| `$this->option("year", 2026)` | `2026`, the second value, when the option was not typed |

What was typed is text, so check it before you use it. After `--` everything counts as an argument, even when it starts with a hyphen.

## Print and ask

| Call | Does |
|---|---|
| `line($text)` | Prints a line |
| `success($text)`, `warning($text)` | The same, in green and yellow |
| `error($text)` | Prints in red, to the error output. The command goes on, so `return false` after it |
| `ask($question, $default)` | Returns the answer, or the default when nothing was typed |
| `confirm($question)` | `true` only for `y` or `yes` |

Colors are left out when the output goes to a file. When nobody is there to answer, as in a cron job, `ask()` returns its default and `confirm()` returns `false`.

## Use the rest of the app

`$this->loader` loads your [models and services](controllers-and-services.md), and `$this->app` is the app:

```php
$books = $this->loader->loadModel("books")->all();
```

The constructor can ask for classes by type, as in a [controller](controllers-and-services.md#what-a-constructor-can-ask-for). `$this->loader` and `$this->app` are not set yet there, so use them in `handle()`.

The database connects when a model is first loaded, so a command that needs no data also runs without one. There is no visitor either: a command has no session and no request.

## Tell whether it worked

A command ends with a status, which a script or a cron job can read:

| `handle()` | Status |
|---|---|
| Returns nothing or `true` | 0, it worked |
| Returns `false` | 1, it failed |
| Returns a number | That number, up to 255. A negative one is 1 |
| Throws an exception, or a query fails | 1. The message is printed, and the details go to the [log](errors-and-logging.md#the-log) |

## Run it from cron

```
0 3 * * * php /var/www/my-api/zlight clean:uploads --days=30
```

This runs it every night at three. `zlight` can be called from any folder. Use the full path of `php` if cron does not find it, and the same user as the web server, so that both can write the log.

With more than one, let the [schedule](scheduled-tasks.md) run them. It needs a single entry in cron.

## When a command is missing

A file that cannot be used is skipped, and the others keep working. `php zlight` names it with the reason, such as a syntax error, a missing `$name` or a name that two commands share. Other mistakes, such as a missing `handle()`, show when you run that command.

## Share code between commands

Put what they have in common in an abstract class in the same folder, such as `ReportBase.php`, and extend that. It is not listed as a command.
