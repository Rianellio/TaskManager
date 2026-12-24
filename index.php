<?php
require __DIR__ . '/includes/bootstrap.php';

$filterKeys = ['q', 'status', 'priority', 'category', 'tag', 'due', 'view', 'sort', 'dir'];
if (isset($_GET['reset'])) {
    unset($_SESSION['filters']);
    redirect('index.php');
}
if (array_intersect_key($_GET, array_flip($filterKeys))) {
    $_SESSION['filters'] = Task::normalizeFilters($_GET);
}
$filters = $_SESSION['filters'] ?? Task::normalizeFilters([]);

$tasks = Task::search($filters);
$report = new Report([], false);
$summary = $report->summary();
$overdue = Task::overdue();
$upcoming = Task::dueWithin(7);
$statuses = Status::all();
$priorities = Priority::all();
$categories = Category::all();
$categoryProgress = $report->categoryStatusMatrix();
$tags = Tag::all();
$tagIds = [];
foreach ($tags as $tag) {
    $tagIds[$tag->name] = $tag->id;
}
$hasFilters = $filters['q'] !== '' || $filters['status'] || $filters['priority'] || $filters['category']
    || $filters['tag'] || $filters['due'] !== '' || $filters['view'] !== 'active';

$sortLabels = [
    'due' => 'Due date',
    'title' => 'Title',
    'category' => 'Category',
    'priority' => 'Priority',
    'progress' => 'Progress',
    'status' => 'Status',
    'color' => 'Colour',
    'created' => 'Date created',
    'updated' => 'Last changed',
];

