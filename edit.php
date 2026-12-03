<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Invalid contact.');
    redirect('index.php');
}

$contact = find_contact($id);

if ($contact === null) {
    http_response_code(404);
    flash('error', 'Contact not found.');
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $contact = array_merge($contact, contact_from_post());
    $errors  = validate_contact($contact);

    if (!$errors) {
        $stmt = db()->prepare(
            'UPDATE contacts SET name = ?, email = ?, phone = ?, company = ?, notes = ? WHERE id = ?'
        );
        $stmt->execute([
            $contact['name'],
            $contact['email'] !== '' ? $contact['email'] : null,
            $contact['phone'] !== '' ? $contact['phone'] : null,
            $contact['company'] !== '' ? $contact['company'] : null,
            $contact['notes'] !== '' ? $contact['notes'] : null,
            $id,
        ]);

        flash('success', 'Contact “' . $contact['name'] . '” was updated.');
        redirect('index.php');
    }
}

$pageTitle = 'Edit contact';
require __DIR__ . '/includes/header.php';
?>

<div class="card form-card">
    <h1>Edit contact</h1>
    <p class="muted">Last updated <?= e(date('M j, Y g:i a', strtotime($contact['updated_at']))) ?>.</p>

    <form method="post" action="edit.php?id=<?= $id ?>" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <?php require __DIR__ . '/includes/contact-form.php'; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save changes</button>
            <a class="btn btn-ghost" href="index.php">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
