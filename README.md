# Contact Manager — Basic PHP CRUD

A minimal contact management app built for **shared hosting / cPanel**. No Composer,
no build step, no framework — just PHP and MySQL. Upload the files, import one SQL
file, set four values in `config.php`, and it runs.

## Features

- **Create / Read / Update / Delete** contacts
- Server-side validation with inline field errors
- PDO prepared statements (SQL-injection safe)
- CSRF tokens on every write action
- `htmlspecialchars` output escaping (XSS safe)
- Search across name, email, phone, and company
- Pagination (10 per page)
- Responsive layout, no JS dependencies
- Works on PHP 8.0+ with MySQL 5.7+ / MariaDB 10.2+

## Requirements

| Requirement | Notes |
|---|---|
| PHP 8.0 or newer | Extensions: `pdo_mysql`, `mbstring` (both standard on cPanel) |
| MySQL 5.7+ / MariaDB 10.2+ | Any cPanel MySQL database |
| Apache + `.htaccess` | Standard on cPanel (optional but recommended) |

## Files

```
├── index.php                 List + search + pagination
├── create.php                Create a contact
├── edit.php                  Update a contact
├── delete.php                Delete a contact (POST only)
├── config.php                Database credentials and app settings
├── schema.sql                Table definition (import once)
├── .htaccess                 Apache hardening / optional ENV config
├── includes/
│   ├── functions.php         DB connection, helpers, validation, CSRF
│   ├── header.php            Shared page header
│   ├── footer.php            Shared page footer
│   └── contact-form.php      Shared form fields
└── assets/
    └── style.css             Styles
```

## ProFreeHost / iFastNet / InfinityFree

These free hosts run **VistaPanel**, not real cPanel. The steps are nearly the
same, with four differences that matter:

### 1. The web root is `htdocs`, not `public_html`

Files go in **`htdocs/`**. There is no `public_html`. Uploading to the wrong
folder is the single most common reason a free-host site shows a default page or
a 404.

### 2. Database hostname

Create the database in **MySQL Databases** (VistaPanel, under the "Databases"
section). The panel usually shows `localhost`; if the app cannot connect, copy
the **Sql Server** hostname shown on that page (on some iFastNet plans it looks
like `sqlXXX.infinityfree.com` or `sqlXXX.epizy.com`) and set it in `config.php`:

```php
define('DB_HOST', 'sql123.yourhost.com');
```

Because that is a non-local host, the app will use it exactly and will not fall
back to a local socket.

### 3. Check the PHP version

