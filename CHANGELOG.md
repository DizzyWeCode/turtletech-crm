# CHANGELOG for 2.2

This changelog consists of the bug & security fixes and new features being included in the releases listed below.

## **Unreleased**

* [enhancement] Rebuilt the catalog offering create and edit pages on the admin design system: a sticky header with breadcrumbs and save/cancel actions, card-based general and parts sections, a settings accordion for categories and status, and consistent form control styling. Categories are now picked from a scrollable checkbox list instead of a multi-select, the form shows the rollup sell price — base price plus the added-on-top parts times their quantity — and recalculates it as rows or quantities change, and the part rows use the core icon-button treatment. The shared form markup, field names, old-input redisplay and part-row behaviour are unchanged, and the catalog now registers its own breadcrumb trail from the Product service provider.

* [enhancement] Added a delete action to the catalog offering edit page so an offering can be removed without returning to the grid. The button sits in the page header, asks for confirmation through the shared admin confirm modal, and submits a dedicated `DELETE` form that is kept outside the update form so saving can never trigger a deletion.

* [enhancement] Made the catalog part-row offering field searchable. Each row now opens a filtered dropdown listing the same offerings as the native selector, so a long catalog can be narrowed by typing instead of scrolling. The picker is a progressive enhancement: the server-rendered `select` still carries every option, its `data-price` values and the submitted value, and it remains the visible control when JavaScript is unavailable — in that case the browser's `required` constraint still applies. When enhanced, the picker takes over validation and opens the first unfilled row instead of silently blocking the save.

* [enhancement] Applied the core surface tokens to the catalog index screens: the offering, category and import tables now use the same 300-weight border as the rest of the admin instead of the softer 200 weight.

* [fixed] Fixed the catalog quote builder save, which failed with a foreign-key error on MySQL. Quotes require a `person_id` and `user_id`, but the builder only submitted a lead, so the insert was rejected; the catalog quote service now derives the person from the selected lead and falls back to the signed-in admin (or the lead owner) for the owner. The builder also requires a lead instead of offering a "No lead" choice that could never be saved.

* [fixed] Stopped package admin views from shipping unstyled. The Admin Tailwind build only scanned the Admin package's own Blade files, so utilities used by modules such as Product, Quote and Automation were never compiled and those screens fell back to browser defaults; the content glob now covers every `packages/Webkul/*/src/Resources` view.

* [fixed] Widened `quote_items.quantity` to `decimal(12,4)`. Catalog pricing accepts fractional quantities (slot-and-seat lines such as 1.5 hours), but the integer column rejected every such line in MySQL strict mode and silently rounded them in lenient deployments.

* [fixed] Resolved a catalog republishing authorization bypass in the `EnsureAdministrator` API middleware. The guard compared `permission_type === 'all'` before null coalescing parsed, so every truthy permission type — custom, individual and none roles included — passed the administrator check; the comparison now happens after the coalesce and a missing role is refused.

* [fixed] Closed the quote-line discount injection: caller-supplied quote metadata no longer influences accounting. The `included` and `informational` metadata keys are reserved by the catalog quote service, so a forged request carrying them is stored without them instead of discounting the line while the header stays at full price, and the quote-item saving hook now discounts wholesale only lines it can prove the service expanded (bundle markers), never raw lines that merely claim included status.

* [fixed] Made the website-services mapping import atomic, category-preserving and composition-preserving. One invalid row now rolls back the whole batch instead of leaving a half-published catalog; an updated offering gains the row's category without dropping earlier shelf assignments; a row without a category or parts column no longer clears what it had; and the explicit `none` parts marker is the only way to dismantle a composition.

* [change] Merged the catalog into `packages/Webkul/Product` under `Webkul\Product`, consolidating providers while preserving the core quote-item binding and catalog routes.

* [change] Added base-plus-parts rollup pricing with a persistent custom-price override, included and added-on-top sub-items, row-price overrides and one-level composition; normalized legacy bundle offerings to services and removed JSON pricing-model interpretation.

* [change] Rebuilt product and quote-builder forms with validated inline rows instead of JSON inputs, retained catalog snapshots on quotes, and labeled included sub-items in quote editing and PDFs.

