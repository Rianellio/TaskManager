# Back-End Task Manager

A single-user PHP and MySQL web application for managing personal tasks: create, edit and archive tasks, update their status from the dashboard, filter and sort them, and view statistics.

- **Live application:** https://javidpw.alwaysdata.net/tasks/
- **Stack:** PHP 8 (no framework), MySQL / MariaDB through PDO, HTML5, CSS (Flexbox and Grid), vanilla JavaScript, Chart.js
- **Technical report:** [REPORT.md](REPORT.md)

## Features

- Task form with title, description, priority, status, category, due date, progress, colour and tags
- Task list sortable by any column, by colour, or by creation and update date
- Dashboard with counts per status, overdue and upcoming tasks, completion rate and due-date notifications
- Status change directly from the task table
- Search, filters (status, priority, category, tag, due date, archive) and sorting, all done in SQL
- Statistics page with charts by status, priority, category and tag, plus monthly created vs completed tasks, filtered by date range, category, status and priority
- Category and tag management, archive and restore, CSV export and printable summaries

## Database model

```mermaid
erDiagram
    PRIORITIES ||--o{ TASKS : "ranks"
    STATUSES ||--o{ TASKS : "describes"
    CATEGORIES |o--o{ TASKS : "groups"
    TASKS ||--o{ TASK_TAGS : "has"
    TAGS ||--o{ TASK_TAGS : "labels"

    PRIORITIES {
        int idPriority PK
        varchar priority UK
    }
    STATUSES {
        int idStatus PK
        varchar status UK
    }
    CATEGORIES {
        int idCategory PK
        varchar name UK
    }
    TAGS {
        int idTag PK
        varchar name UK
    }
    TASKS {
        int idTask PK
        varchar title
        text description "optional"
        datetime creationDate
        datetime updatedAt
        date dueDate "optional"
        datetime completedAt "optional"
        tinyint progress "0 to 100"
        varchar color "nullable, one of 8 colours"
        tinyint archived "0 or 1"
        int idPriority FK
        int idStatus FK
        int idCategory FK "optional"
    }
    TASK_TAGS {
        int idTask PK, FK
        int idTag PK, FK
    }
```

**PK** is a primary key, **FK** a foreign key, **UK** a unique column.

- Every task has one priority (High, Medium, Low, Optional, Later) and one status (Pending, In Progress, Completed, Cancelled).
- A category is optional. Deleting a category keeps its tasks and sets their category to empty (`ON DELETE SET NULL`).
- `task_tags` is the **many-to-many** relationship: a task can have several tags, and a tag can label several tasks. Its composite primary key prevents duplicate links. Deleting a task or a tag removes its links (`ON DELETE CASCADE`).

### Business rules

- The title is required (up to 255 characters). The description is optional.
- The due date must be a valid date. A new task cannot have a due date in the past, and an edited task cannot have one before its creation date.
- Setting the status to Completed sets the progress to 100% and records `completedAt`. A task at 100% must be Completed.
- Only Completed or Cancelled tasks can be archived.
- A task can have at most 10 tags of up to 30 characters each.

## Project structure

```text
TaskManager/
├── index.php            dashboard: summary, filters, task table, status updates
├── task.php             create and edit form
├── stats.php            statistics and charts
├── manage.php           categories and tags
├── actions.php          status change, archive, restore, delete (POST only)
├── export.php           CSV export
├── classes/             Task, Category, Priority, Status, Tag, Report
├── includes/            bootstrap, database connection, helpers, header, footer, config
├── assets/              CSS, JavaScript, favicon
└── sql/
    ├── schema.sql       tables, keys and sample data
    └── queries.sql      example queries
```

All SQL is in the classes in `classes/`. The pages only read the input and display the results.

## Run it locally

Requirements: PHP 8.0 or later with `pdo_mysql`, and MySQL 8 or MariaDB 10.6 or later.

1. Create an empty database, for example `taskmanager`.
2. Import `sql/schema.sql` into it. **Warning:** the script drops and recreates the tables, so it deletes any existing data in them.
3. Copy `includes/config.sample.php` to `includes/config.local.php` and enter your database host, name, user and password. Without this file the application uses `root` with no password on `127.0.0.1`.
4. Start the PHP server from the project folder:

   ```bash
   php -S 127.0.0.1:8000
   ```

5. Open http://127.0.0.1:8000/.

`includes/config.local.php` is listed in `.gitignore` and must never be committed or included in the archive.

## Security

- PDO prepared statements with emulation disabled, and a whitelist of sort columns (SQL injection)
- Output escaped with `htmlspecialchars()` (XSS), plus a Content-Security-Policy header
- CSRF token on every form, and state changes only through POST
- HttpOnly and SameSite session cookie
- Server-side validation of all input
- `.htaccess` blocks web access to `includes/`, `classes/`, `sql/` and `.md` files
- CSV export protected against spreadsheet formula injection

## Deployment (Alwaysdata)

1. Create a MySQL database and a separate MySQL user for the application.
2. Import `sql/schema.sql` with phpMyAdmin.
3. Upload the project files to a folder in `www/`, for example `www/tasks/`.
4. Create `includes/config.local.php` on the server with the database settings.
