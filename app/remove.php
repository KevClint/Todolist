<?php

if(isset($_POST['id'])){
    require '../db_conn.php';

    $id = $_POST['id'];

    if(empty($id)){
       echo 0;
    }else {
        try {
            if($conn !== null){
                $stmt = $conn->prepare("DELETE FROM todos WHERE id=?");
                $res = $stmt->execute([$id]);

                if($res){
                    echo 1;
                }else {
                    echo 0;
                }
            }
        } catch(Exception $e){
            echo 0;
        } finally {
            $conn = null;
        }
        exit();
    }
}else {
    header("Location: ../index.php?mess=error");
}