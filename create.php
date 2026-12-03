<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$contact = ['name' => '', 'email' => '', 'phone' => '', 'company' => '', 'notes' => ''];
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $contact = contact_from_post();
    $errors  = validate_contact($contact);

    if (!$errors) {
        $stmt = db()->prepare(
            'INSERT INTO contacts (name, email, phone, company, notes) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $contact['name'],
            $contact['email'] !== '' ? $contact['email'] : null,
            $contact['phone'] !== '' ? $contact['phone'] : null,
            $contact['company'] !== '' ? $contact['company'] : null,
            $contact['notes'] !== '' ? $contact['notes'] : null,
        ]);

        flash('success', 'Contact “' . $contact['name'] . '” was created.');
        redirect('index.php');
    }
}

$pageTitle = 'Add contact';
require __DIR__ . '/includes/header.php';
?>

<div class="card form-card">
    <h1>Add contact</h1>
    <p class="muted">Fields marked with * are required.</p>

    <form method="post" action="create.php" novalidate>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/includes/contact-form.php'; ?>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save contact</button>
            <a class="btn btn-ghost" href="index.php">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
