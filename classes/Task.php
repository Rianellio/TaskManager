<?php
final class Task
{
    public const SORTS = [
        'title' => 't.title {dir}',
        'category' => 'c.name IS NULL, c.name {dir}',
        'priority' => 't.idPriority {dir}',
        'due' => 't.dueDate IS NULL, t.dueDate {dir}',
        'progress' => 't.progress {dir}',
        'status' => 't.idStatus {dir}',
        'created' => 't.creationDate {dir}',
        'updated' => 't.updatedAt {dir}',
        'color' => 't.color IS NULL, FIELD(t.color, \'red\', \'orange\', \'yellow\', \'green\', \'teal\', \'blue\', \'violet\', \'gray\') {dir}',
    ];

    public const COLORS = [
        'red' => 'Red',
        'orange' => 'Orange',
        'yellow' => 'Yellow',
        'green' => 'Green',
        'teal' => 'Teal',
        'blue' => 'Blue',
        'violet' => 'Violet',
        'gray' => 'Gray',
    ];

    private const SELECT = 'SELECT t.idTask, t.title, t.description, t.dueDate, t.progress, t.color, t.archived,
            t.creationDate, t.updatedAt, t.completedAt, t.idStatus, s.status, t.idPriority, p.priority,
            t.idCategory, c.name AS category,
            (SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR \',\')
             FROM task_tags tt JOIN tags g ON g.idTag = tt.idTag
             WHERE tt.idTask = t.idTask) AS tags
        FROM tasks t
        JOIN statuses s ON s.idStatus = t.idStatus
        JOIN priorities p ON p.idPriority = t.idPriority
        LEFT JOIN categories c ON c.idCategory = t.idCategory';

    public ?int $id = null;
    public string $title = '';
    public ?string $description = null;
    public ?string $dueDate = null;
    public int $progress = 0;
    public ?string $color = null;
    public int $priorityId = 2;
    public int $statusId = Status::PENDING;
    public ?int $categoryId = null;
    public bool $archived = false;
    public ?string $creationDate = null;
    public ?string $updatedAt = null;
    public ?string $completedAt = null;
    public array $tags = [];

