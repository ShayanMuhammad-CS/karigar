<div align="center">

<img src="./public/assets/images/karigar-logo.png" alt="Karigar — Find, Book, Get It Done" width="280">

# Karigar

**A full-stack local services marketplace built with CodeIgniter 4, MySQL 8, and Bootstrap 5.**

Connecting **Customers**, **Service Providers**, and **Administrators** around structured job requests, competitive quotations, booking management, in-app messaging, reviews, moderation, and tag-powered search discovery.

<p>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+"></a>
  <a href="https://codeigniter.com/"><img src="https://img.shields.io/badge/CodeIgniter-4.7-EF4223?style=flat-square&logo=codeigniter&logoColor=white" alt="CodeIgniter 4.7"></a>
  <a href="https://www.mysql.com/"><img src="https://img.shields.io/badge/MySQL-8.0%2B_%7C_8.4-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL 8.0+ | 8.4"></a>
  <a href="https://getbootstrap.com/"><img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white" alt="Bootstrap 5.3"></a>
  <a href="#testing"><img src="https://img.shields.io/badge/PHPUnit-47_passing-2EA043?style=flat-square" alt="PHPUnit 47 passing"></a>
  <a href="./LICENSE"><img src="https://img.shields.io/badge/License-MIT-0969DA?style=flat-square" alt="MIT License"></a>
</p>

<p>
  <a href="#quick-start">Quick Start</a> &middot;
  <a href="#core-features">Core Features</a> &middot;
  <a href="#architecture-diagrams">Diagrams</a> &middot;
  <a href="#database-design">Database</a> &middot;
  <a href="#testing">Testing</a> &middot;
  <a href="#deployment">Deployment</a>
</p>

</div>

---

## Table of Contents

