<?php
require __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$dueDate = trim($_POST['due_date'] ?? '');
$reminderAt = trim($_POST['reminder_at'] ?? '');

if ($id <= 0 || $title === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Task id and title are required.']);
    exit;
}

$dueDate = $dueDate !== '' ? $dueDate : null;
$reminderAt = $reminderAt !== '' ? str_replace('T', ' ', $reminderAt) . ':00' : null;

try {
    $stmt = $conn->prepare('UPDATE todos SET title = ?, description = ?, due_date = ?, reminder_at = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$title, $description, $dueDate, $reminderAt, $id, $currentUserId]);

    if ($stmt->rowCount() === 0) {
        $checkStmt = $conn->prepare('SELECT id FROM todos WHERE id = ? AND user_id = ?');
        $checkStmt->execute([$id, $currentUserId]);
        if (!$checkStmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Task not found.']);
            exit;
        }
    }

    $dueLabel = $dueDate ? date('D, M j', strtotime($dueDate)) : 'No due date';

    echo json_encode([
        'ok' => true,
        'task' => [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'due_date' => $dueDate,
            'due_label' => $dueLabel,
            'reminder_at' => $reminderAt ? date('Y-m-d\\TH:i', strtotime($reminderAt)) : null,
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not update task details.']);
}
