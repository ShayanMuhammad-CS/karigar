# Karigar — InfinityFree Free Hosting Deployment Guide

This guide adapts **Karigar** (CodeIgniter `4.7.7`, PHP `8.2`, MySQL) for **InfinityFree's free hosting plan** without removing any application features or altering your local development setup.

---

## 1. Compatibility Summary & Workarounds

| Requirement | InfinityFree Free Plan Constraint | Karigar Workaround |
| :--- | :--- | :--- |
| **Document Root (`public/`)** | Forced to `htdocs/`; cannot be changed; `open_basedir` restricts PHP to `htdocs/`. | Upload project into `htdocs/` and place `documentation/infinityfree/root.htaccess` as `htdocs/.htaccess` to block sensitive paths and rewrite traffic to `public/`. |
| **Composer / SSH** | No SSH or terminal access on free tier. | Run `composer install --no-dev --optimize-autoloader` locally and upload `vendor/` via FTP (FileZilla). |
| **MySQL Migrations & Seeders** | No CLI (`php spark`); remote MySQL blocked; managed via VistaPanel phpMyAdmin. | Export local schema + `categories`/`services` seed SQL and import via phpMyAdmin. |
| **7-Day Expiration (No Cron)** | No server cron jobs; external web-cron blocked by InfinityFree anti-bot JS challenge. | **Already handled natively**: `JobRequestModel` and `QuotationModel` run `expireOverdueRequests()` / `expireOverdueQuotations()` automatically on every read/query. |
| **Image Uploads** | Max 10 MB per image / 20 MB PHP upload limit; 1 MB limit on PHP/JS/HTML files. | Job photos & complaint evidence are capped at `2 MB` and stored inside `htdocs/public/uploads/`. |
| **Sessions, CSRF & HTTPS** | Free SSL available via VistaPanel; `.infinityfreeapp.com` starts HTTP until SSL is issued. | Use `FileHandler` sessions in `htdocs/writable/session/` (`755`); enable `forceGlobalSecureRequests` and `cookie.secure` after issuing SSL. |
| **Messaging, Reviews, Complaints** | Standard HTTP + MySQLi (no WebSockets needed). | Fully compatible out of the box. |

---

## 2. Step-by-Step Deployment

### Step 1: Prepare Production Bundle Locally (Do Not Modify Local `.env`)
In a separate temporary copy (or after testing), install production-only dependencies and generate an encryption key:

```powershell
composer install --no-dev --optimize-autoloader --no-interaction
```

*(Remember to run `composer install` again locally afterward if you need PHPUnit dev dependencies back on your workstation.)*

### Step 2: Use the Clean Production SQL Export
Use the pre-generated, sanitized SQL export at:
`documentation/infinityfree/karigar_production_schema_and_catalog.sql`

It contains:
- All **13 core tables** (`users` with `is_active`, `provider_profiles`, `provider_services`, `categories`, `services`, `job_requests`, `job_photos`, `quotations`, `bookings`, `notifications`, `messages`, `reviews` with `CHECK (rating BETWEEN 1 AND 5)`, `complaints`), foreign keys, unique constraints, and indexes.
- Initial **6 categories** and **15 services** from `CategoriesAndServicesSeeder`.
- **Zero** local users, passwords, sessions, messages, bookings, complaints, or demo records.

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
1. Copy `documentation/infinityfree/.env.infinityfree.example` to `.env` for upload and fill in your VistaPanel MySQL credentials, `app.baseURL`, and a generated `encryption.key`.
2. Copy `documentation/infinityfree/root.htaccess` to `.htaccess` in `htdocs/`.

### Step 5: Upload via FTP (FileZilla)
Upload to `htdocs/`:
- `app/`, `public/`, `vendor/`, `writable/` (empty `cache/`, `logs/`, `session/`, `uploads/` except `index.html` and `.htaccess`)
- `.htaccess` (from `root.htaccess`), `.env`, `preload.php`, `builds`
- Ensure `htdocs/public/uploads/jobs/` and `htdocs/public/uploads/complaints/` exist and `writable/` + `public/uploads/` have `755` permissions.

### Step 6: VistaPanel PHP & SSL Checks
1. In VistaPanel → **Select PHP Version**, choose **PHP 8.2** (or 8.3) and verify `intl`, `mbstring`, `mysqli`, `openssl`, `curl`, `fileinfo`, and `zip` are enabled.
2. Issue a **Free SSL Certificate** in InfinityFree Client Area (or route through Cloudflare), then set `app.baseURL = 'https://...'`, `app.forceGlobalSecureRequests = true`, and `cookie.secure = true` in `htdocs/.env`.