- [Core Features](#core-features)
- [User Roles & Workflows](#user-roles--workflows)
- [Job, Quotation & Booking Lifecycle](#job-quotation--booking-lifecycle)
- [Tagging & Advanced Search System](#tagging--advanced-search-system)
- [Technology Stack](#technology-stack)
- [MVC Architecture](#mvc-architecture)
- [Architecture Diagrams](#architecture-diagrams)
- [Database Design](#database-design)
- [Project Structure](#project-structure)
- [Quick Start](#quick-start)
- [Migrations, Seeders & Demo Accounts](#migrations-seeders--demo-accounts)
- [Scheduled Tasks (7-Day Expiration)](#scheduled-tasks-7-day-expiration)
- [Testing](#testing)
- [Security](#security)
- [Deployment](#deployment)
- [License](#license)

---

## Core Features

Karigar replaces ad-hoc local hiring with a structured, role-protected marketplace workflow:

| Area | Capabilities |
| :--- | :--- |
| **Role-Based Access (RBAC)** | Dedicated routes, filters, and dashboards for `customer`, `provider`, and `admin` accounts with immediate session termination for suspended users. |
| **Catalog & Directory** | Public browsing of service categories, SEO-slugged service detail pages, provider profiles, service areas, optional starting prices, verification badges, ratings, and reviews. |
| **Tagging & Search Discovery** | Multi-facet filtering (keyword, tag, category, service, city, area, rating, price range, availability, verified-only), grouped autocomplete, weighted relevance ranking, and tag moderation. |
| **Job Requests** | Structured posting with service selection, location, address, preferred date, service method (`on_site`, `remote`, `pickup`), and up to **3 photos** (JPG, PNG, WebP, max 2 MB each). |
| **Competitive Quotations** | Matching providers submit itemized quotes (price, estimated time, availability, notes). One active quote per provider per job; open jobs and pending quotes expire after **7 days**. |
| **Bookings & Lifecycle** | Transactional booking creation, provider accept/decline (auto-closing competing quotes), work start, completion, and cancellation with reason. |
| **Messaging & Contact** | Booking-scoped messaging threads, persistent in-app notifications with unread badge counts, and sanitized `tel:` / WhatsApp (`wa.me`) links via `ContactLinks`. |
| **Reviews & Moderation** | Post-completion 1–5 star ratings (enforced in validation and MySQL `CHECK` constraint) and evidence-backed complaints (optional image up to 2 MB) resolved by admins. |
| **Admin Operations Console** | Responsive sidebar shell (`layouts/admin.php`) for platform metrics, user status toggles, provider verification, category/service CRUD, tag approval queue, and moderation. |
| **SEO & Structured Data** | Canonical URLs, Open Graph tags, Schema.org JSON-LD (`Service`, `LocalBusiness`, `AggregateRating`, `AggregateOffer`), service slugs, and dynamic `/sitemap.xml`. |

---

## User Roles & Workflows

### Customer
1. **Discover** — Browse `/services`, `/providers`, or search via `/search` with autocomplete and multi-facet filters.
2. **Register** — Create an account at `/register` (name, email, phone number, password).
3. **Post a Job** — Submit a job request at `/customer/jobs/create` with up to 3 reference photos (active for **7 days**).
4. **Select a Quotation** — Compare incoming quotes side by side on `/customer/jobs/{id}` and select one to create a `pending` booking.
5. **Track & Review** — Message the provider on `/customer/bookings/{id}`, cancel with reason if needed, leave a 1–5 star review once `completed`, or file a complaint.

### Service Provider
1. **Register with Offerings** — Sign up at `/register` with mandatory phone number, city, service areas, experience, and at least one service. Profiles start as `pending` verification.
2. **Manage Profile & Tags** — Configure bio, availability, service areas, optional per-service `starting_price`, and approved tags on `/provider/profile/edit`. Suggest new tags via `/provider/tags/suggest`.
3. **Find Matching Jobs** — View open requests matching your registered services and city/area on `/provider/jobs` with keyword, area, service, and method filters.
4. **Quote & Fulfill** — Submit or edit pending quotations (`/provider/quotations`), then accept/decline, start, and complete bookings (`/provider/bookings`).

### Administrator
1. **Monitor Platform** — Track users, pending provider verifications, open jobs, active/completed bookings, open complaints, reviews, and pending tag suggestions on `/admin/dashboard`.
2. **Users & Verification** — Filter users by role, status, or verification; suspend/reactivate accounts and verify or reject providers (`/admin/users`).
3. **Catalog & Tag Governance** — Manage categories/services (`/admin/catalog`) and approve, reject, create, edit, or delete tags (`/admin/tags`). Approving a provider-suggested tag notifies the provider and attaches it to their profile.
4. **Oversight & Moderation** — Close jobs (`/admin/jobs`), cancel bookings (`/admin/bookings`), resolve complaints with notes (`/admin/complaints`), and remove inappropriate reviews (`/admin/reviews`).

---

## Job, Quotation & Booking Lifecycle

Multi-record transitions execute atomically inside database transactions (for example, accepting a booking marks the chosen quotation `accepted`, closes competing quotes, and sets the job status to `booked`).

```mermaid
flowchart LR
    subgraph Job["Job Request"]
        JO["open"] -->|"quote selected"| JP["pending_booking"]
        JP -->|"provider accepts"| JB["booked"]
        JP -.->|"provider declines"| JO
        JO -->|"closed / 7d elapsed"| JX["closed / expired"]
    end

    subgraph Quote["Quotation"]
        QP["pending"] -->|"selected"| QS["selected"]
        QS -->|"accepted"| QA["accepted"]
        QS -->|"declined"| QD["declined"]
        QP -->|"competing quote"| QC["closed"]
        QP -->|"7d elapsed"| QX["expired"]
    end

    subgraph Booking["Booking"]
        BP["pending"] -->|"accept"| BA["accepted"]
        BP -->|"decline"| BD["declined"]
        BA -->|"start"| BI["in_progress"]
        BI -->|"complete"| BC["completed (1-5★ review)"]
        BA -->|"cancel"| BX["cancelled"]
        BI -->|"cancel"| BX
    end
```

---

## Tagging & Advanced Search System

Implemented via [`app/Libraries/SearchService.php`](./app/Libraries/SearchService.php), [`app/Models/TagModel.php`](./app/Models/TagModel.php), [`app/Controllers/SearchController.php`](./app/Controllers/SearchController.php), and [`app/Controllers/AdminTagController.php`](./app/Controllers/AdminTagController.php):

- **Taxonomy & Slugs** — Tags carry a `type` (`general`, `skill`, `service`, `specialty`), unique URL-safe `slug` (via [`app/Libraries/SlugHelper.php`](./app/Libraries/SlugHelper.php)), and maintained `usage_count`.
- **Moderation Queue** — Provider-suggested tags start as `pending` (`pending`, `approved`, `rejected`); only `approved` tags appear in public search and discovery.
- **Weighted Relevance Scoring** — Tokenized queries score across names, tags, services, categories, locations, descriptions, and availability, with exact-phrase boosts, multi-token bonuses, and trust tie-breakers (verification, rating, experience).
- **Multi-Facet Filters & Sorting** — Filter by `q`, `tag` (single or comma-separated multi-tag narrowing), `category_id`, `service_id`, `city`, `area`, `min_rating`, `min_price`, `max_price`, `availability` (`daily`, `weekends`, `weekdays`, `emergency`), and `verified_only`. Sort by `relevance`, `rating`, `experience`, `price_asc`, `price_desc`, `newest`, `popular`, or `name`.
- **Autocomplete & SEO** — `GET /search/suggest?q=...` returns grouped JSON suggestions across `tags`, `services`, `providers`, `categories`, and `locations` (`Cache-Control: public, max-age=60`). Service pages resolve at `/services/{slug}` and are listed alongside approved tag URLs in `/sitemap.xml`.

---

## Technology Stack

| Layer | Technology | Role |
| :--- | :--- | :--- |
| **Backend** | CodeIgniter `^4.7` (PHP `^8.2`) | MVC routing, filters, query builder, validation, migrations, CLI (`spark`) |
| **Database** | MySQL `8.0+` / `8.4` (`MySQLi`, `utf8mb4`) | Production persistence with InnoDB foreign keys, unique keys, and `CHECK` constraints |
| **Testing DB** | SQLite3 (`:memory:`) | Isolated in-memory automated test database |
| **Frontend** | Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, CSS | Responsive layouts, offcanvas admin sidebar, tag chips, cards, and modals |
| **Client JS** | jQuery `3.7.1`, Vanilla JS (`public/assets/js/app.js`) | Grouped search autocomplete and UI interactions |
| **Testing** | PHPUnit `^10.5.16`, Faker `^1.9`, vfsStream `^1.6` | Unit, database schema, feature, and end-to-end integration tests |
| **Tooling** | Composer `2.x` | PSR-4 autoloading (`App\`, `Config\`, `Tests\Support\`) |
| **Web Server** | Apache `2.4+` (`mod_rewrite`) or Nginx + PHP-FPM | Front-controller rewriting to `public/index.php` and static assets |

---

## MVC Architecture

Karigar uses CodeIgniter 4's MVC architecture with a thin service/helper layer in `app/Libraries/`:

| Component | Location | Summary |
| :--- | :--- | :--- |
| **Routes & Filters** | [`app/Config/Routes.php`](./app/Config/Routes.php), [`app/Config/Filters.php`](./app/Config/Filters.php) | Explicit route definitions; global `csrf` protection; route-level `auth`, `guest`, and `role:{customer\|provider\|admin}` filters. |
| **Controllers** | `app/Controllers/` (17) | Public/Auth (`Home`, `CatalogController`, `SearchController`, `AuthController`), Shared (`DashboardController`, `NotificationController`, `BookingEngagementController`), Customer (`CustomerJobController`, `CustomerBookingController`), Provider (`ProviderProfileController`, `ProviderJobController`, `ProviderQuotationController`, `ProviderBookingController`), Admin (`AdminDashboardController`, `AdminModerationController`, `AdminTagController`), and `BaseController`. |
| **Models** | `app/Models/` (14) | `UserModel`, `ProviderProfileModel`, `ProviderServiceModel`, `CategoryModel`, `ServiceModel`, `TagModel`, `JobRequestModel`, `JobPhotoModel`, `QuotationModel`, `BookingModel`, `MessageModel`, `NotificationModel`, `ReviewModel`, `ComplaintModel`. |
| **Libraries** | `app/Libraries/` (4) | `SearchService`, `SlugHelper`, `ContactLinks`, `CatalogIcons`. |
| **Views** | `app/Views/` | Two layouts (`layouts/main.php`, `layouts/admin.php`), role-scoped templates, search/catalog pages, and shared `partials/` (`booking_engagement.php`, `breadcrumbs.php`, `pagination.php`). |
| **CLI Commands** | `app/Commands/` (1) | [`ExpireJobRequests.php`](./app/Commands/ExpireJobRequests.php) (`php spark jobs:expire`). |

---

## Architecture Diagrams

All system design diagrams are preserved as editable [Draw.io](https://app.diagrams.net/) (`.drawio`) source files and can be opened directly in Draw.io Desktop or [app.diagrams.net](https://app.diagrams.net/):

| Diagram | Source File | Scope & Caption |
| :--- | :--- | :--- |
| **Use Case Diagram** | [`Karigar_Use_Case_Diagram.drawio`](./Karigar_Use_Case_Diagram.drawio) | Actor interactions for Customer, Service Provider, and Administrator roles. |
| **DFD (Levels 0 & 1)** | [`Karigar_DFD_Level_0_and_1.drawio`](./Karigar_DFD_Level_0_and_1.drawio) | Context diagram (Level 0) and core processes (`1.0`–`7.0`) with data stores (`D1`–`D6`) (Level 1). |
| **ER Diagram** | [`Karigar_ER_Diagram.drawio`](./Karigar_ER_Diagram.drawio) | Relational baseline of the 13 core marketplace entities (`USERS` through `COMPLAINTS`). |
| **Activity Diagram** | [`Karigar_Activity_Diagram.drawio`](./Karigar_Activity_Diagram.drawio) | End-to-end job request, quotation selection, booking lifecycle, and review flow. |
| **System Architecture** | [`documentation/diagrams/Karigar_System_Architecture_Diagram.drawio`](./documentation/diagrams/Karigar_System_Architecture_Diagram.drawio) | Layered application architecture overview. |

> **Schema Evolution Note:** `Karigar_ER_Diagram.drawio` captures the 13 core marketplace entities. The implemented schema adds 3 tagging tables (`tags`, `provider_tags`, `service_tags`) plus `users.is_active`, `services.slug`, and `provider_services.starting_price` — documented below in [Database Design](#database-design).

---

## Database Design

Built across **8 CodeIgniter migrations** producing **16 InnoDB tables** (13 core marketplace tables + 3 tagging tables), **27 foreign keys**, and dual-driver compatibility (`MySQLi` for production/dev, `SQLite3` for automated tests).

| Domain | Tables | Key Constraints & Indexes |
| :--- | :--- | :--- |
| **Users & Providers** | `users`, `provider_profiles`, `provider_services` | `users.email` UNIQUE, `users.is_active` (default `1`); `provider_profiles.user_id` UNIQUE FK, index `(city, verification_status)`; `provider_services` UNIQUE `(provider_id, service_id)`, nullable `starting_price`. |
| **Catalog & Tagging** | `categories`, `services`, `tags`, `provider_tags`, `service_tags` | `categories.name` UNIQUE; `services` UNIQUE `(category_id, name)` & UNIQUE `slug`; `tags.slug` UNIQUE, indexes `(status, usage_count)` & `(type, status)`; pivot UNIQUE pairs on `provider_tags` and `service_tags`. |
| **Marketplace Lifecycle** | `job_requests`, `job_photos`, `quotations`, `bookings` | `job_requests` composite indexes for matching & `expires_at`; `quotations` UNIQUE `(job_request_id, provider_id)`; `bookings.quotation_id` UNIQUE FK, status enums for full lifecycle. |
| **Engagement & Moderation** | `notifications`, `messages`, `reviews`, `complaints` | `notifications` index `(user_id, is_read, created_at)`; `messages` index `(booking_id, created_at)`; `reviews.booking_id` UNIQUE FK + `chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)` (MySQLi); `complaints` indexed on `booking_id`, `submitted_by`, and `status`. |

---

## Project Structure

```text
karigar/
├── app/
│   ├── Commands/                 # ExpireJobRequests (php spark jobs:expire)
│   ├── Config/                   # Routes, Filters, Security, Session, Cookie, Database
│   ├── Controllers/              # 17 MVC controllers
│   ├── Database/
│   │   ├── Migrations/           # 8 schema migrations (16 tables)
│   │   └── Seeds/                # DatabaseSeeder + 4 domain seeders
│   ├── Filters/                  # AuthFilter, GuestFilter, RoleFilter
│   ├── Libraries/                # SearchService, SlugHelper, ContactLinks, CatalogIcons
│   ├── Models/                   # 14 CodeIgniter models
│   └── Views/                    # Layouts, role dashboards, catalog, search, partials
├── documentation/
│   ├── diagrams/                 # Karigar_System_Architecture_Diagram.drawio
│   ├── infinityfree/             # Hosting guide, root.htaccess, .env template, 16-table SQL
│   └── DEPLOYMENT.md             # VPS / Apache / Nginx production deployment guide
├── public/
│   ├── assets/                   # css/app.css, js/app.js, images/karigar-logo.png
│   ├── uploads/                  # Runtime uploads (jobs/, complaints/)
│   ├── .htaccess                 # Apache rewrite rules
│   └── index.php                 # Front controller
├── tests/                        # 12 PHPUnit test files (database, feature, session, unit)
├── writable/                     # Logs, cache, sessions, debugbar
├── .env.production.example       # Production environment template
├── composer.json                 # Dependencies, PSR-4 autoloading & test script
├── env                           # Development environment template
├── phpunit.dist.xml              # PHPUnit 10.5 configuration
├── spark                         # CodeIgniter CLI entry point
├── Karigar_Activity_Diagram.drawio
├── Karigar_DFD_Level_0_and_1.drawio
├── Karigar_ER_Diagram.drawio
└── Karigar_Use_Case_Diagram.drawio
```

---

## Quick Start

### Prerequisites

- **PHP 8.2+** with `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `json`, `zip`, `xml` (plus `sqlite3` / `pdo_sqlite` for running PHPUnit)
- **MySQL 8.0+** (or **8.4 LTS**)
- **Composer 2.x**

### 1. Clone & Install Dependencies

```bash
git clone https://github.com/ShayanMuhammad-CS/karigar.git
cd karigar
composer install
```

### 2. Configure Environment

```bash
cp env .env
# Windows PowerShell: Copy-Item env .env
```

Update `.env` with your local URL and MySQL credentials:

```ini
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'

database.default.hostname = 127.0.0.1
database.default.database = karigar
database.default.username = root
database.default.password = your_password
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Generate the encryption key:

```bash
php spark key:generate
```

### 3. Create Database, Migrate & Seed

```sql
CREATE DATABASE karigar
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

```bash
php spark migrate --all
php spark db:seed DatabaseSeeder
mkdir -p public/uploads/jobs public/uploads/complaints
php spark serve
```

Visit `http://localhost:8080`.

---

## Migrations, Seeders & Demo Accounts

### Schema Migrations (`app/Database/Migrations/`)

<details>
<summary>View all 8 timestamped migrations</summary>

| Order | Migration | Purpose |
| :--- | :--- | :--- |
| 1 | `2026-12-17-000001_CreateUsersTable` | `users` table with role enum & unique email |
| 2 | `2026-12-17-000002_CreateCategoriesAndServicesTables` | `categories` and `services` catalog tables |
| 3 | `2026-12-17-000003_CreateProviderProfilesAndServicesTables` | `provider_profiles` and `provider_services` pivot |
| 4 | `2026-12-17-000004_CreateJobRequestsAndPhotosTables` | `job_requests` and `job_photos` tables |
| 5 | `2026-12-17-000005_CreateQuotationsAndBookingsTables` | `quotations` and `bookings` tables |
| 6 | `2026-12-17-000006_CreateEngagementAndModerationTables` | `notifications`, `messages`, `reviews`, `complaints` |
| 7 | `2026-12-17-000007_AddAccountStatusToUsers` | Adds `is_active` column to `users` |
| 8 | `2026-12-24-000001_CreateTagsAndSearchEnhancements` | `tags`, `provider_tags`, `service_tags`, `services.slug`, `provider_services.starting_price` |

</details>

### Seeders (`app/Database/Seeds/`)

`DatabaseSeeder` runs four idempotent domain seeders:

1. [`CategoriesAndServicesSeeder`](./app/Database/Seeds/CategoriesAndServicesSeeder.php) — **6 categories** and **15 services**.
2. [`UsersAndProvidersSeeder`](./app/Database/Seeds/UsersAndProvidersSeeder.php) — **1 admin**, **2 customers**, and **7 providers** across Islamabad, Rawalpindi, and Mardan (6 verified, 1 pending).
3. [`MarketplaceSampleSeeder`](./app/Database/Seeds/MarketplaceSampleSeeder.php) — Sample open job/quote, completed booking/messages/review, notifications, and complaint.
4. [`TagsSeeder`](./app/Database/Seeds/TagsSeeder.php) — Backfills missing `services.slug` values, seeds **24 approved tags** + **1 pending demo suggestion** (`Solar Inverter Setup`), attaches **55 `service_tags`** links, sets provider tags/starting prices where demo accounts exist, and recalculates `usage_count`.

For production catalog seeding only (without demo users or sample records):

```bash
php spark db:seed CategoriesAndServicesSeeder
php spark db:seed TagsSeeder
```

<details>
<summary>Seeded local demo accounts (development only — password: <code>Karigar@1234</code>)</summary>

> **Warning:** Never run `UsersAndProvidersSeeder` or `MarketplaceSampleSeeder` on a public production server.

| Role | Name | Email | City / Notes |
| :--- | :--- | :--- | :--- |
| `admin` | Karigar Admin | `admin@karigar.local` | Full Admin Panel access |
| `customer` | Ayesha Khan | `ayesha.khan@karigar.local` | Open plumbing job with quote |
| `customer` | Bilal Ahmed | `bilal.ahmed@karigar.local` | Completed booking & review |
| `provider` | Usman Raza | `usman.electric@karigar.local` | Islamabad (verified, Electrical) |
| `provider` | Tariq Mahmood | `tariq.plumbing@karigar.local` | Islamabad (verified, Plumbing) |
| `provider` | Kamran Siddiqui | `kamran.hvac@karigar.local` | Rawalpindi (pending verification, HVAC) |
| `provider` | Fawad Khan | `fawad.electric.mardan@karigar.local` | Mardan (verified, Electrical) |
| `provider` | Sajid Ullah | `sajid.plumbing.mardan@karigar.local` | Mardan (verified, Plumbing) |
| `provider` | Noman Afridi | `noman.hvac.mardan@karigar.local` | Mardan (verified, HVAC & Appliances) |
| `provider` | Irfanullah | `irfan.carpentry.mardan@karigar.local` | Mardan (verified, Carpentry & Painting) |

</details>

---

## Scheduled Tasks (7-Day Expiration)

Open job requests and pending quotations automatically expire after **7 days** through two mechanisms:

1. **CLI / Cron Command** ([`app/Commands/ExpireJobRequests.php`](./app/Commands/ExpireJobRequests.php)):
   ```bash
   php spark jobs:expire
   ```
   ```cron
   0 * * * * cd /var/www/karigar && /usr/bin/php spark jobs:expire >> /var/www/karigar/writable/logs/cron-expire.log 2>&1
   ```
2. **Automatic Query-Time Expiration** — `JobRequestModel::expireOverdueRequests()` and `QuotationModel::expireOverdueQuotations()` run automatically on marketplace reads and actions, keeping expiration accurate even on hosts without cron.

---

## Testing

Automated tests run on **PHPUnit 10.5** against an in-memory **SQLite3** database (`Config\Database::$tests`), leaving your development MySQL database untouched.

```bash
# Run the full test suite
composer test

# Run directly via PHPUnit
php vendor/bin/phpunit

# Run a single feature suite
php vendor/bin/phpunit tests/feature/TagsAndSearchTest.php
```

> **Verified Status:** `Tests: 47, Assertions: 383, PHPUnit Warnings: 1` (`47 / 47 (100%)` passing). The single warning is `No code coverage driver available` (no Xdebug/PCOV installed).

| Suite | File | Tests | Scope |
| :--- | :--- | :---: | :--- |
| **Database** | `tests/database/KarigarSchemaTest.php` | 2 | Migrations, constraints, schema integrity |
| **Database** | `tests/database/ExampleDatabaseTest.php` | 2 | Framework DB test harness |
| **Feature** | `tests/feature/AuthAndAccessTest.php` | 10 | Registration, phone/service validation, login, RBAC, suspension |
| **Feature** | `tests/feature/TagsAndSearchTest.php` | 7 | Tagging, moderation queue, search facets, autocomplete, SEO |
| **Feature** | `tests/feature/CatalogAndProvidersTest.php` | 5 | Public catalog, provider directory, profile editing |
| **Feature** | `tests/feature/JobRequestsTest.php` | 4 | Job posting, editing, closing, photo uploads, matching |
| **Feature** | `tests/feature/QuotationsAndBookingsTest.php` | 4 | Quotes, selection, accept/decline, start/complete/cancel |
| **Feature** | `tests/feature/AdminDashboardTest.php` | 4 | Metrics, user toggles, verification, catalog CRUD |
| **Feature** | `tests/feature/EngagementAndModerationTest.php` | 3 | Messaging, notifications, reviews, complaints |
| **Feature** | `tests/feature/EndToEndIntegrationTest.php` | 3 | Full cross-role marketplace workflows |
| **Session** | `tests/session/ExampleSessionTest.php` | 1 | Session configuration check |
| **Unit** | `tests/unit/HealthTest.php` | 2 | Environment & base URL health checks |

---

## Security

- **CSRF Protection** — Global `csrf` filter on state-changing requests with token regeneration on submission (`Config\Security::$regenerate = true`).
- **Authentication & Sessions** — Passwords hashed with `password_hash(..., PASSWORD_DEFAULT)` and verified via `password_verify()`; session ID regenerated on login; `httponly = true`, `samesite = 'Lax'`, and optional `cookie.secure = true` + `app.forceGlobalSecureRequests = true` in production.
- **Authorization & Isolation** — Route-level `auth` and `role:*` filters, immediate logout for suspended accounts (`is_active = 0`), and controller-level ownership checks.
- **Injection & XSS Prevention** — Parameterized Query Builder queries throughout; dynamic view output escaped with `esc()`.
- **Upload Validation** — Job photos (max 3) and complaint evidence images enforce `2 MB` max size, `guessExtension()` allowlist (`jpg`, `jpeg`, `png`, `webp`), and randomized filenames (`getRandomName()`).
- **Production Hardening** — [`.env.production.example`](./.env.production.example) configures `CI_ENVIRONMENT = production`, HTTPS enforcement, secure cookies, and a dedicated least-privilege MySQL user.

---

## Deployment

| Target | Guide | Key Artifacts |
| :--- | :--- | :--- |
| **VPS / Dedicated (Apache or Nginx)** | [`documentation/DEPLOYMENT.md`](./documentation/DEPLOYMENT.md) | [`.env.production.example`](./.env.production.example), `php spark migrate --all`, `php spark db:seed CategoriesAndServicesSeeder`, `php spark db:seed TagsSeeder`, cron `jobs:expire` |
| **Shared / Free Hosting (InfinityFree)** | [`documentation/infinityfree/DEPLOYMENT_INFINITYFREE.md`](./documentation/infinityfree/DEPLOYMENT_INFINITYFREE.md) | [`root.htaccess`](./documentation/infinityfree/root.htaccess), [`.env.infinityfree.example`](./documentation/infinityfree/.env.infinityfree.example), [`karigar_production_schema_and_catalog.sql`](./documentation/infinityfree/karigar_production_schema_and_catalog.sql) |

### Fresh Installation vs. Upgrading an Existing 13-Table Database

- **Fresh installation:** [`karigar_production_schema_and_catalog.sql`](./documentation/infinityfree/karigar_production_schema_and_catalog.sql) is a BOM-free UTF-8 export creating all **16 tables** (27 foreign keys, `chk_reviews_rating` `CHECK` constraint), **6 categories**, **15 services** (unique SEO slugs), **24 approved tags**, and **55 `service_tags`** links, with **zero** demo users or credentials.
- **Upgrading an existing 13-table database:** Back up first (MySQL/MariaDB DDL statements trigger implicit commits), then follow the upgrade section in [`documentation/DEPLOYMENT.md`](./documentation/DEPLOYMENT.md) (CLI: `php spark migrate --all` + `php spark db:seed TagsSeeder`) or [`documentation/infinityfree/DEPLOYMENT_INFINITYFREE.md`](./documentation/infinityfree/DEPLOYMENT_INFINITYFREE.md) (idempotent `INFORMATION_SCHEMA` + `PREPARE`/`EXECUTE` phpMyAdmin SQL).
- **Verified compatibility:** Tested against disposable **MySQL `8.4.9`** databases — fresh import (`0` errors, `16` tables), 13→16 upgrade Run #1 (`0` errors, all existing records preserved, zero schema diff vs. fresh), and Run #2 (`0` errors, idempotent). Compatible with **MySQL 8.0+** and **MariaDB 10.2.1+**.

---

## License

Licensed under the [MIT License](./LICENSE).
