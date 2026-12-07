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
    | Customers may report a problem for this many hours after delivery is
    | confirmed, and are reminded shortly before the period ends. Designer
    | payout is held until it ends. A faulty item may still be reported for a
    | few days after that; any refund is then recovered from the designer.
    | The case deadlines limit how long each party may take before the case
    | moves on by itself.
    |
    */

    'report_hours' => [
        'ready_to_wear' => (int) env('MARKETPLACE_REPORT_HOURS', 24),
        'custom' => (int) env('MARKETPLACE_CUSTOM_REPORT_HOURS', 48),
    ],

    'report_reminder_hours' => (int) env('MARKETPLACE_REPORT_REMINDER_HOURS', 6),

    'hidden_fault_days' => (int) env('MARKETPLACE_HIDDEN_FAULT_DAYS', 7),

    'issue_deadline_days' => [
        'awaiting_designer' => 2,
        'awaiting_return' => 5,
        'return_in_transit' => 7,
        'in_alteration' => 7,
        'alteration_returned' => 3,
        'awaiting_fee_acceptance' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery Proof
    |--------------------------------------------------------------------------
    |
    | When a designer uploads proof of delivery, the order is confirmed by
    | itself after this many hours unless the customer says it has not
    | arrived. Asonex then decides.
    |
    */

    'delivery_proof_hours' => (int) env('MARKETPLACE_DELIVERY_PROOF_HOURS', 72),

    /*
    |--------------------------------------------------------------------------
    | Platform Fee and Designer Payouts
    |--------------------------------------------------------------------------
    |
    | Customers pay the platform fee once per checkout. Designers receive part
    | of a custom order upfront and the rest after the report period. Amounts
    | are in kobo. Transfers are simulated unless the driver is "paystack".
    |
    */

    'platform_fee' => [
        'percent' => (float) env('MARKETPLACE_FEE_PERCENT', 5),
        'minimum_minor' => (int) env('MARKETPLACE_FEE_MINIMUM', 50000),
        'maximum_minor' => (int) env('MARKETPLACE_FEE_MAXIMUM', 500000),
    ],

    'advance' => [
        'percent' => 40,
        'reduced_percent' => 20,
        'trusted_after_orders' => 3,
        'maximum_minor' => 10000000,
    ],

    'transfer_driver' => env('MARKETPLACE_TRANSFER_DRIVER', 'simulated'),

    /*
     * Bank names and account-name lookups come from Paystack ('paystack') even while transfers are
     * simulated, because they only read data. 'simulated' is for automated tests. The list below is
     * used by tests and as a fallback when Paystack's bank list cannot be loaded.
     */
    'bank_lookup' => env('MARKETPLACE_BANK_LOOKUP', 'paystack'),

    'banks' => [
        '044' => 'Access Bank',
        '070' => 'Fidelity Bank',
        '011' => 'First Bank of Nigeria',
        '214' => 'First City Monument Bank',
        '058' => 'Guaranty Trust Bank',
        '50211' => 'Kuda Bank',
        '50515' => 'Moniepoint MFB',
        '999992' => 'OPay',
        '999991' => 'PalmPay',
        '076' => 'Polaris Bank',
        '221' => 'Stanbic IBTC Bank',
        '232' => 'Sterling Bank',
        '032' => 'Union Bank of Nigeria',
        '033' => 'United Bank For Africa',
        '035' => 'Wema Bank',
        '057' => 'Zenith Bank',
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies and Support
    |--------------------------------------------------------------------------
    |
    | Every order records the policy version it was placed under, and every
    | customer and designer records the versions they agreed to. Change a
    | version whenever its wording changes in a way people must agree to again;
    | they are then asked to accept it the next time they visit. The business
    | details are shown on the policy pages once they are set.
    |
    */

    'policy_version' => '2026-12-06',

    'designer_agreement_version' => '2026-12-06',

    'support_email' => env('MARKETPLACE_SUPPORT_EMAIL'),

    'business' => [
        'name' => env('MARKETPLACE_BUSINESS_NAME'),
        'registration' => env('MARKETPLACE_BUSINESS_REGISTRATION'),
        'address' => env('MARKETPLACE_BUSINESS_ADDRESS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Engines and Link Previews
    |--------------------------------------------------------------------------
    |
    | The public social profiles listed for Asonex in Google results, as a
    | comma-separated list of full links, and the X handle shown on link
    | previews. Search engines are only allowed in when the app runs in
    | production, so test and demo copies of the site stay out of results.
    |
    */

    'social_profiles' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'MARKETPLACE_SOCIAL_PROFILES',
        'https://www.instagram.com/asonexng,https://x.com/asonexng',
    ))))),

    'x_handle' => env('MARKETPLACE_X_HANDLE', '@asonexng'),

    /*
    |--------------------------------------------------------------------------
    | Custom Order Monitoring
    |--------------------------------------------------------------------------
    |
    | Days without progress before a custom order is shown to the team as stuck,
    | and how long the team must wait before sending another reminder.
    |
    */

    'custom_monitoring' => [
        'designer_reply_days' => 2,
        'customer_reply_days' => 5,
        'production_update_days' => 5,
        'due_soon_days' => 3,
        'reminder_hours' => 24,
    ],

];
