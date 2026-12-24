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
$tags = Tag::all();
$tagIds = [];
foreach ($tags as $tag) {
    $tagIds[$tag->name] = $tag->id;
}
$hasFilters = $filters['q'] !== '' || $filters['status'] || $filters['priority'] || $filters['category']
    || $filters['tag'] || $filters['due'] !== '' || $filters['view'] !== 'active';

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$categoryProgress = array_slice($report->categoryStatusMatrix(), 0, 4);
$dueByDate = [];
foreach ($upcoming as $t) {
    $dueByDate[$t['dueDate']] = ($dueByDate[$t['dueDate']] ?? 0) + 1;
}
$week = [];
$day = new DateTimeImmutable('today');
for ($i = 0; $i < 7; $i++) {
    $week[] = $day;
    $day = $day->modify('+1 day');
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= $greeting ?></h1>
        <p class="muted">Today is <?= e(date('l, j F')) ?>.</p>
    </div>
    <div class="page-actions no-print">
        <a class="btn btn-primary" href="task.php">New task</a>
        <a class="btn" href="export.php">Export CSV</a>
        <button type="button" class="btn" data-print>Print</button>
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

<?php if ($categoryProgress): ?>
<section class="projects" aria-labelledby="projects-title">
    <div class="section-head">
        <h2 id="projects-title">Categories</h2>
        <a href="manage.php">Manage</a>
    </div>
    <div class="project-row">
        <?php foreach ($categoryProgress as $row): ?>
            <a class="project-card" href="index.php<?= $row['id'] !== null ? '?category=' . (int)$row['id'] : '' ?>">
                <span class="project-name"><?= e($row['label']) ?></span>
                <span class="project-meta"><?= $row['completed'] ?> of <?= $row['total'] ?> done</span>
                <span class="project-progress">
                    <span class="project-progress-label">Progress <strong><?= (int)$row['avgProgress'] ?>%</strong></span>
                    <progress max="100" value="<?= (int)$row['avgProgress'] ?>"><?= (int)$row['avgProgress'] ?>%</progress>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php
$statusTotal = array_sum(array_map(fn($st) => $st->taskCount, $statuses));
$statusParts = [];
foreach ($statuses as $st) {
    $statusParts[] = $st->taskCount . ' ' . $st->name;
}
?>
<section class="panel summary" aria-labelledby="summary-title">
    <h2 id="summary-title" class="sr-only">Task counts</h2>
    <div class="figures">
        <a class="figure" href="index.php?view=active"><span class="figure-value"><?= $summary['total'] ?></span> <span class="figure-label">active tasks</span></a>
        <a class="figure<?= $summary['overdue'] ? ' figure-danger' : '' ?>" href="index.php?due=overdue"><span class="figure-value"><?= $summary['overdue'] ?></span> <span class="figure-label">overdue</span></a>
        <p class="figure"><span class="figure-value"><?= $summary['rate'] ?>%</span> <span class="figure-label">completion rate</span></p>
    </div>
    <?php if ($statusTotal > 0): ?>
        <svg class="status-bar" viewBox="0 0 1000 12" preserveAspectRatio="none" role="img" aria-label="Tasks by status: <?= e(implode(', ', $statusParts)) ?>">
            <?php $x = 0; foreach ($statuses as $st): if ($st->taskCount === 0) { continue; } $w = $st->taskCount / $statusTotal * 1000; ?>
                <rect class="seg seg-<?= $st->id ?>" x="<?= round($x, 2) ?>" y="0" width="<?= round($w, 2) ?>" height="12"/>
            <?php $x += $w; endforeach; ?>
        </svg>
    <?php endif; ?>
    <ul class="status-legend">
        <?php foreach ($statuses as $st): ?>
            <li><a href="index.php?status=<?= $st->id ?>"><span class="swatch seg-<?= $st->id ?>" aria-hidden="true"></span><?= e($st->name) ?> <strong><?= $st->taskCount ?></strong></a></li>
        <?php endforeach; ?>
    </ul>
</section>


<section class="panel week" aria-labelledby="week-title">
    <div class="section-head">
        <h2 id="week-title"><?= e(date('F Y')) ?></h2>
        <a href="index.php?due=week">Tasks due this week</a>
    </div>
    <ol class="week-days">
        <?php foreach ($week as $i => $d): $n = $dueByDate[$d->format('Y-m-d')] ?? 0; ?>
            <li class="day<?= $i === 0 ? ' is-today' : '' ?><?= $n ? ' has-tasks' : '' ?>">
                <span class="day-num"><?= $d->format('j') ?></span>
                <span class="day-name"><?= $i === 0 ? 'Today' : $d->format('D') ?></span>
                <span class="day-count"><?= $n ? $n . ' due' : 'free' ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<div class="grid-2">
    <section class="panel" aria-labelledby="overdue-title">
        <h2 id="overdue-title">Overdue</h2>
        <?php if ($overdue): ?>
            <ul class="mini-list mini-list-overdue">
                <?php foreach (array_slice($overdue, 0, 5) as $t): ?>
                    <li>
                        <a class="mini-card" href="task.php?id=<?= (int)$t['idTask'] ?>">
                            <span class="mini-title"><?= e($t['title']) ?></span>
                            <span class="mini-date">Was due <time datetime="<?= e($t['dueDate']) ?>"><?= e(date('j M', strtotime($t['dueDate']))) ?></time></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Nothing is overdue.</p>
        <?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="upcoming-title">
        <h2 id="upcoming-title">Due in the next 7 days</h2>
        <?php if ($upcoming): ?>
            <ul class="mini-list">
                <?php foreach (array_slice($upcoming, 0, 5) as $t): ?>
                    <li>
                        <a class="mini-card" href="task.php?id=<?= (int)$t['idTask'] ?>">
                            <span class="mini-title"><?= e($t['title']) ?></span>
                            <span class="mini-date">Due <time datetime="<?= e($t['dueDate']) ?>"><?= e(date('j M', strtotime($t['dueDate']))) ?></time></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Nothing is due this week.</p>
        <?php endif; ?>
    </section>
</div>

<section class="tasks-section" aria-labelledby="tasks-title">
    <div class="panel-head">
        <h2 id="tasks-title">Tasks <span class="count"><?= count($tasks) ?></span></h2>
        <?php if ($hasFilters): ?><a class="btn btn-small no-print" href="index.php?reset=1">Clear filters</a><?php endif; ?>
    </div>

    <form class="filters no-print" method="get" action="index.php" role="search" aria-label="Filter tasks">
        <div class="field field-grow">
            <label for="f-q">Search</label>
            <input type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Title or description">
        </div>
        <div class="field">
            <label for="f-status">Status</label>
            <select id="f-status" name="status"><?= options($statuses, $filters['status'], 'All') ?></select>
        </div>
        <div class="field">
            <label for="f-priority">Priority</label>
            <select id="f-priority" name="priority"><?= options($priorities, $filters['priority'], 'All') ?></select>
        </div>
        <div class="field">
            <label for="f-category">Category</label>
            <select id="f-category" name="category"><?= options($categories, $filters['category'], 'All') ?></select>
        </div>
        <div class="field">
            <label for="f-tag">Tag</label>
            <select id="f-tag" name="tag"><?= options($tags, $filters['tag'], 'All') ?></select>
        </div>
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
        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
        <input type="hidden" name="dir" value="<?= e($filters['dir']) ?>">
        <div class="field field-buttons">
            <button type="submit" class="btn btn-primary">Apply</button>
        </div>
    </form>

    <?php if (!$tasks): ?>
        <p class="empty">No task matches these filters. <a href="task.php">Create a task</a> or <a href="index.php?reset=1">clear the filters</a>.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="task-table">
            <caption class="sr-only">Task list, sorted by <?= e($filters['sort']) ?> (<?= e($filters['dir']) ?>ending)</caption>
            <thead>
                <tr>
                    <th scope="col"<?= aria_sort('title', $filters) ?>><?= sort_link('title', 'Task', $filters) ?></th>
                    <th scope="col"<?= aria_sort('category', $filters) ?>><?= sort_link('category', 'Category', $filters) ?></th>
                    <th scope="col"<?= aria_sort('priority', $filters) ?>><?= sort_link('priority', 'Priority', $filters) ?></th>
                    <th scope="col"<?= aria_sort('due', $filters) ?>><?= sort_link('due', 'Due date', $filters) ?></th>
                    <th scope="col"<?= aria_sort('progress', $filters) ?>><?= sort_link('progress', 'Progress', $filters) ?></th>
                    <th scope="col"<?= aria_sort('status', $filters) ?>><?= sort_link('status', 'Status', $filters) ?></th>
                    <th scope="col" class="no-print"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $t):
                $id = (int)$t['idTask'];
                $statusId = (int)$t['idStatus'];
                $isOverdue = Task::isOverdueRow($t);
                $isFinished = in_array($statusId, Status::FINISHED, true);
                $rowClass = trim(($isOverdue ? 'is-overdue ' : '') . ($t['archived'] ? 'is-archived ' : '') . ($statusId === Status::COMPLETED ? 'is-done' : ''));
            ?>
                <tr<?= $rowClass ? ' class="' . $rowClass . '"' : '' ?>>
                    <td data-label="Task" class="cell-title">
                        <a class="task-title" href="task.php?id=<?= $id ?>"><?= e($t['title']) ?></a>
                        <?php if ($t['archived']): ?><span class="badge">Archived</span><?php endif; ?>
                        <?php if ($t['description']): ?><p class="task-desc"><?= e($t['description']) ?></p><?php endif; ?>
                        <?php if ($t['tags']): ?>
                            <p class="tags">
                                <?php foreach (explode(',', $t['tags']) as $tagName): ?>
                                    <a class="tag" href="index.php?tag=<?= (int)($tagIds[$tagName] ?? 0) ?>">#<?= e($tagName) ?></a>
                                <?php endforeach; ?>
                            </p>
                        <?php endif; ?>
                    </td>
                    <td data-label="Category">
                        <?php if ($t['idCategory'] !== null): ?>
                            <a href="index.php?category=<?= (int)$t['idCategory'] ?>"><?= e($t['category']) ?></a>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Priority"><span class="prio prio-<?= (int)$t['idPriority'] ?>"><?= e($t['priority']) ?></span></td>
                    <td data-label="Due date">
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
                        <a class="btn-text" href="task.php?id=<?= $id ?>">Edit</a>
                        <?php if ($t['archived']): ?>
                            <form method="post" action="actions.php" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="unarchive">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button type="submit" class="btn-text">Restore</button>
                            </form>
                        <?php elseif ($isFinished): ?>
                            <form method="post" action="actions.php" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="archive">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <button type="submit" class="btn-text">Archive</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="actions.php" class="inline-form" data-confirm="Delete the task &quot;<?= e($t['title']) ?>&quot;? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="btn-text btn-text-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
