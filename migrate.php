<?php
require 'db_conn.php';

try {
    // Check if columns exist and add them if they don't
    $columns = $conn->query("SHOW COLUMNS FROM todos")->fetchAll(PDO::FETCH_COLUMN);
    
    if(!in_array('priority', $columns)){
        $conn->exec("ALTER TABLE todos ADD COLUMN priority varchar(10) DEFAULT 'normal'");
        echo "Added priority column<br>";
    }
    
    if(!in_array('due_date', $columns)){
        $conn->exec("ALTER TABLE todos ADD COLUMN due_date date DEFAULT NULL");
        echo "Added due_date column<br>";
    }
    
    if(!in_array('description', $columns)){
        $conn->exec("ALTER TABLE todos ADD COLUMN description text");
        echo "Added description column<br>";
    }
    
    echo "Database migration completed successfully!<br>";
    echo "<a href='index.php'>Go back to tasks</a>";
    
} catch(PDOException $e){
    echo "Error: " . $e->getMessage();
}
?>
