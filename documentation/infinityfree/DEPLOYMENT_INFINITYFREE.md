# Karigar — InfinityFree Free Hosting Deployment Guide

This guide adapts **Karigar** (CodeIgniter `4.7.x`, PHP `8.2`, MySQL/MariaDB) for **InfinityFree's free hosting plan** without removing any application features or altering your local development setup.

It covers both **fresh installations** (all **16 tables**) and **upgrading an existing 13-table InfinityFree database** without losing existing data.

---

## 1. Compatibility Summary & Workarounds

| Requirement | InfinityFree Free Plan Constraint | Karigar Workaround |
| :--- | :--- | :--- |
| **Document Root (`public/`)** | Forced to `htdocs/`; cannot be changed; `open_basedir` restricts PHP to `htdocs/`. | Upload project into `htdocs/` and place `documentation/infinityfree/root.htaccess` as `htdocs/.htaccess` to block sensitive paths and rewrite traffic to `public/`. |
| **Composer / SSH** | No SSH or terminal access on free tier. | Run `composer install --no-dev --optimize-autoloader` locally and upload `vendor/` via FTP (FileZilla). |
| **MySQL Migrations & Seeders** | No CLI (`php spark`); remote MySQL blocked; managed via VistaPanel phpMyAdmin. | Import `karigar_production_schema_and_catalog.sql` for fresh installs, or run the upgrade SQL in Section 3 for existing 13-table databases. |
| **Tagging, Search & Sitemap** | Standard HTTP + JSON/XML via MySQLi. | Fully compatible out of the box (`/search`, `/search/suggest`, `/sitemap.xml`, `/services/{slug}`, `/admin/tags`). |
| **7-Day Expiration (No Cron)** | No server cron jobs; external web-cron blocked by InfinityFree anti-bot JS challenge. | **Already handled natively**: `JobRequestModel` and `QuotationModel` run `expireOverdueRequests()` / `expireOverdueQuotations()` automatically on every read/query. |
| **Image Uploads** | Max 10 MB per image / 20 MB PHP upload limit; 1 MB limit on PHP/JS/HTML files. | Job photos & complaint evidence are capped at `2 MB` and stored inside `htdocs/public/uploads/`. |
| **Sessions, CSRF & HTTPS** | Free SSL available via VistaPanel; `.infinityfreeapp.com` starts HTTP until SSL is issued. | Use `FileHandler` sessions in `htdocs/writable/session/` (`755`); enable `forceGlobalSecureRequests` and `cookie.secure` after issuing SSL. |
| **Messaging, Reviews, Complaints** | Standard HTTP + MySQLi (no WebSockets needed). | Fully compatible out of the box. |

---

## 2. Fresh Installation (New Database — 16 Tables)

### Step 1: Prepare Production Bundle Locally (Do Not Modify Local `.env`)

Install production-only dependencies and keep your local workstation clean:

```powershell
composer install --no-dev --optimize-autoloader --no-interaction
```

*(Remember to run `composer install` again locally afterward if you need PHPUnit dev dependencies back on your workstation.)*

### Step 2: Use the Clean 16-Table Production SQL Export

Use the pre-generated, sanitized SQL export at:
`documentation/infinityfree/karigar_production_schema_and_catalog.sql`

It contains:
- All **16 tables** synchronized with all **8 CodeIgniter migrations**:
  - **13 core marketplace tables:** `users` (with `is_active`), `provider_profiles`, `provider_services` (with nullable `starting_price`), `categories`, `services` (with unique `slug`), `job_requests`, `job_photos`, `quotations`, `bookings`, `notifications`, `messages`, `reviews` (with `CHECK (rating BETWEEN 1 AND 5)`), and `complaints`.
  - **3 tagging & search tables:** `tags`, `provider_tags`, and `service_tags`.
- All foreign keys, unique constraints, and composite indexes.
- Initial **6 categories**, **15 services** (with SEO slugs), **24 approved catalog tags** (with `usage_count`), and **55 `service_tags`** links.
- **Zero** local users, passwords, sessions, messages, bookings, complaints, or demo pending tag suggestions.

### Step 3: Create MySQL Database & Import SQL in VistaPanel

1. Log in to **InfinityFree VistaPanel** → **MySQL Databases**.
2. Create a database (e.g. `if0_XXXXXXXX_karigar`).
3. Note the **MySQL Hostname** (`sqlXXX.infinityfree.com`), **Database Name**, **Username**, and **Password**.
4. Open **phpMyAdmin** from VistaPanel, select the new database, and import `documentation/infinityfree/karigar_production_schema_and_catalog.sql`.

### Step 3b: Securely Create the First Production Administrator Account

Do **not** hardcode an admin password in `.sql` files. After importing the schema and deploying the app, use either of these secure methods:

