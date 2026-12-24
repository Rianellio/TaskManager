<?php
require __DIR__ . '/includes/bootstrap.php';

$f = Report::normalizeFilters($_GET);
$report = new Report($f);
$summary = $report->summary();
$charts = [
    'status' => $report->byStatus(),
    'priority' => $report->byPriority(),
    'category' => $report->byCategory(),
    'tag' => $report->byTag(),
    'monthly' => $report->monthly(),
];
$matrix = $report->categoryStatusMatrix();
$statuses = Status::all();
$priorities = Priority::all();
$categories = Category::all();
$hasFilters = (bool)array_filter($f);

$chartTables = [
    'status' => ['Tasks by status', 'status'],
    'priority' => ['Tasks by priority', 'priority'],
    'category' => ['Tasks by category', 'category'],
    'tag' => ['Most used tags', 'tag'],
];

$scripts = ['https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js'];
$pageTitle = 'Statistics';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Statistics</h1>
        <p class="muted">Figures include archived tasks. Filter by creation date, category, status or priority.</p>
    </div>
    <div class="page-actions no-print">
        <button type="button" class="btn" data-print>Print report</button>
    </div>
</div>

<section class="kpis" aria-label="Summary">
    <p class="kpi"><span class="kpi-label">Tasks</span><span class="kpi-value"><?= $summary['total'] ?></span></p>
    <p class="kpi"><span class="kpi-label">Completed</span><span class="kpi-value"><?= $summary['completed'] ?></span></p>
    <p class="kpi"><span class="kpi-label">Open</span><span class="kpi-value"><?= $summary['open'] ?></span></p>
    <p class="kpi<?= $summary['overdue'] ? ' kpi-negative' : '' ?>"><span class="kpi-label">Overdue</span><span class="kpi-value"><?= $summary['overdue'] ?></span></p>
    <p class="kpi"><span class="kpi-label">Average progress</span><span class="kpi-value"><?= $summary['avgProgress'] ?><small>%</small></span></p>
    <p class="kpi"><span class="kpi-label">Completion rate</span><span class="kpi-value"><?= $summary['rate'] ?><small>%</small></span></p>
</section>

<div class="layout">
<div class="main-col">
<?php if ($summary['total'] === 0): ?>
    <p class="empty panel">No task matches these filters.</p>
<?php else: ?>
<div class="chart-grid">
    <?php foreach ($chartTables as $key => [$title, $param]): ?>
        <figure class="panel chart-card">
            <figcaption><h2><?= e($title) ?></h2></figcaption>
            <div class="chart-box"><canvas id="chart-<?= $key ?>" role="img" aria-label="<?= e($title) ?> chart"></canvas></div>
            <details>
                <summary>Show data</summary>
                <table class="data-table">
                    <thead><tr><th scope="col"><?= e(ucfirst($param)) ?></th><th scope="col">Tasks</th></tr></thead>
                    <tbody>
                        <?php foreach ($charts[$key] as $row): ?>
                            <tr>
                                <td>
                                    <?php if ($row['id'] !== null): ?>
                                        <a href="index.php?view=all&amp;<?= e($param) ?>=<?= (int)$row['id'] ?>"><?= e($row['label']) ?></a>
                                    <?php else: ?>
                                        <?= e($row['label']) ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        </figure>
    <?php endforeach; ?>
    <figure class="panel chart-card chart-wide">
        <figcaption><h2>Tasks created and completed per month</h2></figcaption>
        <div class="chart-box"><canvas id="chart-monthly" role="img" aria-label="Line chart of tasks created and completed per month"></canvas></div>
        <details>
            <summary>Show data</summary>
            <table class="data-table">
                <thead><tr><th scope="col">Month</th><th scope="col">Created</th><th scope="col">Completed</th></tr></thead>
                <tbody>
                    <?php foreach ($charts['monthly'] as $row): ?>
                        <tr><td><?= e($row['label']) ?></td><td><?= $row['created'] ?></td><td><?= $row['completed'] ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    </figure>
</div>

<section class="panel" aria-labelledby="matrix-title">
    <h2 id="matrix-title">Category × status report</h2>
    <div class="table-wrap">
        <table class="data-table matrix">
            <thead>
                <tr>
                    <th scope="col">Category</th>
                    <th scope="col">Pending</th>
                    <th scope="col">In progress</th>
                    <th scope="col">Completed</th>
                    <th scope="col">Cancelled</th>
                    <th scope="col">Total</th>
                    <th scope="col">Avg. progress</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($matrix as $row): ?>
                    <tr>
                        <th scope="row"><?= e($row['label']) ?></th>
                        <td><?= $row['pending'] ?></td>
                        <td><?= $row['inProgress'] ?></td>
                        <td><?= $row['completed'] ?></td>
                        <td><?= $row['cancelled'] ?></td>
                        <td><strong><?= $row['total'] ?></strong></td>
                        <td><?= (int)$row['avgProgress'] ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>


<script type="application/json" id="stats-data"><?= json_encode($charts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
</div>
<aside class="sidebar" aria-label="Report filters">
<details class="panel filter-panel no-print" open data-collapse-mobile>
    <summary class="filter-summary"><h2 id="sf-title">Filter</h2><?php if ($hasFilters): ?><span class="filter-on">Filters on</span><?php endif; ?><svg class="nav-icon chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
<form class="side-form" method="get" action="stats.php" aria-label="Filter statistics">
    <div class="field">
        <label for="s-from">Created from</label>
        <input type="date" id="s-from" name="from" value="<?= e($f['from']) ?>">
    </div>
    <div class="field">
        <label for="s-to">Created to</label>
        <input type="date" id="s-to" name="to" value="<?= e($f['to']) ?>">
    </div>
    <div class="field">
        <label for="s-category">Category</label>
        <select id="s-category" name="category"><?= options($categories, $f['category'], 'All') ?></select>
    </div>
    <div class="field">
        <label for="s-status">Status</label>
        <select id="s-status" name="status"><?= options($statuses, $f['status'], 'All') ?></select>
    </div>
    <div class="field">
        <label for="s-priority">Priority</label>
        <select id="s-priority" name="priority"><?= options($priorities, $f['priority'], 'All') ?></select>
    </div>
    <div class="field-buttons">
        <button type="submit" class="btn btn-primary btn-block">Apply</button>
        <?php if ($hasFilters): ?><a class="btn" href="stats.php">Reset</a><?php endif; ?>
    </div>
</form>
</details>
</aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
