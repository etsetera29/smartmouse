# AcadCode — InfinityFree Deployment Guide

## Prerequisites
- A free account at [infinityfree.com](https://infinityfree.com)
- A hosting account created (gives you a subdomain + control panel)

---

## Step 1 — Create a MySQL Database

1. Log in to your **InfinityFree Client Area**
2. Go to **Hosting Panel** for your account
3. Click **MySQL Databases**
4. Create a new database (e.g. `acadcode`)
5. Note down all four values shown:
   - **MySQL Host** (e.g. `sql308.infinityfree.com`)
   - **Database Name** (e.g. `if0_12345678_acadcode`)
   - **MySQL Username** (e.g. `if0_12345678`)
   - **MySQL Password** (the one you set)

---

## Step 2 — Run the Schema

1. In Hosting Panel → click **phpMyAdmin**
2. Select your database in the left sidebar
3. Click the **SQL** tab at the top
4. Open `db/schema.sql` from this project, copy its entire contents
5. Paste into the SQL box and click **Go**
6. You should see three tables created: `users`, `sessions`, `scores`

---

## Step 3 — Edit config.php

Open `config.php` and replace the placeholder values:

```php
define('DB_HOST', 'sql308.infinityfree.com');      // ← your host
define('DB_NAME', 'if0_12345678_acadcode');         // ← your db name
define('DB_USER', 'if0_12345678');                  // ← your username
define('DB_PASS', 'your_actual_password');          // ← your password
```

---

## Step 4 — Upload Files

### Option A — File Manager (easiest)
1. Hosting Panel → **Online File Manager**
2. Navigate into `htdocs/` (this is your web root)
3. Upload **all files** maintaining the folder structure:

```
htdocs/
├── index.html
├── config.php
├── .htaccess
└── api/
    ├── _helpers.php
    ├── register.php
    ├── login.php
    ├── logout.php
    ├── me.php
    ├── submit.php
    └── leaderboard.php
```

> **Note:** Do NOT upload the `db/` folder or `DEPLOY.md` to the server.

### Option B — FTP
- Host: `ftpupload.net`
- Username & Password: found in Hosting Panel → **FTP Accounts**
- Upload everything into the `htdocs/` directory

---

## Step 5 — Test Your Deployment

Visit your subdomain, e.g. `https://yoursite.infinityfreeapp.com`

Test each feature:
- [ ] Home page loads
- [ ] Register a new account
- [ ] Sign in / sign out
- [ ] Complete a quiz — score should auto-save
- [ ] Check Leaderboard — your name should appear
- [ ] Check Profile — games and best score should show

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Blank page or 500 error | Double-check `config.php` credentials |
| "Database connection failed" | Verify the MySQL host — it changes per account |
| API returns HTML instead of JSON | `.htaccess` may not be uploaded — check File Manager |
| Login says invalid credentials | Make sure you registered first; passwords are case-sensitive |
| Leaderboard empty | You need to complete a quiz while logged in to appear |
| `.htaccess` not visible in File Manager | Enable "Show Hidden Files" in File Manager settings |

---

## File Reference

| File | Purpose |
|---|---|
| `index.html` | Entire frontend — quiz, auth, leaderboard, profile |
| `config.php` | DB credentials — **keep private, never share** |
| `.htaccess` | Security rules + CORS pre-flight handling |
| `api/_helpers.php` | Shared: DB connection, auth, JSON helpers |
| `api/register.php` | POST — create new user account |
| `api/login.php` | POST — authenticate, return session token |
| `api/logout.php` | POST — invalidate session token |
| `api/me.php` | GET — current user profile + score history |
| `api/submit.php` | POST — save quiz score (one per day per user) |
| `api/leaderboard.php` | GET — global rankings (all / week / today) |
| `db/schema.sql` | MySQL setup script — run once in phpMyAdmin |