- **Option A (Recommended — Local Bcrypt Hash + phpMyAdmin `INSERT`)**:
  1. Generate a password hash locally in your terminal (never stored in Git):
     ```powershell
     php -r "echo password_hash(readline('Admin Password: '), PASSWORD_DEFAULT) . PHP_EOL;"
     ```
  2. In VistaPanel **phpMyAdmin** → **SQL** tab, run:
     ```sql
     INSERT INTO users (name, email, phone, password, role, is_active, created_at)
     VALUES ('Platform Admin', 'admin@yourdomain.example', NULL, '<PASTE_BCRYPT_HASH_HERE>', 'admin', 1, NOW());
     ```

- **Option B (Register + Promote via phpMyAdmin)**:
  1. Register a normal customer account on your live `/register` page using your admin email and a strong password.
  2. In VistaPanel **phpMyAdmin** → **SQL** tab, promote that account:
     ```sql
     UPDATE users SET role = 'admin' WHERE email = 'admin@yourdomain.example';
     ```

### Step 4: Configure `.env` & `root.htaccess`

1. Copy `documentation/infinityfree/.env.infinityfree.example` to `.env` for upload and fill in your VistaPanel MySQL credentials, `app.baseURL`, and a locally generated `encryption.key` (`php spark key:generate`).
2. Copy `documentation/infinityfree/root.htaccess` to `.htaccess` in `htdocs/`.

### Step 5: Upload via FTP (FileZilla)

Upload to `htdocs/`:
- `app/`, `public/`, `vendor/`, `writable/` (empty `cache/`, `logs/`, `session/`, `uploads/` except `index.html` and `.htaccess`)
- `.htaccess` (from `root.htaccess`), `.env`, `preload.php`, `builds`
- Ensure `htdocs/public/uploads/jobs/` and `htdocs/public/uploads/complaints/` exist and `writable/` + `public/uploads/` have `755` permissions.

### Step 6: VistaPanel PHP & SSL Checks

1. In VistaPanel → **Select PHP Version**, choose **PHP 8.2** (or 8.3) and verify `intl`, `mbstring`, `mysqli`, `openssl`, `curl`, `fileinfo`, and `zip` are enabled.
2. Issue a **Free SSL Certificate** in InfinityFree Client Area (or route through Cloudflare), then set `app.baseURL = 'https://...'`, `app.forceGlobalSecureRequests = true`, and `cookie.secure = true` in `htdocs/.env`.

---

## 3. Upgrading an Existing 13-Table InfinityFree Database (No Data Loss)

If your live InfinityFree database already has the earlier 13-table schema and live user/booking data, **do not** re-import `karigar_production_schema_and_catalog.sql`. Instead:

1. In **phpMyAdmin**, select your database → **Export** → **Quick** (SQL) to save a full backup locally.
2. Upload the updated `app/` and `public/` files via FTP (keep your existing `htdocs/.env`, `htdocs/.htaccess`, and `htdocs/public/uploads/`).
3. In **phpMyAdmin** → **SQL** tab, run the following non-destructive upgrade script:

```sql
SET NAMES utf8mb4;

-- 1. Create tagging tables (safe if run on an existing 13-table DB)
CREATE TABLE IF NOT EXISTS `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('general','skill','service','specialty') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `suggested_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `usage_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tags_slug` (`slug`),
  KEY `idx_tags_status_usage` (`status`,`usage_count`),
  KEY `idx_tags_type_status` (`type`,`status`),
  KEY `fk_tags_suggested_by` (`suggested_by`),
  KEY `fk_tags_approved_by` (`approved_by`),
  CONSTRAINT `fk_tags_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tags_suggested_by` FOREIGN KEY (`suggested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `provider_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provider_tags_pair` (`provider_id`,`tag_id`),
  KEY `idx_provider_tags_tag` (`tag_id`),
  CONSTRAINT `fk_provider_tags_provider` FOREIGN KEY (`provider_id`) REFERENCES `provider_profiles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_provider_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `service_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_service_tags_pair` (`service_id`,`tag_id`),
  KEY `idx_service_tags_tag` (`tag_id`),
  CONSTRAINT `fk_service_tags_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_service_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Add SEO slug column to services and starting_price to provider_services (idempotent on MySQL 8.0+ / MariaDB)
