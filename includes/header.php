<?php
/** @var string $pageTitle */
$title = isset($pageTitle) ? $pageTitle . ' · ' . APP_NAME : APP_NAME;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php"><?= e(APP_NAME) ?></a>
        <nav>
            <a class="btn btn-primary" href="create.php">+ Add contact</a>
        </nav>
    </div>
</header>

<main class="container">
    <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
