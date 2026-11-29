# Asonex Custom-Order Testing Guide

## Purpose

This guide covers manual and automated testing for made-to-order requests, quotations, conversations, fitting responses, reminders, payment hand-off, production and fulfilment.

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
- one fitting occurring within 24 hours;
- one production deadline occurring within three days.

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

Expected result: one **Your custom quote expires soon** notification exists. Running the command again must not create a duplicate.

### 8. Fitting reminder

Run the reminder command and check notifications for the fitting customer and designer.

Expected result: both participants receive a fitting reminder containing the scheduled date and time. A second command run creates no duplicate.

### 9. Production deadline reminder

Run the reminder command and check the due request for its customer and designer.

Expected result: both participants receive the appropriate deadline notification. The request records that its reminder has been sent.

### 10. Existing order workflow regression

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

Run the custom-order suite:

```bash
php artisan test --compact tests/Feature/CustomOrderCommunicationTest.php tests/Feature/CustomOrderWorkflowTest.php tests/Feature/CustomOrderDemoSeederTest.php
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

1. Customer/designer cancellation policy and refund eligibility.
2. Dispute and alteration-request workflow.
3. Quote expiration and automatic transition of expired requests.
4. Email and optional SMS delivery for critical custom-order notifications.
5. Admin custom-order operations and intervention tools.
6. Designer capacity calendar and blackout dates.
7. Audit history for status, quote and measurement changes.
8. Payment reconciliation, refunds and designer settlement reporting.
9. Object-storage configuration and malware scanning for private uploads.
10. Browser-level end-to-end tests for payment callbacks and responsive layouts.