SET @has_services_slug := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'slug'
);
SET @sql_add_slug := IF(
  @has_services_slug = 0,
  'ALTER TABLE `services` ADD COLUMN `slug` varchar(140) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `name`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_slug;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_starting_price := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'provider_services' AND COLUMN_NAME = 'starting_price'
);
SET @sql_add_price := IF(
  @has_starting_price = 0,
  'ALTER TABLE `provider_services` ADD COLUMN `starting_price` decimal(10,2) DEFAULT NULL AFTER `service_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_price;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Backfill slugs for existing services (replace/extend if you added custom services)
UPDATE `services` SET `slug` = 'leak-and-pipe-repair' WHERE `name` = 'Leak & Pipe Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'bathroom-and-kitchen-fittings' WHERE `name` = 'Bathroom & Kitchen Fittings' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'water-motor-and-tank-service' WHERE `name` = 'Water Motor & Tank Service' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'wiring-and-short-circuit-repair' WHERE `name` = 'Wiring & Short-Circuit Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'fan-and-lighting-installation' WHERE `name` = 'Fan & Lighting Installation' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'ups-and-inverter-setup' WHERE `name` = 'UPS & Inverter Setup' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'ac-general-servicing' WHERE `name` = 'AC General Servicing' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'ac-installation-and-uninstallation' WHERE `name` = 'AC Installation & Uninstallation' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'gas-refill-and-compressor-repair' WHERE `name` = 'Gas Refill & Compressor Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'door-and-lock-repair' WHERE `name` = 'Door & Lock Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'furniture-assembly-and-repair' WHERE `name` = 'Furniture Assembly & Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'interior-room-painting' WHERE `name` = 'Interior Room Painting' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'dampness-and-seepage-treatment' WHERE `name` = 'Dampness & Seepage Treatment' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'washing-machine-repair' WHERE `name` = 'Washing Machine Repair' AND `slug` IS NULL;
UPDATE `services` SET `slug` = 'refrigerator-and-deep-freezer-repair' WHERE `name` = 'Refrigerator & Deep Freezer Repair' AND `slug` IS NULL;

-- Fallback for any custom services created in production
UPDATE `services`
SET `slug` = CONCAT(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(`name`)), ' / ', '-'), ' & ', '-and-'), '/', '-'), ' ', '-'), '--', '-'),
  '-',
  `id`
)
WHERE `slug` IS NULL OR `slug` = '';

