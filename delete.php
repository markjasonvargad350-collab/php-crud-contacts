<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

csrf_check();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Invalid contact.');
    redirect('index.php');
}

$contact = find_contact($id);

if ($contact === null) {
    flash('error', 'Contact not found.');
    redirect('index.php');
}

$stmt = db()->prepare('DELETE FROM contacts WHERE id = ?');
$stmt->execute([$id]);

flash('success', 'Contact “' . $contact['name'] . '” was deleted.');
redirect('index.php');
