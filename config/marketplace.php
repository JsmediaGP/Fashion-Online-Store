<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Unpaid Order Expiry
    |--------------------------------------------------------------------------
    |
    | Ready-to-wear orders hold stock from the moment they are placed. Orders
    | that stay unpaid, or whose delivery quote is never settled, for longer
    | than these windows are cancelled so the stock can be sold again. Customers
    | are always reminded this many hours before an unpaid order is cancelled.
    |
    */

    'unpaid_order_hours' => (int) env('MARKETPLACE_UNPAID_ORDER_HOURS', 24),

    'payment_reminder_hours' => (int) env('MARKETPLACE_PAYMENT_REMINDER_HOURS', 6),

    'delivery_quote_hours' => (int) env('MARKETPLACE_DELIVERY_QUOTE_HOURS', 72),

];
