# Asonex

Asonex is a marketplace for independent Nigerian fashion designers. Customers buy ready-to-wear pieces or order made-to-measure clothing, and Asonex holds the payment until the order is finished.

## What it does

- **Shopping:** shop, search and filters, product and designer pages, saved items, cart, checkout with a platform fee, coupons that reduce the fee, saved addresses and Paystack payment.
- **Delivery:** pickup with a private handover code, or rider, park and courier delivery priced by the designer.
- **Custom orders:** saved measurements, requests with photos, itemised quotes, fittings, messages and production updates.
- **Problems and money:** problem reports, returns, alterations, disputes, refunds, payouts in two parts for custom orders, and a permanent ledger for every designer.
- **Designers:** application and approval, business profile, products, bank details checked automatically, availability, earnings and statement downloads.
- **Team:** designer reviews, users, orders, custom orders, payments, payouts, reports, coupons, products and featured products, disputes, cancellations, messages and an audit log.
- **Pages:** draft terms, privacy, returns and help pages, and a contact form.

## Built with

Laravel 13, PHP 8.4, Livewire 4, Flux UI, Tailwind CSS 4 and Fortify. Development uses SQLite; the time zone is Africa/Lagos.

## Set up

```bash
composer setup
php artisan migrate:fresh --seed
composer run dev
```

Open http://localhost:8000. `migrate:fresh --seed` erases the local database and loads test accounts and orders.

Every test account uses the password `password`:

| Account | Email |
| --- | --- |
| Administrator | admin@fashionhub.test |
| Support staff | staff@fashionhub.test |
| Designer | designer1@fashionhub.test |
| Customer | orders@fashionhub.test |

## Share from a laptop

```bash
composer run share
```

This builds the styles, starts the server, queue worker and scheduler, and opens a free Cloudflare quick tunnel (`cloudflared` must be installed). Look for the `https://….trycloudflare.com` address in the `tunnel` output and send it to testers. The address changes each time you run the command, and the site is only reachable while the laptop is awake and the command is running.

Before sharing, set `APP_DEBUG=false` and change the administrator and staff passwords, because the test passwords above are public.

## Settings

Set these in `.env`:

| Setting | Purpose |
| --- | --- |
| `PAYSTACK_SECRET_KEY` | Paystack test or live key for customer payments |
| `MARKETPLACE_TRANSFER_DRIVER` | `simulated` (default) or `paystack` for designer payouts and refunds |
| `MARKETPLACE_BANK_LOOKUP` | `paystack` (default) reads the bank list and account names from Paystack; tests use `simulated` |
| `MARKETPLACE_SUPPORT_EMAIL` | Where contact form messages are emailed |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Google sign-in |

Fees, report periods and other rules are in `config/marketplace.php`. Simulated Paystack responses are written to `storage/logs/payments.log`.

## Scheduled jobs

Run `php artisan schedule:work` locally, or a cron entry for `php artisan schedule:run` on a server. It sends reminders, cancels unpaid orders and moves problem reports forward every hour. Notification emails need a queue worker: `php artisan queue:work`.

## Checks

```bash
composer ci:check
```

This runs code style, static analysis and the full test suite.

## Notes

Because the parent folder name contains an apostrophe, the optional Livewire Blaze compiler is off and compiled views use a temporary folder. Normal rendering is unaffected.
