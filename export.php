<?php
require __DIR__ . '/includes/bootstrap.php';

$filters = $_SESSION['filters'] ?? Task::normalizeFilters([]);
$rows = Task::search($filters);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="tasks-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['ID', 'Title', 'Description', 'Category', 'Priority', 'Status', 'Progress (%)', 'Colour', 'Due date', 'Created', 'Last modified', 'Completed', 'Tags', 'Archived'], ',', '"', '');
foreach ($rows as $r) {
    fputcsv($out, array_map('csv_safe', [
        $r['idTask'],
        $r['title'],
        $r['description'] ?? '',
        $r['category'] ?? '',
        $r['priority'],
        $r['status'],
        $r['progress'],
        $r['color'] ?? '',
        $r['dueDate'] ?? '',
        $r['creationDate'],
        $r['updatedAt'],
        $r['completedAt'] ?? '',
        str_replace(',', ', ', (string)$r['tags']),
        $r['archived'] ? 'yes' : 'no',
    ]), ',', '"', '');
}
fclose($out);
