<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Setup checker for ProFreeHost / VistaPanel (and any shared host)
|--------------------------------------------------------------------------
| Open this file in your browser ONCE after uploading:
|
|    https://yoursite.profreehost.com/check.php?key=SETUP2026
|
| It reports the PHP version, required extensions, database connection,
| table state, permissions, and the likely cause of any failure.
|
| SECURITY: change the key below, and DELETE THIS FILE once the site works.
|--------------------------------------------------------------------------
*/

const CHECK_KEY = 'SETUP2026';

if (($_GET['key'] ?? '') !== CHECK_KEY) {
    http_response_code(404);
    exit('Not found.');
}

require_once __DIR__ . '/config.php';

$checks  = [];
$blocked = [];

function check(string $label, bool $ok, string $detail = '', string $fix = ''): array
{
    return ['label' => $label, 'ok' => $ok, 'detail' => $detail, 'fix' => $fix];
}

/* ---------------------------------------------------------------------
 * 1. Environment
 * ------------------------------------------------------------------- */
$checks[] = check(
    'PHP version',
    version_compare(PHP_VERSION, '7.4', '>='),
    PHP_VERSION . ' (' . PHP_SAPI . ')',
    'Choose PHP 8.1+ in VistaPanel → Select PHP Version.'
);

$required = ['pdo', 'pdo_mysql', 'session'];
$missing  = array_values(array_filter($required, static fn($ext) => !extension_loaded($ext)));

$checks[] = check(
    'Required extensions',
    $missing === [],
    $missing === [] ? 'pdo, pdo_mysql, session loaded' : 'MISSING: ' . implode(', ', $missing),
    'Enable the missing extensions in VistaPanel → Select PHP Version → Extensions.'
);

$checks[] = check(
    'mbstring extension',
    extension_loaded('mbstring'),
    extension_loaded('mbstring') ? 'loaded' : 'not loaded (app falls back safely)',
    'Optional. The app counts characters without mbstring if needed.'
);

/* ---------------------------------------------------------------------
 * 2. File layout
 * ------------------------------------------------------------------- */
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '(unknown)';
$here    = realpath(__DIR__) ?: '(unknown)';

$checks[] = check(
    'Web root folder',
    true,
    'doc root: ' . $docRoot . '<br>app folder: ' . $here,
    'On ProFreeHost the web root is "htdocs". Files must sit directly inside it.'
);

$needed = [
    'index.php', 'create.php', 'edit.php', 'delete.php', 'config.php',
    'includes/functions.php', 'includes/header.php', 'includes/footer.php',
    'includes/contact-form.php', 'assets/style.css',
];

$absent = [];
foreach ($needed as $rel) {
    if (!is_file(__DIR__ . '/' . $rel)) {
        $absent[] = $rel;
    }
}

$checks[] = check(
    'Application files',
    $absent === [],
    $absent === [] ? 'all ' . count($needed) . ' files present' : 'MISSING: ' . implode(', ', $absent),
    'Re-extract php-crud-deploy.zip directly into htdocs (no extra folder level).'
);

$checks[] = check(
    '.htaccess present',
    is_file(__DIR__ . '/.htaccess'),
    is_file(__DIR__ . '/.htaccess') ? 'present' : 'missing (site still works)',
    'Enable "Show Hidden Files" in File Manager to see dotfiles.'
);

$writable = is_writable(__DIR__);
$checks[] = check(
    'Folder permissions',
    $writable,
    $writable ? 'app folder is writable' : 'app folder is NOT writable',
    'Set folders to 755 and files to 644 in File Manager.'
);

/* ---------------------------------------------------------------------
 * 3. Session
 * ------------------------------------------------------------------- */
$sessionOk = false;
$sessionDetail = 'unknown';

if (session_status() === PHP_SESSION_NONE) {
    $sessionOk = @session_start();
    $sessionDetail = $sessionOk
        ? 'session started, id ' . substr(session_id(), 0, 8) . '…'
        : 'session_start() failed';
    if ($sessionOk) {
        $_SESSION['check_ping'] = 1;
    }
}

$checks[] = check(
    'Sessions (required for CSRF + flash messages)',
    $sessionOk,
    $sessionDetail,
    'If this fails, set upload_tmp_dir / session.save_path writable, or contact host support.'
);

/* ---------------------------------------------------------------------
 * 4. Database
 * ------------------------------------------------------------------- */
