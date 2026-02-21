<?php
require __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');

$name = trim($_POST['name'] ?? '');
if ($name === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'List name is required.']);
    exit;
}

if (mb_strlen($name) > 120) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'List name is too long.']);
    exit;
}

try {
    $stmt = $conn->prepare('INSERT INTO lists(user_id, name) VALUES(?, ?)');
    $stmt->execute([$currentUserId, $name]);
    $id = (int)$conn->lastInsertId();

    echo json_encode([
        'ok' => true,
        'list' => [
            'id' => $id,
            'name' => $name,
        ]
    ]);
} catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'A list with this name already exists.']);
        exit;
    }

    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not create list.']);
}
