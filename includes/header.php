<?php
$nav = [
    'index.php' => 'Dashboard',
    'task.php' => 'New task',
    'stats.php' => 'Statistics',
    'manage.php' => 'Categories & tags',
];
$current = basename($_SERVER['SCRIPT_NAME']);
if ($current === 'task.php' && isset($_GET['id'])) {
    $current = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Personal task manager built with PHP and MySQL">
<title><?= e($pageTitle ?? 'Task Manager') ?> – Task Manager</title>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/public-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="index.php"><img src="assets/img/logo.svg" width="32" height="32" alt=""> Task Manager</a>
        <nav aria-label="Main navigation">
            <ul class="nav">
                <?php foreach ($nav as $href => $label): ?>
                    <li><a href="<?= e($href) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</header>
<main id="main" class="container">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endforeach; ?>
