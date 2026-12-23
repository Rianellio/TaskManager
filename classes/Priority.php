<?php
final class Priority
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
            'SELECT p.idPriority, p.priority, COUNT(t.idTask) AS total
             FROM priorities p
             LEFT JOIN tasks t ON t.idPriority = p.idPriority AND t.archived = 0
             GROUP BY p.idPriority, p.priority
             ORDER BY p.idPriority'
        )->fetchAll();
        return array_map(fn(array $r) => new self((int)$r['idPriority'], $r['priority'], (int)$r['total']), $rows);
    }

    public static function exists(int $id): bool
    {
        $st = Database::get()->prepare('SELECT 1 FROM priorities WHERE idPriority = ?');
        $st->bindValue(1, $id, PDO::PARAM_INT);
        $st->execute();
        return (bool)$st->fetchColumn();
    }
}