    public static function find(int $id): ?self
    {
        $st = Database::get()->prepare('SELECT * FROM tasks WHERE idTask = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $task = new self();
        $task->id = (int)$row['idTask'];
        $task->title = $row['title'];
        $task->description = $row['description'];
        $task->dueDate = $row['dueDate'];
        $task->progress = (int)$row['progress'];
        $task->color = $row['color'];
        $task->priorityId = (int)$row['idPriority'];
        $task->statusId = (int)$row['idStatus'];
        $task->categoryId = $row['idCategory'] !== null ? (int)$row['idCategory'] : null;
        $task->archived = (bool)$row['archived'];
        $task->creationDate = $row['creationDate'];
        $task->updatedAt = $row['updatedAt'];
        $task->completedAt = $row['completedAt'];
        $task->tags = Tag::namesForTask($task->id);
        return $task;
    }

    public static function exists(int $id): bool
    {
        $st = Database::get()->prepare('SELECT 1 FROM tasks WHERE idTask = ?');
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    public function fill(array $input): void
    {
        $this->title = input_str($input, 'title');
        $description = input_str($input, 'description');
        $this->description = $description === '' ? null : $description;
        $due = input_str($input, 'dueDate');
        $this->dueDate = $due === '' ? null : $due;
        $this->priorityId = (int)input_str($input, 'priority');
        $this->statusId = (int)input_str($input, 'status');
        $category = (int)input_str($input, 'category');
        $this->categoryId = $category > 0 ? $category : null;
        $progress = input_str($input, 'progress');
        $this->progress = ctype_digit($progress) ? (int)$progress : -1;
        $color = input_str($input, 'color');
        $this->color = $color === '' ? null : $color;
        $this->tags = Tag::parse(input_str($input, 'tags'));
    }

    public function validate(): array
    {
        $errors = [];
        $length = mb_strlen($this->title);
        if ($length === 0) {
            $errors['title'] = 'The task title is required.';
        } elseif ($length > 255) {
            $errors['title'] = 'The title must be 255 characters or fewer.';
        }
        if ($this->description !== null && mb_strlen($this->description) > 2000) {
            $errors['description'] = 'The description must be 2000 characters or fewer.';
        }
        if (!Priority::exists($this->priorityId)) {
            $errors['priority'] = 'Please choose a priority.';
        }
        if (!Status::exists($this->statusId)) {
            $errors['status'] = 'Please choose a status.';
        }
        if ($this->categoryId !== null && !Category::exists($this->categoryId)) {
            $errors['category'] = 'This category does not exist.';
        }
        if ($this->color !== null && !array_key_exists($this->color, self::COLORS)) {
            $errors['color'] = 'Please choose one of the listed colours.';
        }
        if ($this->progress < 0 || $this->progress > 100) {
            $errors['progress'] = 'Progress must be a whole number between 0 and 100.';
        } elseif ($this->progress === 100 && Status::isOpen($this->statusId)) {
            $errors['progress'] = 'A task at 100% must have the status "Completed".';
        }
        if ($this->dueDate !== null) {
            if (valid_date($this->dueDate) === null) {
                $errors['dueDate'] = 'The due date is not a valid date.';
            } else {
                $min = $this->creationDate !== null ? substr($this->creationDate, 0, 10) : date('Y-m-d');
                if ($this->dueDate < $min) {
                    $errors['dueDate'] = $this->id === null
                        ? 'The due date cannot be in the past.'
                        : 'The due date cannot be before the creation date (' . fmt_date($min) . ').';
                }
            }
        }
        $tagError = Tag::validateList($this->tags);
        if ($tagError !== null) {
            $errors['tags'] = $tagError;
        }
        return $errors;
    }

    private function applyBusinessRules(): void
    {
        if ($this->statusId === Status::COMPLETED) {
            $this->progress = 100;
            $this->completedAt ??= date('Y-m-d H:i:s');
        } else {
            $this->completedAt = null;
        }
        if (!in_array($this->statusId, Status::FINISHED, true)) {
            $this->archived = false;
        }
    }

    public function save(): void
    {
        $this->applyBusinessRules();
        $db = Database::get();
        $data = [
            'title' => $this->title,
            'description' => $this->description,
            'dueDate' => $this->dueDate,
            'progress' => $this->progress,
            'color' => $this->color,
            'idPriority' => $this->priorityId,
            'idStatus' => $this->statusId,
            'idCategory' => $this->categoryId,
            'completedAt' => $this->completedAt,
            'archived' => (int)$this->archived,
        ];
        $db->beginTransaction();
        try {
            if ($this->id === null) {
                $db->prepare(
                    'INSERT INTO tasks (title, description, dueDate, progress, color, idPriority, idStatus, idCategory, completedAt, archived)
                     VALUES (:title, :description, :dueDate, :progress, :color, :idPriority, :idStatus, :idCategory, :completedAt, :archived)'
                )->execute($data);
                $this->id = (int)$db->lastInsertId();
            } else {
                $db->prepare(
                    'UPDATE tasks SET title = :title, description = :description, dueDate = :dueDate, progress = :progress, color = :color,
                         idPriority = :idPriority, idStatus = :idStatus, idCategory = :idCategory,
                         completedAt = :completedAt, archived = :archived, updatedAt = NOW()
                     WHERE idTask = :id'
                )->execute($data + ['id' => $this->id]);
            }
            Tag::syncTask($this->id, $this->tags);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function changeStatus(int $id, int $statusId): bool
    {
        if (!Status::exists($statusId)) {
            return false;
        }
        $completed = Status::COMPLETED;
        $pending = Status::PENDING;
        $inProgress = Status::IN_PROGRESS;
        $finished = implode(',', Status::FINISHED);
        $st = Database::get()->prepare(
            "UPDATE tasks SET
                progress = CASE :s1 WHEN $completed THEN 100 WHEN $pending THEN 0 WHEN $inProgress THEN LEAST(progress, 90) ELSE progress END,
                completedAt = CASE WHEN :s2 = $completed THEN COALESCE(completedAt, NOW()) ELSE NULL END,
                archived = CASE WHEN :s3 IN ($finished) THEN archived ELSE 0 END,
                idStatus = :s4,
                updatedAt = NOW()
             WHERE idTask = :id"
        );
        $st->execute(['s1' => $statusId, 's2' => $statusId, 's3' => $statusId, 's4' => $statusId, 'id' => $id]);
        return $st->rowCount() > 0;
    }

    public static function setColor(int $id, ?string $color): bool
    {
        if ($color !== null && !array_key_exists($color, self::COLORS)) {
            return false;
        }
        $st = Database::get()->prepare('UPDATE tasks SET color = ?, updatedAt = NOW() WHERE idTask = ?');
        $st->execute([$color, $id]);
        return true;
    }

    public static function setArchived(int $id, bool $archived): bool
    {
        $finished = implode(',', Status::FINISHED);
        $sql = $archived
            ? "UPDATE tasks SET archived = 1, updatedAt = NOW() WHERE idTask = ? AND archived = 0 AND idStatus IN ($finished)"
            : 'UPDATE tasks SET archived = 0, updatedAt = NOW() WHERE idTask = ? AND archived = 1';
        $st = Database::get()->prepare($sql);
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    public static function delete(int $id): bool
    {
        $st = Database::get()->prepare('DELETE FROM tasks WHERE idTask = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    public static function normalizeFilters(array $in): array
    {
        $sort = input_str($in, 'sort');
        $due = input_str($in, 'due');
        $view = input_str($in, 'view');
        return [
            'q' => mb_substr(input_str($in, 'q'), 0, 100),
            'status' => int_or_null($in['status'] ?? null),
            'priority' => int_or_null($in['priority'] ?? null),
            'category' => int_or_null($in['category'] ?? null),
            'tag' => int_or_null($in['tag'] ?? null),
            'due' => in_array($due, ['overdue', 'week', 'none'], true) ? $due : '',
            'view' => in_array($view, ['archived', 'all'], true) ? $view : 'active',
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'due',
            'dir' => input_str($in, 'dir') === 'desc' ? 'desc' : 'asc',
        ];
    }

    public static function search(array $f): array
    {
        $where = [];
        $params = [];
        if ($f['view'] === 'active') {
            $where[] = 't.archived = 0';
        } elseif ($f['view'] === 'archived') {
            $where[] = 't.archived = 1';
        }
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(t.title LIKE :q1 OR t.description LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        foreach (['status' => 't.idStatus', 'priority' => 't.idPriority', 'category' => 't.idCategory'] as $key => $column) {
            if ($f[$key] !== null) {
                $where[] = "$column = :$key";
                $params[$key] = $f[$key];
            }
        }
        if ($f['tag'] !== null) {
            $where[] = 't.idTask IN (SELECT idTask FROM task_tags WHERE idTag = :tag)';
            $params['tag'] = $f['tag'];
        }
        $open = 't.idStatus IN (' . implode(',', Status::OPEN) . ')';
        if ($f['due'] === 'overdue') {
            $where[] = "t.dueDate < CURDATE() AND $open";
        } elseif ($f['due'] === 'week') {
            $where[] = "t.dueDate BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY AND $open";
        } elseif ($f['due'] === 'none') {
            $where[] = 't.dueDate IS NULL';
        }
        $order = str_replace('{dir}', strtoupper($f['dir']), self::SORTS[$f['sort']]);
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order, t.idTask DESC";
        $st = Database::get()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function overdue(): array
    {
        $open = implode(',', Status::OPEN);
        return Database::get()->query(
            self::SELECT . " WHERE t.archived = 0 AND t.idStatus IN ($open) AND t.dueDate < CURDATE() ORDER BY t.dueDate, t.idPriority"
        )->fetchAll();
    }

    public static function dueWithin(int $days): array
    {
        $open = implode(',', Status::OPEN);
        $st = Database::get()->prepare(
            self::SELECT . " WHERE t.archived = 0 AND t.idStatus IN ($open)
                AND t.dueDate BETWEEN CURDATE() AND CURDATE() + INTERVAL :days DAY
             ORDER BY t.dueDate, t.idPriority"
        );
        $st->execute(['days' => $days]);
        return $st->fetchAll();
    }

    public static function isOverdueRow(array $row): bool
    {
        return $row['dueDate'] !== null && $row['dueDate'] < date('Y-m-d') && Status::isOpen((int)$row['idStatus']);
    }
}
