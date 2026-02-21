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
    $checkColumn = $conn->prepare("SHOW COLUMNS FROM todos LIKE 'important'");
    $checkColumn->execute();
    if (!$checkColumn->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN important TINYINT(1) NOT NULL DEFAULT 0');
    }

    $todoStmt = $conn->prepare('SELECT important FROM todos WHERE id = ?');
    $todoStmt->execute([$id]);
    $todo = $todoStmt->fetch(PDO::FETCH_ASSOC);

    if (!$todo) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Task not found.']);
        exit;
    }

    $important = isset($_POST['important']) ? (int)$_POST['important'] : (((int)$todo['important'] === 1) ? 0 : 1);
    $important = $important === 1 ? 1 : 0;

    $stmt = $conn->prepare('UPDATE todos SET important = ? WHERE id = ?');
    $stmt->execute([$important, $id]);

    echo json_encode(['ok' => true, 'important' => $important]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not update important state.']);
}
