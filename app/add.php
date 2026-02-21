<?php
require __DIR__ . '/bootstrap.php';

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

if ($listId) {
    $listCheck = $conn->prepare('SELECT id FROM lists WHERE id = ? AND user_id = ?');
    $listCheck->execute([$listId, $currentUserId]);
    if (!$listCheck->fetch(PDO::FETCH_ASSOC)) {
        $listId = null;
    }
}

try {
    $stmt = $conn->prepare('INSERT INTO todos(title, priority, due_date, list_id, user_id) VALUES(?, ?, ?, ?, ?)');
    $stmt->execute([$title, $priority, $dueDate, $listId, $currentUserId]);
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
