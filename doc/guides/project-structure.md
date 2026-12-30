# Project structure

Where everything goes, and what happens between a request and its answer.

## The folders

| Path | What it holds |
|---|---|
| `http/api.php` | Your routes |
| `app/lib/classes/application/` | Your classes: `controllers/`, `models/`, `queries/`, `services/`, `middlewares/`, `commands/`, `jobs/`, `listeners/` |
| `app/lib/traits/application/` | Your traits |
| `config/app.php` | Paths, the app name, session length |
| `config/authorization.php` | Roles and permissions |
| `.env` | Settings that differ per machine: environment and database |
| `setup/` | `schemas/` (tables), `data/` (exported rows), `seeders/` (fake rows) |
| `tests/` | Your [tests](testing.md) |
| `mails/` | The messages of your [mail](mail.md), and their layout |
| `lang/` | The [texts](translations.md) of each language |
| `public/` | The only folder the web server may serve. `index.php` is the entry point |
| `logs/logdata.log` | Errors and warnings |
| `logs/mail/` | Messages that were not sent, because there is no mail server. Never put it under version control |
| `cache/` | The files of the [cache](cache.md). Never put it under version control |
| `zlight` | The command line tool |

The framework itself is not among them. It is the Composer package `vilshub/zionlight-core`, in `app/lib/vendor/`, and [one command updates it](deployment.md#update-the-framework). `app/init.php` and `zlight` only start it.

## The life of a request

```diagram
request-life.svg
Every request goes through the same steps. The first matching route answers, and an error at any point becomes a JSON error.
```

1. The web server sends every URL that is not a file to `public/index.php`, which runs `app/init.php`.
2. The error handler is registered, and output is held back from here on.
3. `config/app.php` is loaded, the session starts, and `.env` is read.
4. The JSON content type is set.
5. `http/api.php` runs from top to bottom. The first route that matches the method and URL runs its handler, and later ones are skipped.
6. If no route matched, the answer is 404, or an empty 204 for an `OPTIONS` request.

The database connects only when a model is first loaded, so routes that need no data never wait for it.

## Class names

- The generated names follow a pattern: `create:model Tasks` makes `TasksModel`, `create:queriesBank Tasks` makes `TasksQueries`, `create:service Mailer` makes `MailerService`, `create:command Report` makes `ReportCommand`, and `create:trait Slug` makes `SlugTrait`. Controllers and middlewares keep the name you give.
- Your classes have no namespace, so each name must be unique across the project.
- Where it is needed, the `create:` commands refresh Composer's class list. After adding, renaming or moving a class by hand, run `composer dump-autoload -o` yourself.
