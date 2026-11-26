# System Modules and Responsibilities

## 1. Architectural approach

The application will be a Laravel modular monolith. Modules are business boundaries inside one deployable application, not separate services. Each module owns its rules, use cases, policies, events, and tests while sharing infrastructure through explicit interfaces.

A practical structure is:

```text
app/
  Domain/
    Identity/
    Designers/
    Catalog/
    Inventory/
    Measurements/
    CustomOrders/
    Cart/
    Orders/
    Payments/
    Fulfilment/
    Conversations/
    Reviews/
    Disputes/
    Notifications/
    Administration/
  Http/
  Infrastructure/
  Support/
```

This is a responsibility map, not a requirement to create empty folders before code exists. Folders should appear as each module is implemented.

## 2. Module catalogue

### Module 1: Platform foundation

**Purpose:** Establish the application runtime, coding standards, environments, and shared infrastructure.

**Includes:**

- Laravel installation and configuration;
- environment configuration;
- database, cache, queues, mail, and object storage;
- continuous integration;
- automated formatting and static analysis;
- base layouts and design tokens;
- health checks, logging, error tracking, and backups;
- seed data and factory conventions.

**Depends on:** Nothing.

**MVP:** Required.

### Module 2: Identity and access

**Purpose:** Authenticate users and authorise actions.

**Includes:**

- registration, login, logout, password reset, and email verification;
- customer, designer, staff, and administrator roles;
- granular staff permissions;
- account status and suspension;
- sessions and security events;
- optional multi-factor authentication for privileged accounts;
- server-side policies for every protected resource.

**Depends on:** Platform foundation.

**MVP:** Required and implemented first.

### Module 3: Customer profiles and addresses

**Purpose:** Store customer identity, contact preferences, and fulfilment addresses.

**Includes:**

- profile details;
- phone verification state;
- Nigerian address structure;
- default delivery address;
- notification preferences;
- account privacy and deletion requests.

**Depends on:** Identity and access.

**MVP:** Required.

### Module 4: Designer onboarding and storefronts

**Purpose:** Admit designers safely and present their businesses publicly.

**Includes:**

- designer application;
- identity and business documents;
- portfolio;
- review, rejection, revision, approval, suspension, and reactivation;
- settlement profile reference;
- public store name, biography, location, categories, policies, and media;
- pickup locations;
- capacity and working-calendar settings;
- performance summary and verification badges.

**Depends on:** Identity, profiles, private media, audit.

**MVP:** Required.

### Module 5: Catalogue and product publishing

**Purpose:** Publish discoverable ready-to-wear products.

**Includes:**

- categories and attributes;
- products and variants;
- sizes, colours, price, compare-at price, weight, fabric, and care instructions;
- product media;
- draft, published, archived, and suspended states;
- search, filtering, sorting, and public product pages;
- publishing history and administrative takedown controls.

**Depends on:** Designer storefronts, media, administration.

**MVP:** Required.

### Module 6: Inventory

**Purpose:** Prevent overselling and explain every stock change.

**Includes:**

- stock per product variant;
- inventory adjustments and reasons;
- checkout reservations with expiry;
- committed, available, and returned quantities;
- low-stock indicators;
- concurrency-safe stock operations.

**Depends on:** Catalogue.

**MVP:** Required.

### Module 7: Measurement profiles

**Purpose:** Capture reusable and historically accurate body or garment measurements.

**Includes:**

- recipient profiles;
- garment-specific measurement templates;
- measurement values and units;
- validation ranges;
- instructions and illustrations;
- version history and immutable order snapshots;
- source of measurement;
- sharing authorisation with an assigned designer;
- privacy controls.

**Depends on:** Customer profiles, private media, administration.

**MVP:** Required for custom pilot.

### Module 8: Custom service configuration

**Purpose:** Describe what each designer can make and under what conditions.

**Includes:**

- supported garment categories;
- starting price guidance;
- normal and rush turnaround;
- concurrent-order capacity;
- blackout dates;
- fabric modes;
- alteration policy;
- service availability.

**Depends on:** Designers, categories.

**MVP:** Required for custom pilot.

### Module 9: Custom requests and quotations

**Purpose:** Convert a customer idea into an agreed and payable production specification.

**Includes:**

- request wizard;
- inspiration attachments;
- measurement snapshot;
- fabric responsibility;
- budget, occasion, location, and deadline;
- designer questions and customer answers;
- decline reasons;
- itemised quotations and expiry;
- quote acceptance;
- deposits/full-payment configuration approved by the payment provider;
- post-acceptance change requests;
- production milestones.

**Depends on:** Designers, measurements, conversations, payments, orders.

**MVP:** Controlled pilot.

### Module 10: Cart and checkout

**Purpose:** Produce an accurate, payable ready-to-wear purchase.

**Includes:**

- single-designer cart rule;
- variant and quantity selection;
- server-side repricing;
- inventory reservation;
- delivery or pickup selection;
- fee, commission, discount, and total calculation;
- terms acknowledgement;
- checkout expiration;
- payment initialisation.

**Depends on:** Catalogue, inventory, profiles, fulfilment, payments.

**MVP:** Required.

### Module 11: Orders

**Purpose:** Maintain the commercial agreement and fulfilment lifecycle.

**Includes:**

- ready-to-wear and custom order types;
- immutable line-item snapshots;
- order numbering;
- customer and designer views;
- explicit state transitions;
- cancellation rules;
- deadline and service-level monitoring;
- order history and event timeline;
- financial, fulfilment, return, and dispute states kept separately.

