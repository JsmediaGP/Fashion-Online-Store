# Product Blueprint for the Nigerian Fashion Marketplace

## 1. Product definition

The platform is a managed multi-vendor fashion marketplace for Nigerian customers and Nigerian fashion designers. It supports two commercial models:

1. **Ready-to-wear commerce**: designers list finished products with sizes, colours, prices, and stock quantities.
2. **Made-to-measure commissions**: customers submit structured clothing requests with measurements, fabric choices, inspiration images, budgets, and deadlines; eligible designers respond with quotations and production timelines.

The platform's value is not limited to product discovery. It provides the trust and operational infrastructure that is usually missing when fashion orders are handled through social media and informal messaging:

- verified designers;
- structured order requirements;
- recorded measurements and approvals;
- transparent prices and deadlines;
- protected payment processing;
- delivery and pickup coordination;
- reviews, alterations, refunds, and dispute resolution.

## 2. Product principles

These principles guide product and engineering decisions.

### 2.1 Trust before scale

Designer verification, truthful listings, delivery evidence, customer support, and reliable dispute handling are core functionality. The platform should not accept unlimited designers until its verification and quality processes work.

### 2.2 Ready-to-wear and custom orders remain distinct

They can share customers, designers, payments, fulfilment, and reviews, but their order lifecycles must not be collapsed into one generic workflow.

### 2.3 One designer per checkout for the MVP

A cart containing products from several designers creates separate fulfilment, delivery fees, cancellations, refunds, and settlements. The initial checkout will contain products from one designer. The data model may support future marketplace aggregation without exposing it in the first release.

### 2.4 Operations must be representable in the system

Important agreements must not exist only in telephone calls or external chats. Measurements, quotes, deadlines, fabric responsibility, requested changes, dispatch, acceptance, and disputes must be recorded.

### 2.5 Responsive web before native mobile applications

The first customer, designer, and admin experiences will be responsive web interfaces. A future mobile application will use the same application services through an authenticated API.

### 2.6 Build a modular monolith

The first system will be one Laravel application with well-defined domain modules. Microservices are not justified at launch and would make payments, deployment, testing, and debugging harder.

## 3. Users and roles

### 3.1 Guest

A guest can browse published products from approved designers, search the catalogue, view policies, and begin registration.

### 3.2 Customer

A customer can:

- manage their account and addresses;
- create measurement profiles for themselves or other people;
- buy ready-to-wear products;
- submit and manage custom requests;
- accept or reject quotes;
- pay for orders;
- select pickup or delivery;
- communicate about an active order;
- confirm collection or delivery;
- request an alteration, return, refund, or dispute;
- review completed orders.

### 3.3 Designer

A designer is a user with an approved marketplace business profile. A designer can:

- submit verification information;
- manage a public storefront;
- publish ready-to-wear products and variants;
- manage inventory;
- define custom-service categories, turnaround times, capacity, and rush availability;
- receive custom requests and issue quotes;
- manage ready-to-wear and custom orders;
- record production milestones;
- arrange pickup or delivery;
- view earnings, commissions, refunds, and payouts;
- respond to disputes and reviews.

### 3.4 Operations and support staff

Staff permissions should be scoped. Depending on their assigned permission, staff can review designer applications, moderate products, assist orders, coordinate fulfilment, or handle disputes. Staff must not automatically have access to identity documents, measurements, or financial data.

### 3.5 Administrator

Administrators manage the marketplace configuration, categories, users, designers, commissions, content moderation, payments, refunds, disputes, reports, and staff permissions. Sensitive administrative actions must be audited.

## 4. Marketplace boundaries

### 4.1 Included in the initial product

