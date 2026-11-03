# Krayin CRM — Business Workflows Specification

**Product:** Krayin CRM (Webkul) — Laravel CRM  
**Stack:** Laravel 12, PHP 8.3, Pest 3  
**Source:** `packages/Webkul/{Module}/src/`  
**Date:** Sun Oct 18 2026  
**Status:** Analysis of current codebase (routes, controllers, models, migrations, automation engine)

---

## 1. Executive Summary

Krayin CRM is a multi-entity sales CRM built around a **lead-to-quote pipeline**. The core business flow is:

> **Capture lead** (web form / manual / AI import) → **Nurture** (activities, emails, tags) → **Move through pipeline stages** (kanban) → **Attach products** → **Generate quote** → **Print/send PDF** → **Close won/lost**

Surrounding this core are contact management (persons + organizations), product/inventory, pipeline/stage configuration, automation (workflows + webhooks), import, marketing campaigns, and RBAC administration.

Every entity follows a consistent **CRUD + soft-delete + mass-action** pattern, access is scoped by **data ownership (user_id)** via a `bouncer()` authorization helper, and business logic is emitted through **Laravel events** (`*.create.before/after`, `*.update.before/after`, `*.delete.before/after`) that the **Automation** module subscribes to.

---

## 2. Personas

| # | Persona | Role / Goal | Primary Modules Touched |
|---|---------|-------------|-------------------------|
| P1 | **Sales Representative** | Owns a book of leads; moves deals through stages; logs calls/meetings; creates quotes. | Leads, Activities, Emails, Quotes, Products, Tags, Dashboard |
| P2 | **Sales Manager** | Oversees team pipelines; approves stage movement; runs mass updates; reviews reports/kanban. | Leads (all pipelines), Dashboard, Reports, Mass actions, Users/Roles |
| P3 | **CRM Administrator** | Configures the system: pipelines, stages, sources, types, attributes, roles, webforms, automations. | Settings (Pipelines, Stages, Sources, Types, Attributes, Roles, Groups, WebForms, Workflows, Webhooks), Configuration |
| P4 | **Marketing Manager** | Runs campaigns/events; tracks lead sources; imports prospect lists. | Marketing (Campaigns, Events), Data Transfer (Import), Lead Sources |
| P5 | **Account Manager** | Maintains customer master data (persons + organizations) and product catalog with stock. | Contacts (Persons, Organizations), Products, Warehouses, Locations |
| P6 | **External Prospect / Customer** | Fills a public web form on the company website; becomes a lead or contact. | WebForm (public route, no auth) |
| P7 | **System User (Any)** | Manages own profile, password reset, notifications. | User (Account, Session, Forgot/Reset Password), Notifications |

---

## 3. Business Workflows (in order)

Each workflow below lists: **Trigger → Actor → Steps → System events → Outcome**.

### Workflow 1 — Authentication & Session Management

**Trigger:** User opens `/login`  
**Actor:** P7 (any system user)

1. `GET login` → show login form (`SessionController@create`)
2. `POST login` → validate credentials, start session (`SessionController@store`; throttle only counts failed attempts)
3. `GET logout` → destroy session (`SessionController@destroy`, requires `user` middleware)
4. `GET forget-password` → `POST forget-password` (throttled 5/min) → password-reset email
5. `GET reset-password/{token}` → `POST reset-password` (throttled 5/min) → new password set
6. `GET account` / `PUT account/update` → view/edit own profile (`AccountController`)

**Outcome:** Authenticated session with a `user` guard; unauthorized routes redirect to login.  
**Events:** None (auth is framework-level).

---

### Workflow 2 — Lead Lifecycle (Core Sales Process)

**Trigger:** New sales opportunity identified  
**Actor:** P1 (Sales Rep) or P6 (via web form) or P3 (via AI file import)

**Steps:**

