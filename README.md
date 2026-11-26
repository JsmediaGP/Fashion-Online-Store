# Nigerian Fashion Marketplace

This repository will contain a Laravel marketplace for Nigerian fashion designers. Customers will be able to buy ready-to-wear products and commission verified designers for made-to-measure clothing, with structured measurements, payments, fulfilment, reviews, and dispute handling.

The product will launch as a responsive web application. Ready-to-wear will be the primary public shopping experience, while custom sewing will begin as a controlled service offered by approved designers.

## Project documents

- [Product blueprint](docs/PRODUCT_BLUEPRINT.md)
- [System modules](docs/MODULES.md)
- [Delivery roadmap](docs/ROADMAP.md)

## Current status

Milestone One is in progress. The repository now contains Laravel 13 with the official Livewire starter kit, authentication, email verification, password reset, passkeys, two-factor authentication, marketplace account roles, designer applications, designer profiles, administrative review actions, and audit logging.

The designer-application domain workflow is implemented and covered by automated tests. The next slice is its customer and administrator interface, followed by private verification-document uploads and notifications.

## Local setup

```bash
composer setup
composer run dev
```

The development environment currently uses SQLite. Production database credentials can be supplied through environment variables when PostgreSQL is provisioned.

Because the repository's parent path contains an apostrophe, the optional Livewire Blaze compiler is disabled and compiled views use a temporary directory. Standard Blade and Livewire rendering remain enabled.

