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

// Notifications: open tasks that are overdue or due within the next 3 days.
$alerts = [];
$today = new DateTimeImmutable('today');
foreach (Task::overdue() as $t) {
    $days = (int)$today->diff(new DateTimeImmutable($t['dueDate']))->days;
    $alerts[] = ['task' => $t, 'kind' => 'overdue', 'key' => 'o' . $t['idTask'] . '-' . $t['dueDate'],
        'text' => 'Overdue by ' . $days . ($days === 1 ? ' day' : ' days')];
}
foreach (Task::dueWithin(3) as $t) {
    $days = (int)$today->diff(new DateTimeImmutable($t['dueDate']))->days;
    $alerts[] = ['task' => $t, 'kind' => 'soon', 'key' => 's' . $t['idTask'] . '-' . $t['dueDate'] . '-' . $days,
        'text' => $days === 0 ? 'Due today' : ($days === 1 ? 'Due tomorrow' : 'Due in ' . $days . ' days')];
}
$bell = '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/></svg>';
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
<script src="assets/js/theme.js?v=8"></script>
<link rel="preload" href="assets/fonts/franklin-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css?v=8">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app">
<header class="sidenav">
    <div class="rail-top">
        <a class="brand" href="index.php"><img src="assets/img/logo.svg?v=6" width="32" height="32" alt=""> Task Manager</a>
        <a class="top-btn top-new" href="task.php" title="New task"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span class="sr-only">New task</span></a>
        <details class="notify" data-notify>
            <summary class="top-btn" title="Notifications"><?= $bell ?><span class="sr-only">Notifications</span><?php if ($alerts): ?><span class="notify-badge" data-notify-badge><?= count($alerts) ?></span><?php endif; ?></summary>
            <div class="notify-panel">
                <div class="notify-head">
                    <h2>Notifications</h2>
                    <?php if ($alerts): ?><button type="button" class="btn-text js-only" data-notify-read>Mark all as read</button><?php endif; ?>
                </div>
                <?php if ($alerts): ?>
                    <ul class="notify-list">
                        <?php foreach ($alerts as $al): $t = $al['task']; ?>
                            <li class="notify-<?= $al['kind'] ?><?= !empty($t['color']) ? ' color-' . e($t['color']) . ' has-color' : '' ?>" data-key="<?= e($al['key']) ?>">
                                <a href="task.php?id=<?= (int)$t['idTask'] ?>">
                                    <span class="notify-title"><?= e($t['title']) ?></span>
                                    <span class="notify-meta"><?= e($al['text']) ?>, <?= e(date('j M', strtotime($t['dueDate']))) ?><?= $t['category'] ? ', in ' . e($t['category']) : '' ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="notify-foot"><a href="index.php?due=overdue">All overdue tasks</a><a href="index.php?due=week">Due this week</a></p>
                <?php else: ?>
                    <p class="notify-empty">You are up to date. Nothing is overdue or due in the next 3 days.</p>
                <?php endif; ?>
            </div>
        </details>
        <button type="button" class="top-btn top-menu js-only" data-drawer-open="rail-menu" aria-controls="rail-menu" aria-expanded="false" title="Menu"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg><span class="sr-only">Menu</span></button>
    </div>
    <div class="rail-body" id="rail-menu">
    <div class="drawer-head">
        <span>Menu</span>
        <button type="button" class="top-btn" data-drawer-close title="Close"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg><span class="sr-only">Close menu</span></button>
    </div>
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
    </div>
</header>
<div class="content">
<main id="main" class="container">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endforeach; ?>
