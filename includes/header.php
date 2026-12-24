<?php
$nav = [
    'index.php?view=active' => ['Dashboard', '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>'],
    'stats.php' => ['Statistics', '<path d="M6 19v-6M12 19V6M18 19v-9"/>'],
    'manage.php' => ['Categories & tags', '<path d="M4 12.2V5a1 1 0 0 1 1-1h7.2L20 11.8 11.8 20z"/><circle cx="8.5" cy="8.5" r="1.3"/>'],
    'index.php?view=archived' => ['Archive', '<rect x="3.5" y="4.5" width="17" height="4" rx="1"/><path d="M5 8.5V19a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8.5M10 12.5h4"/>'],
];
$current = basename($_SERVER['SCRIPT_NAME']);
if ($current === 'index.php') {
    $current = ($_SESSION['filters']['view'] ?? 'active') === 'archived' ? 'index.php?view=archived' : 'index.php?view=active';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Personal task manager built with PHP and MySQL">
<meta name="theme-color" content="#0f3029">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle ?? 'Task Manager') ?> – Task Manager</title>
<link rel="icon" href="assets/img/favicon.svg?v=6" type="image/svg+xml">
<script src="assets/js/theme.js?v=7"></script>
<link rel="preload" href="assets/fonts/franklin-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=6">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app">
<header class="sidenav">
    <a class="brand" href="index.php"><img src="assets/img/logo.svg?v=6" width="32" height="32" alt=""> Task Manager</a>
    <a class="btn btn-primary btn-new" href="task.php"<?= basename($_SERVER['SCRIPT_NAME']) === 'task.php' && !isset($_GET['id']) ? ' aria-current="page"' : '' ?>><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>New task</a>
    <nav class="main-nav" aria-label="Main navigation">
        <ul class="nav">
            <?php foreach ($nav as $href => [$label, $icon]): ?>
                <li><a href="<?= e($href) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><?= $icon ?></svg><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <button type="button" class="theme-toggle js-only" data-theme-toggle aria-pressed="false">
        <svg class="nav-icon icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
        <svg class="nav-icon icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/></svg>
        <span data-theme-label>Dark mode</span>
    </button>
</header>
<div class="content">
<main id="main" class="container">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endforeach; ?>
