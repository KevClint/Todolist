<?php
require __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$view = $_POST['view'] ?? 'tasks';
$listId = (int)($_POST['list_id'] ?? 0);
$searchQuery = trim($_POST['q'] ?? '');

$where = ['checked = 1', 'user_id = ?'];
$params = [$currentUserId];

if ($view === 'my-day') {
    $where[] = 'DATE(COALESCE(due_date, date_time)) = CURDATE()';
} elseif ($view === 'important') {
    $where[] = 'important = 1';
} elseif ($view === 'planned') {
    $where[] = 'due_date IS NOT NULL';
} elseif ($view === 'list' && $listId > 0) {
    $where[] = 'list_id = ?';
    $params[] = $listId;
}

if ($searchQuery !== '') {
    $where[] = 'title LIKE ?';
    $params[] = '%' . $searchQuery . '%';
}

$sql = 'DELETE FROM todos WHERE ' . implode(' AND ', $where);

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['ok' => true, 'deleted' => $stmt->rowCount()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not clear completed tasks.']);
}
