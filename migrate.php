<?php
require 'db_conn.php';

try {
    $columns = $conn->query('SHOW COLUMNS FROM todos')->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('priority', $columns, true)) {
        $conn->exec("ALTER TABLE todos ADD COLUMN priority varchar(10) DEFAULT 'normal'");
        echo 'Added priority column<br>';
    }

    if (!in_array('due_date', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN due_date date DEFAULT NULL');
        echo 'Added due_date column<br>';
    }

    if (!in_array('description', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN description text');
        echo 'Added description column<br>';
    }

    if (!in_array('important', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN important TINYINT(1) NOT NULL DEFAULT 0');
        echo 'Added important column<br>';
    }

    if (!in_array('reminder_at', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN reminder_at DATETIME NULL DEFAULT NULL');
        echo 'Added reminder_at column<br>';
    }

    if (!in_array('list_id', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN list_id INT UNSIGNED NULL DEFAULT NULL');
        echo 'Added list_id column<br>';
    }

    $conn->exec("CREATE TABLE IF NOT EXISTS lists (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_lists_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $conn->exec("INSERT IGNORE INTO lists(name) VALUES ('Work'), ('Personal'), ('Errands')");

    echo 'Database migration completed successfully!<br>';
    echo "<a href='index.php'>Go back to tasks</a>";
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
