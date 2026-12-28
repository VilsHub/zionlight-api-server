# Command line

Every `php zlight` command, run from the project's root folder. Without a command it prints the full list.

A command is written `action:object`, followed by its values. Commands that destroy something ask first: answer `y` or `n`.

> [!NOTE]
> With `DB_APP = true`, every command except `initialize:db`, `create:db` and `use:db` connects to the database first, `create:controller` and `shine` included. If they fail, check `.env`.

## Server

| Command | Does |
|---|---|
| `shine:@3000` | Serves the project on `localhost:3000`, for development only |

## Generators

Names are letters only. Each command writes the file and refreshes the class list.

| Command | Makes |
|---|---|
| `create:controller Books` | `controllers/Books.php` |
| `create:model Books` | `models/BooksModel.php` |
| `create:queriesBank Books` | `queries/BooksQueries.php` |
| `create:service Mailer` | `services/MailerService.php` |
| `create:middleware Member` | `middlewares/Member.php` |
| `create:middleware Staff --from=auth` | The same, with the [ready-made sign-in checks](../guides/sessions-and-access.md#the-ready-made-auth-middleware) |
| `create:trait Slug` | `traits/application/SlugTrait.php` |

> [!WARNING]
> These do not check for an existing file. Running one again with the same name replaces your code with the template.

## Database

| Command | Does |
|---|---|
| `initialize:db` | Asks for the environment, user, database, password and character set, connects, creates the database if it is missing, and saves it all in `.env` |
| `create:db tasks_api` | Creates a database |
| `current:db` | Shows the database in use |
| `use:db other` | Writes another database into `.env`. If it does not exist, offers to create it |

`create:db` and `use:db` need `DB_APP = true`. `initialize:db` sets it, and takes the server address from `DB_HOST`.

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
| `import:data books` | **Empties** the table and loads that file. Accepts several names, joined by commas |
| `create:seeder books --table-name=books --record-size=50` | Writes a seeder. Both options are required |
| `seed:db books` | Runs a seeder |