-- Add unique index on services.slug only if missing (idempotent on MySQL 8.0+ / MariaDB)
SET @has_slug_idx := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND INDEX_NAME = 'uq_services_slug'
);
SET @sql_add_slug_idx := IF(
  @has_slug_idx = 0,
  'CREATE UNIQUE INDEX `uq_services_slug` ON `services` (`slug`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_add_slug_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Seed the 24 approved catalog tags (INSERT IGNORE preserves existing tags)
INSERT IGNORE INTO `tags` (`name`, `slug`, `type`, `description`, `status`, `approved_at`, `usage_count`, `created_at`) VALUES
  ('Emergency Repair','emergency-repair','specialty','Fast response for urgent household or commercial repairs.','approved',NOW(),0,NOW()),
  ('Same-Day Service','same-day-service','specialty','Available for bookings completed within the same day.','approved',NOW(),0,NOW()),
  ('Licensed & Certified','licensed-and-certified','specialty','Verified trade skills and certified workmanship.','approved',NOW(),0,NOW()),
  ('Residential','residential','general','Services tailored for houses, apartments, and villas.','approved',NOW(),0,NOW()),
  ('Commercial','commercial','general','Services suitable for offices, shops, and commercial sites.','approved',NOW(),0,NOW()),
  ('Leak Detection','leak-detection','skill','Locating concealed water leaks without unnecessary wall damage.','approved',NOW(),0,NOW()),
  ('Pipe Fitting','pipe-fitting','skill','UPVC, PPR, and GI water line installation and repairs.','approved',NOW(),0,NOW()),
  ('Sanitary Installation','sanitary-installation','skill','Fitting basins, mixers, commodes, and shower panels.','approved',NOW(),0,NOW()),
  ('Water Pump Repair','water-pump-repair','skill','Motor rewinding, seal replacement, and pressure pump setup.','approved',NOW(),0,NOW()),
  ('House Wiring','house-wiring','skill','New construction and renovation electrical wiring.','approved',NOW(),0,NOW()),
  ('DB Panel Setup','db-panel-setup','skill','Circuit breaker distribution board setup and balancing.','approved',NOW(),0,NOW()),
  ('UPS & Battery','ups-and-battery','service','Backup power inverters, solar-ready UPS, and battery setup.','approved',NOW(),0,NOW()),
  ('LED & Lighting','led-and-lighting','service','Ceiling fans, LED panels, chandeliers, and outdoor lighting.','approved',NOW(),0,NOW()),
  ('Inverter AC','inverter-ac','specialty','Specialized servicing and diagnostics for DC inverter ACs.','approved',NOW(),0,NOW()),
  ('Gas Charging','gas-charging','skill','R410a/R32 refrigerant leak test and vacuum recharge.','approved',NOW(),0,NOW()),
  ('AC Ducting & Piping','ac-ducting-and-piping','skill','Copper piping, drain line routing, and outdoor mounting.','approved',NOW(),0,NOW()),
  ('Furniture Polish','furniture-polish','skill','Refinishing, lacquering, and restoring wooden furniture.','approved',NOW(),0,NOW()),
  ('Locksmith','locksmith','skill','Door alignment, hinges, smart locks, and deadbolt fitting.','approved',NOW(),0,NOW()),
  ('Waterproofing','waterproofing','service','Seepage barriers, roof coating, and damp wall treatment.','approved',NOW(),0,NOW()),
  ('Interior Painting','interior-painting','service','Putty, primer, emulsion, and textured wall finishes.','approved',NOW(),0,NOW()),
  ('PCB Diagnostics','pcb-diagnostics','skill','Electronic control board troubleshooting for appliances.','approved',NOW(),0,NOW()),
  ('Freezer Cooling','freezer-cooling','service','Thermostat, relay, and cooling coil repair for refrigerators.','approved',NOW(),0,NOW()),
  ('Eco-Friendly','eco-friendly','specialty','Low-VOC materials and energy-efficient installations.','approved',NOW(),0,NOW()),
  ('Free Inspection','free-inspection','specialty','Initial site visit and quote assessment included.','approved',NOW(),0,NOW());

-- 5. Optionally link default catalog services to tags (uses slugs so custom IDs are safe)
INSERT IGNORE INTO `service_tags` (`service_id`, `tag_id`, `created_at`)
SELECT s.id, t.id, NOW()
FROM `services` s
JOIN `tags` t ON (
  (s.slug = 'leak-and-pipe-repair' AND t.slug IN ('leak-detection','pipe-fitting','emergency-repair','residential')) OR
  (s.slug = 'bathroom-and-kitchen-fittings' AND t.slug IN ('sanitary-installation','pipe-fitting','residential','commercial')) OR
  (s.slug = 'water-motor-and-tank-service' AND t.slug IN ('water-pump-repair','emergency-repair','residential')) OR
  (s.slug = 'wiring-and-short-circuit-repair' AND t.slug IN ('house-wiring','db-panel-setup','emergency-repair','licensed-and-certified','commercial')) OR
  (s.slug = 'fan-and-lighting-installation' AND t.slug IN ('led-and-lighting','house-wiring','residential','same-day-service')) OR
  (s.slug = 'ups-and-inverter-setup' AND t.slug IN ('ups-and-battery','db-panel-setup','licensed-and-certified','residential')) OR
  (s.slug = 'ac-general-servicing' AND t.slug IN ('inverter-ac','same-day-service','residential','commercial')) OR
  (s.slug = 'ac-installation-and-uninstallation' AND t.slug IN ('inverter-ac','ac-ducting-and-piping','licensed-and-certified','residential')) OR
  (s.slug = 'gas-refill-and-compressor-repair' AND t.slug IN ('gas-charging','inverter-ac','emergency-repair','free-inspection')) OR
  (s.slug = 'door-and-lock-repair' AND t.slug IN ('locksmith','same-day-service','residential')) OR
  (s.slug = 'furniture-assembly-and-repair' AND t.slug IN ('furniture-polish','residential','commercial')) OR
  (s.slug = 'interior-room-painting' AND t.slug IN ('interior-painting','eco-friendly','residential','commercial')) OR
  (s.slug = 'dampness-and-seepage-treatment' AND t.slug IN ('waterproofing','interior-painting','free-inspection')) OR
  (s.slug = 'washing-machine-repair' AND t.slug IN ('pcb-diagnostics','emergency-repair','same-day-service')) OR
  (s.slug = 'refrigerator-and-deep-freezer-repair' AND t.slug IN ('freezer-cooling','pcb-diagnostics','emergency-repair'))
);

-- 6. Recalculate tag usage_count
UPDATE `tags` t
SET t.`usage_count` = (
  (SELECT COUNT(*) FROM `provider_tags` pt WHERE pt.`tag_id` = t.`id`) +
  (SELECT COUNT(*) FROM `service_tags` st WHERE st.`tag_id` = t.`id`)
);
```

4. Clear any stale files in `htdocs/writable/cache/` if present, then visit `/search`, `/search/suggest?q=ac`, `/sitemap.xml`, and `/admin/tags` to confirm the upgrade succeeded.

### Rollback & Recovery Notes

- MySQL and MariaDB perform **implicit commits** on DDL statements (`CREATE TABLE`, `ALTER TABLE`, `CREATE INDEX`), so schema upgrades cannot be rolled back with a simple `ROLLBACK;` transaction.
- Always keep the pre-upgrade phpMyAdmin SQL export before running the upgrade script.
- To roll back strictly on schema (discarding any newly added tag data), drop `service_tags`, `provider_tags`, and `tags`, drop `uq_services_slug`, and drop `services.slug` and `provider_services.starting_price` — or restore the full pre-upgrade backup.

