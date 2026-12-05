# CLICK ME — Rewarded Ads Earning Platform (PHP + MySQL)

Plain HTML/CSS/JS front end, PHP 8 backend (PDO prepared statements), MySQL storage. No Supabase, no Firebase, no frameworks.

## Requirements
- **PHP 8.0 or newer** (8.1+ recommended) with extensions: `pdo_mysql`, `mbstring`, `json`, `session`
- **MySQL 5.7+ or MariaDB 10.3+**, InnoDB, `utf8mb4`
- Apache (mod_rewrite not required; `.htaccess` blocks `config/`, `includes/`, `database/`) or Nginx (add deny rules for those folders)
- HTTPS strongly recommended (session cookies become `Secure` automatically)

## Install
1. Extract the ZIP and upload the `CLICK-ME` folder to your host (`public_html` or a sub-folder).
2. Create a MySQL database and user (cPanel → MySQL Databases). If you use the name `clickme` the SQL file creates it for you; on shared hosting remove the first two lines (`CREATE DATABASE` / `USE`) and import into your existing database via phpMyAdmin → Import → `database/clickme.sql`.
3. Edit `config/database.php`: set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
4. Open `https://yourdomain.com/` (or `/CLICK-ME/`). Done.

Local test: install XAMPP/Laragon, copy the folder into `htdocs`, import the SQL in phpMyAdmin, open `http://localhost/CLICK-ME/`.

## Administrator
One login form handles both. At `login.php` (or `admin/index.php`) sign in with the administrator username `DEXTER_Fx_` and the password you set; admin credentials go to the Admin Panel, normal users go to their dashboard. The password is stored only as a bcrypt hash in `database/clickme.sql`. **Change it in Admin → Settings after first login.**

## How rewards work (important)
- A reward is created **only** when the server marks an ad view as completed — never from a client click.
- Production: your rewarded-ad provider must call the server-to-server endpoint  
  `https://yourdomain.com/ad_callback.php?token=<TOKEN>&sig=<SIGNATURE>`  
  where `SIGNATURE = hex(HMAC-SHA256(token, ad_secret))`. The secret is in Admin → Settings. The `token` is generated per view and substituted for `{{TOKEN}}` in the ad embed code you paste in Admin → Ads. If your network signs callbacks differently (e.g. Google AdMob SSV uses ECDSA), add a small verifier in `ad_callback.php` that checks that provider's signature and then calls `complete_view($token)`.
- Each token works once; duplicates, expired (30 min) and over-limit views are rejected. Per-task and per-user daily limits apply.
- **Test mode** (Admin → Settings → "Ad TEST mode") lets a server-checked timer complete a view so you can try the flow before connecting a provider. **Turn it off in production.** It is off by default, so until you connect a provider (or enable test mode) no rewards are paid.
- You must sign an agreement with a legitimate rewarded-ad network and follow its policies (no incentivising clicks, only completed views).

## Withdrawals
Minimum $200 (or the LKR equivalent at the current rate). The amount is deducted when requested and refunded automatically on rejection. Statuses: Pending, Processing, Approved, Rejected, Completed. **Payouts are made manually by you** from your bank; no payment gateway is bundled. If you later contract a payout provider, integrate it in `admin/withdrawals.php` at the status change to Completed.

## Admin panel (`/admin`)
Dashboard stats, users (search, suspend, balance adjust with logged reason, reset password), ads, tasks, reward amounts, withdrawals, all transactions, exchange rate and settings.

## Security features
bcrypt hashing, PDO prepared statements, CSRF tokens on all POST forms, HttpOnly/SameSite sessions with ID regeneration, login throttling, row-locked server-side wallet math with immutable transaction log, unique `(type, reference)` index against duplicate payouts, admin authorization on every admin page, input validation, sandboxed ad iframe.

## Upload to GitHub
Do **not** commit real database credentials: after extracting, keep `config/database.php` with placeholder values in the repo and set real ones on the server only.

## Folder structure
See the project tree: root pages, `admin/`, `config/`, `includes/`, `assets/`, `database/clickme.sql`.
