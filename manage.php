<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = input_str($_POST, 'action');
    $id = int_or_null($_POST['id'] ?? null);
    $name = input_str($_POST, 'name');
    $error = null;
    switch ($action) {
        case 'add_category':
            $error = Category::create($name);
            $success = 'Category "' . $name . '" added.';
            break;
        case 'rename_category':
            $error = $id === null ? 'Category not found.' : Category::rename($id, $name);
            $success = 'Category renamed to "' . $name . '".';
            break;
        case 'delete_category':
            $error = $id !== null && Category::delete($id) ? null : 'Category not found.';
            $success = 'Category deleted. Its tasks are now uncategorized.';
            break;
        case 'add_tag':
            $error = Tag::create($name);
            $success = 'Tag "' . Tag::normalize($name) . '" added.';
            break;
        case 'delete_tag':
            $error = $id !== null && Tag::delete($id) ? null : 'Tag not found.';
            $success = 'Tag deleted.';
            break;
        default:
            $error = 'Unknown action.';
            $success = '';
    }
    flash($error === null ? 'success' : 'error', $error ?? $success);
    redirect('manage.php');
}

$categories = Category::all();
$tags = Tag::all();

$pageTitle = 'Categories & tags';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Categories &amp; tags</h1>
        <p class="muted">A task belongs to one category (one-to-many) and can have many tags, while a tag can label many tasks (many-to-many).</p>
    </div>
</div>

<div class="grid-2">
    <section class="panel" aria-labelledby="cat-title">
        <h2 id="cat-title">Categories</h2>
        <form class="add-form" method="post" action="manage.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <label class="sr-only" for="new-category">New category name</label>
            <input type="text" id="new-category" name="name" maxlength="50" required placeholder="New category">
            <button type="submit" class="btn btn-primary">Add</button>
        </form>
        <?php if (!$categories): ?>
            <p class="muted">No category yet.</p>
        <?php else: ?>
        <ul class="manage-list">
            <?php foreach ($categories as $c): ?>
                <li>
                    <form class="rename-form" method="post" action="manage.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename_category">
                        <input type="hidden" name="id" value="<?= $c->id ?>">
                        <label class="sr-only" for="cat-<?= $c->id ?>">Name of category <?= e($c->name) ?></label>
                        <input type="text" id="cat-<?= $c->id ?>" name="name" maxlength="50" required value="<?= e($c->name) ?>">
                        <button type="submit" class="btn btn-small">Rename</button>
                    </form>
                    <a class="count-link" href="index.php?category=<?= $c->id ?>"><?= $c->taskCount ?> <?= $c->taskCount === 1 ? 'task' : 'tasks' ?></a>
                    <form method="post" action="manage.php" class="inline-form" data-confirm="Delete the category &quot;<?= e($c->name) ?>&quot;? Its tasks will become uncategorized.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= $c->id ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="tag-title">
        <h2 id="tag-title">Tags</h2>
        <form class="add-form" method="post" action="manage.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_tag">
            <label class="sr-only" for="new-tag">New tag name</label>
            <input type="text" id="new-tag" name="name" maxlength="<?= Tag::MAX_LENGTH ?>" required placeholder="New tag">
            <button type="submit" class="btn btn-primary">Add</button>
        </form>
        <?php if (!$tags): ?>
            <p class="muted">No tag yet.</p>
        <?php else: ?>
        <ul class="manage-list">
            <?php foreach ($tags as $tag): ?>
                <li>
                    <span class="tag">#<?= e($tag->name) ?></span>
                    <a class="count-link" href="index.php?tag=<?= $tag->id ?>&amp;view=all"><?= $tag->taskCount ?> <?= $tag->taskCount === 1 ? 'task' : 'tasks' ?></a>
                    <form method="post" action="manage.php" class="inline-form" data-confirm="Delete the tag &quot;<?= e($tag->name) ?>&quot;? It will be removed from all tasks.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_tag">
                        <input type="hidden" name="id" value="<?= $tag->id ?>">
                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