* [change] Removed the upstream update phone-home: the installer's legacy `cache/{filename}` route now serves a local brand asset instead of fetching `updates.krayincrm.com` and no longer sends administrator name or email to it, the `krayin.installed` telemetry listener no longer exists, the installer locales set every logo label to the English "TurtleTech Logo", and the footer credit default is now just "Powered by TurtleTech CRM".

* [change] Rebranded the remaining upstream help links: the admin help menu's support entry and contact button now open the TurtleTech GitHub repository and the cloud-hosting, extensions, developer docs, forums and tutorial entries with no upstream target are gone; the installer completion page credits "Powered by TurtleTech CRM, built on the open-source Krayin CRM by Webkul" without links and no longer offers Krayin forums or extensions; and the post-create-project console output no longer promotes Krayin Cloud Hosting.

* [change] Hardened the CI/CD pipelines: the Pest workflow (CI) now uses `actions/checkout@v4`, cancels superseded runs via a concurrency group, verifies migrations with `migrate:fresh`, and audits composer dependencies; the Pint workflow fails on unformatted code instead of silently committing fixes; a new Build Check workflow verifies the committed `public/*/build` artifacts match `npm run build`; and the Playwright suite runs nightly, on demand, or on an `e2e` label instead of on every push.

* [fixed] Resolved the `Target [Webkul\ProductCatalog\Contracts\QuoteItem] is not instantiable` crash on quote pages. The catalog quote-line repository resolved its own package-local interface, which Concord never registers in the container, so instantiating repositories that type-hint it (core quote flows, the Automation quote helper) blew up while Laravel rendered their views. The repository now resolves through the core `Webkul\Quote\Contracts\QuoteItem` contract, which the ProductCatalog module service provider already re-registers against the expanded snapshot model.

* [fixed] Made the admin sidebar menu builder tolerant of custom roles that grant only leaf-level permissions: structural parent items are now kept when a descendant permission is granted, and malformed nodes are skipped instead of crashing with `Undefined array key "name"`.

* [fixed] Labeled informational catalog sub-items distinctly in quote editing and PDFs. A component covered by a custom parent price now reads "Included in parent price" instead of claiming to be included, and when a line is both included and informational the included label wins.

* [fixed] Scoped the catalog quote builder's lead list and lead validation to the signed-in user's authorized scope, matching the leads datagrid, so an agent cannot build a quote against a lead outside their visibility.

* [fixed] Validated `billing_interval` and `billing_term_months` at the catalog repository boundary so malformed subscription metadata is rejected during create, update and import instead of reaching the database.

* [change] Dropped the unused `discount_percent` column from `catalog_bundles`; component discounts were always expressed through the pivot price.

* [change] Centralized the legacy catalog attribute keys stripped from the write and read paths into a single `CatalogProduct::STRIPPED_ATTRIBUTE_KEYS` constant.

* [fixed] Hardened quote persistence and workflow evaluation against legacy caller input. Quote updates that carry no `items` payload no longer rebuild the line collection, item IDs supplied by a caller must belong to the quote being updated, custom lines are accepted without a catalog product as long as they carry a name, and the lead-product prefill only runs for lines that actually reference a product. Workflow conditions now treat the legacy SQL-style `=` operator as `==` and fail closed on any unrecognised operator instead of falling through.

## **v2.2.7 (16th of Oct 2026)**

* [feature] Rebranded the product to TurtleTech CRM. The TurtleTech logo replaces the default logo, dark-mode logo, mobile logos, favicon and installer logo; the installer's default application name and database error copy now follow `config('app.name')`; `.env.example` ships `APP_NAME='TurtleTech CRM'`; the footer credit keeps the Krayin and Webkul attribution and adds TurtleTech, in Signal Coral. `bin/generate-brand-assets.py` regenerates every asset from `docs/turtletech-logo.png`.

* [feature] Implemented the TurtleTech design system (`docs/DESIGN.md`) as design tokens in the Admin, Installer and WebForm Tailwind configs: Signal Coral `#EE3E38` replaces the old blue brand colour as the `brandColor` default, a navy/steel/paper scale and the slate light / navy dark neutrals replace the default gray palette, the `rounded` and spacing scales follow the design tokens, and Inter with Plus Jakarta Sans replaces Poppins and DM Serif Display.

