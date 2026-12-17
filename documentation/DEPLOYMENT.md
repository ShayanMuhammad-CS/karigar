# Karigar — Production Deployment Guide

This guide covers deploying **Karigar** (CodeIgniter `4.7.7`, PHP `8.2+`, MySQL `8.0+` / `8.4`, Bootstrap 5 + jQuery) to a production Apache or Nginx server.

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

## 2. Database Setup (MySQL 8)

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

## 3. Application Setup & Production `.env`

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

### Run Migrations & Seed Initial Catalog

Run all 7 schema migrations:

```bash
php spark migrate --all
```

Seed the initial service categories and services (avoid running `UsersAndProvidersSeeder` / `MarketplaceSampleSeeder` in production unless demo data is desired):

```bash
php spark db:seed CategoriesAndServicesSeeder
```

Create your production Administrator account securely via `php spark` / MySQL or a one-time CLI script using `password_hash(..., PASSWORD_DEFAULT)` with `role = 'admin'` and `is_active = 1`.

---

## 4. Writable Directories & Upload Storage

Ensure PHP/web server user (`www-data` on Debian/Ubuntu) owns and can write to `writable/` and `public/uploads/`:

```bash
mkdir -p public/uploads/jobs public/uploads/complaints
chown -R www-data:www-data writable public/uploads
chmod -R 775 writable public/uploads
```

> **Note**: Never commit `.env` or `public/uploads/*` to Git. Keep `public/` as the web server document root so `app/`, `writable/`, and `.env` are never publicly reachable.

---

## 5. Web Server Configuration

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

## 6. Scheduled 7-Day Expiration (`cron`)

Add an hourly cron job to expire overdue job requests and quotations:

```cron
0 * * * * cd /var/www/karigar && /usr/bin/php spark jobs:expire >> /var/www/karigar/writable/logs/cron-expire.log 2>&1
```

*(CodeIgniter also enforces expiration on read/query in `JobRequestModel` and `QuotationModel`.)*

---

## 7. Production Security & Optimization Checklist

- [ ] `CI_ENVIRONMENT = production` in `.env` (`display_errors = 0`, `CI_DEBUG = false`, debug toolbar disabled)
- [ ] `app.forceGlobalSecureRequests = true`, `cookie.secure = true`, `cookie.httponly = true`
- [ ] `encryption.key` generated via `php spark key:generate`
- [ ] `composer install --no-dev --optimize-autoloader` executed
- [ ] `php spark optimize` executed after final `.env` / config changes
- [ ] Daily automated `mysqldump` backup configured for `karigar` + `public/uploads/`
