<?php
/**
 * What happens in this site => who is told of it, in this order. Events::fire("order.paid", ["id" => 5]) runs them
 *
 * "SendReceipt"     the class SendReceiptListener, made with: php zlight create:listener SendReceipt
 * "job:SendReceipt" the job SendReceipt, which a worker runs later
 * function($data, $app){ } a function written here
 */
return [
    // "order.paid" => ["UpdateStock", "job:SendReceipt"],
];
?>