| Step | Action | Route / Controller |
|------|--------|--------------------|
| 2.1 | Create lead manually (title, value, type, source, person, pipeline, stage, expected close date, custom attributes) | `POST leads/create` → `LeadController@store` |
| 2.2 | Create lead via AI (upload PDF/image → MagicAI extracts data → map to lead fields → create, matching person by email) | `POST leads/create-by-ai` → `LeadController@createByAI` |
| 2.3 | Capture lead via public web form (dedupe person by email; attach to pipeline/stage configured on form; source = "Web Form") | `POST web-forms/{id}` → `WebFormController@formStore` |
| 2.4 | View lead detail (ownership check: rep must own lead or be in authorized user set) | `GET leads/view/{id}` → `LeadController@view` |
| 2.5 | Edit lead details / custom attributes | `PUT leads/edit/{id}` → `LeadController@update` / `updateAttributes` |
| 2.6 | Move lead between pipeline stages (drag on kanban) — sets `closed_at` when stage code is `won`/`lost`; captures `lost_reason` | `PUT leads/stage/edit/{id}` → `LeadController@updateStage` |
| 2.7 | Attach / remove products to a lead (product, qty, price → `amount = price × qty`) | `PUT leads/product/{lead_id}` / `DELETE leads/product/{lead_id}` |
| 2.8 | Attach / detach tags and emails to a lead | `POST/DELETE leads/{id}/tags`, `POST/DELETE leads/{id}/emails` |
| 2.9 | Search leads; mass-update stage; mass-delete | `GET leads/search`, `POST leads/mass-update`, `POST leads/mass-destroy` |
| 2.10 | Kanban board grouped by pipeline stage; filterable by value, owner, person, type, source, tags, dates | `GET leads/get/{pipeline_id?}` → `LeadController@get` |

**Data model:** `leads` belongs to `user` (owner), `person`, `lead_source`, `lead_type`, `lead_pipeline`, `lead_pipeline_stage`; has many `products`, `emails`, `quote_items`; belongs-to-many `activities`, `quotes`, `tags`.

**Events emitted:** `lead.create.before/after`, `lead.update.before/after`, `lead.delete.before/after`, `lead.product.delete.before/after`.

**Outcome:** A tracked opportunity moving through a configurable sales pipeline, with monetary value, closure timestamp, and rotten-days aging (`stage.pipeline.rotten_days`).

---

### Workflow 3 — Contact Management (Persons & Organizations)

**Trigger:** Need to maintain customer master data  
**Actor:** P1, P5

**Persons (individual contacts):**

1. `GET/POST contacts/persons/create` → `PersonController@store` (quick-add sets owner = current user)
2. `GET contacts/persons/view/{id}` → `PersonController@show` (ownership check)
3. `PUT contacts/persons/edit/{id}` → `PersonController@update`
4. `DELETE contacts/persons/{id}` → `PersonController@destroy` (throttled 100/60)
5. `POST contacts/persons/mass-destroy`
6. Attach/detach tags: `POST/DELETE contacts/persons/{id}/tags`
7. View activities on a person: `GET contacts/persons/{id}/activities`
8. Export to Google Contacts: `POST contacts/persons/google-export` → `GoogleContactExportController@store`; stats `GET .../{batch}/stats`

**Organizations (company accounts):**

1. `GET/POST contacts/organizations/create` → `OrganizationController@store`
2. `PUT contacts/organizations/edit/{id}` → `update`
3. `DELETE contacts/organizations/{id}` → `destroy`
4. `PUT contacts/organizations/mass-destroy`

**Events:** `contacts.person.create.before/after`, `contacts.person.update.before/after`, `contacts.person.delete.before/after`.

**Outcome:** A deduplicated, tagged contact (person) linked to an organization; each lead references exactly one `person_id`.

---

### Workflow 4 — Product & Inventory Management

**Trigger:** Maintain the sellable product catalog and stock  
**Actor:** P5 (Account Manager), P1 (when quoting)

1. `GET/POST products/create` → `ProductController@store`
2. `GET products/view/{id}` → view product + its inventories (warehouse, location, in_stock, allocated)
3. `PUT products/edit/{id}` → `update`
4. `POST products/{id}/inventories/{warehouseId?}` → `storeInventories` (stock per warehouse/location)
5. `GET products/{id}/warehouses` → list warehouses stocking the product
6. `DELETE products/{id}`, `POST products/mass-destroy`
7. Attach/detach tags; view activities on a product

