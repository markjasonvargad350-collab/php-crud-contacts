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

## Deploy to cPanel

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

Then switch off debug output for the live site:

```php
define('APP_DEBUG', false);
```

**Do not commit real credentials.** If you deploy from GitHub, either:

- keep the repository private, or
- leave `config.php` with placeholder values and set the real values as
  environment variables in `.htaccess` (uncomment the `SetEnv` lines at the bottom
  of `.htaccess`). `config.php` reads `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_HOST`,
  and `APP_DEBUG` from the environment first.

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

**"Database connection failed"**
Check `DB_NAME` / `DB_USER` for the cPanel prefix (`youraccount_`), confirm the user
was added to the database with all privileges, and keep `DB_HOST` as `localhost`
on cPanel.

**"Invalid or expired form token"**
The PHP session expired or cookies are blocked. Reload the page and resubmit.
This is the CSRF protection working as intended.

**HTTP 500 with no message**
Set `APP_DEBUG` to `true` temporarily, or check `error_log` in cPanel. On Hostinger
and similar hosts, PHP errors can be found under **Advanced → Error Log**.
