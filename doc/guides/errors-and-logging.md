# Errors and logging

Every error leaves the API as JSON with the right status. You decide the message of the ones you expect; the framework handles the rest.

## Your own errors

```php
ErrorHandler::respond(409, "That title is taken", 1002);
return;
```

```json
{"error":"That title is taken","code":1002}
```

| Argument | Meaning |
|---|---|
| Status | The HTTP status |
| Message | Text for the client |
| Code | Optional. Your own number for this error, the status when left out |

It replaces anything already printed. It does **not** end your method, so `return` after it.

Give each kind of error its own code and keep a list of them. A client can then act on the number, while you stay free to reword the message.

## Errors you did not expect

An uncaught exception, a failed query or a fatal error answers status 500. What the client sees depends on `ENVIRONMENT` in `.env`:

| Environment | The answer |
|---|---|
| `production`, or anything else | `{"error":"Internal server error","code":500}` |
| `development`, `testing` | The message, the file, the line and the trace |

> [!WARNING]
> Set `ENVIRONMENT = production` on every server others can reach. The details name your files and tables.

A PHP warning, such as an undefined variable, does not stop the request. It goes to the log only.

## The log

Errors go to `logs/logdata.log`, in every environment:

```bash
tail -f logs/logdata.log
```

Write your own lines with PHP's `error_log("message")`. Function arguments are left out of traces, so passwords do not end up there. The file is never emptied, so rotate it on a live server.

## Look at a value

While you develop, `pp($value)` prints a value in detail and goes on, and `dd($value)` prints it and stops. Both answer with an HTML page, so open the URL in a browser. They come from a development package and fail after `composer install --no-dev`, so take them out before you deploy.

## Send a file or a stream

Output is held in memory until the request ends, which is how an error can replace a half-written answer. For a large file, switch that off first:

```php
Request::get("/api/report", function(){
    while(ob_get_level()) ob_end_clean();
    header("Content-Type: text/csv");
    readfile(dirname(__DIR__)."/reports/latest.csv");
});
```