**Data model:** `products` has many `inventories` (through `warehouse_locations`); warehouses have tags and activities.

**Outcome:** A priced product catalog with multi-warehouse stock, consumable by quotes and leads.

---

### Workflow 5 — Quote-to-Lead (Commercial Proposal)

**Trigger:** A lead is ready for a formal price proposal  
**Actor:** P1

1. `GET quotes/create?lead_id=X` → pre-fill quote from lead (person, user, billing address = org address, expiry = expected close date) and pull lead products as initial line items → `QuoteController@create`
2. `POST quotes/create` → validate line items (product_id, quantity, price, total, discount, tax, final_total), sync shipping/billing address, create quote, attach to lead via `lead_quotes` pivot → `QuoteController@store`
3. `PUT quotes/edit/{id}` → update quote (detaches/re-attaches lead link) → `update`
4. `GET quotes/print/{id}` → render PDF (`admin::quotes.pdf`) and stream download `Quote_<subject>_<date>.pdf` → `print`
5. `POST leads/{id}/quotes/{quote_id}/mail` → mail the quote to the lead's contact
6. `GET quotes/lead-products/{lead_id}` → fetch lead products in quote-item format (owner-authorized)
7. `DELETE quotes/{id}`, `POST quotes/mass-destroy`; `GET quotes/search`

**Events:** `quote.create.before/after`, `quote.update.before/after`, `quote.delete.before/after`.

**Outcome:** A professional, printable quote tied to a lead and contact, with itemized pricing, tax, discounts, and totals.

---

### Workflow 6 — Activity Management (Tasks, Meetings, Calls, Notes, Files)

**Trigger:** Schedule or log a sales interaction  
**Actor:** P1

1. `POST activities/create` → validate: `type` required; `comment` required if `note`; `schedule_from`/`schedule_to` required unless note/file; `file` required if type `file`. For `type=meeting`, check overlapping meetings for participants → `ActivityController@store`
2. Activity types: `meeting`, `call`, `note`, `file`, `task`, `lunch` (etc.). `is_done = 1` auto-set for `note`.
3. `GET activities/edit/{id}` → `PUT activities/edit/{id}` → update; sync `leads` relationship (`lead_id` pivot)
4. `GET activities/download/{id}` → stream attached file from storage
5. `POST activities/mass-update` (toggle `is_done`), `POST activities/mass-destroy`, `DELETE activities/{id}`
6. `GET activities/get?startDate&endDate&view_type` → calendar/full list for a date range
7. Activities are polymorphic-linked to leads, persons, products, warehouses via `{entity}_activities` pivot tables.

**Ownership:** actor must be the activity owner **or** a participant (`activityOwnerIds` = user_id + participants).

**Events:** `activity.create.before/after`, `activity.update.before/after`, `activity.delete.before/after`.

**Outcome:** A dated, timed interaction log tied to any CRM entity, with overlap prevention for meetings and participant tracking.

---

### Workflow 7 — Email Management

**Trigger:** Send/receive email tied to CRM records  
**Actor:** P1

1. `POST mail/create` → store outbound email (`Mail\EmailController@store`)
2. `PUT mail/edit/{id}` → `update`
3. `GET mail/{route?}` → inbox/list; `GET mail/{route}/{id}` → view a specific email
4. `GET mail/attachment-download/{id}` → download attachment
5. `DELETE mail/{id}`, `POST mail/mass-update`, `POST mail/mass-destroy`
6. Attach/detach tags on an email: `POST/DELETE mail/{id}/tags`
7. `POST mail/inbound-parse` → public inbound webhook (no `user` middleware; throttled 60/min; `inbound_email_token` middleware) → parse incoming email into CRM

**Outcome:** Email correspondence archived against leads/contacts with attachments and tags.

---

### Workflow 8 — Pipeline & Stage Configuration (Sales Process Design)

**Trigger:** Define how deals flow  
**Actor:** P3 (Admin)