**Depends on:** Checkout or accepted quote.

**MVP:** Required.

### Module 12: Payments, ledger, refunds, and payouts

**Purpose:** Reconcile external money movement with marketplace obligations.

**Includes:**

- payment-provider customer and subaccount references;
- payment initialisation and verification;
- signed webhook ingestion;
- idempotent provider-event processing;
- internal ledger entries;
- platform commissions;
- full and partial refunds;
- chargebacks;
- payout/settlement records;
- reconciliation reports and exception queue.

**Depends on:** Orders, designers, administration.

**MVP:** Required.

**Boundary:** The provider moves money. The application records and reconciles it; it does not invent a wallet.

### Module 13: Fulfilment, pickup, and delivery

**Purpose:** Move an order from designer to customer with traceable evidence.

**Includes:**

- fulfilment method and fee quote;
- pickup locations and collection codes;
- designer-managed shipments;
- provider-managed shipments;
- tracking events;
- dispatch and delivery evidence;
- failed attempts and rescheduling;
- delivery provider adapters.

**Depends on:** Addresses, designers, orders.

**MVP:** Pickup and designer-managed delivery; one provider integration may follow.

### Module 14: Conversations and media

**Purpose:** Keep transaction-relevant communication attached to the correct context.

**Includes:**

- order/request conversation threads;
- participant authorisation;
- text messages and private attachments;
- system-generated timeline messages;
- message reporting and moderation;
- upload processing and expiring downloads.

**Depends on:** Identity, storage, custom requests, orders.

**MVP:** Required for custom pilot; simplified order support for ready-to-wear.

### Module 15: Returns and alterations

**Purpose:** Resolve eligible post-delivery problems through a documented workflow.

**Includes:**

- policy eligibility checks;
- ready-to-wear return requests;
- size exchanges;
- custom alteration requests;
- evidence;
- approval/rejection;
- return shipment or alteration appointment;
- receipt and inspection;
- resulting refund or redelivery.

**Depends on:** Orders, fulfilment, payments, conversations.

**MVP:** Required in an operational form, even if staff-driven.

### Module 16: Disputes

**Purpose:** Provide fair, auditable resolution when normal service recovery fails.

**Includes:**

- dispute categories;
- evidence and deadlines;
- staff assignment;
- customer and designer responses;
- internal notes separated from participant-visible messages;
- decisions and appeals policy;
- financial and non-financial remedies;
- audit history.

**Depends on:** Orders, payments, fulfilment, conversations, administration.

**MVP:** Required before accepting real payments.

### Module 17: Reviews and reputation

**Purpose:** Help customers make decisions using verified performance evidence.

**Includes:**

- completed-order eligibility;
- multi-dimension ratings;
- text and optional customer media;
- designer responses;
- reporting and moderation;
- aggregate ratings;
- operational performance metrics kept distinct from public reviews.

**Depends on:** Completed orders, moderation.

**MVP:** Basic verified reviews.

### Module 18: Notifications

**Purpose:** Deliver timely information and required actions through appropriate channels.

**Includes:**

- domain-event listeners;
- in-app and email notifications;
- templates;
- user preferences;
- delivery logs;
- retries and failure monitoring;
- future SMS/WhatsApp adapters.

**Depends on:** All transactional modules.

**MVP:** In-app and email.

### Module 19: Administration, support, and audit

**Purpose:** Operate the marketplace safely.

**Includes:**

- actionable work queues;
- user and designer management;
- product takedown and policy enforcement;
- order intervention;
- refund and dispute tools;
- configuration for categories, measurements, policies, fees, and commissions;
- impersonation only if strictly controlled and audited;
- audit logs;
- operational reporting.

**Depends on:** Identity plus each administered module.

**MVP:** Required throughout development, not added at the end.

### Module 20: Analytics and growth

**Purpose:** Understand marketplace health and support later growth features.

**Includes:**

- funnel and cohort events;
- order economics;
- operational service levels;
- designer performance;
- search analytics;
- promotions, referrals, favourites, and merchandising in later releases.

**Depends on:** Stable transactional modules.

**MVP:** Essential operational reports only. Growth functionality is deferred.

## 3. Cross-module domain events

Modules communicate through application calls for synchronous rules and domain events for side effects. Example events include:

```text
DesignerApplicationSubmitted
DesignerApproved
ProductApproved
InventoryReserved
PaymentConfirmed
OrderPlaced
OrderAccepted
CustomQuoteIssued
CustomQuoteAccepted
ProductionDeadlineApproaching
OrderDispatched
OrderDelivered
ReturnRequested
DisputeOpened
RefundCompleted
ReviewSubmitted
```

Notifications, analytics, audit records, and certain queued provider operations can listen to these events without placing their concerns inside the core transaction.

## 4. First module slice

The first development slice should prove the architecture vertically:

1. Install and configure Laravel.
2. Implement registration, login, verification, and password reset.
3. Establish roles and authorisation policies.
4. Let a customer start a designer application.
5. Let an administrator review, request revision, approve, or reject it.
6. Convert an approved applicant into a designer without creating a second user account.
7. Show the approved public storefront shell.
8. Record application decisions in the audit log.
9. Cover the workflow with feature tests.

This creates the first usable marketplace capability and provides the identity foundation required by every later module.