- Nigeria-only customer addresses and NGN pricing.
- Responsive customer storefront.
- Designer onboarding and approval.
- Designer storefronts.
- Ready-to-wear products with variants and inventory.
- Single-designer carts and checkout.
- Structured custom requests and quotations.
- Versioned measurement profiles.
- Payment-provider integration.
- Pickup and basic home-delivery workflows.
- Order messages and attachments.
- Notifications.
- Reviews, support cases, refunds, and disputes.
- Administrative operations and reporting.

### 4.2 Deferred until after validation

- Native mobile applications.
- Multi-designer checkout.
- International sales and multiple currencies.
- Platform-operated fabric warehousing.
- Customer or designer wallets.
- Cash on delivery for custom work.
- AI body measurement.
- Virtual try-on.
- Live courier maps.
- Social feeds and influencer features.
- Auctions and bidding.
- Loyalty points and gift cards.
- Automated dynamic pricing.

## 5. Ready-to-wear lifecycle

### 5.1 Product publishing

1. Designer creates a draft product.
2. Designer adds description, category, fabric details, care instructions, images, price, variants, weight, and fulfilment time.
3. The platform validates required information.
4. Because the designer has already passed marketplace verification, the designer publishes the product directly.
5. The product becomes searchable only while published, the designer account is active, and it has sellable inventory.

### 5.2 Purchase and fulfilment

1. Customer selects a variant and quantity.
2. Inventory is reserved for a short checkout period.
3. Customer selects pickup or delivery and sees the complete payable amount.
4. Payment is initiated with a unique idempotency reference.
5. A verified payment webhook confirms payment.
6. The system converts the reservation to committed stock and creates the order.
7. Designer accepts and prepares the order within the marketplace service level.
8. Designer or courier records dispatch, or the item becomes ready for pickup.
9. Delivery or pickup is confirmed with evidence or a collection code.
10. The order becomes eligible for review and settlement according to payment-provider rules.

### 5.3 Ready-to-wear statuses

```text
pending_payment
paid
awaiting_designer_confirmation
processing
ready_for_pickup | dispatched
delivered | collected
completed
cancelled
return_requested
returned
refunded
disputed
```

Not every status is mutually exclusive at the database level. Payment, fulfilment, return, and dispute states should be tracked separately so one large status field does not become ambiguous.

## 6. Custom-order lifecycle

### 6.1 Request creation

The customer chooses a designer or begins with a service category. The request records:

- garment category;
- recipient;
- event date and required delivery date;
- budget range;
- inspiration images;
- colour and style notes;
- selected measurement snapshot;
- fabric arrangement;
- delivery location;
- alteration expectations;
- additional instructions.

### 6.2 Designer assessment and quote

1. The designer reviews the request and measurements.
2. The designer asks structured clarification questions if required.
3. The designer declines or submits a quote.
4. The quote itemises sewing, fabric, accessories, rush charge, delivery, platform fees where applicable, and estimated completion.
5. The quote has an expiry time and records whether the customer will pay in full or through an approved deposit structure.
6. Acceptance locks a snapshot of the quote, requirements, measurements, and delivery promise.

### 6.3 Production

Suggested milestones are:

1. requirements confirmed;
2. fabric confirmed or received;
3. cutting started;
4. sewing in progress;
5. finishing and quality check;
6. ready for dispatch or pickup.

Milestones are operational evidence, not a reason to overwhelm the customer with constant updates. The platform should notify the customer only at useful stages or when action is required.

### 6.4 Change requests

After quote acceptance, a requested change must create a recorded change request. The designer can:

- accept it without changing price or time;
- respond with an amended amount or deadline;
- reject it when work has progressed too far.

No accepted quote or measurement snapshot should be silently edited.

### 6.5 Completion, alteration, and disputes

After delivery, the customer can accept the garment, report a correctable fit issue, or open a dispute within the applicable window. The outcome may be an alteration, partial refund, full refund, rejection of the claim, or another documented remedy.

## 7. Measurements

### 7.1 Measurement profiles

A customer can maintain several named profiles, such as their own profile or a child's profile. Profiles are private and are not visible to every designer.