$statusTotal = array_sum(array_map(fn($st) => $st->taskCount, $statuses));
$statusParts = [];
foreach ($statuses as $st) {
    $statusParts[] = $st->taskCount . ' ' . $st->name;
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted"><?= e(date('l, j F Y')) ?></p>
    </div>
    <div class="page-actions no-print">
        <a class="btn" href="export.php">Export CSV</a>
        <button type="button" class="btn" data-print>Print</button>
        <button type="button" class="btn mobile-only js-only" data-drawer-open="overview" aria-controls="overview" aria-expanded="false"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 19v-6M12 19V6M18 19v-9"/></svg>Overview</button>
    </div>
</div>

<?php if ($overdue || $upcoming): ?>
<section class="notice" aria-label="Due date notifications">
    <?php if ($overdue): ?>
        <p><strong><?= count($overdue) ?> overdue <?= count($overdue) === 1 ? 'task needs' : 'tasks need' ?> action.</strong> <a href="index.php?due=overdue">Show overdue tasks</a></p>
    <?php endif; ?>
    <?php if ($upcoming): ?>
        <p><strong><?= count($upcoming) ?> <?= count($upcoming) === 1 ? 'task is' : 'tasks are' ?> due in the next 7 days.</strong> <a href="index.php?due=week">Show these tasks</a></p>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="kpis" aria-label="Key figures">
    <a class="kpi" href="index.php?view=active"><span class="kpi-label">Active tasks</span><span class="kpi-value"><?= $summary['total'] ?></span></a>
    <p class="kpi"><span class="kpi-label">Open (pending or in progress)</span><span class="kpi-value"><?= $summary['open'] ?></span></p>
    <a class="kpi<?= $summary['overdue'] ? ' kpi-negative' : '' ?>" href="index.php?due=overdue"><span class="kpi-label">Overdue</span><span class="kpi-value"><?= $summary['overdue'] ?></span></a>
    <p class="kpi"><span class="kpi-label">Completion rate</span><span class="kpi-value"><?= $summary['rate'] ?><small>%</small></span></p>
    <p class="kpi"><span class="kpi-label">Average progress</span><span class="kpi-value"><?= $summary['avgProgress'] ?><small>%</small></span></p>
</section>

<div class="layout">
    <section class="panel tasks-panel" aria-labelledby="tasks-title">
        <div class="panel-head">
            <h2 id="tasks-title">Tasks <span class="count"><?= count($tasks) ?></span></h2>
            <p class="sort-note muted">Sorted by <?= e(strtolower($sortLabels[$filters['sort']])) ?>, <?= $filters['dir'] === 'asc' ? 'ascending' : 'descending' ?></p>
        </div>

        <?php if (!$tasks): ?>
            <p class="empty">No task matches these filters. <a href="task.php">Create a task</a> or <a href="index.php?reset=1">clear the filters</a>.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table class="task-table">
                <caption class="sr-only">Task list, sorted by <?= e($sortLabels[$filters['sort']]) ?> (<?= e($filters['dir']) ?>ending)</caption>
                <thead>
                    <tr>
                        <th scope="col"<?= aria_sort('title', $filters) ?>><?= sort_link('title', 'Task', $filters) ?></th>
                        <th scope="col"<?= aria_sort('priority', $filters) ?>><?= sort_link('priority', 'Priority', $filters) ?></th>
                        <th scope="col" class="num"<?= aria_sort('due', $filters) ?>><?= sort_link('due', 'Due date', $filters) ?></th>
                        <th scope="col"<?= aria_sort('progress', $filters) ?>><?= sort_link('progress', 'Progress', $filters) ?></th>
                        <th scope="col"<?= aria_sort('status', $filters) ?>><?= sort_link('status', 'Status', $filters) ?></th>
                        <th scope="col" class="no-print"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tasks as $t):
                    $id = (int)$t['idTask'];
                    $statusId = (int)$t['idStatus'];
                    $color = $t['color'] ?? null;
                    $isOverdue = Task::isOverdueRow($t);
                    $isFinished = in_array($statusId, Status::FINISHED, true);
                    $rowClass = trim(($color ? 'color-' . $color . ' has-color ' : '') . ($isOverdue ? 'is-overdue ' : '') . ($t['archived'] ? 'is-archived ' : '') . ($statusId === Status::COMPLETED ? 'is-done' : ''));
                ?>
                    <tr<?= $rowClass ? ' class="' . e($rowClass) . '"' : '' ?>>
                        <td data-label="Task" class="cell-title">
                            <a class="task-title" href="task.php?id=<?= $id ?>"><?= e($t['title']) ?></a>
                            <?php if ($t['archived']): ?><span class="badge">Archived</span><?php endif; ?>
                            <?php if ($t['idCategory'] !== null): ?><a class="task-cat" href="index.php?category=<?= (int)$t['idCategory'] ?>"><?= e($t['category']) ?></a><?php endif; ?>
                            <?php if ($t['description']): ?><p class="task-desc"><?= e($t['description']) ?></p><?php endif; ?>
                            <?php if ($t['tags']): ?>
                                <p class="tags">
                                    <?php foreach (explode(',', $t['tags']) as $tagName): ?>
                                        <a class="tag" href="index.php?tag=<?= (int)($tagIds[$tagName] ?? 0) ?>">#<?= e($tagName) ?></a>
                                    <?php endforeach; ?>
                                </p>
                            <?php endif; ?>
                        </td>
                        <td data-label="Priority"><span class="prio prio-<?= (int)$t['idPriority'] ?>"><?= e($t['priority']) ?></span></td>
                        <td data-label="Due date" class="num">
                            <?= fmt_date($t['dueDate']) ?>
                            <?php if ($isOverdue): ?><span class="overdue-label">Overdue</span><?php endif; ?>
                        </td>
                        <td data-label="Progress">
                            <div class="progress-cell">
                                <progress max="100" value="<?= (int)$t['progress'] ?>" aria-label="Progress of <?= e($t['title']) ?>"><?= (int)$t['progress'] ?>%</progress>
                                <span><?= (int)$t['progress'] ?>%</span>
                            </div>
                        </td>
                        <td data-label="Status">
                            <form method="post" action="actions.php" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <label class="sr-only" for="status-<?= $id ?>">Status of <?= e($t['title']) ?></label>
                                <select id="status-<?= $id ?>" name="status" class="status-select status-<?= $statusId ?>" data-autosubmit>
                                    <?= options($statuses, $statusId) ?>
                                </select>
                                <button type="submit" class="btn btn-small js-hide">Save</button>
                            </form>
                        </td>
                        <td class="row-actions no-print" data-label="Actions">
                            <details class="color-menu">
                                <summary title="Colour"><span class="swatch-dot<?= $color ? ' color-' . e($color) : '' ?>" aria-hidden="true"></span><span class="sr-only">Colour of <?= e($t['title']) ?>: <?= $color ? e(Task::COLORS[$color] ?? $color) : 'none' ?></span></summary>
                                <form method="post" action="actions.php" class="color-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="color">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <fieldset>
                                        <legend>Colour</legend>
                                        <label class="swatch-option"><input type="radio" name="color" value=""<?= $color === null ? ' checked' : '' ?> data-autosubmit><span class="swatch-dot"></span><span class="sr-only">None</span></label>
                                        <?php foreach (Task::COLORS as $key => $name): ?>
                                            <label class="swatch-option"><input type="radio" name="color" value="<?= $key ?>"<?= $color === $key ? ' checked' : '' ?> data-autosubmit><span class="swatch-dot color-<?= $key ?>"></span><span class="sr-only"><?= $name ?></span></label>
                                        <?php endforeach; ?>
                                    </fieldset>
                                    <button type="submit" class="btn btn-small js-hide">Apply</button>
                                </form>
                            </details>
                            <a class="icon-btn" href="task.php?id=<?= $id ?>" title="Edit"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/></svg><span class="sr-only">Edit <?= e($t['title']) ?></span></a>
                            <?php if ($t['archived']): ?>
                                <form method="post" action="actions.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="unarchive">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="icon-btn" title="Restore"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.5"/><path d="M4 4v4.5h4.5"/></svg><span class="sr-only">Restore <?= e($t['title']) ?></span></button>
                                </form>
                            <?php elseif ($isFinished): ?>
                                <form method="post" action="actions.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="archive">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit" class="icon-btn" title="Archive"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="4" rx="1"/><path d="M5 8.5V19a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8.5M10 12.5h4"/></svg><span class="sr-only">Archive <?= e($t['title']) ?></span></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="actions.php" class="inline-form" data-confirm="Delete the task &quot;<?= e($t['title']) ?>&quot;? This cannot be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button type="submit" class="icon-btn icon-btn-danger" title="Delete"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/><path d="M10.5 11v5.5M13.5 11v5.5"/></svg><span class="sr-only">Delete <?= e($t['title']) ?></span></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <aside class="sidebar" aria-label="Filters and summaries">
        <details class="panel filter-panel no-print" open data-collapse-mobile>
            <summary class="filter-summary"><h2 id="filter-title">Filter and sort</h2><?php if ($hasFilters): ?><span class="filter-on">Filters on</span><?php endif; ?><svg class="nav-icon chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
            <?php if ($hasFilters): ?><p class="filter-clear"><a class="link-small" href="index.php?reset=1">Clear filters</a></p><?php endif; ?>
            <form class="side-form" method="get" action="index.php" role="search" aria-label="Filter and sort tasks">
                <div class="field">
                    <label for="f-q">Search</label>
                    <input type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Title or description">
                </div>
                <div class="field-pair">
                    <div class="field">
                        <label for="f-sort">Sort by</label>
                        <select id="f-sort" name="sort">
                            <?php foreach ($sortLabels as $key => $label): ?>
                                <option value="<?= $key ?>"<?= $filters['sort'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="f-dir">Order</label>
                        <select id="f-dir" name="dir">
                            <option value="asc"<?= $filters['dir'] === 'asc' ? ' selected' : '' ?>>Ascending</option>
                            <option value="desc"<?= $filters['dir'] === 'desc' ? ' selected' : '' ?>>Descending</option>
                        </select>
                    </div>
                </div>
                <div class="field-pair">
                    <div class="field">
                        <label for="f-status">Status</label>
                        <select id="f-status" name="status"><?= options($statuses, $filters['status'], 'All') ?></select>
                    </div>
                    <div class="field">
                        <label for="f-priority">Priority</label>
                        <select id="f-priority" name="priority"><?= options($priorities, $filters['priority'], 'All') ?></select>
                    </div>
                </div>
                <div class="field-pair">
                    <div class="field">
                        <label for="f-category">Category</label>
                        <select id="f-category" name="category"><?= options($categories, $filters['category'], 'All') ?></select>
                    </div>
                    <div class="field">
                        <label for="f-tag">Tag</label>
                        <select id="f-tag" name="tag"><?= options($tags, $filters['tag'], 'All') ?></select>
                    </div>
                </div>
                <div class="field-pair">
                    <div class="field">
                        <label for="f-due">Due date</label>
                        <select id="f-due" name="due">
                            <option value="">Any</option>
                            <option value="overdue"<?= $filters['due'] === 'overdue' ? ' selected' : '' ?>>Overdue</option>
                            <option value="week"<?= $filters['due'] === 'week' ? ' selected' : '' ?>>Next 7 days</option>
                            <option value="none"<?= $filters['due'] === 'none' ? ' selected' : '' ?>>No due date</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="f-view">Show</label>
                        <select id="f-view" name="view">
                            <option value="active"<?= $filters['view'] === 'active' ? ' selected' : '' ?>>Active</option>
                            <option value="archived"<?= $filters['view'] === 'archived' ? ' selected' : '' ?>>Archived</option>
                            <option value="all"<?= $filters['view'] === 'all' ? ' selected' : '' ?>>All</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Apply</button>
            </form>
        </details>

        <div class="overview" id="overview" role="region" aria-label="Overview">
        <div class="drawer-head">
            <span>Overview</span>
            <button type="button" class="top-btn" data-drawer-close title="Close"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg><span class="sr-only">Close overview</span></button>
        </div>

        <section class="panel" aria-labelledby="status-title">
            <h2 id="status-title">By status</h2>
            <?php if ($statusTotal > 0): ?>
                <svg class="status-bar" viewBox="0 0 1000 10" preserveAspectRatio="none" role="img" aria-label="Tasks by status: <?= e(implode(', ', $statusParts)) ?>">
                    <?php $x = 0; foreach ($statuses as $st): if ($st->taskCount === 0) { continue; } $w = $st->taskCount / $statusTotal * 1000; ?>
                        <rect class="seg seg-<?= $st->id ?>" x="<?= round($x, 2) ?>" y="0" width="<?= round($w, 2) ?>" height="10"/>
                    <?php $x += $w; endforeach; ?>
                </svg>
            <?php endif; ?>
            <ul class="stat-rows">
                <?php foreach ($statuses as $st): ?>
                    <li><a href="index.php?status=<?= $st->id ?>"><span class="swatch seg-<?= $st->id ?>" aria-hidden="true"></span><?= e($st->name) ?></a><span class="stat-value"><?= $st->taskCount ?></span><span class="stat-share"><?= $statusTotal ? round($st->taskCount / $statusTotal * 100) : 0 ?>%</span></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel" aria-labelledby="overdue-title">
            <h2 id="overdue-title">Overdue <span class="count count-negative"><?= count($overdue) ?></span></h2>
            <?php if ($overdue): ?>
                <ul class="mini-list">
                    <?php foreach (array_slice($overdue, 0, 5) as $t): ?>
                        <li class="<?= !empty($t['color']) ? 'color-' . e($t['color']) . ' has-color' : '' ?>">
                            <a href="task.php?id=<?= (int)$t['idTask'] ?>"><?= e($t['title']) ?></a>
                            <time class="negative" datetime="<?= e($t['dueDate']) ?>"><?= e(date('j M', strtotime($t['dueDate']))) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Nothing is overdue.</p>
            <?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="upcoming-title">
            <h2 id="upcoming-title">Due in the next 7 days <span class="count"><?= count($upcoming) ?></span></h2>
            <?php if ($upcoming): ?>
                <ul class="mini-list">
                    <?php foreach (array_slice($upcoming, 0, 5) as $t): ?>
                        <li class="<?= !empty($t['color']) ? 'color-' . e($t['color']) . ' has-color' : '' ?>">
                            <a href="task.php?id=<?= (int)$t['idTask'] ?>"><?= e($t['title']) ?></a>
                            <time datetime="<?= e($t['dueDate']) ?>"><?= e(date('j M', strtotime($t['dueDate']))) ?></time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">Nothing is due this week.</p>
            <?php endif; ?>
        </section>

        <?php if ($categoryProgress): ?>
        <section class="panel" aria-labelledby="cat-title">
            <div class="panel-head">
                <h2 id="cat-title">By category</h2>
                <a class="link-small" href="manage.php">Manage</a>
            </div>
            <ul class="cat-rows">
                <?php foreach ($categoryProgress as $row): ?>
                    <li>
                        <div class="cat-line">
                            <a href="index.php<?= $row['id'] !== null ? '?category=' . (int)$row['id'] : '' ?>"><?= e($row['label']) ?></a>
                            <span class="muted"><?= $row['completed'] ?>/<?= $row['total'] ?> done</span>
                            <span class="stat-value"><?= (int)$row['avgProgress'] ?>%</span>
                        </div>
                        <progress max="100" value="<?= (int)$row['avgProgress'] ?>" aria-label="Average progress of <?= e($row['label']) ?>"><?= (int)$row['avgProgress'] ?>%</progress>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
