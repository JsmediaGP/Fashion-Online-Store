# Asonex Custom-Order Testing Guide

## Purpose

This guide covers manual and automated testing for made-to-order requests, quotations, conversations, fitting responses, reminders, payment hand-off, production, fulfilment, cancellations and refunds.

## Local setup

Run the following from the project root:

```bash
php artisan migrate
php artisan db:seed --class=CustomOrderDemoSeeder --no-interaction
npm run dev
php artisan serve
```

The custom-order seeder is repeatable. It replaces only demo records whose references begin with `ASX-DEMO-CUS-` or `ASX-CUSTOM-DEMO-`.

If the marketplace accounts and products have not been created yet, use a fresh development database:

```bash
php artisan migrate:fresh --seed
```

Do not run `migrate:fresh` against a database containing information that must be retained.

## Demo accounts

Every demo account uses the password `password`.

| Role | Email | Recommended use |
| --- | --- | --- |
| Customer | `you@fashionhub.test` | Quote, payment, production and fitting scenarios |
| Customer | `shopper2@fashionhub.test` | Secondary customer and unread-message checks |
| Customer | `shopper3@fashionhub.test` | Completed and confirmed order checks |
| Designer | `designer1@fashionhub.test` | Submitted, quote, payment, production and completed requests |
| Designer | `designer2@fashionhub.test` | Review, revision, fitting and ready requests |
| Designer | `designer3@fashionhub.test` | Delivery quote and production requests |
| Designer | `designer4@fashionhub.test` | Reschedule-request scenario |
| Designer | `designer5@fashionhub.test` | Review, quote and delivery setup |
| Administrator | `admin@fashionhub.test` | Administrative access |

## Seeded data

The demo database contains:

- 25 custom requests, five for each designer;
- 19 custom quotations;
- 14 linked orders;
- 10 paid custom orders;
- 2 fitting appointments;
- 28 production updates;
- unread customer/designer messages;
- one quote expiring within 24 hours;
- one already-expired quote for the automatic expiry check;
- one fitting occurring within 24 hours;
- one production deadline occurring within three days;
- two customer cancellation requests awaiting review;
- one designer cancellation with a full refund awaiting completion.

## Manual test scenarios

### 1. Designer request workspace

1. Sign in as `designer1@fashionhub.test`.
2. Open **Custom requests**.
3. Confirm the summary totals, queue tabs and unread-message total are visible.
4. Search for `Hand-beaded`.
5. Filter by fulfilment method and sort by **Needed soonest**.
6. Open a request carrying a **new** message badge.
7. Return to the list and confirm that request no longer carries the badge.

Expected result: only the signed-in designer's requests appear, filters remain in the URL, and opening a conversation marks only incoming messages as read.

### 2. Customer unread messages

1. Sign in as `you@fashionhub.test`.
2. Open **My account → Custom requests**.
3. Confirm the total unread count and individual **new** badges are present.
4. Open one request with unread messages.
5. Return to the request list.

Expected result: the opened request's incoming messages are marked read while unread badges on other requests remain.

### 3. Accept a fitting

1. Sign in as a customer with a proposed fitting.
2. Open the custom request.
3. Locate **Fitting proposed**.
4. Select **Accept**.
5. Sign in as the associated designer and open notifications.

Expected result: the fitting becomes **Accepted**, the response time is recorded, and the designer receives a notification.

### 4. Request another fitting time

1. Open a customer request containing a proposed fitting.
2. Expand **Request another time**.
3. Select a future date and time.
4. Enter the reason or customer availability.
5. Submit the response.
6. Sign in as the associated designer and open that custom request.

Expected result: the designer sees the customer's preferred time and note in an amber action card.

### 5. Designer confirms a replacement fitting

1. Sign in as `designer4@fashionhub.test`.
2. Open the fitting request that contains a customer reschedule request.
3. Review the preferred alternative time.
4. Use **Propose a fitting** to send a replacement time.
5. Sign back in as the customer.

Expected result: the previous request becomes **Cancelled**, one new fitting becomes **Proposed**, and the customer receives a notification.

### 6. Conversation isolation

1. As one customer, copy the URL of a custom request.
2. Sign in as a different customer.
3. Attempt to open the copied URL or submit a fitting response for it.

Expected result: the application returns a not-found response and does not reveal the request.

### 7. Quote reminder

Run:

```bash
php artisan custom-orders:send-reminders
```

Sign in as the customer owning the quote that expires within 24 hours and open notifications.

Expected result: one **Your custom quote expires soon** notification exists, the already-expired quote becomes **Expired**, and its request returns to **Reviewing**. Running the command again must not create duplicate notifications.

