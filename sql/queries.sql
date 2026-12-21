SELECT s.status AS Status, COUNT(t.idTask) AS Total
FROM statuses s
LEFT JOIN tasks t ON t.idStatus = s.idStatus AND t.archived = 0
GROUP BY s.idStatus, s.status
ORDER BY s.idStatus;

SELECT t.idTask, t.title, t.dueDate, p.priority AS Priority, s.status AS Status
FROM tasks t
JOIN priorities p ON p.idPriority = t.idPriority
JOIN statuses s ON s.idStatus = t.idStatus
WHERE t.archived = 0
  AND t.dueDate < CURDATE()
  AND t.idStatus IN (1, 2)
ORDER BY t.dueDate;

SELECT t.idTask, t.title, c.name AS Category, p.priority AS Priority, s.status AS Status,
       (SELECT GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ')
        FROM task_tags tt JOIN tags g ON g.idTag = tt.idTag
        WHERE tt.idTask = t.idTask) AS Tags
FROM tasks t
JOIN priorities p ON p.idPriority = t.idPriority
JOIN statuses s ON s.idStatus = t.idStatus
LEFT JOIN categories c ON c.idCategory = t.idCategory
ORDER BY t.dueDate IS NULL, t.dueDate;

SELECT g.name AS Tag, COUNT(*) AS Total
FROM tags g
JOIN task_tags tt ON tt.idTag = g.idTag
GROUP BY g.idTag, g.name
ORDER BY Total DESC;

SELECT COALESCE(c.name, 'Uncategorized') AS Category,
       SUM(t.idStatus = 1) AS Pending,
       SUM(t.idStatus = 2) AS InProgress,
       SUM(t.idStatus = 3) AS Completed,
       SUM(t.idStatus = 4) AS Cancelled,
       COUNT(*) AS Total
FROM tasks t
LEFT JOIN categories c ON c.idCategory = t.idCategory
GROUP BY c.idCategory, c.name
ORDER BY Total DESC;

SELECT DATE_FORMAT(completedAt, '%Y-%m') AS Month, COUNT(*) AS Completed
FROM tasks
WHERE completedAt IS NOT NULL
GROUP BY Month
ORDER BY Month;

SELECT ROUND(100 * SUM(idStatus = 3) / NULLIF(COUNT(*) - SUM(idStatus = 4), 0)) AS CompletionRate
FROM tasks;
