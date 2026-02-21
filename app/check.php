<?php
require __DIR__ . '/../db_conn.php';

header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid task id.']);
    exit;
}

try {
    $todoStmt = $conn->prepare('SELECT checked FROM todos WHERE id = ?');
    $todoStmt->execute([$id]);
    $todo = $todoStmt->fetch(PDO::FETCH_ASSOC);

    if (!$todo) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Task not found.']);
        exit;
    }

    $checked = isset($_POST['checked']) ? (int)$_POST['checked'] : (((int)$todo['checked'] === 1) ? 0 : 1);
    $checked = $checked === 1 ? 1 : 0;

    $stmt = $conn->prepare('UPDATE todos SET checked = ? WHERE id = ?');
    $stmt->execute([$checked, $id]);

    echo json_encode(['ok' => true, 'checked' => $checked]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not update task status.']);
}