Free plans sometimes default to an older PHP. This app now runs on **PHP 7.4+**,
but check the version in VistaPanel → **PHP Configuration** (or "Select PHP
Version"). Pick **8.1 or newer** if offered. If you ever see a parse error
mentioning `never`, `readonly`, or `enum`, the version is too old.

### 4. Free-host limits

- **No email sending**, so no password-reset flows — this app has no login anyway.
- **Inactivity suspension**: free accounts are suspended when unused. Log in to
  the panel periodically, or the site will go offline.
- **No shell/Composer** — not needed here.

### Upload checklist

1. VistaPanel → **Online File Manager** → open **`htdocs`**.
2. Delete the default `index.html` / `default.php` if present, so `index.php` is used.
3. Upload `php-crud-deploy.zip` from this repository and **Extract** it in `htdocs`.
4. Delete the ZIP afterwards.
5. Create the database, then import `schema.sql` via **phpMyAdmin**.
6. Edit `htdocs/config.php` with the database name, user, and password.
7. Open **`check.php`** to diagnose any problem (see below).
8. Visit your subdomain.

### Diagnose with check.php

Because free hosts hide PHP errors, upload `check.php` too and open:

```
https://yoursite.profreehost.com/check.php?key=SETUP2026
```

It reports the PHP version, required extensions, session support, file layout,
database connection, the `contacts` table, table columns and character set — and
for each failure gives the specific fix. If the table is missing it offers a
one-click create button.

**Change `CHECK_KEY` in `check.php` before uploading, and delete the file once
the site works.** It exposes database details to anyone who knows the key.

## Deploy to cPanel

> **Using ProFreeHost / iFastNet / InfinityFree?** See the
> [ProFreeHost section](#profreehost-ifastnet-infinityfree) below first — the
> web root is `htdocs`, not `public_html`, and the panel is VistaPanel.

### 1. Create the database and user

In cPanel → **MySQL® Databases**:

1. Create a database, e.g. `crudapp`. cPanel stores it as `youraccount_crudapp`.
2. Create a user, e.g. `cruduser`, with a strong password. It becomes `youraccount_cruduser`.
3. Under **Add User To Database**, add the user to the database and grant **All Privileges**.

### 2. Import the schema

In cPanel → **phpMyAdmin**:

1. Select the new database in the left sidebar.
2. Open the **Import** tab.
3. Choose `schema.sql` and click **Import**.
4. Confirm the `contacts` table now exists.

### 3. Upload the files

Use cPanel **File Manager** (or FTP / Git™ Version Control):

1. Open `public_html` (or a subfolder such as `public_html/contacts` to host at `/contacts`).
2. Upload all project files, keeping the folder structure
   (`includes/` and `assets/` must stay next to the PHP pages).
3. Typical target:
   - domain root → `public_html/`
   - subfolder → `public_html/contacts/`

### 4. Configure the database

Edit `config.php` and set the four values to the names from step 1
(remember the cPanel prefix):

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'youraccount_crudapp');
define('DB_USER', 'youraccount_cruduser');
define('DB_PASS', 'your-strong-password');
```

If you get a `[2002] No such file or directory` error, change `DB_HOST` to
`'127.0.0.1'` — see Troubleshooting below for why.

Then switch off debug output for the live site:

```php
define('APP_DEBUG', false);
```

**Do not commit real credentials.** If you deploy from GitHub, either:

- keep the repository private, or
- leave `config.php` with placeholder values and supply the real ones as
  environment variables in `.htaccess` (uncomment the `SetEnv` lines at the
  bottom of the file).

`config.php` reads `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_HOST`, `DB_PORT`,
`DB_SOCKET`, `APP_NAME`, and `APP_DEBUG` from the environment first, so either
approach works. It also accepts two optional settings for unusual hosts:

```php
define('DB_PORT', '3306');                        // non-standard MySQL port
define('DB_SOCKET', '/var/lib/mysql/mysql.sock'); // explicit Unix socket
```

### 5. Open the site

Visit `https://yourdomain.com/` (or `/contacts/`). You should see the empty
Contacts page. Add a contact to confirm the database connection works.

## Local development (Windows + XAMPP)

```bash
# Start MySQL from XAMPP, then:
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE crudapp CHARACTER SET utf8mb4"
"C:\xampp\mysql\bin\mysql.exe" -u root crudapp < schema.sql
php -S 127.0.0.1:8099
```

Open <http://127.0.0.1:8099>. The default XAMPP root user has no password, which
matches the default `config.php`. XAMPP's PHP already ships `pdo_mysql`.

## Security notes

| Risk | Mitigation |
|---|---|
| SQL injection | PDO prepared statements everywhere |
| XSS | All output escaped with `e()` (`htmlspecialchars`) |
| CSRF | Random token checked on create, update, delete |
| Mass deletion via link | `delete.php` rejects anything except POST |
| Direct schema download | `.htaccess` blocks `.sql`, `.md`, `.log`, `.ini` |
| Credential leaks | Environment-variable support; `.sql`/`.md` not web-readable |

This is a demo/starter app with no authentication. Before using it for real data,
add a login and consider disabling public access to the app entirely.

## Troubleshooting

**"Database connection failed: SQLSTATE[HY000] [2002] No such file or directory"**

This is the most common cPanel error, and it is a *transport* problem, not a
password problem. `localhost` tells PHP's MySQL driver to connect through a Unix
socket, but the socket path compiled into PHP often doesn't exist on shared
hosting. The app now tries several transports automatically: `127.0.0.1` over TCP
first, then the platform-default socket, then the usual cPanel locations
(`/var/lib/mysql/mysql.sock`, `/tmp/mysql.sock`, `/var/run/mysqld/mysqld.sock`).

If it still fails, set the host explicitly in `config.php`:

```php
define('DB_HOST', '127.0.0.1');   // forces TCP, fixes most [2002] errors
```

Or point at the real socket if your host uses one (ask support, or check
cPanel → MySQL® Databases → the connection string shown there):

```php
define('DB_SOCKET', '/var/lib/mysql/mysql.sock');
```

With `APP_DEBUG` set to `true`, the error page lists every transport that was
tried along with each failure reason, which usually identifies the right one
immediately.

**"Database connection failed"** (any other message)
Check `DB_NAME` / `DB_USER` for the cPanel prefix (`youraccount_`), confirm the user
was added to the database with all privileges, and keep `DB_HOST` as `localhost`
on cPanel.

**"Invalid or expired form token"**
The PHP session expired or cookies are blocked. Reload the page and resubmit.
This is the CSRF protection working as intended.

**HTTP 500 with no message**
Set `APP_DEBUG` to `true` temporarily, or check `error_log` in cPanel. On Hostinger
and similar hosts, PHP errors can be found under **Advanced → Error Log**.