$pdo = null;
$dbError = '';

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
if (defined('DB_PORT') && DB_PORT !== '') {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
}

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    $dbError = $e->getMessage();
    $driver  = (int) ($e->errorInfo[1] ?? 0);

    $hint = 'Check DB_NAME / DB_USER / DB_PASS in config.php.';
    if (strpos($dbError, '2002') !== false) {
        $hint = 'Host unreachable. On ProFreeHost, copy the exact "Sql Server" '
              . 'hostname from VistaPanel → MySQL Databases into DB_HOST.';
    } elseif ($driver === 1045) {
        $hint = 'Wrong username or password. Use the MySQL USER password, '
              . 'not your panel password, and keep the account prefix.';
    } elseif ($driver === 1049) {
        $hint = 'That database does not exist. Check the full name including prefix.';
    } elseif ($driver === 1044) {
        $hint = 'The user lacks privileges on this database. In MySQL Databases, '
              . 'add the user to the database with All Privileges.';
    }

    $blocked[] = $hint;
}

$connected = $pdo !== null;

$checks[] = check(
    'Database connection',
    $connected,
    $connected
        ? 'connected to ' . DB_NAME . ' via ' . DB_HOST
        : 'FAILED: ' . htmlspecialchars($dbError),
    $connected ? '' : ($blocked[0] ?? 'Verify credentials in config.php.')
);

$rowCount = null;
$tableOk  = false;

if ($connected) {
    try {
        $rowCount = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
        $tableOk  = true;
    } catch (PDOException $e) {
        $tableOk = false;
        $blocked[] = 'The "contacts" table is missing. Import schema.sql in phpMyAdmin, '
                   . 'or click the button below to create it.';
    }
}

$checks[] = check(
    'contacts table',
    $tableOk,
    $tableOk ? 'present — ' . $rowCount . ' row(s)' : 'missing or unreadable',
    $tableOk ? '' : 'Import schema.sql via phpMyAdmin, or create it below.'
);

if ($tableOk) {
    try {
        $cols = $pdo->query('SHOW COLUMNS FROM contacts')->fetchAll();
        $names = array_column($cols, 'Field');
        $expect = ['id', 'name', 'email', 'phone', 'company', 'notes', 'created_at', 'updated_at'];
        $miss = array_values(array_diff($expect, $names));

        $checks[] = check(
            'Table structure',
            $miss === [],
            $miss === [] ? 'all 8 columns present' : 'missing columns: ' . implode(', ', $miss),
            'Re-import schema.sql over the existing table.'
        );

        $charset = $pdo->query(
            "SELECT CCSA.character_set_name
               FROM information_schema.TABLES t
               JOIN information_schema.COLLATION_CHARACTER_SET_APPLICABILITY CCSA
                 ON CCSA.collation_name = t.table_collation
              WHERE t.table_schema = DATABASE() AND t.table_name = 'contacts'"
        )->fetchColumn();

        $checks[] = check(
            'Table character set',
            in_array($charset, ['utf8mb4', 'utf8'], true),
            (string) $charset,
            'Needed for Filipino characters and emoji. Re-import schema.sql.'
        );
    } catch (PDOException $e) {
        // Non-fatal: only reached on odd MySQL versions.
    }
}

/* ---------------------------------------------------------------------
 * 5. Optional: create the table from here
 * ------------------------------------------------------------------- */
$created = false;

if (($_SERVER['REQUEST_METHOD'] === 'POST') && ($_POST['action'] ?? '') === 'create_table' && $connected) {
    $sql = "CREATE TABLE IF NOT EXISTS contacts (
                id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name       VARCHAR(100) NOT NULL,
                email      VARCHAR(190) NULL DEFAULT NULL,
                phone      VARCHAR(30)  NULL DEFAULT NULL,
                company    VARCHAR(120) NULL DEFAULT NULL,
                notes      TEXT         NULL DEFAULT NULL,
                created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_contacts_name (name),
                KEY idx_contacts_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    try {
        $pdo->exec($sql);
        $created = true;
        $tableOk = true;
    } catch (PDOException $e) {
        $blocked[] = 'Could not create table: ' . htmlspecialchars($e->getMessage());
    }
}

/* ---------------------------------------------------------------------
 * Render
 * ------------------------------------------------------------------- */
