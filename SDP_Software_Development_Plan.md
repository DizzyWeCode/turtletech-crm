# Krayin CRM - Software Development Plan (SDP)

## Document Control

| Property | Value |
|----------|-------|
| **Document Title** | Krayin CRM Software Development Plan |
| **Version** | 1.0 |
| **Date** | November 30, 2026 |
| **Author** | Development Team |
| **Status** | Draft |
| **Project** | Krayin CRM (Open-Source Laravel CRM) |
| **Repository** | /home/zeno/Desktop/Projects/real_projects/turtletech-crm |

---

## 1. Executive Summary

The Krayin CRM is an open-source Laravel-based Customer Relationship Management system developed by Webkul. This Software Development Plan (SDP) outlines the comprehensive strategy, architecture, development methodology, and operational guidelines for maintaining, extending, and enhancing the Krayin CRM platform version 12.x.

The platform follows modern Laravel best practices, utilizing a modular package structure with clear separation of concerns. The system is designed to be extensible, maintainable, and upgrade-safe, with a strong emphasis on backward compatibility and code quality through automated testing and code formatting.

**Key Highlights:**
- **Laravel Framework:** ^12.0 (latest Long Term Support)
- **PHP Version:** ^8.3
- **Testing Framework:** Pest ^3.0
- **Code Formatting:** Laravel Pint (PSR-12)
- **Module Architecture:** 20+ specialized packages under `packages/Webkul/`
- **Database:** MySQL/PostgreSQL compatible with Eloquent ORM
- **Architecture:** Modular monolith with service repository pattern

---

## 2. Project Overview

### 2.1 Background
Krayin CRM is an open-source CRM built on the Laravel framework, designed to provide businesses with a comprehensive customer relationship management solution. The system addresses sales, marketing, customer support, and operational needs through a modular architecture that allows for easy extension and customization.

### 2.2 Vision
To provide a robust, extensible, and maintainable CRM platform that can be customized for various business domains while maintaining code quality, performance, and upgrade safety.

### 2.3 Target Audience
- Developers extending or modifying the CRM
- System integrators deploying the platform
- Business users utilizing CRM functionality
- Contributors to the open-source project

---

## 3. Scope

### 3.1 In-Scope
- **Core CRM Functionality:** Leads, Contacts, Accounts, Opportunities management
- **Modular Package System:** 20+ specialized packages (Activity, Admin, Attribute, Contact, Lead, Product, Quote, User, etc.)
- **API Exposures:** RESTful API endpoints for frontend and third-party integrations
- **Admin Interface:** Complete admin panel with role-based access control
- **DataGrid System:** Advanced data visualization and reporting
- **Email Integration:** Transactional and marketing email capabilities
- **Automation Workflows:** Business process automation
- **Reporting & Analytics:** Dashboards and metric visualization

### 3.2 Out-of-Scope
- Direct production deployment configuration (environment-specific)
- Third-party SaaS integrations beyond defined scope
- Infrastructure-level security hardening
- Platform-specific performance tuning
- Domain-specific business logic beyond CRM core functionality

---

## 4. Architecture and Design

### 4.1 High-Level Architecture

The application follows a **modular monolith** architecture pattern where functionality is organized into discrete packages under `packages/Webkul/`, each serving a specific business domain. The core application provides the foundation, while packages extend functionality.

```
src/
├── app/                    # Core application code
│   ├── Http/              # Controllers, middleware, requests
│   ├── Models/            # Eloquent models
│   └── Providers/         # Service providers
├── packages/Webkul/        # Module packages
│   ├── Admin/             # Admin panel package
│   ├── Lead/              # Lead management
│   ├── Product/           # Product/catalog management
│   ├── Quote/             # Quotation management
│   ├── Contact/           # Contact management
│   ├── Activity/          # Activity tracking
│   ├── Attribute/         # Product attributes
│   ├── User/              # User management
│   ├── DataGrid/          # Data visualization
│   ├── Automation/        # Workflow automation
│   └── ... (20+ packages)
├── routes/                # Laravel route definitions
│   ├── web.php            # Web routes
│   └── api.php            # API routes
└── database/              # Migrations, seeders, factories
```

### 4.2 Module Structure

Each package follows a consistent structure:

```
packages/Webkul/{PackageName}/src/
├── Config/                # Package configuration files
├── Controllers/           # HTTP controllers
├── Database/              # Migrations, seeders, factories
├── Http/                  # Controllers, middleware, requests
│   ├── Controllers/
│   ├── Middleware/
│   └── Requests/
├── Models/                # Eloquent models
├── Providers/             # Service providers
├── Repositories/          # Data access layer
├── Resources/             # Views, localization, assets
│   ├── lang/              # Translation files
│   └── views/             # Blade templates
├── Routes/                # Route definitions
├── Services/              # Business logic services
├── Traits/                # Reusable trait classes
├── Helpers/               # Package-specific helpers
└── exceptions/            # Custom exception classes
```

