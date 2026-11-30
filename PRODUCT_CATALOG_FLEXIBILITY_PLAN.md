# Product Catalog Flexibility Plan

**Status:** Proposed plan  
**Scope:** Make the CRM catalog work for physical goods, services, and bundled offerings while preserving the current lead and quote workflows.  
**Approach:** Extend through a new package under `packages/Webkul/` where practical; use migrations for every schema change; avoid modifying core Krayin files unless extension points prove insufficient.

---

## 1. Problem Statement

The current Product module models a catalog entry with SKU, name, description, quantity, and price. Inventory is represented separately, but the product workflow centers on warehouse stock. Lead product rows and quote items depend on a catalog `product_id`. This fits basic stock items, but does not clearly represent services, service bundles, recurring offerings, or one-off custom quote lines.

The business requirement is a sellable catalog that can represent:

- **Goods:** optionally stock-managed products.
- **Services:** labor or outcomes sold by hour, day, project, seat, or another unit.
- **Bundles:** named compositions of offerings — goods and/or services — with included quantities, optional components, and a bundle price.
- **Recurring offerings:** subscriptions or retainers billed at a defined interval and term.
- **Custom quote lines:** scoped work that is specific to one opportunity and need not become a permanent catalog entry.

The first release should deliver the catalog and quoting foundation. Fulfillment, subscription billing, and usage metering should remain later phases unless product owners confirm they are immediate requirements.

## 2. Goals and Non-Goals

### Goals

1. Support goods and non-stock services in one catalog.
2. Make stock tracking optional and valid only where appropriate.
3. Support reusable bundles with explicit contents and pricing behavior.
4. Let a quote contain catalog entries and custom lines.
5. Preserve the commercial terms and descriptions agreed at quote time if the catalog later changes.
6. Keep existing lead-to-quote behavior working for existing products.
7. Provide a clear path for future recurring billing and delivery tracking without baking those systems into the first release.

### Non-Goals for the initial release

- Payment processing, invoicing, accounting, tax compliance, or revenue recognition.
- Automatic subscription charging, renewals, proration, or cancellation billing.
- Resource scheduling, staff capacity planning, or service delivery management.
- Usage metering and overage calculation.
- Full product variant/configurator support (for example size/color combinations).

These may become separate packages or later phases after business rules are established.

## 3. Confirmed Product Concepts

Catalog offerings live alongside legacy Product functionality inside `packages/Webkul/Product`, while retaining dedicated `catalog_products` identities. Good, Service, and Subscription are sellable types; composition is not a type. Any offering can have one level of sub-items. Legacy `bundle` types migrate to `service`; subscription remains supported. Subscription fields describe quoted terms, not an automated billing lifecycle.

### Parts and pricing

`price` is the ordinary sell price for a standalone offering and the base price for an offering with parts. Unless `price_is_custom` is set, sell price is base plus each added-on-top part's row price (or child's current price) times row quantity. Included parts contribute zero. A custom price is the final parent price and is never silently recomputed. Clearing the flag restores rollup behavior.

Each part stores its child offering, quantity, nullable row-price override, included flag, and display order. A child cannot itself have parts, and an offering already used as a child cannot acquire parts. Self-reference and duplicate children are rejected. Product editing uses inline rows, not JSON.

### Quote snapshots and custom lines

Quotes expand compositions into a positive base line and child lines. Child quantity is parent quantity times row quantity. Included children retain their prices but receive a 100% discount and `metadata.included=true`; quote editing and PDF output label these Included. Custom final prices and negotiated per-line unit prices charge the parent once and retain children as informational 100%-discounted detail, preserving their actual included flags to avoid double-counting.

Every line persists name, SKU, type, description, unit, catalog reference, price, quantity, discounts and metadata. Catalog changes never rewrite issued quotes. Custom lines require no catalog or legacy product reference. Seats are ordinary quantity, not a JSON pricing mode.

## 4. Confirmed Decisions

| Decision | Confirmed choice |
|---|---|
| Parent pricing | Base plus added-on-top parts, with a persisted editable custom final-price override. |
| Included vs added on top | Per-row flag; included contributes zero and displays Included. |
| Nesting | One level only, enforced in admin validation and repository writes in both directions. |
| Types | Good / Service / Subscription; composition works for every type. Normalize legacy bundle to service. |
| Product UI | Standard fields and inline parts rows; no raw JSON inputs. |
| Quote UI | Lead/subject/description plus catalog picker rows and custom rows; optional unit-price override. |
| Pricing options | Remove JSON pricing-model, SLA and setup-fee interpretation; seats use quantity. |
| Package placement | Merge into Product; user explicitly accepts the upstream-upgrade tradeoff. |
| Inventory and billing | Existing legacy inventory is unchanged; no new inventory reservation or billing lifecycle. |

