<?php
require __DIR__ . '/../db_conn.php';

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
    $checkReminderColumn = $conn->prepare("SHOW COLUMNS FROM todos LIKE 'reminder_at'");
    $checkReminderColumn->execute();
    if (!$checkReminderColumn->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec('ALTER TABLE todos ADD COLUMN reminder_at DATETIME NULL DEFAULT NULL');
    }

    $stmt = $conn->prepare('UPDATE todos SET title = ?, description = ?, due_date = ?, reminder_at = ? WHERE id = ?');
    $stmt->execute([$title, $description, $dueDate, $reminderAt, $id]);

    $dueLabel = $dueDate ? date('D, M j', strtotime($dueDate)) : 'No due date';

    echo json_encode([
        'ok' => true,
        'task' => [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'due_date' => $dueDate,
            'due_label' => $dueLabel,
            'reminder_at' => $reminderAt ? date('Y-m-d\TH:i', strtotime($reminderAt)) : null,
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not update task details.']);
}
