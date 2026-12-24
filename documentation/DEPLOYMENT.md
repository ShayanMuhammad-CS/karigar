# Karigar — Production Deployment Guide

This guide covers deploying **Karigar** (CodeIgniter `4.7.x`, PHP `8.2+`, MySQL `8.0+` / `8.4`, Bootstrap 5 + jQuery) to a production Apache or Nginx server, including **fresh installation** and **upgrading an existing 13-table database** to the current **16-table** tagging and advanced search schema.

---

## 1. Server & Stack Requirements

- **PHP**: `8.2` or higher
  - Required extensions: `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `json`, `zip`, `xml`
- **Database**: **MySQL 8.0+** (or **8.4 LTS**) with `InnoDB` and `utf8mb4_unicode_ci`
- **Web Server**: **Apache 2.4+** (`mod_rewrite` enabled) or **Nginx** with PHP-FPM `8.2`
- **Composer**: `2.x`
- **HTTPS**: Valid TLS certificate (e.g., Let's Encrypt)
- **Scheduler**: `cron` (for automatic 7-day job request and quotation expiration)

---

## 2. Fresh Installation — Database Setup (MySQL 8)

Create the production database and a dedicated least-privilege application user (do **not** use `root` in production):

```sql
CREATE DATABASE karigar
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'karigar_app'@'127.0.0.1' IDENTIFIED BY 'STRONG_RANDOM_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
  ON karigar.* TO 'karigar_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

---

## 3. Fresh Installation — Application Setup & Production `.env`

```bash
git clone https://github.com/ShayanMuhammad-CS/karigar.git /var/www/karigar
cd /var/www/karigar

composer install --no-dev --optimize-autoloader --no-interaction
cp .env.production.example .env
chmod 600 .env
```

Edit `.env` to set `app.baseURL`, `database.default.password`, and then generate the encryption key:

```bash
php spark key:generate
```

### Run All 8 Migrations (Creates All 16 Tables)

```bash
php spark migrate --all
```

This creates:
- **13 core marketplace tables:** `users` (with `is_active`), `provider_profiles`, `provider_services` (with `starting_price`), `categories`, `services` (with unique `slug`), `job_requests`, `job_photos`, `quotations`, `bookings`, `notifications`, `messages`, `reviews` (with `CHECK (rating BETWEEN 1 AND 5)`), and `complaints`.
- **3 tagging & search tables:** `tags`, `provider_tags`, and `service_tags`.

### Seed Initial Catalog & Approved Tags

Run the catalog seeders in order (avoid running `UsersAndProvidersSeeder` / `MarketplaceSampleSeeder` in production unless demo data is explicitly desired):

```bash
php spark db:seed CategoriesAndServicesSeeder
php spark db:seed TagsSeeder
```

- `CategoriesAndServicesSeeder` inserts **6 categories** and **15 services** (idempotent: skips if `categories` is non-empty).
- `TagsSeeder` backfills any missing `services.slug` values, inserts **24 approved tags**, links **55 `service_tags`** records, and recalculates `usage_count`. It safely skips demo provider tag attachments and the demo pending tag suggestion when seeded demo user emails are not present.

Create your production Administrator account securely via `php spark` / MySQL or a one-time CLI script using `password_hash(..., PASSWORD_DEFAULT)` with `role = 'admin'` and `is_active = 1`.

---

## 4. Upgrading an Existing 13-Table Production Database

If your server is already running the earlier **7-migration / 13-table** release, follow this non-destructive upgrade path (existing users, providers, jobs, quotations, bookings, messages, reviews, and complaints are preserved):

### Step 1: Back Up the Database & Uploads

```bash
mysqldump -u karigar_app -p --single-transaction --routines --triggers karigar > /var/backups/karigar-pre-tags-$(date +%F).sql
tar -czf /var/backups/karigar-uploads-$(date +%F).tar.gz -C /var/www/karigar public/uploads
```

### Step 2: Pull Latest Code & Dependencies

```bash
cd /var/www/karigar
git pull origin main
composer install --no-dev --optimize-autoloader --no-interaction
```

### Step 3: Run Pending Migration(s)

```bash
php spark migrate --status
php spark migrate --all
```

Migration `2026-12-24-000001_CreateTagsAndSearchEnhancements` will:
1. Create `tags`, `provider_tags`, and `service_tags` with foreign keys and indexes.
2. Add `services.slug` (`VARCHAR(140)`), backfill unique slugs for all existing services, and create `UNIQUE INDEX uq_services_slug`.
3. Add nullable `provider_services.starting_price` (`DECIMAL(10,2)`).

### Step 4: Seed Approved Catalog Tags (Idempotent)

```bash
php spark db:seed TagsSeeder
```

Existing categories, services, and user records are **not** overwritten. `TagsSeeder` only inserts missing tags/links and recalculates `usage_count`.

### Step 5: Clear & Rebuild Caches

```bash
php spark optimize
```

---

## 5. Writable Directories & Upload Storage

Ensure PHP/web server user (`www-data` on Debian/Ubuntu) owns and can write to `writable/` and `public/uploads/`:

```bash
mkdir -p public/uploads/jobs public/uploads/complaints
chown -R www-data:www-data writable public/uploads
chmod -R 775 writable public/uploads
```

> **Note**: Never commit `.env` or `public/uploads/*` to Git. Keep `public/` as the web server document root so `app/`, `writable/`, and `.env` are never publicly reachable.

---

## 6. Web Server Configuration

### Option A: Apache (`mod_rewrite`)
`public/.htaccess` is already included. Configure your VirtualHost to point `DocumentRoot` to `/var/www/karigar/public` with `AllowOverride All`:

```apache
<VirtualHost *:443>
    ServerName your-domain.example
    DocumentRoot /var/www/karigar/public

    <Directory /var/www/karigar/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Option B: Nginx + PHP 8.2-FPM

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.example;
    root /var/www/karigar/public;
    index index.php;

    client_max_body_size 10M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```

---

## 7. Scheduled 7-Day Expiration (`cron`)

Add an hourly cron job to expire overdue job requests and quotations:

```cron
0 * * * * cd /var/www/karigar && /usr/bin/php spark jobs:expire >> /var/www/karigar/writable/logs/cron-expire.log 2>&1
```

*(CodeIgniter also enforces expiration on read/query in `JobRequestModel` and `QuotationModel`.)*

---

## 8. Post-Deployment Smoke Checks

- Verify `GET /` loads the homepage with search bar, popular tag chips, and categories.
- Verify `GET /search`, `GET /search/suggest?q=ac`, and `GET /sitemap.xml` return HTTP `200` (with valid JSON/XML).
- Verify `GET /services/leak-and-pipe-repair` resolves via SEO slug and renders JSON-LD structured data.
- Verify `/admin/tags` is accessible only to authenticated `admin` accounts and lists the tag approval queue.
- Verify `/login` and `/register` work with CSRF protection enabled.

---

## 9. Production Security & Optimization Checklist

- [ ] `CI_ENVIRONMENT = production` in `.env` (`display_errors = 0`, `CI_DEBUG = false`, debug toolbar disabled)
- [ ] `app.forceGlobalSecureRequests = true`, `cookie.secure = true`, `cookie.httponly = true`
- [ ] `encryption.key` generated via `php spark key:generate`
- [ ] `composer install --no-dev --optimize-autoloader` executed
- [ ] All **8 migrations** applied (`php spark migrate --status`)
- [ ] `php spark optimize` executed after final `.env` / config changes
- [ ] Daily automated `mysqldump` backup configured for `karigar` + `public/uploads/`
