<?php
require __DIR__ . '/../db_conn.php';

$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$title = trim($_POST['title'] ?? '');
$priority = $_POST['priority'] ?? 'normal';
$dueDate = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$listId = isset($_POST['list_id']) && $_POST['list_id'] !== '' ? (int)$_POST['list_id'] : null;

if ($title === '') {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Task title is required.']);
        exit;
    }
    header('Location: ../index.php?mess=error');
    exit;
}

try {
    $checkListColumn = $conn->prepare("SHOW COLUMNS FROM todos LIKE 'list_id'");
    $checkListColumn->execute();
    if (!$checkListColumn->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN list_id INT UNSIGNED NULL DEFAULT NULL');
    }

    $stmt = $conn->prepare('INSERT INTO todos(title, priority, due_date, list_id) VALUES(?, ?, ?, ?)');
    $stmt->execute([$title, $priority, $dueDate, $listId]);
    $newId = (int)$conn->lastInsertId();

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => true,
            'task' => [
                'id' => $newId,
                'title' => $title,
            ]
        ]);
        exit;
    }

    header('Location: ../index.php?mess=success');
    exit;
} catch (PDOException $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Could not add task.']);
        exit;
    }

    header('Location: ../index.php?mess=error');
    exit;
}
