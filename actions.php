<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$id = int_or_null($_POST['id'] ?? null);
$action = input_str($_POST, 'action');

if ($id === null || !Task::exists($id)) {
    flash('error', 'Task not found.');
    redirect('index.php');
}

switch ($action) {
    case 'status':
        $statusId = int_or_null($_POST['status'] ?? null);
        if ($statusId !== null && Task::changeStatus($id, $statusId)) {
            flash('success', 'Status updated.');
        } else {
            flash('error', 'Invalid status.');
        }
        break;
    case 'color':
        $color = input_str($_POST, 'color');
        if (Task::setColor($id, $color === '' ? null : $color)) {
            flash('success', $color === '' ? 'Colour removed.' : 'Colour set to ' . strtolower(Task::COLORS[$color]) . '.');
        } else {
            flash('error', 'Invalid colour.');
        }
        break;
    case 'archive':
        if (Task::setArchived($id, true)) {
            flash('success', 'Task archived. You can find it with "Show: Archived".');
        } else {
            flash('error', 'Only completed or cancelled tasks can be archived.');
        }
        break;
    case 'unarchive':
        if (Task::setArchived($id, false)) {
            flash('success', 'Task restored.');
        } else {
            flash('error', 'This task is not archived.');
        }
        break;
    case 'delete':
        if (Task::delete($id)) {
            flash('success', 'Task deleted.');
        } else {
            flash('error', 'The task could not be deleted.');
        }
        break;
    default:
        flash('error', 'Unknown action.');
}

redirect('index.php');
