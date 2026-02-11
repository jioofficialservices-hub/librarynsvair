# LibraryNSV Air – Flipbook Publishing SaaS (Phase 1 MVP)

Production-oriented MVP scaffold for shared-hosting environments (PHP + MySQL + cPanel friendly).

## Included in this Phase 1 scaffold

- Role-based auth (`user`, `super_admin`)
- Secure PDO data layer with prepared statements
- PDF + cover upload flow with strict limits
- Admin approval workflow for published books
- Flipbook page built with PDF.js + Turn.js integration hooks
- View + like tracking
- SEO-oriented routes and metadata
- Tailwind-ready UI skeleton
- Stripe Boost checkout starter (direct API call)
- Cron-ready sitemap generator

## Stack

- PHP 8+
- MySQL 8+
- cPanel shared hosting compatible
- Optional cron jobs for maintenance/sitemap

## Setup

1. Create a MySQL database and import `sql/schema.sql`.
2. Copy `.env.example` to `.env` and configure credentials.
3. Point web root to `/public`.
4. Ensure writable directories:
   - `storage/uploads/pdf`
   - `storage/uploads/covers`
5. Create first admin account by setting role to `super_admin` in DB.

## Run locally

```bash
php -S 0.0.0.0:8080 -t public
```

## Cron examples (cPanel)

- Generate sitemap every night:

```bash
php /home/USER/public_html/tasks/generate_sitemap.php
```

## Shared-hosting optimization principles used

- Strict upload size and MIME allowlist
- Lazy client-side PDF rendering strategy
- No heavy background workers required
- Lightweight DB queries and proper indexes