### 4.3 Design Specifications (from docs/DESIGN.md)

The project uses a comprehensive design system documented in `docs/DESIGN.md`:

**Color Palette:**
- **Primary:** `#ffb4ab` (Signal Coral accent)
- **Primary Container:** `#ff544a`
- **On Primary:** `#690006`
- **Secondary:** `#bac7e1`
- **On Secondary:** `#243145`
- **Background:** `#101415` (Deep Navy)
- **On Background:** `#e0e3e5`

**Typography:**
- **Display Font:** Plus Jakarta Sans
- **Body Font:** Inter
- **Heading Styles:** headline-lg, headline-md, headline-sm, body-lg, body-md, body-sm

**Layout:**
- **Grid System:** 12-column fluid grid (max 1280px desktop, 8 columns tablet, 4 columns mobile)
- **Spacing:** Consistent use of `space-xs`, `space-sm`, `space-md`, `space-lg`, `space-xl`
- **Margins:** `margin` (1.5rem) and `margin-desktop` (3.5rem)
- **Gutter:** `gutter` (1.25rem) and `gutter-desktop` (2rem)

**Components:**
- **Pill Badges:** Full capsule (`rounded-full`) with translucent borders
- **Dark Feature Cards:** Navy/steel background with white translucent borders
- **Metric Stat Callouts:** Stacked numerical blocks with metric-numeral typography
- **Buttons:** Primary (Signal Coral fill) and Secondary (outline with white border)

### 4.4 Database Design

The application uses Eloquent ORM with migrations for schema management. Key model patterns observed:

- **Lead/Contact/Organization/Person:** Standard CRM entity models
- **Product:** Catalog management with attributes and importers
- **Quote:** Quotation/proposal generation
- **User:** Extended Laravel auth with role-based access
- **Warehouse:** Inventory/warehouse management
- **WebForm:** Form builder and submissions

Each package maintains its own migration files and repository pattern for data access.

---

## 5. Technology Stack

| Layer | Technology | Version | Notes |
|-------|-----------|---------|-------|
| **Framework** | Laravel | ^12.0 | Latest LTS |
| **Language** | PHP | ^8.3 | With typed properties |
| **Testing** | Pest | ^3.0 | PHPUnit-compatible |
| **Code Quality** | Laravel Pint | ^1.18 | PSR-12 enforcement |
| **Database** | MySQL/PostgreSQL | 8+/13+ | Eloquent ORM |
| **API** | RESTful | Native Laravel | Resource controllers |
| **Authentication** | Sanctum | ^4.0 | API token management |
| **Queue** | Native Laravel | Sync/Database/Driver | Background processing |
| **Cache** | Native Laravel | Redis/Array | Session/cache driver |
| **Email** | Guzzle + Laravel Mail | ^7.8 + ^8.3 | Transactional email |
| **PDF Generation** | DomPDF & MPPDF | ^3.1, ^8.2 | Document generation |
| **Excel/Spreadsheet** | PhpSpreadsheet | ^1.30.6 | Data export features |
| **IMAP** | Laravel IMAP | ^6.0 | Email integration |

### 5.1 Development Dependencies
- **Debug:** Laravel Debugbar ^3.14
- **Faker:** ^1.23 (for test data)
- **Collision:** ^8.0 (error handling)
- **Mockery:** ^1.6 (mocking)
- **Spatie Ignition:** ^2.8 (exception pages)

### 5.2 Package Dependencies (Key)
- `konekt/concord`: ^1.17 (package management)
- `google/apiclient`: ^2.18 (Google integrations)
- `pusher/pusher-php-server`: ^7.3 (real-time features)
- `maatwebsite/excel`: ^3.1 (Excel operations)
- `webklex/laravel-imap`: ^6.0 (IMAP email)

---

## 6. Development Methodology

### 6.1 Branch Strategy
- **`main`**: Production-ready code only
- **`develop`**: Integration branch for features
- **`feature/*`**: Feature development branches
- **`bugfix/*`**: Bug fix branches
- **`release/*`**: Release preparation branches

### 6.2 Commit Conventions
- **Conventional Commits** format: `type(scope): description`
- **Types:** `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`
- **Example:** `feat(lead): add lead source tracking field`
- **Example:** `fix(quote): resolve pricing calculation edge case`

