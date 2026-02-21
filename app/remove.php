<?php
require __DIR__ . '/../db_conn.php';

$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Invalid task id.']);
        exit;
    }
    echo 0;
    exit;
}

try {
    $stmt = $conn->prepare('DELETE FROM todos WHERE id = ?');
    $stmt->execute([$id]);

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }

    echo 1;
} catch (PDOException $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Could not delete task.']);
        exit;
    }

    echo 0;
}
