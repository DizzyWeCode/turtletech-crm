# Product Catalog Takeover Prompt

You are taking over an in-progress feature in the repository at
`/home/zeno/Desktop/Projects/real_projects/turtletech-crm` (Krayin CRM forked/rebranded as
TurtleTech CRM; Laravel ^12.0, PHP ^8.3, Pest ^3, Laravel Pint; PHP 8.5.12 runtime,
Laravel 12.66.0). Read `AGENTS.md` at the repo root first — it defines the working rules.

---

## 0. Mission

The product catalog was built as a separate package (`packages/Webkul/ProductCatalog`) to extend
the inadequate `Product` model so the company can sell composite offerings. The business owner's
vision:

> I click a product and if it has sub-products / sub-services, each sub-item comes with its own
> price, and those determine the overall cost of the product/service at the end of the day.

**Example (hotel room):** a room offering has sub-items like breakfast (included in the room
rate) and airport transfer (added on top). The room's sell price rollup = base + all
"added-on-top" sub-items; included ones display on the quote but cost nothing extra.

The current implementation **misrepresents** this vision:

1. Pricing logic hides in an `attributes` JSON column on `catalog_products`
   (`pricing.model` = `per_seat`/`custom_rollup`/..., `sla`, `setup_fee_cents`) — children mostly
   don't determine the price; hand-written JSON does.
2. The admin product form (`catalog/products/form.blade.php`) exposes **raw JSON textareas**:
   `Attributes (JSON)` and `Bundle components (JSON)`.
3. The quote builder form (`catalog/quote_builder/index.blade.php`) asks for an `items_json`
   textarea — unusable by a sales user.
4. There is **no** inclusive/exclusive sub-item pricing anywhere.

Your job, in one pass: (A) merge the package into `packages/Webkul/Product`, (B) rework schema +
services + repositories to implement the confirmed pricing model, (C) rebuild both UIs with
validated, no-JSON controls, (D) keep tests/docs/changelog consistent.

**The user's verified decisions (do not re-litigate, implement these):**

| Decision | Confirmed choice |
|---|---|
| Parent price when it has sub-items | **Auto rollup from sub-items, with an editable override** ("custom price" ticked and stored on the record; never silently recomputed once the override is set). No sub-items ⇒ price stays a plain sell price. |
| Sub-item cost accounting | **Per sub-item flag**: `Included in price` (contributes 0; renders as "included" on quotes) vs `Added on top` (its `rowPrice × qty` adds to the rollup). |
| Nesting | **One level only.** A parent's sub-item cannot itself have sub-items. Enforce at form validation AND in `CatalogProductRepository::syncBundleComponents`. |
| UI | **No JSON inputs anywhere.** Full rebuild of product form (inline parts-row editor) and quote builder (catalog picker with qty/price inputs + custom lines) in one pass. |
| UI style | Stay consistent with the repo's existing admin design system: existing blade form patterns, Tailwind utilities with `dark:` variants, `primary-button` component class, generic `<x-admin::layouts>` wrapper. No new design vocabulary. |
| Package placement | **Merge into `packages/Webkul/Product`** (user explicitly accepted the upstream-upgrade tradeoff per AGENTS.md). |
| Types | UI select: **Good / Service / Subscription** (billing fields only for Subscription). Drop `bundle` and `subscription` as *composition triggers* — any offering may have sub-items. Migration normalizes existing `type='bundle'` rows to `service`. Keep the `subscription` type value working for pre-existing rows even if the UI stops offering it. Remove pricing-model JSON logic (`per_seat`, `pricing.model`, `sla`, `setup_fee_cents` reads) from `QuoteService`; seats are just quantity. Keep an optional per-line `unit_price` override. |

---

## 1. Current state of the working tree (preserve, do not revert)

Uncommitted changes that must survive and stay consistent:

- `M CHANGELOG.md` — has two new `[Unreleased]` entries (`[fixed]` quote-item instantiable
  crash; `[fixed]` admin sidebar leaf-permission tolerance). Extend the same section; never
  remove these entries.