### 6.3 Pull Request Process
1. Feature branch created from `develop`
2. Development with unit/feature tests
3. Code reviewed by peer
4. Pint formatting applied (`./vendor/bin/pint`)
5. Tests pass (`php artisan test --compact` or `pest`)
6. PR merged to `develop`
7. Release tagging from `main`

### 6.4 Code Standards
- **PSR-12** via Laravel Pint
- **Laravel Framework Conventions**
- **Repository Pattern** for data access
- **Service Layer** for business logic
- **Event/Listener** pattern for side effects
- **Policy** for authorization
- **Resource** for API responses

### 6.5 Testing Strategy
- **Unit Tests:** Isolated unit tests for individual components
- **Feature Tests:** End-to-end feature validation
- **Pest Tests:** Following `pest-testing` skill conventions
- **Coverage Target:** Minimum 80% for critical paths
- **Test Data:** Faker for test data generation
- **Test Isolation:** Database transactions rolled back after each test

**Test Organization:**
```
tests/
├── Feature/           # Feature/integration tests
│   ├── Lead/          # Lead-related tests
│   ├── Contact/       # Contact-related tests
│   └── ...            # Other feature areas
└── Unit/              # Unit tests
    ├── Models/        # Model tests
    ├── Services/      # Service tests
    └── ...            # Other unit test areas
```

### 6.6 Documentation Standards
- **CHANGELOG.md:** Updated for every change
- **AGENTS.md:** Agent instructions maintained
- **Package README:** Each package documents its purpose and API
- **Code Comments:** Docblocks for all public methods
- **Design References:** docs/DESIGN.md for UI/UX guidelines

---

## 7. Module Inventory

The following modules/packages are currently part of the Krayin CRM installation:

| Package | Purpose | Key Features |
|---------|---------|--------------|
| **Admin** | Admin panel | RBAC, menus, settings, user management |
| **Lead** | Lead management | Lead tracking, conversion, scoring |
| **Contact** | Contact management | Organizations, persons, communication history |
| **Product** | Product/catalog | Importers, attributes, inventory |
| **Quote** | Quotation management | Quote generation, templates, approvals |
| **User** | User management | Roles, permissions, profiles |
| **Activity** | Activity tracking | Logs, history, audit trails |
| **Attribute** | Product attributes | Custom fields, lookups, validations |
| **DataGrid** | Data visualization | Advanced tables, filters, exports |
| **Automation** | Workflow automation | Triggers, actions, campaigns |
| **Email** | Email management | Templates, campaigns, tracking |
| **EmailTemplate** | Email templates | HTML/Plain text templates |
| **GoogleContact** | Google Contacts sync | Integration and synchronization |
| **Marketing** | Marketing features | Campaigns, segmentation, analytics |
| **Tag** | Tagging system | Categorization and filtering |
| **Warehouse** | Warehouse management | Inventory, stock tracking |
| **WebForm** | Form builder | Custom forms, submissions |
| **Installer** | Installation workflow | Setup wizard, configuration |
| **Core** | Core foundation | Service providers, ACL, system config |

---

## 8. API Design

### 8.1 RESTful API Convention
- **Base Path:** `/api/` (api.php routes)
- **Resource Naming:** Lowercase, plural nouns (leads, contacts, products)
- **HTTP Methods:** GET (read), POST (create), PUT/PATCH (update), DELETE (delete)
- **Response Format:** JSON with consistent structure

### 8.2 API Response Structure
```json
{
    "success": true,
    "data": { ... },
    "message": "Operation successful",
    "errors": null
}
```

### 8.3 Key API Endpoints
- **Leads:** `GET /api/leads`, `POST /api/leads`, `GET /api/leads/{id}`, etc.
- **Contacts:** `GET /api/contacts`, `POST /api/contacts`, etc.
- **Products:** `GET /api/products`, `POST /api/products`, etc.
- **Quotes:** `GET /api/quotes`, `POST /api/quotes`, etc.
- **Authentication:** `POST /api/login`, `POST /api/logout`, token management

### 8.4 API Authentication
- **Sanctum Tokens:** For API authentication
- **Sanctum Cookies:** For SPA authentication
- **Token Abilities:** Scope-based permissions per token

---

## 9. Infrastructure and Deployment

### 9.1 Environment Configuration
- **.env File:** All configuration via environment variables
- **Configuration Caching:** `php artisan config:cache` in production
- **Route Caching:** `php artisan route:cache` in production
- **View Caching:** `php artisan view:cache` in production

### 9.2 Queue Configuration
- **Default:** `sync` for development
- **Production:** `database` or `redis` queue connection
- **Workers:** Supervisor-managed process control

### 9.3 Scheduling
- **Task Scheduler:** `app/Console/Kernel.php` with cron entry
- **Cron Entry:** `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`

