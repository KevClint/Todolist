<?php

if(isset($_POST['title'])){
    require '../db_conn.php';

    $title = $_POST['title'];
    $priority = isset($_POST['priority']) ? $_POST['priority'] : 'normal';
    $due_date = isset($_POST['due_date']) && !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    if(empty($title)){
        header("Location: ../index.php?mess=error");
    }else {
        try {
            if($conn !== null){
                $stmt = $conn->prepare("INSERT INTO todos(title, priority, due_date) VALUES(?, ?, ?)");
                $res = $stmt->execute([$title, $priority, $due_date]);

                if($res){
                    header("Location: ../index.php?mess=success"); 
                    exit();
                }else {
                    header("Location: ../index.php?mess=error");
                    exit();
                }
            } else {
                header("Location: ../index.php?mess=error");
                exit();
            }
        } catch(PDOException $e){
            error_log("Database error in add.php: " . $e->getMessage());
            header("Location: ../index.php?mess=error");
            exit();
        }
    }
}else {
    header("Location: ../index.php?mess=error");
    exit();
}