* [feature] Restyled the shared components to the design system: the primary button is a Signal Coral fill with an 8px radius and a darker coral hover, the secondary button is a brand outline on light and a white hairline on the midnight navy dark canvas, status chips are capsules, and new `.kicker`, `.label-capsule`, `.metric-numeral`, `.pull-quote`, `.coral-bullets` and `.design-card` primitives are available.

* [feature] Added the Midnight Defense Navy dark mode: the dark canvas, cards and hairlines are the navy and steel-blue tokens, and the layout carries a fixed ambient ember glow.

* [change] Recorded core edits made for the rebrand: `Admin/src/Config/core_config.php` (brand colour and footer credit defaults), the Admin layouts (font links, brand colour fallback, content background, removed the bagisto logo preload), the Admin header's logo sizing, the email layout logo width, the Admin and WebForm flash info colour, the admin web-forms and activities brand colour fallbacks, and the Installer layout (fonts, logo, application name defaults).

* [feature] Added the Malawi Kwacha (`MWK`) as the default currency: `.env.example` ships `APP_CURRENCY=MWK`, the installer's web and console currency lists offer it, and both installers default to it. The web installer's currency labels gained the `malawian-kwacha` key in every locale.

* [change] Removed the "Powered by Krayin, an open-source project by Webkul" line from the login, forgot-password and reset-password screens. The `LICENSE` file and the admin footer credit are unchanged, which satisfies the MIT licence.

* [fixed] Fixed a web form submission creating a duplicate contact when the address differed only in case.

* [fixed] Fixed an empty web form submission answering with a server error.

* [feature] Added quotes to Quick Add.

* [fixed] Fixed creating a quote without line items failing with `Undefined array key "items"`. 

* [fixed] Fixed the leads settings control moving when switching between the kanban and table views.

* [feature] Added notifications.

* [feature] Update data filter at dashboard.

* [feature] Mega Search Will open into modal.

* [feature] Added a per-section record count to the mega search. 

* [fixed] Fixed the lookup field's search field.

* [fixed] Fixed saving a contact with the phone left blank answering with a server error.

* [fixed] Fixed picking a lead on a quote leaving the quote unsaveable and unlinked from that lead.

* [fixed] Fixed picking a lead on a quote replacing the existing items instead of adding to them.

* [fixed] Fixed a lead's page erroring when its contact had no phone number.

* [fixed] Fixed removing a quote from a lead failing with no such lead.

* [fixed] Fixed a lead and its quote not holding the same products.

* [fixed] Fixed opening a mail outside drafts erroring under any locale but English.

* [fixed] Added the missing Spanish and Brazilian Portuguese translations.

* [fixed] Fixed the language file test passing while a translation was missing.

* [security] Improved in Security.

## **v2.2.6 (10th of Sept 2026)**

* [security] Improved in Security.

* [feature] Added MariaDB support.

* [feature] Added customizable lead card information. Datagrid columns and Kanban lead card fields can now be chosen per user through new column and card settings components.

* [feature] Added PDF export for dashboard reports, available from the dashboard alongside the existing views.

* [feature] Added Japanese (`ja`) translation for the Admin, Installer, GoogleContact and WebForm packages.

* [feature] Added an associated group column to the users grid in Settings > Users.

* [fixed] Fixed duplicated activity handling across the lead, person, product and warehouse activity controllers by consolidating the shared logic, and added the missing Japanese activity translations.

* [fixed] Fixed the data transfer import queue processing inconsistently, and corrected the form control group rendering used by the import screen.

* [fixed] Fixed the Google Contact settings screen erroring when no account was connected, and added the corresponding translations.

* [fixed] Fixed the mail ACL mapping so email actions are checked against the correct permission.

* [fixed] Fixed people created from a lead being saved with a null `user_id`, which hid them from the person listing for users restricted to group or individual data scope. They are now assigned to the lead owner, falling back to the acting user.

* [fixed] Fixed the stage API resource omitting `lead_pipeline_id`, so stages could not be matched to their pipeline.

* [fixed] Fixed email attachment downloads being blocked by the URL sanitizer middleware.

* [fixed] Added the missing Chinese translations for the users grid's associated group column.

* [fixed] Fixed flaky admin end-to-end tests around organization owner lookup, lead creation and rich-text comment fields.

* [fixed] Fixed creating or updating a lead failing with a server error (HTTP 500) when a product row was submitted without a `product_id`. The request is now rejected with a validation error.