### 9.4 Storage
- **Local:** Local filesystem for uploads
- **Cloud:** Configurable S3/GCS/Azure storage via Flysystem
- **Backups:** Automated database and file backups

### 9.5 Monitoring
- **Laravel Debugbar:** Development debugging
- **Laravel Telescope:** (Development only, disabled in production config)
- **Custom Metrics:** Application-specific health checks

---

## 10. Roadmap and Timeline

### 10.1 Current Phase
- **Stable Release:** Core CRM functionality operational
- **Package Ecosystem:** 20+ modules actively developed
- **API Maturity:** Full REST API exposed
- **Testing:** ~80% coverage on critical paths

### 10.2 Short-term (1-3 months)
- Enhance existing module features
- Improve test coverage
- Bug fixes and stability improvements
- Documentation updates

### 10.3 Medium-term (3-6 months)
- New module development
- API enhancements (GraphQL consideration)
- Performance optimization
- UI/UX refinements per DESIGN.md

### 10.4 Long-term (6-12 months)
- Major version releases
- Ecosystem expansion
- Advanced analytics and reporting
- Third-party integrations marketplace

---

## 11. Risk Assessment and Mitigation

| Risk | Likelihood | Impact | Mitigation |
|------|-----------|--------|------------|
| **Breaking Changes** | Medium | High | Semantic versioning, deprecation policy, comprehensive tests |
| **Dependency Vulnerabilities** | Medium | High | Regular `composer update` with security scanning, `composer audit` |
| **Database Migration Issues** | Low | High | Test migrations, backup before production deployment, migration rollback strategy |
| **Performance Degradation** | Medium | Medium | Query optimization, caching strategy, performance monitoring |
| **Integration Breakage** | Low | Medium | Semantic API versioning, integration tests, backward compatibility |
| **Testing Gaps** | Medium | Medium | Test-driven development, CI/CD pipeline with test gates |
| **Documentation Drift** | Medium | Low | Documentation as code, auto-generation where possible, regular reviews |

---

## 12. Quality Gates

### 12.1 CI/CD Pipeline Checks
Every pull request must pass:
1. **Pint Formatting:** `./vendor/bin/pint` - Code style compliance
2. **Static Analysis:** `docker analyze` - Identify warnings/errors
3. **Unit/Feature Tests:** `pest --coverage` - Minimum coverage thresholds
4. **Security Scan:** Dependency vulnerability checking
5. **Linting:** Custom project linting rules

### 12.2 Code Review Requirements
- **Minimum Reviewers:** 1 maintainer
- **Test Coverage:** New code must have corresponding tests
- **Documentation:** Updated CHANGELOG and/or docs
- **Backward Compatibility:** Ensure no breaking changes for minor versions

### 12.3 Branch Protection Rules
- **Required Status Checks:** All CI checks must pass
- **Pull Request Reviews:** Required approval before merge
- **Dismissal Restrictions:** Maintainers only can dismiss reviews
- **Branch Naming:** Conventional commit-compliant branch names

---

## 13. Appendices

### 13.1 Composer Commands
```bash
# Install dependencies
composer install

# Development server
php artisan serve

# Run tests
php artisan test --compact
# or
pest

# Format code
./vendor/bin/pint

# Run static analysis
docker analyze

# Migrate database
php artisan migrate

# Clear cache
php artisan optimize:clear
```

### 13.2 Key Commands Reference
| Command | Purpose |
|---------|---------|
| `php artisan make:provider` | Create new service provider |
| `php artisan make:model` | Create new Eloquent model |
| `php artisan make:controller` | Create new controller |
| `php artisan make:migration` | Create new migration |
| `php artisan route:list` | List all routes |
| `php artisan config:cache` | Cache configuration |
| `php artisan event:list` | List registered events |

### 13.3 Design System References
- **Primary Design Doc:** `docs/DESIGN.md`
- **Color System:** Palette defined in DESIGN.md typography section
- **Component Library:** Per DESIGN.md component specifications
- **Typography:** Inter + Plus Jakarta Sans font stack
- **Layout Grid:** 12-column fluid system per DESIGN.md

### 13.4 Package Development Guide
For developing new packages or modules, refer to:
1. **Module Layout:** Follow existing package structure
2. **Service Provider:** Register routes, views, migrations, configs
3. **Repository Pattern:** Use existing repository interfaces
4. **Event System:** Leverage existing event/listener patterns
5. **Testing:** Add tests following pest-testing conventions
6. **CHANGELOG:** Update for any changes

---
*This document is a living artifact and will be updated as the Krayin CRM project evolves. Last reviewed: November 30, 2026.*