### 7.2 Garment-specific templates

Measurement requirements are configured by garment category. Each field has:

- a name and stable code;
- instructions and optional illustration;
- supported unit;
- reasonable validation range;
- whether it is required;
- applicable body or garment context.

### 7.3 Versioning

Each change creates a new version. A custom request refers to an immutable snapshot so later edits do not change an existing agreement.

### 7.4 Responsibility record

The platform records who took the measurements: the customer, an independent tailor, the selected designer, or a future measurement partner. The designer must confirm that the submitted set is sufficient before production starts.

### 7.5 Privacy

Measurement data and photographs must be access-controlled, excluded from public profiles, protected in storage, and retained only as long as justified by customer service, accounting, and legal requirements.

## 8. Fabric responsibility

Every custom order uses one explicit fabric mode:

1. **Designer supplied**: fabric is included in the approved quote.
2. **Customer supplied**: the request records dispatch, receipt, quantity, visible condition, and any unused balance.
3. **Designer catalogue selection**: the customer chooses a listed fabric option whose availability is confirmed before payment.

The MVP supports the first two modes. A full shared fabric catalogue should wait until inventory and colour-representation processes are mature.

## 9. Fulfilment

### 9.1 Pickup

- Designer defines approved pickup locations and operating times.
- Customer selects a location before payment.
- Exact non-public instructions may be revealed after the order is confirmed.
- Customer receives a one-time collection code.
- Collection records the staff/designer, time, and code confirmation.

### 9.2 Home delivery

- Customer selects a saved address.
- The system records delivery fee and estimated window before payment.
- A shipment can be designer-managed or logistics-provider-managed.
- Dispatch and delivery events are stored independently from the order.
- Delivery requires evidence such as courier confirmation, a one-time code, or a signature supported by the provider.

### 9.3 Failed delivery

The system records the reason, attempt time, responsible party, rescheduling cost, and next action. A failed attempt must not automatically become a completed order.

## 10. Payments, commissions, and accounting

### 10.1 Principles

- A browser redirect is not proof of payment; signed provider webhooks are authoritative.
- Webhook processing must be idempotent.
- Monetary amounts are stored in the smallest currency unit as integers.
- Orders, payments, refunds, commissions, adjustments, and payouts are separate records.
- The platform maintains an internal double-entry-style ledger or balanced transaction journal for reconciliation.
- The platform does not implement an unlicensed customer wallet.
- Settlement timing and any protected-payment promise must match the payment provider's approved product and legal arrangement.

### 10.2 Commission configuration

Commission rules may differ by order type, designer agreement, category, or campaign. The applied rule and calculation must be snapshotted on the order so later configuration changes do not rewrite history.

### 10.3 Refunds and chargebacks

Refunds can be full or partial. The system records the initiating staff member, reason, provider reference, amounts assigned to platform and designer, and effect on future payouts. Chargebacks are separate provider events and can occur after an order appears completed.

## 11. Trust, safety, and marketplace policy

### 11.1 Designer verification

The application collects identity, business, address, portfolio, production-category, bank-settlement, and policy-agreement information. Verification documents are private and have stricter access rules than storefront content.

### 11.2 Product publishing and enforcement

Approved designers publish listings without a second administrative approval step. Listings must still use accurate photos and descriptions. The platform should support reports, administrative takedowns, designer suspension, and an audit trail for policy enforcement.

### 11.3 Performance controls

The platform records response time, acceptance, cancellation, on-time fulfilment, dispute, refund, and verified-review metrics. Repeated failures can reduce visibility, disable custom requests, or suspend the designer after review.

### 11.4 Reviews

Only completed-order participants can review. Reviews may score quality, description accuracy, fit for custom work, communication, and timeliness. Moderation removes prohibited content without manipulating legitimate negative feedback.

### 11.5 Disputes