$failed = array_values(array_filter($checks, static fn($c) => !$c['ok']));
$okCount = count($checks) - count($failed);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup check</title>
<style>
    body { font: 15px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
           margin: 0; padding: 28px 18px; background: #f4f6fa; color: #1c2430; }
    .wrap { max-width: 860px; margin: 0 auto; }
    h1 { font-size: 22px; margin: 0 0 4px; }
    .sub { color: #6b7686; margin: 0 0 20px; font-size: 14px; }
    .banner { padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-weight: 600; }
    .banner.good { background: #ecfdf3; color: #067647; border: 1px solid #abefc6; }
    .banner.bad  { background: #fef2f2; color: #b42318; border: 1px solid #fecdca; }
    table { width: 100%; border-collapse: collapse; background: #fff;
            border: 1px solid #dde3ec; border-radius: 10px; overflow: hidden; font-size: 14px; }
    th, td { padding: 11px 14px; text-align: left; border-bottom: 1px solid #dde3ec; vertical-align: top; }
    th { background: #f8fafc; font-size: 12px; text-transform: uppercase;
         letter-spacing: .04em; color: #6b7686; }
    tr:last-child td { border-bottom: 0; }
    .pill { display: inline-block; padding: 2px 9px; border-radius: 99px;
            font-size: 12px; font-weight: 700; }
    .pill.ok { background: #ecfdf3; color: #067647; }
    .pill.no { background: #fef2f2; color: #b42318; }
    .detail { color: #475467; font-size: 13px; word-break: break-word; }
    .fix { color: #b42318; font-size: 13px; margin-top: 4px; }
    .card { background: #fff; border: 1px solid #dde3ec; border-radius: 10px;
            padding: 18px; margin-top: 18px; }
    button { background: #2563eb; color: #fff; border: 0; padding: 10px 16px;
             border-radius: 8px; font: inherit; font-weight: 600; cursor: pointer; }
    code { background: #f1f5f9; padding: 1px 5px; border-radius: 4px; font-size: 13px; }
    .warn { background: #fffaeb; border: 1px solid #fedf89; color: #93370d;
            padding: 12px 16px; border-radius: 10px; margin-top: 18px; font-size: 14px; }
    a.next { display: inline-block; margin-top: 16px; color: #2563eb; font-weight: 600;
             text-decoration: none; }
</style>
</head>
<body>
<div class="wrap">
    <h1>Setup check</h1>
    <p class="sub">Contact Manager · <?= htmlspecialchars(APP_NAME) ?></p>

    <?php if ($created): ?>
        <div class="banner good">The contacts table was created. Reload the site to start using it.</div>
    <?php endif; ?>

    <?php if ($failed === []): ?>
        <div class="banner good">
            All <?= count($checks) ?> checks passed. Your app should be working.
        </div>
    <?php else: ?>
        <div class="banner bad">
            <?= count($failed) ?> of <?= count($checks) ?> checks need attention (<?= $okCount ?> passed).
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr><th style="width:56px">Status</th><th>Check</th><th>Details</th></tr>
        </thead>
        <tbody>
        <?php foreach ($checks as $c): ?>
            <tr>
                <td>
                    <span class="pill <?= $c['ok'] ? 'ok' : 'no' ?>">
                        <?= $c['ok'] ? 'PASS' : 'FAIL' ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($c['label']) ?></td>
                <td>
                    <div class="detail"><?= $c['detail'] ?></div>
                    <?php if (!$c['ok'] && $c['fix'] !== ''): ?>
                        <div class="fix">→ <?= htmlspecialchars($c['fix']) ?></div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($connected && !$tableOk): ?>
        <div class="card">
            <h2 style="font-size:16px;margin:0 0 6px">Create the missing table</h2>
            <p class="detail" style="margin:0 0 12px">
                Creates <code>contacts</code> with the expected columns. Safe to run more than once.
            </p>
            <form method="post" action="check.php?key=<?= htmlspecialchars(CHECK_KEY) ?>">
                <input type="hidden" name="action" value="create_table">
                <button type="submit">Create contacts table</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($blocked !== []): ?>
        <div class="card">
            <h2 style="font-size:16px;margin:0 0 8px">What to fix</h2>
            <ul class="detail" style="margin:0;padding-left:20px">
                <?php foreach (array_unique($blocked) as $b): ?>
                    <li><?= $b ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($tableOk): ?>
        <a class="next" href="index.php">Open the app →</a>
    <?php endif; ?>

    <div class="warn">
        <strong>Delete this file when you are done.</strong>
        It reveals database details to anyone who guesses the key.
        In File Manager, right-click <code>check.php</code> → Delete.
    </div>
</div>
</body>
</html>
