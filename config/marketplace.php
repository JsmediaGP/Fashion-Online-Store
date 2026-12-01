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

    /*
    |--------------------------------------------------------------------------
    | Problem Reports
    |--------------------------------------------------------------------------
    |
    | Customers may report a problem for this many days after delivery. Designer
    | payout is held until the period ends. The case deadlines limit how long
    | each party may take before the case moves on by itself.
    |
    */

    'report_days' => [
        'ready_to_wear' => (int) env('MARKETPLACE_REPORT_DAYS', 2),
        'custom' => (int) env('MARKETPLACE_CUSTOM_REPORT_DAYS', 3),
    ],

    'issue_deadline_days' => [
        'awaiting_designer' => 2,
        'awaiting_return' => 5,
        'return_in_transit' => 7,
        'in_alteration' => 7,
        'alteration_returned' => 3,
        'awaiting_fee_acceptance' => 3,
    ],

];
