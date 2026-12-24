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
            <p class="muted">Task #<?= $task->id ?></p>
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

<form class="task-form layout" method="post" action="task.php<?= $isEdit ? '?id=' . $task->id : '' ?>" novalidate>
    <?= csrf_field() ?>
    <section class="panel" aria-labelledby="main-title">
        <h2 id="main-title">Task</h2>
        <div class="form-grid">
            <div class="field">
                <label for="title">Title <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="title" name="title" maxlength="255" required value="<?= e($task->title) ?>"<?= invalid_attr($errors, 'title') ?>>
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="field">
                <label for="description">Description <span class="hint">(optional)</span></label>
                <textarea id="description" name="description" rows="7" maxlength="2000"<?= invalid_attr($errors, 'description') ?>><?= e($task->description) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="field">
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
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create task' ?></button>
            <a class="btn" href="index.php">Cancel</a>
        </div>
    </section>

    <aside class="sidebar">
        <section class="panel" aria-labelledby="props-title">
            <h2 id="props-title">Properties</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="status">Status <span class="req" aria-hidden="true">*</span></label>
                    <select id="status" name="status" required<?= invalid_attr($errors, 'status') ?>><?= options($statuses, $task->statusId) ?></select>
                    <?= field_error($errors, 'status') ?>
                </div>
                <div class="field">
                    <label for="priority">Priority <span class="req" aria-hidden="true">*</span></label>
                    <select id="priority" name="priority" required<?= invalid_attr($errors, 'priority') ?>><?= options($priorities, $task->priorityId) ?></select>
                    <?= field_error($errors, 'priority') ?>
                </div>
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category"<?= invalid_attr($errors, 'category') ?>><?= options($categories, $task->categoryId, 'No category') ?></select>
                    <?= field_error($errors, 'category') ?>
                </div>
                <div class="field">
                    <label for="dueDate">Due date <span class="hint">(optional)</span></label>
                    <input type="date" id="dueDate" name="dueDate" value="<?= e($task->dueDate) ?>"<?= $isEdit ? '' : ' min="' . date('Y-m-d') . '"' ?><?= invalid_attr($errors, 'dueDate') ?>>
                    <?= field_error($errors, 'dueDate') ?>
                </div>
                <div class="field">
                    <label for="progress">Progress: <output id="progress-out" for="progress"><?= max(0, $task->progress) ?>%</output></label>
                    <input type="range" id="progress" name="progress" min="0" max="100" step="5" value="<?= max(0, min(100, $task->progress)) ?>"<?= invalid_attr($errors, 'progress') ?>>
                    <?= field_error($errors, 'progress') ?>
                </div>
                <fieldset class="field color-field"<?= isset($errors['color']) ? ' aria-describedby="err-color"' : '' ?>>
                    <legend>Colour <span class="hint">(optional)</span></legend>
                    <div class="swatches">
                        <label class="swatch-option"><input type="radio" name="color" value=""<?= $task->color === null ? ' checked' : '' ?>><span class="swatch-dot"></span><span class="swatch-name">None</span></label>
                        <?php foreach (Task::COLORS as $key => $name): ?>
                            <label class="swatch-option"><input type="radio" name="color" value="<?= $key ?>"<?= $task->color === $key ? ' checked' : '' ?>><span class="swatch-dot color-<?= $key ?>"></span><span class="swatch-name"><?= $name ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <?= field_error($errors, 'color') ?>
                </fieldset>
            </div>
        </section>
        <?php if ($isEdit): ?>
        <section class="panel" aria-labelledby="history-title">
            <h2 id="history-title">History</h2>
            <dl class="facts">
                <div><dt>Created</dt><dd><?= e(date('j M Y, H:i', strtotime($task->creationDate))) ?></dd></div>
                <div><dt>Last changed</dt><dd><?= e(date('j M Y, H:i', strtotime($task->updatedAt))) ?></dd></div>
                <div><dt>Completed</dt><dd><?= $task->completedAt ? e(date('j M Y, H:i', strtotime($task->completedAt))) : '—' ?></dd></div>
            </dl>
        </section>
        <?php endif; ?>
    </aside>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
