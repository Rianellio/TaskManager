<?php
final class Status
{
    public const PENDING = 1;
    public const IN_PROGRESS = 2;
    public const COMPLETED = 3;
    public const CANCELLED = 4;
    public const OPEN = [self::PENDING, self::IN_PROGRESS];
    public const FINISHED = [self::COMPLETED, self::CANCELLED];

    public function __construct(
        public int $id,
        public string $name,
        public int $taskCount = 0
    ) {
    }

    public static function all(): array
    {
        $rows = Database::get()->query(
            'SELECT s.idStatus, s.status, COUNT(t.idTask) AS total
             FROM statuses s
             LEFT JOIN tasks t ON t.idStatus = s.idStatus AND t.archived = 0
             GROUP BY s.idStatus, s.status
             ORDER BY s.idStatus'
        )->fetchAll();
        return array_map(fn(array $r) => new self((int)$r['idStatus'], $r['status'], (int)$r['total']), $rows);
    }

    public static function exists(int $id): bool
    {
        $st = Database::get()->prepare('SELECT 1 FROM statuses WHERE idStatus = ?');
        $st->bindValue(1, $id, PDO::PARAM_INT);
        $st->execute();
        return (bool)$st->fetchColumn();
    }

    public static function isOpen(int $id): bool
    {
        return in_array($id, self::OPEN, true);
    }
}
