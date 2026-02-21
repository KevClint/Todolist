<?php
require __DIR__ . '/bootstrap.php';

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
    $stmt = $conn->prepare('DELETE FROM todos WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $currentUserId]);

    if ($isAjax) {
        header('Content-Type: application/json');
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Task not found.']);
            exit;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    echo $stmt->rowCount() > 0 ? 1 : 0;
} catch (PDOException $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Could not delete task.']);
        exit;
    }

    echo 0;
}
