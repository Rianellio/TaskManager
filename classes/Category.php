<?php
final class Category
{
    public function __construct(
        public int $id,
        public string $name,
        public int $taskCount = 0
    ) {
    }

    public static function all(): array
    {
        $rows = Database::get()->query(
            'SELECT c.idCategory, c.name, COUNT(t.idTask) AS total
             FROM categories c
             LEFT JOIN tasks t ON t.idCategory = c.idCategory AND t.archived = 0
             GROUP BY c.idCategory, c.name
             ORDER BY c.name'
        )->fetchAll();
        return array_map(fn(array $r) => new self((int)$r['idCategory'], $r['name'], (int)$r['total']), $rows);
    }

    public static function exists(int $id): bool
    {
        $st = Database::get()->prepare('SELECT 1 FROM categories WHERE idCategory = ?');
        $st->execute([$id]);
        return (bool)$st->fetchColumn();
    }

    public static function validateName(string $name, ?int $ignoreId = null): ?string
    {
        $length = mb_strlen($name);
        if ($length === 0) {
            return 'Category name is required.';
        }
        if ($length > 50) {
            return 'Category name must be 50 characters or fewer.';
        }
        $st = Database::get()->prepare('SELECT idCategory FROM categories WHERE name = ?');
        $st->execute([$name]);
        $existing = $st->fetchColumn();
        if ($existing !== false && (int)$existing !== $ignoreId) {
            return 'A category with this name already exists.';
        }
        return null;
    }

    public static function create(string $name): ?string
    {
        $error = self::validateName($name);
        if ($error === null) {
            Database::get()->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        }
        return $error;
    }

    public static function rename(int $id, string $name): ?string
    {
        if (!self::exists($id)) {
            return 'Category not found.';
        }
        $error = self::validateName($name, $id);
        if ($error === null) {
            Database::get()->prepare('UPDATE categories SET name = ? WHERE idCategory = ?')->execute([$name, $id]);
        }
        return $error;
    }

    public static function delete(int $id): bool
    {
        $st = Database::get()->prepare('DELETE FROM categories WHERE idCategory = ?');
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }
}