* [fixed] Fixed the expected close date of a lead being cleared when its stage was changed (Kanban drag and drop, the stage bar, won/lost) or another field was edited inline from the lead view.

* [security] Fixed user and role listings not being scoped by the acting user's data scope, which allowed users to see records outside their own group. Roles now track their creator via a new `created_by` column.

* [security] Hardened the admin ACL middleware to fail closed. An administrative route with no ACL mapping is now denied rather than allowed, inheriting the permission of its nearest mapped ancestor, with a narrow allow-list for authentication, self-service account management and generic UI helpers.

* [security] Removed SVG from the allowed upload types for the admin logo and favicon configuration fields.

* [security] Fixed a security issue configuration file uploads.

* [security] Fixed a security issue activity notes and the TinyMCE editor component.

* [security] Fixed a security issue in the web form embed view.

* [security] Fixed a security issue in attribute downloads.

* [security] Fixed a security issue in mail links.

* [security] Fixed broken tag handling in the tag settings controller.

* [security] Fixed SVG sanitization bypasses in media and configuration file uploads.

* [security] Secured installer APIs.

## **v2.2.5 (4th of Aug 2026)**

* #2631[fixed] Fixed the persons CSV import creating duplicate records and dropping select attribute values on re-import. Existing people are now updated by matched email regardless of a changed phone or organization (so the reported count is accurate), and select/multiselect option labels (or ids) are resolved to their option ids instead of being stored as `0`.

* #2630[fixed] Fixed date attributes in the persons CSV import silently saving as `0000-00-00`. Spreadsheet serial numbers and regional formats such as `DD/MM/YYYY` are now normalised to a valid date, and a value that cannot be parsed is reported as a row error instead of being stored as a zero date.

* [feature] Added Chinese (Simplified) `zh_CN` translation for the Admin, Installer, DataTransfer, WebForm and Core packages.

* [feature] Added a configurable default dashboard date range — 1 month, 3 months, 9 months, 1 year, 2 years or a custom number of days — under Configuration > General > Settings > Dashboard Configurations.

* [fixed] Fixed menu item names set in Configuration not applying to section pages, breadcrumbs and the mobile sidebar. Previously only the desktop sidebar reflected a rename.

* [fixed] Fixed renaming the "Mail" and "Contacts" menu items having no effect anywhere, as their configuration fields did not match the actual menu keys.

* [fixed] Fixed the dashboard date range label omitting the year on ranges spanning more than one calendar year, which rendered as "30 Jul - 30 Jul".

* [fixed] Fixed Arabic DataTransfer translations never loading, as the file was named `ar/ar.php` instead of `ar/app.php`.

* [fixed] Fixed the missing Korean translation for the "None" input validation option on the create and edit attribute forms.

* [enhancement] Moved the Core and DataTransfer package translations into the Admin package. Only packages that ship their own Blade views now carry a `Resources/lang` directory.

* [enhancement] Reduced database queries on every admin page by loading the configured menu names in a single query instead of one per menu item.

* [enhancement] Documented the localization convention in the `crm-package-development` agent skill and in AGENTS.md.
* [feature] Added a collapse/expand toggle to the admin sidebar, matching the Bagisto admin. The choice is remembered across page loads, and page content now reflows to the sidebar width instead of being overlaid by it. The sidebar no longer expands on hover; it is controlled by the toggle only.
* #2614[security] Fixed unauthenticated installer access and executable email attachment upload vulnerabilities.

* #2612[feature] Added import and export support for custom attributes for Leads and Persons.

* #2609[feature] Added Google Contacts export for Persons with Google account connection, duplicate detection, queued export progress, and result summary.

* #2608[fixed] Added missing "none" key to the Korean locale for attribute validation.

* #2606[feature] Added a collapse/expand toggle to the admin sidebar, matching the Bagisto admin. The choice is remembered across page loads, and page content now reflows to the sidebar width instead of being overlaid by it. The sidebar no longer expands on hover; it is controlled by the toggle only.

* #2606[feature] Added an option to show or hide the "Powered by" bar under Configuration > General > Settings > Powered by Section Configurations.

* #2603[feature] Added Korean translations for the Installer, DataTransfer, WebForm, and Core packages.

* #2602[feature] Added Korean translation support for the Admin package.

* #2600[fixed] Fixed invalid activity calendar .ics date-times by emitting UTC RFC 5545 values.