## 5. Implemented Architecture

### Package boundary and wiring

Implementation lives in `packages/Webkul/Product/src` under `Webkul\Product`. The user deliberately overrode AGENTS.md's preference for a separate package and accepted the cost of reconciling upstream Product changes. The former ProductCatalog provider and autoload entry are removed. Product's existing Laravel provider owns routes, config, views, translations, migrations, command and quote repository binding. The `catalog::` view/translation namespace is retained to minimize reference churn and does not conflict with existing views.

Catalog models join Product's Concord module. The extended QuoteItem implements the local contract but resolves through `Webkul\Quote\Contracts\QuoteItem`; its repository must never return the local contract. Re-registration of the core contract lives in the late Laravel Product provider, after both Concord modules boot, so Quote's module cannot overwrite it. The local QuoteItem must not be independently registered by the earlier Product module.

### Data shape and migration history

- `catalog_products`: existing SKU, name, type, description, unit, base/final `price`, billing fields and active state; new boolean `price_is_custom` defaults false.
- `catalog_bundles`: parent/child IDs, quantity and sort; new nullable decimal(12,4) `price` and boolean `included` default false. Legacy discount column remains historical, not a pricing trigger.
- Categories and category membership retain their existing relations.
- Quote items retain nullable `catalog_product_id`, `item_type`, `description`, `unit`, and JSON snapshot metadata, alongside the core quote fields.
- The five `2026_06_01_*` migrations are immutable history. `2026_06_02_000001_add_relational_catalog_pricing.php` adds the new fields and normalizes bundle types. The attributes column remains, but obsolete JSON pricing keys no longer drive quotes or appear as form inputs.

### Application boundaries and compatibility

Repositories perform transactional writes and normalize legacy `bundle_components` to parts with default null price and false included flag. QuoteService centralizes sell-price and line-total calculation, accepts catalog_rows/custom_lines plus legacy items, and stores snapshots through the relaxed core-bound quote item repository. Admin and API validation use structured fields.

The website mapping remains at `packages/Webkul/Product/resources/mapping/website_services.csv`; the importer resolves `dirname(__DIR__, 2).'/resources/mapping/website_services.csv'`. `product-catalog:import-website-mapping` remains the supported command. `Webkul\Product\Database\Seeders\CatalogSeeder` is available for explicit seeding, matching the prior package's explicit import behavior.

## 6. Delivery Phases

### Phase 0 — Discovery and product decisions

1. Confirm supported offering types and target users.
2. Decide bundle representation, line display, bundle pricing, custom lines, and tax responsibilities.
3. Inspect Product, Lead, Quote, Attribute, inventory, import/export, API, and automation extension points.
4. Inventory every use of `product_id`, required SKU, quantity, and product inventory assumptions.
5. Write an agreed domain glossary: offering, good, service, bundle, component, quote line, unit, recurring term, and inventory-managed.

**Exit criteria:** Decisions table approved; compatibility/extension design reviewed; no unresolved issue would force a data model rewrite.

### Phase 1 — Catalog foundations

1. Add offering type, active state, unit, and optional inventory tracking with backward-compatible defaults.
2. Update product create/edit validation and catalog selection to support goods and services.
3. Hide or disable inventory inputs for non-stock services.
4. Add filters and clear type badges in catalog views and selectors.
5. Update product import mapping and error reporting for new fields without breaking old files.
6. Confirm existing product integrations and API responses remain compatible.

**Exit criteria:** Existing records behave as before; a service can be created, searched, edited, and selected without warehouse stock.

### Phase 2 — Flexible quote lines

1. Allow catalog-backed and custom quote lines.
2. Add unit and description snapshots, plus type and bundle snapshots where applicable.
3. Preserve agreed name, description, SKU, quantity, unit, and pricing if catalog entries change or become inactive.
4. Centralize and validate quote totals (subtotal, discount, tax, adjustment, grand total) on the server.
5. Render mixed good/service/custom lines in quote view, PDF, print, and email output.
6. Preserve current lead-product prefill as a compatibility path; define whether it remains a lead estimate or becomes an optional quote draft source.

**Exit criteria:** A user can create and print a quote containing a stocked good, a service, and a custom line; saved totals are server-validated; old quotes render correctly.

