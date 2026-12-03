<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$search = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = '';
$params = [];

if ($search !== '') {
    $where = 'WHERE name LIKE :name OR email LIKE :email OR phone LIKE :phone OR company LIKE :company';
    $like  = '%' . $search . '%';
    $params = [':name' => $like, ':email' => $like, ':phone' => $like, ':company' => $like];
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM contacts $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$sql = "SELECT * FROM contacts $where ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

$pageTitle = 'Contacts';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Contacts</h1>
        <p class="muted"><?= $total ?> record<?= $total === 1 ? '' : 's' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?></p>
    </div>

    <form class="search" method="get" action="index.php" role="search">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, email, company…">
        <button class="btn" type="submit">Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-ghost" href="index.php">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if (!$contacts): ?>
    <div class="empty">
        <h2><?= $search !== '' ? 'No matches found' : 'No contacts yet' ?></h2>
        <p><?= $search !== '' ? 'Try a different search term.' : 'Add your first contact to get started.' ?></p>
        <?php if ($search === ''): ?>
            <a class="btn btn-primary" href="create.php">+ Add contact</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Company</th>
                    <th>Added</th>
                    <th class="actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($contacts as $contact): ?>
                <tr>
                    <td><strong><?= e($contact['name']) ?></strong></td>
                    <td><?= $contact['email'] !== null && $contact['email'] !== '' ? '<a href="mailto:' . e($contact['email']) . '">' . e($contact['email']) . '</a>' : '<span class="muted">—</span>' ?></td>
                    <td><?= $contact['phone'] !== '' && $contact['phone'] !== null ? e($contact['phone']) : '<span class="muted">—</span>' ?></td>
                    <td><?= $contact['company'] !== '' && $contact['company'] !== null ? e($contact['company']) : '<span class="muted">—</span>' ?></td>
                    <td class="muted"><?= e(date('M j, Y', strtotime($contact['created_at']))) ?></td>
                    <td class="actions-col">
                        <a class="btn btn-sm" href="edit.php?id=<?= (int) $contact['id'] ?>">Edit</a>
                        <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete this contact?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a class="btn btn-sm" href="?<?= http_build_query(['q' => $search, 'page' => $page - 1]) ?>">← Prev</a>
            <?php endif; ?>
            <span class="muted">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-sm" href="?<?= http_build_query(['q' => $search, 'page' => $page + 1]) ?>">Next →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
