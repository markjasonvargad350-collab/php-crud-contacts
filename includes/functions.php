<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Character-safe length counter.
 *
 * Some free hosts (ProFreeHost/iFastNet among them) ship without the
 * mbstring extension. Fall back to a UTF-8 aware count so validation
 * never fatals on those servers.
 */
if (!function_exists('text_length')) {
    function text_length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        // Counts UTF-8 characters without mbstring: continuation bytes
        // (0b10xxxxxx) are not character starts.
        $count = preg_match_all('/[\x00-\x7F]|[\xC0-\xFF]/', $value);

        return $count === false ? strlen($value) : $count;
    }
}

/**
 * Shared PDO connection.
 *
 * Shared hosts differ on how MySQL is reachable: some accept TCP on
 * 127.0.0.1, others only expose a Unix socket whose path is not compiled
 * into PHP (the cause of "[2002] No such file or directory" with
 * host=localhost). We try each reasonable candidate and keep the first
 * that connects, so the app works without per-host socket tuning.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Build candidate connections in priority order.
    // Note: to the MySQL driver, host=localhost means "use a Unix socket".
    // When that socket path is not compiled into PHP you get
    // "[2002] No such file or directory", so a local host is tried over
    // TCP first. A non-local DB_HOST is always honoured as-is.
    $attempts = [];

    $isLocal = in_array(DB_HOST, ['localhost', '127.0.0.1', '::1', ''], true);

    if (DB_SOCKET !== '') {
        $attempts[] = [
            'socket ' . DB_SOCKET,
            sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', DB_SOCKET, DB_NAME),
        ];
    }

    if ($isLocal) {
        $attempts[] = [
            'tcp 127.0.0.1' . (DB_PORT !== '' ? ':' . DB_PORT : ''),
            sprintf(
                'mysql:host=127.0.0.1%s;dbname=%s;charset=utf8mb4',
                DB_PORT !== '' ? ';port=' . DB_PORT : '',
                DB_NAME
            ),
        ];

        // Platform default socket, then the common cPanel/CentOS locations.
        $attempts[] = [
            'default socket',
            sprintf('mysql:dbname=%s;charset=utf8mb4', DB_NAME),
        ];

        foreach (['/var/lib/mysql/mysql.sock', '/tmp/mysql.sock', '/var/run/mysqld/mysqld.sock'] as $sock) {
            $attempts[] = [
                'socket ' . $sock,
                sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $sock, DB_NAME),
            ];
        }
    } else {
        // Explicit remote host: honour it exactly, no local fallbacks.
        $attempts[] = [
            'tcp ' . DB_HOST . (DB_PORT !== '' ? ':' . DB_PORT : ''),
            sprintf(
                'mysql:host=%s%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT !== '' ? ';port=' . DB_PORT : '',
                DB_NAME
            ),
        ];
    }

    $failures = [];

    foreach ($attempts as [$label, $dsn]) {
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            return $pdo;
        } catch (PDOException $e) {
            $failures[] = $label . ' -> ' . $e->getMessage();

            // A credential/database error will not be fixed by trying a
            // different transport, so stop immediately.
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if (in_array($driverCode, [1044, 1045, 1049], true)) {
                $pdo = null;
                break;
            }
        }
    }

    $pdo = null;
    http_response_code(500);

    if (!APP_DEBUG) {
        exit('Database connection failed. Check config.php and the error log.');
    }

    $out = 'Database connection failed.<br><br><strong>Tried:</strong><br>'
        . implode('<br>', array_map('htmlspecialchars', $failures))
        . '<br><br><strong>Hints:</strong><ul>'
        . '<li>Use host <code>127.0.0.1</code> instead of <code>localhost</code> to force TCP.</li>'
        . '<li>cPanel database and user names need the account prefix, e.g. <code>myacct_crudapp</code>.</li>'
        . '<li>If the host requires a socket, set it explicitly: '
        . '<code>define(\'DB_SOCKET\', \'/var/lib/mysql/mysql.sock\');</code></li>'
        . '<li>Check the exact names under cPanel &rarr; MySQL&reg; Databases.</li></ul>';

    exit($out);
}

/**
 * Escape output for HTML.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect and stop.
 *
 * Declared void rather than never so the app also runs on PHP 7.4,
 * which some free hosts still default to. (never requires PHP 8.1+.)
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helpers.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * CSRF token helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Invalid or expired form token. Go back, reload the page and try again.');
    }
}

/**
 * Validate contact input. Returns an array of field => error message.
 */
function validate_contact(array $data): array
{
    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (text_length($data['name']) > 100) {
        $errors['name'] = 'Name must be 100 characters or fewer.';
    }

    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (text_length($data['email']) > 190) {
        $errors['email'] = 'Email must be 190 characters or fewer.';
    }

    if (text_length($data['phone']) > 30) {
        $errors['phone'] = 'Phone must be 30 characters or fewer.';
    }

    if (text_length($data['company']) > 120) {
        $errors['company'] = 'Company must be 120 characters or fewer.';
    }

    if (text_length($data['notes']) > 1000) {
        $errors['notes'] = 'Notes must be 1,000 characters or fewer.';
    }

    return $errors;
}

/**
 * Read the contact fields from POST, trimmed.
 */
function contact_from_post(): array
{
    return [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'phone'   => trim((string) ($_POST['phone'] ?? '')),
        'company' => trim((string) ($_POST['company'] ?? '')),
        'notes'   => trim((string) ($_POST['notes'] ?? '')),
    ];
}

/**
 * Fetch one contact or null.
 */
function find_contact(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM contacts WHERE id = ?');
    $stmt->execute([$id]);
    $contact = $stmt->fetch();

    return $contact === false ? null : $contact;
}