1. `GET/POST settings/pipelines/create` → create pipeline (`name`, `is_default`); `getDefaultPipeline()` returns the default
2. `PUT settings/pipelines/edit/{id}` → `update`; `DELETE settings/pipelines/{id}`
3. Stages live on `lead_pipeline_stages` (join of `lead_stages` × `lead_pipelines`) with `probability` (0–100), `sort_order`, and `code` (e.g., `won`, `lost`)
4. `GET/POST settings/sources/create` → lead sources (e.g., Web Form, Call, Email)
5. `GET/POST settings/types/create` → lead types
6. Rotten days per pipeline → `Lead::getRottenDaysAttribute()` aging metric

**Outcome:** A configurable sales funnel; leads are kanban-sorted by stage; closed stages set `closed_at`; rotten days flag stale deals.

---

### Workflow 9 — Automation: Workflows & Webhooks

**Trigger:** CRM record lifecycle event  
**Actor:** P3 (Admin configures); system executes automatically

**Configuration:**
1. `GET/POST settings/workflows/create` → define workflow `name` + `event` (e.g., `lead.create.after`) + `entity_type` (leads/activities/persons/quotes) → `WorkflowController@store`
2. `GET/POST settings/webhooks/create` → register webhook URL → `WebhookController@store`

**Execution engine (`Automation\Listeners\Entity`):**
- On any emitted event (e.g., `lead.create.after`), the listener finds workflows matching `event` + `entity_type`.
- For each matching workflow, it resolves the entity helper class (`config('workflows.trigger_entities.*')`), validates conditions (`Validator`), then executes actions.

**Supported actions per entity (`Lead::getActions()`):**
- `update_lead` — set a lead attribute value
- `update_person` — set the linked person's attribute
- `send_email_to_person` — queue templated email to contact (placeholder replacement)
- `send_email_to_sales_owner` — queue templated email to lead owner
- `add_tag` — attach/create tag on the record
- `add_note_as_activity` — create a done note activity on the record
- `trigger_webhook` — fire a registered webhook with the entity payload

**Supported trigger entities:** leads, activities, persons, quotes (create/update/delete events each).

**Outcome:** No-code automation (e.g., "when a lead is created → send welcome email to person + add tag 'New' + notify sales owner") plus webhook-based integration with external systems.

---

### Workflow 10 — Web Form Lead Capture (Public Inbound)

**Trigger:** Website visitor submits an embedded web form  
**Actor:** P6 (External Prospect) — unauthenticated

1. Admin builds a web form in `settings/web-forms`, selecting which lead/person attributes are exposed, a target pipeline, and a success action (message or redirect).
2. Form is embedded via `web-forms/forms/{id}/form.js` (public JS) or previewed at `web-forms/forms/{id}/form.html`.
3. Visitor submits `POST web-forms/{id}` → `WebFormController@formStore`:
   - Restrict submission to exposed attributes only (allow-list; drops `user_id`, `status`, `persons[id]`, etc.).
   - Deduplicate person by exact email (case-insensitive).
   - If `create_lead`: create lead attached to the (existing or new) person, default pipeline/stage, source "Web Form".
   - Else: create a person only.
4. Respond: JSON success message or 301 redirect.

**Events:** `lead.create.before/after` or `contacts.person.create.before/after`.

**Outcome:** Inbound website traffic converts directly into CRM leads/contacts without sales rep manual entry.

---

### Workflow 11 — Import & Data Transfer (Bulk Onboarding)

**Trigger:** Bulk load legacy data  
**Actor:** P3, P4

1. `GET/POST settings/data-transfer/imports/create` → upload CSV/Excel import job (`ImportController@store`)
2. `GET imports/{id}/validate` → validate rows
3. `GET imports/{id}/start` → begin import (importers for `Persons`, `Leads`, `Products`)
4. `GET imports/{id}/stats` → progress; `GET imports/{id}/download-error-report` → failed rows
5. Supported entities: persons, leads, products (with SKU storage)

**Outcome:** Bulk creation/update of CRM records from files, with validation and error reporting.

---

### Workflow 12 — Administration & Configuration

