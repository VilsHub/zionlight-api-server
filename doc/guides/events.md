# Events

When an order is paid, the stock changes, a receipt goes out and the owner hears of it. Fire one event, and keep each of these in a place of its own.

## List it

`config/events.php` says who is told of what:

```php
return [
    "order.paid" => ["UpdateStock", "job:SendReceipt"],
];
```

| Written as | Runs |
|---|---|
| `"UpdateStock"` | The listener `UpdateStockListener`, at once |
| `"job:SendReceipt"` | The [job](queues.md) `SendReceipt`, later, by the worker |
| `function($data, $app){ }` | A function written there |

## Write a listener

```bash
php zlight create:listener UpdateStock
```

```php
class UpdateStockListener extends Listener
{
    public function handle($data){
        $this->loader->loadModel("stock")->take($data["item"]);
    }
}
```

## Fire it

```php
Events::fire("order.paid", ["id" => 5, "item" => 12]);
```

The listeners run in their order, and the next line of yours runs after them. An event that is not in the file is an error, so a misspelled name does not go unnoticed. See the whole list, and what is missing, with:

```bash
php zlight show:events
```

## When a listener fails

What it throws comes out of `fire()`, and the listeners after it do not run. Work that may fail without stopping the visitor, such as a mail, belongs in a job.

Fire after your data is saved, not in the middle of a transaction.

## Live updates in the browser

An event does not reach open pages by itself. For that, let a job send it to a service for live updates, such as Pusher or Ably, with their package or with [`HttpClient`](http-client.md). Often it is enough that the page asks an API route again every few seconds.
