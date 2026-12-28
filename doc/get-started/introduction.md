# Introduction

Zion Light API Server is a small PHP framework for JSON APIs. You write routes, controllers and plain SQL; it handles routing, JSON errors, input validation, sessions and the database connection, and gives you a command line tool for the repetitive parts.

## What it looks like

```php
<?php
use vilshub\http\Request;

Request::get("/api/hello", function(){
    echo json_encode(["message" => "Hello"]);
});
```

That is a complete endpoint. A request to `/api/hello` answers `{"message":"Hello"}` with the JSON content type already set.

## The model: route, controller, model

| Part | Its job | Where it lives |
|---|---|---|
| Route | Matches a method and a URL, and names what answers it | `http/api.php` |
| Controller | Reads the input, decides, sends the response | `app/lib/classes/application/controllers/` |
| Model | Runs queries and shapes the results | `app/lib/classes/application/models/` |
| Queries bank | Holds the SQL of one model, one method per statement | `app/lib/classes/application/queries/` |

There is **no ORM**. You write SQL with placeholders, and every statement of a model sits in one file, easy to find and review.

## What you get

- Routes with parameters checked by regular expressions.
- JSON answers for unknown routes and errors, with details shown only while you develop.
- A validator whose rules mean the same as in vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/), so the browser and the server can agree on a form.
- A thin PDO wrapper with prepared statements, batches and transactions.
- Schemas in plain `.sql` files, built, reset and tracked from the terminal, with data export, import and seeding.
- Generators for controllers, models, services and more.

## What it does not do

It has no template engine, no queue and no `PATCH` route helper, and it works with MySQL and compatible servers only.

## Next

[Install it](installation.md), then write [your first endpoint](first-endpoint.md). To see every part working together, build the [tasks API](../tutorials/tasks-api.md).
