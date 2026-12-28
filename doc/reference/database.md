# DBAnt

The database wrapper behind `$this->db` in a model. It sends prepared statements through PDO. The [database guide](../guides/database.md) explains when to use what.

## Queries

| Method | Returns |
|---|---|
| `run($sql, $values)` | An array: `status`, `rowCount`, `lastInsertId`, `data` |
| `batchRun($sql, $rows)` | `["status" => true]` once every row has run |
| `getRecord($sql, $values)` | The first row, or `null` |
| `exist($sql, $values)` | `true` when exactly one row matches |
| `totalRecords($sql)` | The number of rows |
| `tableExist($name)` | `true` when the table exists |

`$values` is a list for `?` placeholders, or named values for `:name`. Leave it out when the SQL has none. `$rows` is a list of such arrays.

A `?` or `:name` inside quotes or a comment is not a placeholder.

`tableExist()` puts the name into the SQL as it is, and `%` and `_` match other characters. Never give it input.

## Transactions

| Method | Does |
|---|---|
| `startTransaction()` | Begins one |
| `commit()`, `endTransaction()` | Keeps the changes. Both do the same |
| `rollBack()` | Drops the changes |

## Other

| Member | What it is |
|---|---|
| `link` | The PDO connection |
| `disableForeignKeyCheck()`, `enableForeignKeyCheck()` | Turn MySQL's foreign key checks off and on, for this connection |
| `seed($table)->data($data, $count)` | Inserts rows from lists of column values, as `seed:db` does |

## Errors

In a web request a failed query answers a 500 error and ends the request. The message is sent only in `development` and `testing`, and always logged.

## Outside a model

A route closure can connect by itself:

```php
Request::get("/api/count", function(){
    global $app;
    $app->DBInit("app");
    echo json_encode(["books" => $app->db->totalRecords("SELECT `id` FROM `books`")]);
});
```

A model is the better place for anything more.