**Trigger:** Set up and govern the CRM  
**Actor:** P3 (Admin), P7 (own profile)

| Area | Routes | Purpose |
|------|--------|---------|
| Users / Roles / Groups | `settings/users`, `settings/roles`, `settings/groups` | CRUD system users, RBAC roles, groups |
| Attributes | `settings/attributes` | Custom fields per entity type (leads/persons/products/quotes) |
| Tags | `settings/tags` | Global tag library with colors |
| Email Templates | `settings/email-templates` | Templates used by workflows & mail |
| Settings | `settings/settings` | System configuration |
| Configuration | `configuration/{slug}` | Per-module configuration (search/store/download) |
| Marketing | `settings/marketing/events`, `settings/marketing/campaigns` | Events and campaigns (email-template driven) |
| Warehouses / Locations | `settings/warehouses`, `settings/locations` | Stock locations for inventory |
| Notifications | `notifications` | In-app notifications; mark read/read-all |
| Help | `help` | Help center |

**Data ownership / authorization:** Every mutating route calls `preventUnauthorizedAccess($ownerId)` which uses `bouncer()->getAuthorizedUserIds()` — a user sees/edits only records they own (or are authorized for). Mass operations filter records via `filterAuthorizedRecords()`.

---

## 4. Use Case Diagrams

Below are Mermaid diagrams. Render them with any Mermaid-compatible viewer (GitHub, Notion, Obsidian, Mermaid Live Editor).

### 4.1 Overall Use Case Diagram

```mermaid
%%{init: {'theme': 'base', 'themeVariables': { 'primaryColor': '#337CFF', 'primaryTextColor': '#fff', 'primaryBorderColor': '#337CFF', 'lineColor': '#337CFF', 'secondaryColor': '#FEBF00', 'tertiaryColor': '#27B6BB'}}}%%

useCaseDiagram
    actor "Sales Representative" as SR
    actor "Sales Manager" as SM
    actor "CRM Administrator" as ADM
    actor "Marketing Manager" as MKT
    actor "Account Manager" as AM
    actor "External Prospect" as EXT
    actor "System User" as USR

    package "Lead Management" {
        usecase "Create / edit lead" as UC1
        usecase "Move lead across pipeline stages (kanban)" as UC2
        usecase "Attach products to lead" as UC3
        usecase "Mass update / delete leads" as UC4
        usecase "Create lead via AI file import" as UC5
        usecase "View lead detail" as UC6
    }

    package "Contact Management" {
        usecase "Manage persons & organizations" as UC7
        usecase "Tag contacts" as UC8
        usecase "Export to Google Contacts" as UC9
    }

    package "Product & Inventory" {
        usecase "Manage product catalog" as UC10
        usecase "Manage warehouses & stock" as UC11
    }

    package "Quotes" {
        usecase "Create quote from lead" as UC12
        usecase "Print / email quote PDF" as UC13
    }

    package "Activities & Email" {
        usecase "Log calls, meetings, tasks, notes, files" as UC14
        usecase "Send / receive emails" as UC15
        usecase "Calendar view of activities" as UC16
    }

    package "Automation & Capture" {
        usecase "Configure workflows & webhooks" as UC17
        usecase "Embed public web form (lead capture)" as UC18
        usecase "Bulk import (CSV/Excel)" as UC19
    }

    package "Administration" {
        usecase "Configure pipelines, stages, sources, types, attributes" as UC20
        usecase "Manage users, roles, groups" as UC21
        usecase "Manage email templates, settings" as UC22
        usecase "My profile & password reset" as UC23
        usecase "Notifications" as UC24
    }

    SR ---- UC1
    SR ---- UC2
    SR ---- UC3
    SR ---- UC4
    SR ---- UC6
    SR ---- UC12
    SR ---- UC14
    SR ---- UC15

    SM ---- UC2
    SM ---- UC4
    SM ---- UC20
    SM ---- UC21

    ADM ---- UC20
    ADM ---- UC21
    ADM ---- UC22
    ADM ---- UC17
    ADM ---- UC18
    ADM ---- UC19

    MKT ---- UC9
    MKT ---- UC19

    AM ---- UC7
    AM ---- UC8
    AM ---- UC10
    AM ---- UC11

    EXT ---- UC18

    USR ---- UC23
    USR ---- UC24
```