- `M bootstrap/providers.php`, `M composer.json` — currently register
  `Webkul\ProductCatalog\Providers\ProductCatalogServiceProvider` and its autoload PSR-4 entry.
  After the merge, REMOVE both (and no provider replacement is needed since
  `Webkul\Product\Providers\ProductServiceProvider` is already registered in
  `bootstrap/providers.php`).
- `M packages/Webkul/Core/src/Menu.php` — **unrelated, pre-existing core fix** for an admin
  sidebar leaf-permission bug. DO NOT revert or undo it.
- `?? PRODUCT_CATALOG_FLEXIBILITY_PLAN.md` — the plan doc; you will update it (step 5).
- `?? packages/Webkul/ProductCatalog/` — the entire package (source tree below).
- `?? tests/Feature/Quotes/QuoteItemRepositoryResolutionTest.php` — regression test for the
  fixed container-binding crash (3 passing tests). Update its namespace references after the
  merge (`Webkul\ProductCatalog\...` → `Webkul\Product\...`) and keep it passing.

⚠️ The dev database has ALREADY run the five `2026_06_01_*` catalog migrations
(`catalog_categories`, `catalog_products`, `catalog_category_items`,
`catalog_bundles`, and the additive `quote_items` snapshot columns). **Do not edit those
migration files.** All schema changes go into NEW alter migrations with later timestamps.

⚠️ Pre-existing suite quirk: Pest tests emit PHP 8.5 `PDO::MYSQL_ATTR…` deprecation notices
(`DEPR`, `!` marks) — these are NOT failures. Treat the suite as green when there are no
errors/failures.

### Package inventory to move

```
packages/Webkul/ProductCatalog/
  composer.json                       (delete after merge; merge any autoload/info needs)
  resources/mapping/website_services.csv
  src/Config/{acl.php,menu.php}
  src/Console/Commands/ImportWebsiteMapping.php
  src/Contracts/{CatalogBundle,CatalogCategory,CatalogCategoryItem,CatalogProduct,QuoteItem}.php
  src/Database/Migrations/2026_06_01_000001..000005*.php   (keep intact)
  src/Database/Seeders/ProductCatalogSeeder.php
  src/DataGrids/CatalogProductDataGrid.php
  src/Http/Controllers/Admin/{CatalogProductController,CategoryController,ImportController,QuoteBuilderController}.php
  src/Http/Controllers/Api/{CatalogImportController,CatalogProductController,QuoteFromRequestController}.php
  src/Importers/WebsiteMappingImporter.php
  src/Models/{CatalogBundle,CatalogBundleProxy,CatalogCategory,CatalogCategoryItem,CatalogCategoryItemProxy,CatalogCategoryProxy,CatalogProduct,CatalogProductProxy,QuoteItem}.php
  src/Providers/{ModuleServiceProvider,ProductCatalogServiceProvider,SeederServiceProvider}.php
  src/Repositories/{CatalogProductRepository,QuoteItemRepository}.php   (+ any others present)
  src/Resources/views/catalog/{products,quote_builder,categories,import}/**
  src/Resources/lang/**
  src/Routes/{admin.php,api.php}
  src/Services/QuoteService.php
  src/Events/** (BundleExpanded, QuoteCreated, QuoteLineAdded)
```

The `resources/mapping/website_services.csv` asset must land at
`packages/Webkul/Product/resources/mapping/website_services.csv`, and
`WebsiteMappingImporter` resolves it with `dirname(__DIR__, 2).'/resources/mapping/website_services.csv'`
— after moving `src/Importers` one level down the chain stays `packages/Webkul/Product/src/Importers`
→ `packages/Webkul/Product/resources/mapping/…` if you keep the exact `dirname(__DIR__, 2)`
usage; verify after moving.

---

## 2. Step A — Merge the package into `packages/Webkul/Product`

1. `git mv packages/Webkul/ProductCatalog/*` pieces into `packages/Webkul/Product/`
   following the Product package's existing layout conventions (AGENTS.md section "Follow the
   existing module layout"): `src/Config`, `src/Contracts`, `src/Database/Migrations`,
   `src/Database/Seeders`, `src/DataGrids`, `src/Http/Controllers/{Admin,Api}`, `src/Importers`,
   `src/Models`, `src/Repositories`, `src/Resources/{views,lang}`, `src/Routes`, `src/Services`,
   `src/Events`, console commands under `src/Console/Commands`, plus `resources/mapping/` at the
   package root.