### Phase 3 — Bundles

1. Create and edit bundle offerings with component rows.
2. Validate against self-reference, circular bundle nesting, inactive components, and invalid quantities.
3. Support required and optional components according to the Phase 0 decision.
4. Choose single-line versus expanded quote display per bundle configuration.
5. Snapshot the bundle composition on quote issuance so later bundle edits do not alter historical proposals.
6. Define how bundles appear on a lead before a quote; avoid silently flattening or losing bundle identity.

**Exit criteria:** A reusable bundle can be maintained and quoted with stable historical details and correct totals.

### Phase 4 — Migration, import, and operational readiness

1. Backfill current products to the compatibility type and preserve inventory behavior.
2. Provide an audit/report command or admin report for invalid or ambiguous records before rollout.
3. Update imports and exports; document old/new file formats.
4. Check deletion, deactivation, and historical quote behavior.
5. Add authorization, ACL, automation, and API coverage for the new entities and fields.
6. Prepare a rollout and rollback plan, including database backup and migration verification.

**Exit criteria:** Upgrade tested against a representative copy of existing data; no existing quote or inventory record is lost or reinterpreted unexpectedly.

### Phase 5 — Later candidates (separate approval)

- Recurring contract terms, renewal and cancellation lifecycle.
- Service delivery tracking, tasks, milestones, and completion acceptance.
- Usage allowances, consumption, and overage billing.
- Inventory kits, stock allocation, and fulfillment orders.
- Product variants and configurable offerings.
- Quote acceptance/e-signature, conversion to order/contract, invoice handoff.

Each candidate needs its own business workflow and data ownership decisions before implementation.

## 7. Compatibility and Migration Risks

1. **Legacy assumptions:** Product selectors, forms, importers, lead pivots, and quote repositories may assume SKU and product ID are mandatory.
2. **Historical quote integrity:** Current quote items copy name and SKU but depend on live product relationship in other paths. Confirm deleting a product cannot remove or break historical quotes.
3. **Inventory migration:** Existing `quantity` and inventory records may both represent stock. Do not infer new tracking mode from one field without an audit.
4. **Totals consistency:** Existing quote forms may submit calculated totals. The server must be the source of truth before custom lines are enabled.
5. **Bundle pricing ambiguity:** Component prices, optional selections, and discounts can produce inconsistent totals unless bundle pricing rules are explicit.
6. **API/import compatibility:** New required fields or changed payload shapes could break external integrations and existing import files.
7. **Extension safety:** Confirm service provider load order and model proxy behavior before relying on package overrides.

Mitigate these risks with additive migrations, default values preserving current behavior, explicit historical snapshots, compatibility tests, and staged deployment.

## 8. Acceptance Criteria (Initial Release)

- Existing catalog entries remain usable and retain their inventory behavior after upgrade.
- An admin can create a non-stock service with a unit and default price without configuring a warehouse.
- A sales user can quote goods, services, and custom lines together.
- Quote calculations are validated server-side and displayed consistently in the admin view, PDF, and email.
- Changing or deactivating a catalog entry does not change an already saved quote's commercial snapshot.
- Bundle records support components and a stable quote-time representation according to approved display/pricing rules.
- Product import files that were previously valid continue to work.
- Authorization and ACL protect catalog/bundle management and quote editing.
- Upgrade and rollback procedures are documented and checked against representative data.

## 9. Work Breakdown for Implementation

1. Domain decision record and acceptance examples.
2. Extension-point/impact map across Product, Lead, Quote, DataTransfer, APIs, and PDF/email views.
3. Schema and migration review, including old-record backfill and rollback semantics.
4. Catalog service/repository and validation changes.
5. Admin UI and translation changes.
6. Quote item and pricing service changes.
7. PDF/email/print rendering changes.
8. Bundle composition behavior.
9. Import/export and automation/API compatibility.
10. Pest feature/unit coverage, Pint formatting, migration upgrade checks, and skills validation.
11. Changelog entries for each shipped user-visible feature, under the current unreleased section.

## 10. Recommended First Implementation Slice

Start with **Phase 0 plus Phase 1**: decide bundle and quote-line semantics, then enable non-stock service catalog entries without changing the quote schema broadly. In the next slice, add custom quote lines and complete quote snapshots. Implement bundle composition only after stakeholders settle how bundle contents, options, and pricing should appear to customers.

This sequence delivers the immediate flexibility improvement while keeping bundle and billing decisions reversible.
