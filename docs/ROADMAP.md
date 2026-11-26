# Product and Engineering Roadmap

## 1. Delivery strategy

Work will be delivered in vertical milestones. Each milestone must include customer/designer interfaces where relevant, administration, authorisation, validation, auditability, automated tests, and basic operational documentation.

The roadmap is ordered by dependency and business risk. Calendar estimates should be assigned only after team size, frontend approach, payment-provider arrangement, and launch commitments are confirmed.

## 2. Stage zero: Business and policy validation

### Objectives

- Confirm the first customer segment and launch city.
- Recruit five to ten potential founding designers.
- Interview customers and designers.
- Run manually assisted ready-to-wear and custom orders.
- Define the commercial and policy assumptions the software must enforce.

### Deliverables

- customer and designer interview notes;
- initial categories and price bands;
- designer verification checklist;
- commission hypothesis;
- ready-to-wear return policy;
- custom alteration/refund policy;
- fulfilment responsibility matrix;
- payment-provider confirmation for commissions, settlement, refunds, and any deposit model;
- privacy and consumer-protection review plan.

### Exit criteria

- At least five designers are willing to pilot under the proposed rules.
- The team has observed real order handling rather than relying only on opinions.
- Payment and payout assumptions are confirmed with a provider.
- The MVP policies are specific enough to implement.

## 3. Milestone one: Platform foundation and identity

### Customer value

Users can register securely, and designers can apply to join the marketplace.

### Scope

- Laravel application installation;
- local and test environment;
- database and queue configuration;
- authentication and email verification;
- roles and permissions;
- customer profile shell;
- designer application and private document uploads;
- admin application-review queue;
- approve, reject, and request-revision workflow;
- public designer storefront shell;
- audit logging;
- feature and policy tests;
- continuous integration.

### Exit criteria

- An ordinary user cannot access staff or designer-only actions.
- A designer applicant remains a normal user until approved.
- An administrator can complete the full application workflow.
- Sensitive documents are not publicly accessible.
- Decisions are audited and tested.

## 4. Milestone two: Ready-to-wear catalogue and inventory

### Customer value

Customers can discover approved designers and browse products that are actually available.

### Scope

- categories and attributes;
- product drafts;
- variants, prices, sizes, colours, and stock;
- image processing;
- direct publishing by approved designers;
- public catalogue and product pages;
- designer storefront catalogue;
- search, filter, and sort;
- inventory movements;
- admin and designer catalogue tools.

### Exit criteria

- Only published products from active, approved designers are public.
- Price and inventory updates are validated and audited where necessary.
- Concurrent stock changes cannot create invalid quantities.
- Catalogue pages work on small mobile screens.

## 5. Milestone three: Checkout, payments, and ready-to-wear orders

### Customer value

Customers can pay for ready-to-wear products and follow their orders.

### Scope

- single-designer cart;
- inventory reservation;
- addresses;
- pickup/delivery selection;
- server-side totals;
- payment-provider integration;
- signed and idempotent webhooks;
- order creation and item snapshots;
- designer order acceptance and processing;
- cancellation rules;
- payment ledger and reconciliation view;
- transactional notifications;
- admin order support.

### Exit criteria

- Duplicate provider events cannot duplicate orders or ledger entries.
- Product price changes cannot alter a paid order.
- Failed or abandoned checkout releases inventory.
- Order totals reconcile with provider records.
- Paid orders appear promptly in designer and admin work queues.

## 6. Milestone four: Pickup, delivery, completion, and reviews

### Customer value

Customers can receive or collect orders with traceable confirmation and leave verified feedback.

### Scope

- pickup locations;
- one-time collection codes;
- designer-managed delivery;
- shipment records and tracking events;
- failed-delivery handling;
- delivery confirmation;
- basic return/refund request;
- completed-order reviews;
- service-level alerts;
- operational fulfilment dashboard.

### Exit criteria

- The platform can explain where every paid order is operationally.
- Collection and delivery have evidence.
- Only eligible customers can review.
- Late and failed deliveries are visible to operations staff.

### MVP launch gate

A controlled ready-to-wear beta can begin after this milestone if legal, policy, payment, security, backup, and support readiness checks pass.

## 7. Milestone five: Measurement profiles and designer services

### Customer value

Customers can create reusable measurement profiles, and designers can publish the custom services they are available to perform.

### Scope

- recipients and measurement profiles;
- garment-specific templates;
- guided inputs and validation;
- versioning and snapshots;
- private media where required;
- designer service categories;
- turnaround, capacity, blackout dates, and rush settings;
- fabric modes and alteration policy.