A dispute has a category, claimed outcome, evidence, response deadline, assigned staff member, decision, financial resolution, and audit trail. Relevant evidence is preserved even if normal message-retention periods would otherwise expire.

## 12. Notifications and communication

Initial channels are in-app and email. SMS or WhatsApp may be added for high-value transactional events after consent, cost, and provider reliability are assessed.

Notifications should be produced from domain events such as:

- designer application submitted or decided;
- payment confirmed or failed;
- order accepted, delayed, dispatched, ready, delivered, or collected;
- custom request received, clarified, quoted, accepted, changed, or declined;
- dispute opened, updated, or resolved;
- refund or payout processed.

Messages should be scoped to an order or custom request. Attachments use private storage and expiring access links.

## 13. Administration and audit

The administration interface must support operational work rather than merely expose database tables. Important queues include:

- designer applications awaiting review;
- reported or policy-violating products requiring takedown;
- paid orders awaiting designer confirmation;
- orders approaching or exceeding deadlines;
- failed payments and unmatched webhooks;
- pending refunds and payout exceptions;
- open disputes and expiring response deadlines;
- delivery exceptions;
- suspicious account or order activity.

Audit logs record actor, action, target, timestamp, relevant before/after values, IP or request context where appropriate, and an optional reason.

## 14. Non-functional requirements

### 14.1 Security

- Enforce authorisation through policies and permissions on the server.
- Use multi-factor authentication for administrators and sensitive designer actions when available.
- Encrypt secrets and sensitive attributes where appropriate.
- Protect uploads by MIME inspection, size limits, private storage, and malware scanning when operationally available.
- Rate-limit login, checkout, quotation, messaging, and webhook endpoints.
- Use signed provider webhooks and prevent replay or duplicate processing.
- Log access to highly sensitive documents.

### 14.2 Reliability

- Queue slow and retryable work.
- Use database transactions around inventory, order, and ledger transitions.
- Give provider requests idempotency keys where supported.
- Monitor failed jobs, payment discrepancies, overdue orders, and delivery exceptions.
- Back up the database and private media with tested restoration procedures.

### 14.3 Performance

- Optimise responsive images and serve them through object storage/CDN.
- Paginate all catalogue and administration lists.
- Cache public catalogue data carefully without caching private prices or permissions incorrectly.
- Add dedicated search infrastructure only after database search becomes insufficient.

### 14.4 Accessibility and usability

- Build mobile-first because many customers and designers will work primarily from phones.
- Preserve keyboard access, readable contrast, labelled controls, clear error messages, and resumable multi-step forms.
- Avoid requiring large uploads over unreliable connections.
- Display monetary totals and deadlines clearly before commitment.

### 14.5 Data protection

- Record processing purposes and lawful bases.
- Collect only data required for the service.
- Define retention schedules.
- Support data-access, correction, and deletion workflows where legally applicable.
- Complete a Data Protection Impact Assessment before production launch.

## 15. Success measures

The first release should report:

- catalogue visit to purchase conversion;
- custom request to accepted quote conversion;
- payment success rate;
- designer response and acceptance time;
- on-time dispatch and completion rate;
- return, alteration, refund, and dispute rate;
- successful first-attempt delivery rate;
- completed order rating;
- repeat customer rate;
- designer retention;
- gross merchandise value;
- platform revenue and contribution margin per order.

The primary custom-order quality measure is the percentage of orders delivered on time, accepted without dispute, and rated at least four stars.

## 16. Launch assumptions requiring validation

These are working decisions, not permanent facts:

- initial operational concentration in Lagos;
- five to ten founding designers;
- NGN and Nigeria-only addresses;
- ready-to-wear as the primary public experience;
- custom work restricted to approved pilot designers;
- one designer per checkout;
- online payment before fulfilment;
- pickup and designer-managed delivery before deep logistics integration;
- web application before native applications.

Each assumption should be tested through designer interviews, customer interviews, and manually supported orders before the platform expands.

