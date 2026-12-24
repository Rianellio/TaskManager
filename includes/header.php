<?php
$nav = [
    'index.php' => ['Dashboard', 'Home', '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>'],
    'task.php' => ['New task', 'New', '<rect x="4" y="4" width="16" height="16" rx="5"/><path d="M12 8.5v7M8.5 12h7"/>'],
    'stats.php' => ['Statistics', 'Stats', '<path d="M6 19v-6M12 19V6M18 19v-9"/>'],
    'manage.php' => ['Categories & tags', 'Tags', '<path d="M4 12.2V5a1 1 0 0 1 1-1h7.2L20 11.8 11.8 20z"/><circle cx="8.5" cy="8.5" r="1.3"/>'],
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
<meta name="theme-color" content="#3d35a8">
<title><?= e($pageTitle ?? 'Task Manager') ?> – Task Manager</title>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/poppins-latin-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/poppins-latin-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=3">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="index.php"><img src="assets/img/logo.svg" width="36" height="36" alt=""> Task Manager</a>
        <nav class="main-nav" aria-label="Main navigation">
            <ul class="nav">
                <?php foreach ($nav as $href => [$label, $short, $icon]): ?>
                    <li><a href="<?= e($href) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><?= $icon ?></svg><span class="label-long"><?= e($label) ?></span><span class="label-short" aria-hidden="true"><?= e($short) ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</header>
<main id="main" class="container">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endforeach; ?>
