<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Database settings
|--------------------------------------------------------------------------
| On cPanel: create the database and user first under "MySQL® Databases".
| cPanel prefixes both names with your account name, for example:
|   database: myaccount_crudapp
|   user:     myaccount_cruduser
|
| You can either edit the fallback values below, or set these as
| environment variables in cPanel (MultiPHP INI / .htaccess SetEnv).
| Never commit real passwords to a public repository.
*/
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'crudapp');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Optional. Leave DB_PORT empty to use the default (3306).
define('DB_PORT', getenv('DB_PORT') ?: '');

// Optional. Path to the MySQL socket on Unix hosts, e.g. '/var/lib/mysql/mysql.sock'.
// Leave empty to auto-detect. Only used when DB_HOST is 'localhost'.
define('DB_SOCKET', getenv('DB_SOCKET') ?: '');

define('APP_NAME', getenv('APP_NAME') ?: 'Contact Manager');

// Set to false on live hosting to hide error details from visitors.
define('APP_DEBUG', (getenv('APP_DEBUG') ?: '1') === '1');

date_default_timezone_set('Asia/Manila');

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