### Exit criteria

- Historical measurement snapshots never change when a profile is edited.
- Designers see measurements only for authorised requests/orders.
- Impossible or suspicious values are flagged for confirmation.

## 8. Milestone six: Custom requests, quotes, and production

### Customer value

Customers can commission approved designers through a structured and accountable workflow.

### Scope

- custom request wizard;
- inspiration attachments;
- fabric responsibility;
- budget and deadline;
- availability checks;
- request conversation;
- designer decline/quote workflow;
- itemised quotes and expiry;
- acceptance and payment;
- requirement and measurement snapshots;
- production milestones;
- controlled change requests;
- deadline monitoring;
- admin custom-order dashboard.

### Exit criteria

- A custom order cannot start without confirmed requirements and measurements.
- Accepted terms cannot be silently modified.
- Changes to price or deadline require explicit acceptance.
- Staff can see blocked, late, and high-risk custom orders.

### Custom pilot gate

Custom ordering initially opens only to selected designers and customers. Operations staff monitor every order until on-time delivery, alteration, and dispute rates are understood.

## 9. Milestone seven: Returns, alterations, disputes, and mature finance

### Customer value

Customers and designers receive consistent remedies when an order goes wrong.

### Scope

- eligibility rules;
- ready-to-wear returns and exchanges;
- custom alterations;
- dispute cases and evidence;
- staff assignment and response deadlines;
- decisions and remedies;
- full and partial refunds;
- chargebacks and payout adjustments;
- designer settlement reporting;
- customer and designer case timelines.

### Exit criteria

- Every remedy is linked to the order, evidence, policy reason, actor, and financial effect.
- Refund and settlement reports reconcile with the payment provider.
- Sensitive internal notes are not exposed to case participants.

## 10. Milestone eight: Scale and optimisation

This milestone is driven by evidence after launch, not completed automatically.

Candidate work includes:

- logistics-provider integration;
- dedicated search engine;
- advanced designer performance and ranking;
- multi-designer checkout;
- mobile API and applications;
- SMS/WhatsApp transactional messaging;
- fabric partnerships;
- promoted products and designer subscriptions;
- referrals and promotions;
- international shipping and diaspora payments;
- virtual try-on or assisted measurement after accuracy and privacy validation.

## 11. Initial backlog for milestone one

### Product decisions

- Choose the product name and temporary internal application name.
- Choose Inertia with Vue/React or Livewire for the first web interface.
- Confirm the initial administrator creation process.
- Define the designer application fields and required evidence.
- Define approval, rejection, revision, suspension, and reapplication rules.

### Engineering tasks

- Install the current supported Laravel version.
- Configure the database and test database.
- Configure queues and mail capture for development.
- Add formatting, static analysis, and the test command.
- Install the selected authentication starter.
- Create user account states and role/permission rules.
- Implement email verification and password reset.
- Create designer application migrations, models, policies, factories, and states.
- Implement private document upload.
- Build customer application form and status page.
- Build admin review list and decision interface.
- Build approved storefront shell.
- Add audit events and notifications.
- Write workflow, validation, policy, and storage tests.
- Add CI checks.

### First demonstrable scenario

```text
Customer registers
  -> verifies email
  -> submits designer application
  -> uploads required evidence
  -> sees application as under review
Administrator reviews application
  -> requests a correction
Customer resubmits
Administrator approves
  -> customer gains designer capabilities
  -> public storefront becomes available
  -> all decisions appear in the audit history
```

## 12. Definition of done

A feature is not complete merely because its happy-path screen works. For each applicable feature, completion requires:

- agreed acceptance criteria;
- mobile-responsive customer/designer interface;
- administration or support capability;
- server-side validation and authorisation;
- accessible loading, empty, success, and error states;
- audit entry for sensitive actions;
- automated happy-path and failure-path tests;
- queued side effects where appropriate;
- logs and operational visibility;
- no unresolved critical security issue;
- documentation of new configuration or operational steps.

## 13. Immediate next step

Before installing Laravel, settle three implementation choices:

1. **Frontend:** Livewire for a PHP-centred application, or Inertia with Vue/React for a richer SPA-like experience.
2. **Database:** PostgreSQL or MySQL 8.4.
3. **Initial payment provider:** Paystack or Flutterwave, subject to confirmation of marketplace settlement and custom-order payment requirements.

The frontend and database choices are required for project scaffolding. The payment provider can be abstracted and integrated during milestone three, but commercial discussions should start during stage zero.

