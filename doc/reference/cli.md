# Command line

Every `php zlight` command, run from the project's root folder. Without a command it prints the full list.

A command is written `action:object`, followed by its values. Commands that destroy something ask first: answer `y` or `n`. A command that fails ends with status 1.

You can add [your own commands](../guides/commands.md).

> [!NOTE]
> With `DB_APP = true`, every command except `initialize:db`, `create:db`, `use:db`, `create:key`, `clear:cache`, `send:mail`, `run:schedule`, `show:schedule`, `show:events`, `create:listener`, `create:tokens` and `test` connects to the database first, `create:controller` and `shine` included. Your own commands connect when they load a model. If they fail, check `.env`.

## Server

| Command | Does |
|---|---|
| `shine:@3000` | Serves the project on `localhost:3000`, for development only |

## Generators

Names are letters only. Each command writes the file and, where the framework needs it, refreshes the class list.

| Command | Makes |
|---|---|
| `create:controller Books` | `controllers/Books.php` |
| `create:model Books` | `models/BooksModel.php` |
| `create:queriesBank Books` | `queries/BooksQueries.php` |
| `create:service Mailer` | `services/MailerService.php` |
| `create:command Report` | `commands/ReportCommand.php`, a [command of your own](../guides/commands.md) |
| `create:test Books` | `tests/BooksTest.php`, a [test](../guides/testing.md) |
| `create:job SendWelcome` | `SendWelcomeJob`, a [job](../guides/queues.md), and the schema of the jobs table |
| `create:listener UpdateStock` | `UpdateStockListener`, a [listener](../guides/events.md) |
| `create:tokens` | The schema of the table for [API tokens](../guides/api-tokens.md) |
| `create:key` | `APP_KEY` in `.env`, for [encryption](../guides/encryption.md). `--replace` changes it and keeps the old one for reading |
| `create:middleware Member` | `middlewares/Member.php` |
| `create:middleware Staff --from=auth` | The same, with the [ready-made sign-in checks](../guides/sessions-and-access.md#the-ready-made-auth-middleware) |
| `create:trait Slug` | `traits/application/SlugTrait.php` |

> [!WARNING]
> Except for `create:command`, `create:job`, `create:test` and `create:key`, these do not check for an existing file. Running one again with the same name replaces your code with the template.

## Database

| Command | Does |
|---|---|
| `initialize:db` | Asks for the environment, user, database, password and character set, connects, creates the database if it is missing, and saves it all in `.env` |
| `create:db tasks_api` | Creates a database |
| `current:db` | Shows the database in use |
| `use:db other` | Writes another database into `.env`. If it does not exist, offers to create it |

`create:db` and `use:db` need `DB_APP = true`. `initialize:db` sets it, and takes the server address from `DB_HOST`.

## Cache

| Command | Does |
|---|---|
| `clear:cache` | Empties the [cache](../guides/cache.md) |
| `clear:cache --expired` | Removes only the entries whose time is up |
| `clear:tokens` | Removes the [API tokens](../guides/api-tokens.md) whose days are over |

## Try out code

```bash
composer require --dev psy/psysh
php zlight shell
```

`shell` runs each line of PHP as you type it, with your project loaded. `$app`, `$config`, `$loader` and `$db` are ready:

```php
$loader->loadModel("books")->since(1900)
```

It works on the database of `.env`, so take care on a live server. Leave with `exit`.

## Mail, jobs and tasks

| Command | Does |
|---|---|
| `send:mail you@example.com` | Sends a test message through the [mail](../guides/mail.md) server of `.env` |
| `work` | Runs the [jobs](../guides/queues.md) that wait, and goes on waiting. `--until-empty` stops when there are none, `--seconds=55` takes no new one after that time |
| `show:jobs` | Counts the jobs and shows the last that failed |
| `retry:jobs 12`, `clear:jobs 12` | Tries a failed job again, or removes it. `--all` for all of them |
| `run:schedule` | Runs the [tasks](../guides/scheduled-tasks.md) that are due in this minute. Cron starts it |
| `show:schedule` | The tasks and the next time of each |
| `show:events` | The [events](../guides/events.md) and their listeners, and which of these are missing |

## Tests

| Command | Does |
|---|---|
| `test` | Runs the [tests](../guides/testing.md). Options of PHPUnit can follow, such as `--filter Books` |
| `test --fresh` | Builds the tables of the test database again first |

## Schemas

Schema names here are letters and digits only. [Schemas and data](../guides/schemas-and-seeding.md) explains the workflow.

| Command | Does |
|---|---|
| `create:schema books -create.table books` | Writes a schema file with a `CREATE TABLE` template, and tracks it |
| `create:schema books books` | The same, with only the table name line |
| `build:schema books` | Builds one schema |
| `build:schema -t` | Builds every tracked schema that is not built (`-tracked`) |
| `build:schema -n` | Builds every schema file that is not tracked (`-new`) |
| `reset:schema books` | **Drops** one table |
| `reset:schema -r books` | **Drops** one table and builds it again |
| `reset:schema` | **Drops** every tracked table |
| `reset:schema -r` | **Drops** every tracked table and builds them again |
| `track:schema books` | Tracks a schema file |
| `untrack:schema books` | Stops tracking it, and keeps the table |
| `delete:schema books` | **Drops** the table and deletes the file |

## Data

| Command | Does |
|---|---|
| `export:data books` | Writes the table's rows to `setup/data/booksTable.zld.sql` |
| `import:data books` | **Empties** the table and loads that file. If that fails, it tells you how to put the old rows back, and ends with exit code 1. Accepts several names, joined by commas |
| `create:seeder books --table-name=books --record-size=50` | Writes a seeder. Both options are required |
| `seed:db books` | Runs a seeder |
