<?php
require __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Invalid task id.']);
    exit;
}

try {
    $todoStmt = $conn->prepare('SELECT important FROM todos WHERE id = ? AND user_id = ?');
    $todoStmt->execute([$id, $currentUserId]);
    $todo = $todoStmt->fetch(PDO::FETCH_ASSOC);

    if (!$todo) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Task not found.']);
        exit;
    }

    $important = isset($_POST['important']) ? (int)$_POST['important'] : (((int)$todo['important'] === 1) ? 0 : 1);
    $important = $important === 1 ? 1 : 0;

    $stmt = $conn->prepare('UPDATE todos SET important = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$important, $id, $currentUserId]);

    echo json_encode(['ok' => true, 'important' => $important]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not update important state.']);
}