2. Global namespace rewrite: `Webkul\ProductCatalog` → `Webkul\Product` (careful: `Webkul\Product`
   already exists upstream; no class names collide EXCEPT the two provider files below).
   Update `view('catalog::…')` usages to a namespace registered by the merged provider (e.g.
   register `loadViewsFrom(__DIR__.'/../Resources/views', 'product')`… but check for clashes with
   any existing `product` view namespace; if conflicting, keep `catalog` as the view namespace and
   keep `loadTranslationsFrom(..., 'catalog')` so `catalog::app.*` strings keep resolving —
   do whatever requires the fewest edits while staying consistent; document the choice in the
   plan doc).
3. **Provider consolidation (critical):**
   - Delete `Webkul\ProductCatalog\Providers\ProductCatalogServiceProvider` and
     `SeederServiceProvider` as standalone providers.
   - Move their wiring (routes load, migrations load, translations, views, ACL + menu config
     merging if the Admin package merges `Config/{acl,menu}.php` — check how other packages do
     it, e.g. `Webkul\Automation`), the seeder, and the console command registration into
     the existing `packages/Webkul/Product/src/Providers/ProductServiceProvider.php` (its
     `boot()` runs as a late package provider — which is exactly where you need it).
   - Merge the catalog **models** into the existing
     `packages/Webkul/Product/src/Providers/ModuleServiceProvider.php` `$models` array:
     `CatalogProduct`, `CatalogCategory`, `CatalogCategoryItem`, `CatalogBundle`, and the
     extended `Models\QuoteItem`. BUT read the next constraint.
4. **Concord QuoteItem re-registration — the load-bearing constraint (verified by probing,
   do not break it):**
   - Concord module boot order (from `config/concord.php`): `Product` module boots BEFORE
     `Quote` module. `BaseModuleServiceProvider::registerModels()` registers every `$models`
     entry via `$concord->registerModel(contract, model)` on module boot.
   - Building on top of that, the extended quote line is exposed by re-registering the CORE
     contract after Quote's own registration:
     `\Konekt\Concord\Concord::getInstance()` is NOT how you do it — use the injected
     `\Konekt\Concord\Contracts\Concord` (or `Facades`/helper used in the current code) and call
     `registerModel(\Webkul\Quote\Contracts\QuoteItem::class, \Webkul\Product\Models\QuoteItem::class)`.
   - This MUST live in `packages/Webkul/Product/src/Providers/ProductServiceProvider.php::boot()`
     (a late/laravel provider booted after all concord module boots). It must NOT go into
     `packages/Webkul/Product/src/Providers/ModuleServiceProvider.php` (concord module boot) —
     there, Quote's module would boot later, re-register the same contract against the plain
     `Webkul\Quote\Models\QuoteItem`, and clobber it (this exact clobber/re-register dance was
     debugged before; `concord:models` must ultimately show
     `QuoteItem → Webkul\Product\Contracts\QuoteItem → Webkul\Product\Models\QuoteItem`).
   - Concord's `registerModel` throws unless the concrete `is_subclass_of` the abstract — the
     current `Models\QuoteItem extends Webkul\Quote\Models\QuoteItem implements Contracts\QuoteItem`
     (which extends the core contract) satisfies this. Preserve the model's `$fillable` set
     (`sku, name, quantity, price, coupon_code, discount_percent, discount_amount, tax_percent,
     tax_amount, total, product_id, quote_id` + snapshot columns
     `item_type, description, unit, catalog_product_id, metadata` — check the current file for
     the definitive list) because the `discount_percent=100` included-line mechanism depends on
     `discount_percent` and `metadata` being mass-assignable.
   - Keep `Webkul\Product\Contracts\QuoteItem` (package-local contract extending core) ONLY as
     the interface the model implements. **Never** container-resolve or return it from a
     repository `model()` — Concord never registers it, and `Target […\Contracts\QuoteItem]
     is not instantiable` crashes every flow that type-hints the core quote repositories
     (that was the fixed bug; see `tests/Feature/Quotes/QuoteItemRepositoryResolutionTest.php`).
     The relocated `Repositories\QuoteItemRepository` keeps `model(): string { return
     'Webkul\Quote\Contracts\QuoteItem'; }` and its relaxed `create()` (lines without
     `product_id` allowed).
   - The repository binding
     `$this->app->bind(\Webkul\Quote\Repositories\QuoteItemRepository::class,
     \Webkul\Product\Repositories\QuoteItemRepository::class)` also moves into
     `ProductServiceProvider` (register or boot — check the current
     `ProductCatalogServiceProvider::register()` and keep it there).