### 8. Fitting reminder

Run the reminder command and check notifications for the fitting customer and designer.

Expected result: both participants receive a fitting reminder containing the scheduled date and time. A second command run creates no duplicate.

### 9. Production deadline reminder

Run the reminder command and check the due request for its customer and designer.

Expected result: both participants receive the appropriate deadline notification. The request records that its reminder has been sent.

### 10. Cancel an unpaid order

1. Sign in as the customer who owns a custom order awaiting payment.
2. Open the order from **My account → Orders**.
3. Enter a cancellation reason of at least 20 characters.
4. Submit the cancellation.

Expected result: the designer order and linked custom request are cancelled immediately. The case shows **Cancelled — no refund**, because no money was collected.

### 11. Request cancellation before production

1. Open a paid custom order whose designer status is **Confirmed**.
2. Submit a cancellation reason.
3. Sign in as `admin@fashionhub.test` and open **Cancellations & refunds**.
4. Open the **Pending review** tab and approve the request.

Expected result: the case is classified as a full refund, the commission is cancelled after approval, and the case moves to **Refund pending**.

### 12. Review a cancellation during production

1. Open a paid custom order whose designer status is **Processing**.
2. Submit a cancellation request as its customer.
3. Sign in as the administrator and open the cancellation queue.
4. Enter an approved refund amount and a decision note, then approve it.

Expected result: production-stage cancellation requires manual review; the refund cannot exceed that designer order's total.

### 13. Designer cancellation

1. Sign in as a designer with a paid order in **Confirmed** or **Processing**.
2. Cancel the order and provide a reason.
3. Open the administrator cancellation queue.

Expected result: the order is cancelled immediately, the customer is notified, and a full-refund case appears as **Refund pending**.

### 14. Record an externally completed refund

1. Complete the refund in Paystack or the payment provider dashboard.
2. In **Cancellations & refunds → Refund pending**, enter the provider refund reference.
3. Select **Mark refunded**.

Expected result: the case records the external reference, resolver and completion time. When refunds cover the complete parent order total, its payment status becomes **Refunded**. This action records a completed external refund; it does not initiate a Paystack refund.

### 15. Existing order workflow regression

Complete these checks after communication testing:

1. Designer reviews a submitted request.
2. Designer sends an itemised quote.
3. Customer requests a revision.
4. Designer sends the revised quote.
5. Customer accepts the quote.
6. Designer submits a delivery quote when delivery is required.
7. Customer accepts delivery pricing and completes payment.
8. Designer publishes production updates.
9. Designer proposes a fitting and processes the response.
10. Designer marks the order ready and completes pickup or delivery confirmation.

## Automated verification

Run communication tests:

```bash
php artisan test --compact tests/Feature/CustomOrderCommunicationTest.php
```

Run cancellation, refund and quote-expiry tests:

```bash
php artisan test --compact tests/Feature/OrderCancellationWorkflowTest.php
```

Run the custom-order suite:

```bash
php artisan test --compact tests/Feature/OrderCancellationWorkflowTest.php tests/Feature/CustomOrderCommunicationTest.php tests/Feature/CustomOrderWorkflowTest.php tests/Feature/CustomOrderDemoSeederTest.php
```

Run the complete application suite:

```bash
php artisan test --compact
```

Validate the scheduler:

```bash
php artisan schedule:list
php artisan schedule:run
```

For continuous local testing, keep this running in a separate terminal:

```bash
php artisan schedule:work
```

## Production scheduler requirement

The server must execute Laravel's scheduler every minute:

```cron
* * * * * cd /path/to/asonex && php artisan schedule:run >> /dev/null 2>&1
```

The application evaluates custom-order reminders hourly and prevents overlapping executions. Configure a persistent cache driver shared by all application instances before using multiple servers.

## Testing evidence to record

For every failed scenario, record:

- account and role used;
- custom request or order reference;
- steps performed;
- expected and actual result;
- screenshot or screen recording;
- browser console error, if any;
- relevant lines from `storage/logs/laravel.log`;
- whether the problem can be reproduced after refresh.

## Remaining work before production launch

1. Dispute and alteration-request workflow for shipped, ready and delivered work.
2. Email and optional SMS delivery for critical custom-order notifications.
3. Designer capacity calendar and blackout dates.
4. Audit history for status, quote and measurement changes.
5. Paystack refund initiation, webhook reconciliation and designer settlement reporting.
6. Object-storage configuration and malware scanning for private uploads.
7. Browser-level end-to-end tests for payment callbacks and responsive layouts.
