# Pagination

Show a long list one page at a time. `Paginator` reads the rows of one page, counts the rest, and gives you what you need to reach the others.

## Read one page

Write the query with its `ORDER BY`, without a `LIMIT` and without a semicolon:

```php
class BooksQueries
{
    public static function since(){
        return "SELECT `id`, `title` FROM `books` WHERE `year` >= ? ORDER BY `title`, `id`";
    }
}
```

In the [model](database.md), hand it to the paginator with its values and the number of rows on a page:

```php
public function since($year){
    return Paginator::read($this->db, $this->queries::since(), [$year], 20);
}
```

The page comes from the address, `?page=3`. Anything that is not a page number gives the first page.

> [!IMPORTANT]
> Order by something that is never the same for two rows, or end with the `id` as above. Otherwise the database may show a row on two pages and leave out another.

## What you get

| Property | Holds |
|---|---|
| `$books->rows` | The rows of this page, an empty list when there are none |
| `$books->total` | The number of rows on all pages |
| `$books->page` | The page asked for |
| `$books->pages` | The number of pages, at least 1 |
| `$books->perPage` | The number of rows on a page |

## Answer with it

```php
echo json_encode($books);
```

```json
{"data":[{"id":7,"title":"Dune"}],"page":1,"pages":3,"perPage":20,"total":45}
```

A page past the last one has empty `data`, so a client can read on until then, or until `page` equals `pages`.

## Two lists on one page

Give the second list a name of its own in the address:

```php
$books   = Paginator::read($db, "SELECT * FROM `books` ORDER BY `id`");
$authors = Paginator::read($db, "SELECT * FROM `authors` ORDER BY `id`", name: "authors");
```

The authors then follow `?authors=2`.

## When the count fails

The rows are counted by wrapping your query. That fails with "Duplicate column name" when two columns of a join have the same name. Give one another name, as in ``SELECT `books`.`id`, `authors`.`id` AS `author_id` ``, or count in your own way. That query takes the same values and gives one row with one number:

```php
$books = Paginator::read($db, $sql, $values, 20, "SELECT COUNT(*) FROM `books` WHERE `year` >= ?");
```

## Good to know

- Each call runs two queries, one for the count and one for the rows.
- A page far into a very long list is slow, because the database reads past every row before it.