5. Root `composer.json`: remove the
   `"Webkul\\ProductCatalog\\": "packages/Webkul/ProductCatalog/src"` PSR-4 entry, change
   `"Webkul\\Product\\": ...` to include the new sub-namespace if you placed anything outside
   `src`. Run `composer dump-autoload` (classmap update is mandatory after moving files).
6. `bootstrap/providers.php`: remove the ProductCatalog import + registration.
7. Verify:
   ```bash
   composer dump-autoload
   php artisan concord:models | grep QuoteItem    # → Product\Models\QuoteItem
   php artisan test tests/Feature/Quotes --compact
   php artisan route:list --path=admin | grep catalog
   ```
   Also verify the app boots WITHOUT the old package directory (delete it or `git mv` it away
   entirely) and no stale references remain:
   ```bash
   grep -rn "ProductCatalog" app config bootstrap composer.json packages tests | grep -v node_modules
   ```

---

## 3. Step B — Schema changes (NEW alter migration only)

Create e.g. `packages/Webkul/Product/src/Database/Migrations/2026_06_02_000001_add_parts_pricing_to_catalog_tables.php`
(timestamp later than the existing 2026_06_01 set — dev DB already ran those):

- `catalog_products`:
  - `price_is_custom` boolean, default false, after `price`.