* #2592[security] Fixed webhook validation to reject internal endpoint URLs.

* #2580[enhancement] Added a "None" option to input validation for text attributes.

## **v2.2.4 (20th of July 2026)** *Release*

* #2590[fixed] Fixed page does not refresh after creating a record via Quick Add.

* #2589[fixed] Fixed Quick Add not working for users with group and individual permissions.

* #2582[fixed] Fixed pipeline field visible on public webform.

* #2581[enhancement] Fixed responsive UI issues when page is zoomed.

* #2579[feature] Allow group selection for individual view permission users.

* #2575[enhancement] Added previous month's sales update in Kanban view.

* #2573[enhancement] Added dashboard support for multiple pipelines.

* #2572[enhancement] Added filter by tag option in Contacts > Persons.

* #2571[fixed] Fixed issue with lead creation.

* #2570[fixed] Fixed auto-fill lead email issue.

* #2567[fixed] Fixed IDOR agent record access control vulnerability.

* #2563[fixed] Fixed Kanban infinite scroll duplicates issue.

* #2583[fixed] Fixed SQL injection in rotten lead filter.

* #2585[security] Fixed unrestricted file upload vulnerability (CVE-2026-38526).

* #2559[fixed] Fixed agent record access control issue.

* #2556[fixed] Fixed installation config save issue.

* #2550[fixed] Fixed Kanban infinite scroll duplicates.

* #2549[enhancement] Added support tab feature.

* #2548[enhancement] Allow search by phone and email when creating a lead.

* #2546[feature] Quick Attribute now available at lead form.

* #2545[feature] Added agent skills functionality.

* #2544[enhancement] Added validate skills.

* #2543[enhancement] Added Agents Skills folder.

* #2542[fixed] Fixed stored XSS vulnerability in notes field.

* #2541[fixed] Fixed quote description truncation issue.

* #2539[fixed] Fixed lost revenue arrow UI issue.

* #2538[fixed] Fixed missing translations.

* #2501[fixed] Fixed sales owner not saved in organization.

* #2500[fixed] Fixed activities date filter range issue.

* #2479[fixed] Fixed textarea field not rendered in WebForm.

* #2471[fixed] Fixed missing translations for lead won/lost modal.

* #2420[fixed] Added missing mega search translations for settings and configurations.

* #2533[fixed] Fixed GUI installation issue.

* #2419[security] Fixed stored XSS vulnerability in notes field.

* #2454[fixed] Fixed quote description truncation.

* #2407[fixed] Fixed missing translations.

* #2157[fixed] Fixed auto-fill lead email when creating a lead.

* #2258[fixed] Fixed issue with same-as-billing-address field.

## **v2.2.3 (1st of May 2026)** *Release*

* [fixed] Pipline critical issue resolved.

## **v2.2.2 (1st of May 2026)** *Release*

* [fixed] Update Change Log and version.

## **v2.2.1 (1st of May 2026)** *Release*

* [fixed] Quote fields now auto-fill correctly when a quote is linked to a lead.

* [fixed] Fixed price formatting issue.

* [fixed] Fixed Lead Kanban list ordering.

* [fixed] Fixed header block position at the top.

* [fixed] Updated Activity UI.

* [fixed] Admins can now view and share quote details to a person from the quote list.

* [fixed] Fixed submission issue on the web form.

* [fixed] Fixed activity display issue in the Calendar view.

* [fixed] Logo update issue resolved.

* [enhancement] Drag-and-drop support added to Activity. Admins can now change date and time directly from the Calendar view.

* [feature] Quick App feature added for faster access to key CRM actions.

* [feature] Admins can now add or update a person directly from the lead view page.

* [security] Resolved an authentication bypass vulnerability caused by improper access control in the installer.

## **v2.2.0 (17th of March 2026)** *Release*

* **[Laravel 12 Upgrade]** Upgraded framework to Laravel 12

* #2480[enhancement] Codebase updates and refinements.

* #2478[enhancement] Improved class instantiation handling.

* #2472[enhancement] Upgrade to Laravel 12.

* #2470[enhancement] Updated auto_commits.yml configuration.

* #2469[enhancement] General enhancements and optimizations.

* #2468[enhancement] Documentation updates (MD files).

* #2450[fixed] Added ACL support for warehouses.

* #2444[fixed] Improved global search functionality for organizations.
