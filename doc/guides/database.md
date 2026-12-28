# Database

Write SQL in a queries bank, run it from a model. Values always travel through placeholders.

## A model and its queries

```bash
php zlight create:queriesBank Books
php zlight create:model Books
```

```php
class BooksQueries
{
    public static function byYear(){
        return "SELECT `id`, `title` FROM `books` WHERE `year` >= ? ORDER BY `title` LIMIT ?";
    }
}
```

```php
class BooksModel extends Model
{
    private $queries;

    function __construct(Loader $loader){
        parent::__construct($loader);
        $this->queries = $this->loader->loadQueriesBank("books");
    }

    public function since($year, $limit = 20){
        $run = $this->db->run($this->queries::byYear(), [$year, $limit]);
        return $run["data"] ?: [];
    }
}
```

`$this->db` connects the first time a model is loaded, when `DB_APP` is `true`.

## Placeholders

Use `?` with a list, or `:name` with named values:

```php
$db->run("INSERT INTO `books` SET `title` = ?, `year` = ?", ["Dune", 1965]);
$db->run("INSERT INTO `books` SET `title` = :title, `year` = :year", ["title" => "Emma", "year" => 1815]);
```

- Use each `:name` once per statement. For the same value twice, give it two names.
- Give exactly as many values as there are placeholders. Any other number is an error.
- For `IN`, make one `?` per value:

```php
$marks = implode(",", array_fill(0, count($ids), "?"));
$run   = $db->run("SELECT * FROM `books` WHERE `id` IN ($marks)", $ids);
```

> [!WARNING]
> Never join input into the SQL text. A table or column name cannot be a placeholder, so choose it from a fixed list in your code.

## What a query returns

| Key | Meaning |
|---|---|
| `data` | The rows, each an array keyed by column. An **empty string** when there are none |
| `rowCount` | Rows found or changed |
| `lastInsertId` | The new row's id after an insert, as a string |
| `status` | Whether it ran |

Two things to know:

- Setting a row to the values it already has gives a `rowCount` of 0. To tell "not found" from "nothing changed", look the row up first.
- For a statement **without placeholders**, `status` is `rowCount > 0`, so it is false after a successful `CREATE TABLE`.

## Shortcuts

| Call | Returns |
|---|---|
| `getRecord($sql, $values)` | The first row, or `null` |
| `exist($sql, $values)` | `true` when **exactly one** row matches |
| `totalRecords($sql)` | The number of rows, for a query without values |

Add `LIMIT 1` to an `exist()` query that could match several rows. Otherwise two matches count as "does not exist".

## Many rows at once

```php
$db->batchRun("INSERT INTO `books` SET `title` = ?, `year` = ?", [
    ["Dune", 1965],
    ["Emma", 1815]
]);
```

The statement is prepared once, and the batch is all or nothing: if a row fails, none are kept.

## Transactions

```php
$db->startTransaction();
try {
    $db->run("UPDATE `accounts` SET `balance` = `balance` - ? WHERE `id` = ?", [500, 1]);
    $db->run("UPDATE `accounts` SET `balance` = `balance` + ? WHERE `id` = ?", [500, 2]);
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}
```

> [!NOTE]
> In a web request a failed query ends the request with a 500 error, before your `catch` runs. MySQL then undoes the open transaction, since the connection closes. The `catch` covers errors in your own code between the queries.

A `batchRun()` inside your transaction joins it, and leaves the commit to you.

## Anything else

`$db->link` is the PDO connection itself, for what the wrapper does not cover. It throws exceptions and returns rows as arrays.