### 4.2 Lead Lifecycle Use Case (detailed)

```mermaid
useCaseDiagram
    actor "Sales Rep" as SR
    actor "Prospect (web form)" as PROS
    actor "CRM Admin" as ADM

    usecase "Capture lead (manual / AI / web form)" as LC1
    usecase "Nurture: activities, emails, tags" as LC2
    usecase "Attach products to lead" as LC3
    usecase "Generate quote from lead" as LC4
    usecase "Move stage: won / lost / nurture" as LC5
    usecase "Close & record lost reason" as LC6
    usecase "Configure pipeline & stages" as LC7

    SR ---- LC1
    SR ---- LC2
    SR ---- LC3
    SR ---- LC4
    SR ---- LC5
    SR ---- LC6

    PROS ---- LC1

    ADM ---- LC7
```

### 4.3 Automation (Workflow) Execution Sequence

```mermaid
sequenceDiagram
    participant SR as Sales Rep (action)
    participant App as Laravel App
    participant Ev as Event Dispatcher
    participant List as Automation Listener
    participant WF as Workflow (config)
    participant Ent as Entity Helper (Lead/Person/…)
    participant Ext as External (email/webhook)

    SR->>App: create/update/delete lead
    App->>Ev: dispatch lead.create.after (etc.)
    Ev->>List: handle(event, entity)
    List->>WF: find workflows by event + entity_type
    loop for each matching workflow
        List->>Ent: getActions() + validate(workflow, entity)
        alt action = update_lead / update_person
            Ent->>App: repository->update(...)
        alt action = send_email_to_person / sales_owner
            Ent->>Ext: Mail::queue (templated)
        alt action = add_tag
            Ent->>App: tag repository attach
        alt action = add_note_as_activity
            Ent->>App: activity repository create
        alt action = trigger_webhook
            Ent->>Ext: HTTP POST webhook payload
        end
    end
```

### 4.4 Quote-to-Lead Sequence

```mermaid
sequenceDiagram
    participant SR as Sales Rep
    participant LC as LeadController
    participant QC as QuoteController
    participant L as Lead model
    participant Q as Quote model
    participant PDF as PDF handler

    SR->>QC: GET quotes/create?lead_id=X
    QC->>L: fetch lead + lead products
    L-->>QC: lead, person, products
    QC-->>SR: pre-filled quote form
    SR->>QC: POST quotes/create (items, addresses, totals)
    QC->>Q: create quote
    QC->>L: lead->quotes()->attach(quote.id)
    Q-->>QC: quote created
    SR->>QC: GET quotes/print/{id}
    QC->>PDF: render admin::quotes.pdf
    PDF-->>SR: download Quote_<subject>_<date>.pdf
    SR->>QC: POST leads/{id}/quotes/{qid}/mail
    QC-->>SR: quote emailed to contact
```

---

## 5. Entity Relationship Summary (relevant to workflows)

```
users (1) ——< leads (many)          [owner / data scope]
persons (1) ——< leads (many)        [contact on the deal]
lead_pipelines (1) ——< lead_pipeline_stages (many)
lead_pipeline_stages (1) ——< leads (many)   [kanban column]
lead_sources (1) ——< leads
lead_types (1) ——< leads
leads (1) ——< lead_products (many)  [line items on the deal]
leads (1) ——< lead_emails (many)
leads <>— quotes (many) via lead_quotes
quotes (1) ——< quote_items (many)   [priced line items]
leads <>— activities (many) via lead_activities
persons <>— activities (many)
products <>— activities (many)
leads <>— tags (many) via lead_tags
persons <>— tags (many)
products <>— tags (many)
warehouses (1) ——< inventories (many)
products (1) ——< inventories (many)
workflows (1) ——< actions (many, JSON)
webhooks (1) ——< triggered by workflow actions
```

