<?php
require __DIR__ . '/includes/bootstrap.php';

$id = int_or_null($_GET['id'] ?? null);
$task = $id !== null ? Task::find($id) : new Task();
if ($task === null) {
    flash('error', 'Task not found.');
    redirect('index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $task->fill($_POST);
    $errors = $task->validate();
    if (!$errors) {
        $isNew = $task->id === null;
        $task->save();
        flash('success', $isNew ? 'Task "' . $task->title . '" created.' : 'Task "' . $task->title . '" updated.');
        redirect('index.php');
    }
}

$statuses = Status::all();
$priorities = Priority::all();
$categories = Category::all();
$allTags = Tag::all();
$isEdit = $task->id !== null;

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="err-' . $field . '">' . e($errors[$field]) . '</p>' : '';
}

function invalid_attr(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . $field . '"' : '';
}

$pageTitle = $isEdit ? 'Edit task' : 'New task';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit task' : 'New task' ?></h1>
        <?php if ($isEdit): ?>
            <p class="muted">Created <?= e(date('j M Y, H:i', strtotime($task->creationDate))) ?>. Last changed <?= e(date('j M Y, H:i', strtotime($task->updatedAt))) ?>.<?= $task->completedAt ? ' Completed ' . e(date('j M Y, H:i', strtotime($task->completedAt))) . '.' : '' ?></p>
        <?php endif; ?>
    </div>
    <a class="btn" href="index.php">Back to dashboard</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-error" role="alert">
        <p><strong>The task was not saved. Fix these fields:</strong></p>
        <ul>
            <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="panel task-form" method="post" action="task.php<?= $isEdit ? '?id=' . $task->id : '' ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-hero">
        <div class="field">
            <label for="title">Title <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="title" name="title" maxlength="255" required value="<?= e($task->title) ?>"<?= invalid_attr($errors, 'title') ?>>
            <?= field_error($errors, 'title') ?>
        </div>
        <div class="field span-2">
            <label for="description">Description <span class="hint">(optional)</span></label>
            <textarea id="description" name="description" rows="4" maxlength="2000"<?= invalid_attr($errors, 'description') ?>><?= e($task->description) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>
    </div>
    <div class="form-body">
    <div class="form-grid">
        <fieldset class="field span-2 chip-field"<?= isset($errors['category']) ? ' aria-describedby="err-category"' : '' ?>>
            <legend>Category</legend>
            <div class="chips">
                <label class="chip"><input type="radio" name="category" value=""<?= $task->categoryId === null ? ' checked' : '' ?>><span>None</span></label>
                <?php foreach ($categories as $c): ?>
                    <label class="chip"><input type="radio" name="category" value="<?= (int)$c->id ?>"<?= $c->id === $task->categoryId ? ' checked' : '' ?>><span><?= e($c->name) ?></span></label>
                <?php endforeach; ?>
            </div>
            <?= field_error($errors, 'category') ?>
        </fieldset>
        <div class="field">
            <label for="priority">Priority <span class="req" aria-hidden="true">*</span></label>
            <select id="priority" name="priority" required<?= invalid_attr($errors, 'priority') ?>><?= options($priorities, $task->priorityId) ?></select>
            <?= field_error($errors, 'priority') ?>
        </div>
        <div class="field">
            <label for="status">Status <span class="req" aria-hidden="true">*</span></label>
            <select id="status" name="status" required<?= invalid_attr($errors, 'status') ?>><?= options($statuses, $task->statusId) ?></select>
            <?= field_error($errors, 'status') ?>
        </div>
        <div class="field">
            <label for="dueDate">Due date <span class="hint">(optional)</span></label>
            <input type="date" id="dueDate" name="dueDate" value="<?= e($task->dueDate) ?>"<?= $isEdit ? '' : ' min="' . date('Y-m-d') . '"' ?><?= invalid_attr($errors, 'dueDate') ?>>
            <?= field_error($errors, 'dueDate') ?>
        </div>
        <div class="field span-2">
            <label for="progress">Progress: <output id="progress-out" for="progress"><?= max(0, $task->progress) ?>%</output></label>
            <input type="range" id="progress" name="progress" min="0" max="100" step="5" value="<?= max(0, min(100, $task->progress)) ?>"<?= invalid_attr($errors, 'progress') ?>>
            <?= field_error($errors, 'progress') ?>
        </div>
        <div class="field span-2">
            <label for="tags">Tags <span class="hint">(comma-separated, e.g. urgent, exam)</span></label>
            <input type="text" id="tags" name="tags" value="<?= e(implode(', ', $task->tags)) ?>" autocomplete="off"<?= invalid_attr($errors, 'tags') ?>>
            <?= field_error($errors, 'tags') ?>
            <?php if ($allTags): ?>
                <p class="tag-suggestions" aria-label="Existing tags">
                    <?php foreach ($allTags as $tag): ?>
                        <button type="button" class="tag tag-button" data-add-tag="<?= e($tag->name) ?>">#<?= e($tag->name) ?></button>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-wide"><?= $isEdit ? 'Save changes' : 'Create task' ?></button>
        <a class="btn" href="index.php">Cancel</a>
    </div>
    </div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
