<?php
require 'db_conn.php';
require __DIR__ . '/includes/auth.php';

try {
    auth_ensure_schema($conn);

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

    if (!in_array('user_id', $columns, true)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN user_id INT UNSIGNED NULL DEFAULT NULL');
        echo 'Added user_id column to todos<br>';
    }

    echo 'Database migration completed successfully!<br>';
    echo "<a href='index.php'>Go back to tasks</a>";
} catch (PDOException $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
