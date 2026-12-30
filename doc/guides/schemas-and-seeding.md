# Schemas and data

Tables are plain `.sql` files that you build from the terminal. Rows can be exported, imported and made up the same way.

## Create a table

```bash
php zlight create:schema books -create.table books
```

The first name is the schema file, the last one the table. Edit `setup/schemas/books.sql` and replace the placeholder lines with your columns:

```sql
-- Table name:books
CREATE TABLE IF NOT EXISTS `books` (
  `id` int NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `year` smallint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

- Keep the `-- Table name:` line. The tools read the table's name from it.
- The template uses the `latin1` character set. Change it to `utf8mb4`.
- Keep one table per file, and use letters and digits only in the schema's name.

```bash
php zlight build:schema books
```

## Change a table

There are no step-by-step migrations. While you develop, edit the file and rebuild:

```bash
php zlight reset:schema -r books
```

> [!WARNING]
> `reset:schema` **drops the table and its rows**. It asks first. On a live database run an `ALTER TABLE` yourself, and make the same change in the schema file for new installs.

## How building is tracked

A table named `zlight_schema_track`, made on first use, remembers which schemas are built. That is why building twice does nothing.

| Command | Use it to |
|---|---|
| `build:schema -t` | Build every tracked schema that is not built yet. Run this after cloning a project whose schemas you have tracked |
| `track:schema books` | Track a file you added by hand |
| `untrack:schema books` | Forget a schema, and keep its table |
| `delete:schema books` | Drop the table and delete the file |

The tracker is in the database, so a **new** database knows no schemas. There, build each one by name: `php zlight build:schema books`.

> [!NOTE]
> A new project has a `setup/schemas/sample.sql` without a table in it. Delete it, or `build:schema -n` prints PHP warnings about it.

## Move data between machines

```bash
php zlight export:data books
```

This writes every row to `setup/data/booksTable.zld.sql`. On the other machine, with the table built:

```bash
php zlight import:data books
```

> [!WARNING]
> Importing empties the table first. It asks before it does. A file exported before version 1.1.0 of `vilshub/zionlight-core` may have changed values in it, so export it again.

The rows of now are saved in `setup/data` first. If the import fails, they stay there, and the command tells you how to put them back:

```bash
php zlight import:data books_before_import
```

After an import that worked, that file is removed. Use the same version of `vilshub/zionlight-core` on both machines.

Exports hold real data. Think before you commit one.

## Fake rows

```bash
php zlight create:seeder books --table-name=books --record-size=50
```

Add your columns to `setup/seeders/books.php`, after the `$fake` line. Each key is a column:

```php
$data = [
    "title" => $fake->text($recordSize, "chars:40"),
    "year"  => $fake->age($recordSize, "range:1900,2020")
];
```

```bash
php zlight seed:db books
```

| Method | Options |
|---|---|
| `fullName`, `firstName`, `lastName` | `unique` |
| `userName`, `email` | `unique`, `length:15` |
| `text` | `chars:200`, required |
| `age` | `range:18,60`. Any whole number in the range |
| `dateTime` | `format:Y-m-d H:i:s`, or `format:unix` |

Join options with `|`, as in `"length:15|unique"`. The first argument is how many rows get a value. Use `$recordSize` for all of them; a smaller number leaves the rest `NULL`.

Seeding uses a development package, so it is not available after `composer install --no-dev`.
