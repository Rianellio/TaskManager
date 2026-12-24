SET NAMES utf8mb4;

DROP TABLE IF EXISTS task_tags;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS statuses;
DROP TABLE IF EXISTS priorities;

CREATE TABLE priorities (
    idPriority INT PRIMARY KEY,
    priority   VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE statuses (
    idStatus INT PRIMARY KEY,
    status   VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    idCategory INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
    idTag INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
    idTask       INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    description  TEXT NULL,
    creationDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updatedAt    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dueDate      DATE NULL,
    completedAt  DATETIME NULL,
    progress     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    color        VARCHAR(10) NULL,
    archived     TINYINT(1) NOT NULL DEFAULT 0,
    idPriority   INT NOT NULL,
    idStatus     INT NOT NULL,
    idCategory   INT NULL,
    CONSTRAINT chk_progress CHECK (progress BETWEEN 0 AND 100),
    CONSTRAINT chk_color CHECK (color IS NULL OR color IN ('red','orange','yellow','green','teal','blue','violet','gray')),
    CONSTRAINT fk_task_priority FOREIGN KEY (idPriority) REFERENCES priorities(idPriority),
    CONSTRAINT fk_task_status   FOREIGN KEY (idStatus)   REFERENCES statuses(idStatus),
    CONSTRAINT fk_task_category FOREIGN KEY (idCategory) REFERENCES categories(idCategory) ON DELETE SET NULL,
    INDEX idx_task_due (dueDate),
    INDEX idx_task_archived (archived)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE task_tags (
    idTask INT NOT NULL,
    idTag  INT NOT NULL,
    PRIMARY KEY (idTask, idTag),
    CONSTRAINT fk_tt_task FOREIGN KEY (idTask) REFERENCES tasks(idTask) ON DELETE CASCADE,
    CONSTRAINT fk_tt_tag  FOREIGN KEY (idTag)  REFERENCES tags(idTag)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO priorities VALUES
(1, 'High'),
(2, 'Medium'),
(3, 'Low'),
(4, 'Optional'),
(5, 'Later');

INSERT INTO statuses VALUES
(1, 'Pending'),
(2, 'In Progress'),
(3, 'Completed'),
(4, 'Cancelled');

INSERT INTO categories (idCategory, name) VALUES
(1, 'Studies'),
(2, 'Work'),
(3, 'Shopping'),
(4, 'Home'),
(5, 'Health'),
(6, 'Personal');

INSERT INTO tags (idTag, name) VALUES
(1, 'urgent'),
(2, 'exam'),
(3, 'group'),
(4, 'online'),
(5, 'errand'),
(6, 'weekly'),
(7, 'reading');

INSERT INTO tasks (idTask, title, description, creationDate, updatedAt, dueDate, completedAt, progress, archived, idPriority, idStatus, idCategory) VALUES
(1,  'Finish Lab Report',               'Write up results for the chemistry lab experiment',        '2026-04-01 09:00:00', '2026-04-09 18:00:00', '2026-04-10', '2026-04-09 18:00:00', 100, 1, 1, 3, 1),
(2,  'Study for Midterm',               'Review notes and practice problems for math exam',         '2026-04-03 10:00:00', '2026-04-08 08:00:00', '2026-04-08', '2026-04-08 08:00:00', 100, 1, 1, 3, 1),
(3,  'Pick Up Prescription',            'Collect medication from the pharmacy',                     '2026-04-05 12:00:00', '2026-04-06 17:00:00', '2026-04-07', '2026-04-06 17:00:00', 100, 1, 2, 3, 5),
(4,  'Reply to Professor',              'Respond to email about the assignment extension',          '2026-04-08 14:00:00', '2026-04-10 11:00:00', '2026-04-12', '2026-04-10 11:00:00', 100, 0, 1, 3, 1),
(5,  'Study for Finals',                'Review all chapters and past exam papers',                 '2026-05-01 09:00:00', '2026-05-21 20:00:00', '2026-05-22', '2026-05-21 20:00:00', 100, 0, 1, 3, 1),
(6,  'Buy Birthday Gift',               'Get a gift for roommate birthday this weekend',            '2026-05-05 16:00:00', '2026-05-17 10:00:00', '2026-05-18', NULL,                  0,   0, 2, 4, 3),
(7,  'Return Library Books',            'Return borrowed books before the due date',                '2026-04-20 11:00:00', '2026-04-29 15:00:00', '2026-05-01', '2026-04-29 15:00:00', 100, 0, 3, 3, 1),
(8,  'Submit Group Project',            'Upload final presentation slides to the portal',           '2026-05-07 13:00:00', '2026-05-16 23:00:00', '2026-05-16', '2026-05-16 23:00:00', 100, 0, 1, 3, 1),
(9,  'Update CV',                       'Add internship experience and recent coursework',          '2026-05-08 10:00:00', '2026-11-20 19:00:00', '2027-01-10', NULL,                  60,  0, 2, 2, 2),
(10, 'Water Houseplants',               'Water all indoor plants before leaving for the weekend',   '2026-05-09 08:00:00', '2026-05-13 09:00:00', '2026-05-14', '2026-05-13 09:00:00', 100, 0, 4, 3, 4),
(11, 'Back-End Task Manager project',   'PHP + MySQL web application, deployed on Alwaysdata',      '2026-11-20 10:00:00', '2026-11-30 21:00:00', '2026-12-15', NULL,                  70,  0, 1, 2, 1),
(12, 'System Programming PW03',         'Finish the C exercises and test them',                     '2026-11-25 09:00:00', '2026-11-25 09:00:00', '2026-12-05', NULL,                  0,   0, 1, 1, 1),
(13, 'Prepare internship application',  'Motivation letter and portfolio for the summer internship','2026-10-10 15:00:00', '2026-11-15 12:00:00', '2026-11-25', NULL,                  40,  0, 1, 2, 2),
(14, 'Weekly grocery shopping',         'Vegetables, fruit, rice, coffee',                          '2026-11-28 18:00:00', '2026-11-28 18:00:00', '2026-12-02', NULL,                  0,   0, 2, 1, 3),
(15, 'Clean the apartment',             'Kitchen, bathroom and vacuuming',                          '2026-11-27 11:00:00', '2026-11-27 11:00:00', '2026-12-06', NULL,                  0,   0, 3, 1, 4),
(16, 'Dentist appointment',             'Annual check-up at 15:30',                                 '2026-11-15 09:00:00', '2026-11-15 09:00:00', '2026-12-10', NULL,                  0,   0, 2, 1, 5),
(17, 'Read "Clean Code" chapters 1-3',  'Take notes on naming and functions',                       '2026-10-01 20:00:00', '2026-11-22 22:00:00', '2027-01-15', NULL,                  30,  0, 5, 2, 6),
(18, 'Database exam revision',          'Normalization, joins and aggregation exercises',           '2026-11-01 09:00:00', '2026-11-19 21:00:00', '2026-11-20', '2026-11-19 21:00:00', 100, 0, 1, 3, 1),
(19, 'Pay internet bill',               'Monthly subscription payment',                             '2026-11-01 08:00:00', '2026-11-08 12:00:00', '2026-11-10', '2026-11-08 12:00:00', 100, 0, 1, 3, 4),
(20, 'Buy winter jacket',               'Compare prices online before buying',                      '2026-10-20 17:00:00', '2026-10-20 17:00:00', '2026-11-30', NULL,                  0,   0, 4, 1, 3),
(21, 'Gym three times a week',          'Monday, Wednesday and Friday sessions',                    '2026-09-01 07:00:00', '2026-11-28 08:00:00', NULL,         NULL,                  50,  0, 3, 2, 5),
(22, 'Freelance website fix',           'Fix the contact form for a client',                        '2026-09-15 10:00:00', '2026-09-30 16:00:00', '2026-10-01', '2026-09-30 16:00:00', 100, 0, 2, 3, 2);

INSERT INTO task_tags (idTask, idTag) VALUES
(1, 7), (2, 2), (3, 5), (4, 1), (4, 4), (5, 2), (6, 5), (7, 5), (7, 7),
(8, 3), (8, 4), (9, 4), (10, 6), (11, 1), (11, 3), (11, 4), (12, 1),
(13, 4), (14, 5), (14, 6), (15, 6), (16, 5), (17, 7), (18, 2), (19, 1),
(19, 4), (20, 5), (21, 6), (22, 4);
