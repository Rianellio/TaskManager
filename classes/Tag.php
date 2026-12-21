<?php
final class Tag
{
    public const MAX_LENGTH = 30;
    public const MAX_PER_TASK = 10;

    public function __construct(
        public int $id,
        public string $name,
        public int $taskCount = 0
    ) {
    }

    public static function all(): array
    {
        $rows = Database::get()->query(
            'SELECT g.idTag, g.name, COUNT(tt.idTask) AS total
             FROM tags g
             LEFT JOIN task_tags tt ON tt.idTag = g.idTag
             GROUP BY g.idTag, g.name
             ORDER BY g.name'
        )->fetchAll();
        return array_map(fn(array $r) => new self((int)$r['idTag'], $r['name'], (int)$r['total']), $rows);
    }

    public static function normalize(string $name): string
    {
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', ltrim(trim($name), '#'))));
    }

    public static function parse(string $raw): array
    {
        $names = [];
        foreach (explode(',', $raw) as $part) {
            $name = self::normalize($part);
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }
        return $names;
    }

    public static function validateList(array $names): ?string
    {
        if (count($names) > self::MAX_PER_TASK) {
            return 'Use at most ' . self::MAX_PER_TASK . ' tags.';
        }
        foreach ($names as $name) {
            if (mb_strlen($name) > self::MAX_LENGTH) {
                return 'Each tag must be ' . self::MAX_LENGTH . ' characters or fewer.';
            }
        }
        return null;
    }

    public static function namesForTask(int $taskId): array
    {
        $st = Database::get()->prepare(
            'SELECT g.name FROM task_tags tt JOIN tags g ON g.idTag = tt.idTag WHERE tt.idTask = ? ORDER BY g.name'
        );
        $st->execute([$taskId]);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function syncTask(int $taskId, array $names): void
    {
        $db = Database::get();
        $db->prepare('DELETE FROM task_tags WHERE idTask = ?')->execute([$taskId]);
        $find = $db->prepare('SELECT idTag FROM tags WHERE name = ?');
        $insert = $db->prepare('INSERT INTO tags (name) VALUES (?)');
        $link = $db->prepare('INSERT INTO task_tags (idTask, idTag) VALUES (?, ?)');
        foreach ($names as $name) {
            $find->execute([$name]);
            $tagId = $find->fetchColumn();
            if ($tagId === false) {
                $insert->execute([$name]);
                $tagId = $db->lastInsertId();
            }
            $link->execute([$taskId, (int)$tagId]);
        }
    }

    public static function create(string $raw): ?string
    {
        $name = self::normalize($raw);
        if ($name === '') {
            return 'Tag name is required.';
        }
        if (mb_strlen($name) > self::MAX_LENGTH) {
            return 'Tag name must be ' . self::MAX_LENGTH . ' characters or fewer.';
        }
        if (str_contains($name, ',')) {
            return 'Tag name cannot contain a comma.';
        }
        $st = Database::get()->prepare('SELECT 1 FROM tags WHERE name = ?');
        $st->execute([$name]);
        if ($st->fetchColumn()) {
            return 'This tag already exists.';
        }
        Database::get()->prepare('INSERT INTO tags (name) VALUES (?)')->execute([$name]);
        return null;
    }

    public static function delete(int $id): bool
    {
        $st = Database::get()->prepare('DELETE FROM tags WHERE idTag = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }
}
