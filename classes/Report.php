<?php
final class Report
{
    private array $conditions = [];
    private array $params = [];

    public function __construct(array $filters, bool $includeArchived = true)
    {
        if (!$includeArchived) {
            $this->conditions[] = 't.archived = 0';
        }
        if (!empty($filters['from'])) {
            $this->conditions[] = 't.creationDate >= :from';
            $this->params['from'] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $this->conditions[] = 't.creationDate <= :to';
            $this->params['to'] = $filters['to'] . ' 23:59:59';
        }
        foreach (['category' => 't.idCategory', 'status' => 't.idStatus', 'priority' => 't.idPriority'] as $key => $column) {
            if (!empty($filters[$key])) {
                $this->conditions[] = "$column = :$key";
                $this->params[$key] = $filters[$key];
            }
        }
    }

    public static function normalizeFilters(array $in): array
    {
        $from = valid_date(input_str($in, 'from'));
        $to = valid_date(input_str($in, 'to'));
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [
            'from' => $from,
            'to' => $to,
            'category' => int_or_null($in['category'] ?? null),
            'status' => int_or_null($in['status'] ?? null),
            'priority' => int_or_null($in['priority'] ?? null),
        ];
    }

    private function where(string ...$extra): string
    {
        $all = array_merge($this->conditions, $extra);
        return $all ? 'WHERE ' . implode(' AND ', $all) : '';
    }

    private function rows(string $sql): array
    {
        $st = Database::get()->prepare($sql);
        Database::bind($st, $this->params)->execute();
        return array_map(function (array $row): array {
            foreach ($row as $key => $value) {
                if ($key !== 'label' && $key !== 'month' && $value !== null && is_numeric($value)) {
                    $row[$key] = (int)$value;
                }
            }
            return $row;
        }, $st->fetchAll());
    }

    public function summary(): array
    {
        $open = implode(',', Status::OPEN);
        $row = $this->rows(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(t.idStatus = ' . Status::COMPLETED . '), 0) AS completed,
                    COALESCE(SUM(t.idStatus = ' . Status::CANCELLED . '), 0) AS cancelled,
                    COALESCE(SUM(t.idStatus IN (' . $open . ')), 0) AS open,
                    COALESCE(SUM(t.dueDate < CURDATE() AND t.idStatus IN (' . $open . ')), 0) AS overdue,
                    COALESCE(ROUND(AVG(t.progress)), 0) AS avgProgress
             FROM tasks t ' . $this->where()
        )[0];
        $base = $row['total'] - $row['cancelled'];
        $row['rate'] = $base > 0 ? (int)round($row['completed'] * 100 / $base) : 0;
        return $row;
    }

    public function byStatus(): array
    {
        return $this->rows(
            'SELECT s.idStatus AS id, s.status AS label, COUNT(t.idTask) AS total
             FROM statuses s
             LEFT JOIN (SELECT t.idTask, t.idStatus FROM tasks t ' . $this->where() . ') t ON t.idStatus = s.idStatus
             GROUP BY s.idStatus, s.status
             ORDER BY s.idStatus'
        );
    }

    public function byPriority(): array
    {
        return $this->rows(
            'SELECT p.idPriority AS id, p.priority AS label, COUNT(t.idTask) AS total
             FROM priorities p
             LEFT JOIN (SELECT t.idTask, t.idPriority FROM tasks t ' . $this->where() . ') t ON t.idPriority = p.idPriority
             GROUP BY p.idPriority, p.priority
             ORDER BY p.idPriority'
        );
    }

    public function byCategory(): array
    {
        return $this->rows(
            "SELECT c.idCategory AS id, COALESCE(c.name, 'Uncategorized') AS label, COUNT(*) AS total
             FROM tasks t
             LEFT JOIN categories c ON c.idCategory = t.idCategory
             {$this->where()}
             GROUP BY c.idCategory, c.name
             ORDER BY total DESC, label"
        );
    }

    public function byTag(): array
    {
        return $this->rows(
            "SELECT g.idTag AS id, g.name AS label, COUNT(*) AS total
             FROM tasks t
             JOIN task_tags tt ON tt.idTask = t.idTask
             JOIN tags g ON g.idTag = tt.idTag
             {$this->where()}
             GROUP BY g.idTag, g.name
             ORDER BY total DESC, label
             LIMIT 10"
        );
    }

    public function categoryStatusMatrix(): array
    {
        return $this->rows(
            "SELECT c.idCategory AS id, COALESCE(c.name, 'Uncategorized') AS label,
                    SUM(t.idStatus = " . Status::PENDING . ") AS pending,
                    SUM(t.idStatus = " . Status::IN_PROGRESS . ") AS inProgress,
                    SUM(t.idStatus = " . Status::COMPLETED . ") AS completed,
                    SUM(t.idStatus = " . Status::CANCELLED . ") AS cancelled,
                    COUNT(*) AS total,
                    ROUND(AVG(t.progress)) AS avgProgress
             FROM tasks t
             LEFT JOIN categories c ON c.idCategory = t.idCategory
             {$this->where()}
             GROUP BY c.idCategory, c.name
             ORDER BY total DESC, label"
        );
    }

    public function monthly(): array
    {
        $created = $this->rows(
            "SELECT DATE_FORMAT(t.creationDate, '%Y-%m') AS month, COUNT(*) AS total
             FROM tasks t {$this->where()}
             GROUP BY month ORDER BY month"
        );
        $completed = $this->rows(
            "SELECT DATE_FORMAT(t.completedAt, '%Y-%m') AS month, COUNT(*) AS total
             FROM tasks t {$this->where('t.completedAt IS NOT NULL')}
             GROUP BY month ORDER BY month"
        );
        $months = [];
        foreach ($created as $r) {
            $months[$r['month']]['created'] = $r['total'];
        }
        foreach ($completed as $r) {
            $months[$r['month']]['completed'] = $r['total'];
        }
        if (!$months) {
            return [];
        }
        ksort($months);
        $result = [];
        $cursor = new DateTime(array_key_first($months) . '-01');
        $end = new DateTime(array_key_last($months) . '-01');
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m');
            $result[] = [
                'month' => $key,
                'label' => $cursor->format('M Y'),
                'created' => $months[$key]['created'] ?? 0,
                'completed' => $months[$key]['completed'] ?? 0,
            ];
            $cursor->modify('+1 month');
        }
        return $result;
    }
}