- `catalog_bundles`:
  - `price` decimal(12,4) nullable after `quantity` (per-row price override; null ⇒ fall back
    to the component's own `price`).
  - `included` boolean default false ("included in price" vs "added on top"; default keeps
    current behavior = adds to total).
- Normalize legacy types: rows with `type = 'bundle'` become `type = 'service'`.
- Back-compat anchoring (write in the migration's docblock): the 2026_06_01 migrations are
  immutable history; these columns are additive.

Update `Models\CatalogProduct` (`$fillable` + constants/docs) and `Models\CatalogBundle`
(`$fillable`, casts) accordingly.

---

## 4. Step C — Pricing + quote logic rework

Central class to rework: `Webkul\Product\Services\QuoteService` (moved from
`Webkul\ProductCatalog\Services\QuoteService`), keeping the public surface used by
`QuoteBuilderController` and the API `QuoteFromRequestController`.

### Rollup model (authoritative)

```
sellPrice = price_is_custom
    ? price
    : price + Σ over bundleComponents rows where included = false:
          (row.price ?? component.price) × max(1, row.quantity)
```

- `price` column semantic: **base price** (e.g. room rate) when an offering has sub-items;
  plain sell price for offerings with no sub-items. `price_is_custom = true` means user
  ticked "Custom price" in the form and `price` is the final sell price — never recompute
  while that flag is set (until the user unticks it in the form).
- Included rows contribute 0 but still display (they carry `included = true`).
- Units/quantities: `quantity` on the bundle row; seats handled by generic quantity —
  no `per_seat` pricing-model logic. Remove reads of `attributes.pricing.*`, `sla`,
  `setup_fee_cents` from `QuoteService`. Optional per-line `unit_price` request override stays.

### Quote expansion

- Base line for the parent offering IF its base `price` > 0.
- Exclusive sub-items expand as normal child lines with
  `quantity = parentLineQty × rowQuantity` and their row price (row override or child price).
- Included sub-items expand as lines with `discount_percent = 100` so that
  `QuoteService::lineTotals` (keep this centralized: gross = unitPrice × qty, discount = round
  (unitPrice × qty × discountPercent/100), total = gross − discount − ...) yields total 0, and
  the line carries `metadata = ['included' => true]` (or equivalent, matching the existing
  metadata shape used for snapshots) so the renderer/quote PDF shows "Included".
- Every expanded line keeps its full snapshot (`item_type`, `description`, `unit`,
  `catalog_product_id`, metadata) — issued quotes must never rewrite when the catalog changes.

### Custom lines

`buildCustomLine` (existing) keeps its `custom_lines` request shape; the rebuilt quote builder
feeds it from form inputs (label/description/unit/qty/price) instead of JSON.

### Repository / validation

`Webkul\Product\Repositories\CatalogProductRepository` (was `ProductCatalog\…`):

- `create()`/`update()` accepts a `parts` array from the new form:
  each part = `{ component_product_id, quantity, price (nullable), included (bool), sort }`.
  Internally syncs `bundleComponents`. Accept the legacy API key
  `bundle_components` as a normalizing pre-step (legacy imports/website-mapping importer may
  still send it; map to `parts` with `included = false, price = null`).
- **Nesting guard:** reject (validation error) any part whose component itself has bundle rows.
  Enforce both at controller-level validation and defensively in `syncBundleComponents`.
- Drop write paths for `attributes` pricing JSON; the `attributes` column may remain for plain
  key/values but the form must not expose it as JSON. (Check what else reads `attributes`
  before deciding to drop the column — if nothing does after the rework, leave the column in
  place, just stop using it; do NOT write a downgrade migration.)

### API / importer back-compat

`/api` import path (`Api\CatalogImportController`, `Importers\WebsiteMappingImporter`) and the
site mapping seeder must keep working with normalized parts (`included=false, price=null`).
Run `php artisan product-catalog:import-website-mapping` (rename the command signature if
the merge renames the namespace to `product:import-website-mapping` — pick one and be
consistent) against the dev DB to smoke-test.

---

## 5. Step D — UI rebuild (no JSON anywhere)

Rebuild **both** views in the existing design language. Study
`packages/Webkul/Admin/src/Resources/views/**` and the current `catalog/views` shells for the
exact Tailwind class vocabulary, `dark:` variants, `primary-button`, `<x-admin::layouts>`,
and panel patterns. Match the existing palette/spacing exactly.

### 5a. Product form (`catalog/products/form.blade.php` + create/edit wrappers)

- Fields: SKU, Name, Type (select: Good / Service / Subscription — search select style and
  label classes copied from existing admin selects), Description, Unit (text elbowing on the
  chosen type only where it makes sense), Price (plain offering sell price; base price when it
  has sub-items), `price_is_custom` checkbox labeled "Custom price (override rollup)" shown
  ONLY when at least one part exists (small inline JS is fine — mirror any existing admin
  toggle JS pattern; no build step), billing fields (interval, term months) shown ONLY for
  Subscription via the same toggle pattern, Active checkbox.
- **Parts editor** (replaces `Bundle components (JSON)`): a repeated row group managed with vanilla
  JS (no bundler): an "Add sub-item" button appends a row listing other active offerings (a simple
  `<select>` is acceptable; no UI libraries). Each row: component offering select, Quantity
  (number, min 1), Price (number optional,
  placeholder "uses <child price>" and swaps to "override"), `Included in price` /
  `Added on top` radio pair (per row), remove-row button, and a sort order hidden field.
  Submit shape: `parts[0][component_product_id]`, `parts[0][quantity]`,
  `parts[0][price]`, `parts[0][included]`, `parts[0][sort]`.
  Pre-fill rows from `$product->bundleComponents` on edit (with the child's current price as
  default).
- Server-side validation mirrors the shape; errors render under each row like existing admin
  validation patterns.

### 5b. Quote builder (`catalog/quote_builder/index.blade.php`)

- Remove `items_json` textarea and `expand_bundles` checkbox entirely.
- Replace with:
  1. Contract header: Lead (select current leads or "— none —"), Subject, Description.
  2. **Catalog line picker** — same JS row pattern as the parts editor, but the row select
     lists all active offerings; each row also shows qty and an optional per-line `unit_price`
     override (computed price shown live with JS if cheap to do; correctness server-side is
     what matters).
  3. **Custom lines** — rows with label, description, unit, qty, price feeding
     `custom_lines[0][...]` (keep the shape `QuoteService::buildCustomLine` already expects).
- Expected input shape for `QuoteService` from this form (validated): `catalog_rows[0][id]`,
  `catalog_rows[0][quantity]`, `catalog_rows[0][unit_price]`, `custom_lines[...]`, plus
  subject/description/lead_id. Confirm the exact request keys by reading the current
  `store()` validation and adjust so the expanded quote math is testable.

---

## 6. Step E — Tests, docs, changelog, hygiene

1. **Pest tests** (follow `tests/Feature/Quotes/QuoteItemRepositoryResolutionTest.php` style
   and the `pest-testing` skill at `.github/skills/pest-testing/SKILL.md`):
   - Rollup math unit/feature tests: parent with mixed included/exclusive rows; custom-price
     override wins; `included` rows contribute 0.
   - Quote expansion: exclusive child lines priced normally with `parentQty × rowQty`;
     included lines get `discount_percent=100`, total 0, `included=true` metadata.
   - Nesting guard: submitting a part that itself has parts is rejected (controller-level +
     repo-level).
   - Snapshot persistence: expanded lines persist `item_type`, `unit`, `catalog_product_id`,
     `metadata`.
   - Type normalization: `type='bundle'` rows behave as service after the migration.
   - Update `tests/Feature/Quotes/QuoteItemRepositoryResolutionTest.php` namespaces
     (ProductCatalog → Product) and keep it green.
2. **PLAN doc** — update `PRODUCT_CATALOG_FLEXIBILITY_PLAN.md`: §3 product concepts,
   §4 decisions table (fill in the confirmed decisions above), §5 data shape
   (new columns; package location now `packages/Webkul/Product`). Note the deliberate
   upstream-upgrade tradeoff (AGENTS.md prefers separate packages — user overrode).
3. **CHANGELOG.md** — extend the existing `## **Unreleased**` section with `[change]` entries:
   - Catalog package merged into the Product package (file-location + namespace change note).
   - Rollup pricing model + included/added-on-top sub-items; no JSON inputs; quote-builder
     form rebuild; bundle type normalization.
   Format follows the existing bullets exactly (no PR numbers, no version bump).
4. **Formatting + full suite:**
   ```bash
   ./vendor/bin/pint              # Pint (PSR-12); CI enforces this
   php artisan test --compact     # full suite; DEPR notices from PDO are pre-existing, not failures
   ```
5. **Final verification checklist (all must hold):**
   - `php artisan concord:models | grep QuoteItem` → `Webkul\Product\Models\QuoteItem`.
   - `resolve(Webkul\Quote\Repositories\QuoteItemRepository::class)->getModel()` must be an
     instance of `Webkul\Product\Models\QuoteItem` (the repository's `model()` still returns the
     core contract string — do not change that back).
   - Admin product create/edit UI round-trips parts (create offering with 2 parts, one
     included; reload edit; values intact; quote preview/builder expands correctly).
   - `php artisan product-catalog:import-website-mapping` runs (or renamed signature).
   - No `ProductCatalog` references left: `grep -rn "ProductCatalog" . --include="*.php"
     --include="*.json" --include="*.blade.php"` (except the plan doc / changelog mention).
   - Full suite green; `pint --test` clean.

---

## 7. Non-negotiable conventions (from AGENTS.md)

- Migrations for every schema change; never edit DB directly; never edit the pre-run
  2026_06_01 migrations.
- Follow the surrounding module layout exactly (Providers/Contracts/Repositories/Models/
  Http/Routes/Database/Resources/Config).
- Repositories over models, bound via contracts in service providers.
- Every fix/feature updates CHANGELOG.md's topmost unreleased heading; no invented PR
  numbers; no `KRAYIN_VERSION` bump.
- Preserve backward compatibility (keep the `Webkul\Quote\Contracts\QuoteItem` re-registration
  and the relaxed repository behavior intact through the merge).
- Do not revert `packages/Webkul/Core/src/Menu.php` or the earlier changelog entries.