Key attributes:
- `leads.lead_value`, `lead.pipeline_stage_id`, `stage.code` (`won`/`lost`/nurture), `closed_at`, `lost_reason`, `expected_close_date`, `rotten_days` (computed).
- `quotes.sub_total`, `discount_amount`, `tax_amount`, `adjustment_amount`, `grand_total`, `expired_at`, `billing_address` (JSON), `shipping_address` (JSON).
- `activities.type` (`meeting`/`call`/`note`/`file`/`task`/…), `schedule_from`, `schedule_to`, `is_done`.

---

## 6. Key Business Rules (derived from code)

1. **Ownership scoping:** A user can view/edit only leads/quotes/activities/persons they own (or are authorized for via `bouncer()`). Enforced by `preventUnauthorizedAccess()` and `filterAuthorizedRecords()`.
2. **Stage → pipeline consistency:** When a stage is set on a lead, `lead_pipeline_id` is derived from the stage's pipeline (never mismatched).
3. **Closed stages:** `stage.code` in `['won','lost']` → `closed_at` is set; `lost_reason` captured on stage change.
4. **Rotten days:** Computed vs. `pipeline.rotten_days`; returns 0 for won/lost stages.
5. **Quote line items:** Required fields per item — `product_id`, `quantity`, `price`, `total`, `discount_amount`, `tax_amount`, `final_total`.
6. **Quote–lead link:** Updated on both create and update (detach then re-attach).
7. **Meeting overlap:** `ActivityRepository::isDurationOverlapping()` prevents double-booking participants.
8. **Web form allow-list:** Submissions may write only admin-exposed attributes; system fields (`user_id`, `status`, `closed_at`, foreign `persons[id]`) are dropped.
9. **Person dedupe:** Web-form submissions match person by exact (case-insensitive) email to avoid duplicate contacts.
10. **Automation is event-driven:** Workflows fire on `*.create.after`, `*.update.after`, `*.delete.before` for leads, activities, persons, quotes.

---

## 7. Traceability Matrix (Persona → Use Cases)

| Persona | Auth | Lead CRUD | Kanban stage move | Products on lead | Quote | Activities | Email | Contacts | Inventory | Automation | Web form | Import | Admin config |
|---------|------|-----------|-------------------|------------------|-------|------------|-------|----------|-----------|------------|----------|--------|--------------|
| P1 Sales Rep | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | (view) | — | — | — | — | — |
| P2 Sales Mgr | ✓ | ✓ (all) | ✓ | — | (view) | (view) | (view) | (view) | — | (view) | — | — | (users/roles) |
| P3 Admin | ✓ | — | — | — | — | — | — | — | — | ✓ | ✓ | ✓ | ✓ |
| P4 Marketing | ✓ | — | — | — | — | — | — | — | — | — | — | ✓ | (campaigns) |
| P5 Account Mgr | ✓ | — | — | — | — | — | — | ✓ | ✓ | — | — | — | — |
| P6 Prospect | — | (create via form) | — | — | — | — | — | (created) | — | — | ✓ | — | — |
| P7 System User | ✓ | — | — | — | — | — | — | — | — | — | — | — | (profile only) |

---

## 8. How to Read / Extend

- **Routes:** `packages/Webkul/Admin/src/Routes/Admin/{leads,products,contacts,activities,quote,settings,mail,notification}.php` + `rest-routes.php`
- **Controllers:** `packages/Webkul/Admin/src/Http/Controllers/{Lead,Quote,Activity,Contact/Persons,Products,Settings/*}`
- **Models/Contracts/Repositories:** `packages/Webkul/{Lead,Contact,Product,Quote,Activity,Automation}/src/{Models,Contracts,Repositories}`
- **Migrations:** `packages/Webkul/{Lead,Contact,Product,Quote,Activity,Automation}/src/Database/Migrations`
- **Automation config:** `packages/Webkul/Automation/src/Config/workflows.php` (trigger entities + events)
- **Formatting:** run `./vendor/bin/pint` before committing; tests via `php artisan test --compact`

---

*End of document. Generated from static analysis of the Krayin CRM codebase (routes, controllers, models, migrations, automation engine). No runtime execution was performed.*