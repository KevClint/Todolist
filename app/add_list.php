<?php
require __DIR__ . '/../db_conn.php';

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
    $conn->exec("CREATE TABLE IF NOT EXISTS lists (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(120) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_lists_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $stmt = $conn->prepare('INSERT INTO lists(name) VALUES(?)');
    $stmt->execute([$name]);
    $id = (int)$conn->lastInsertId();

    echo json_encode([
        'ok' => true,
        'list' => [
            'id' => $id,
            'name' => $name,
        ]
    ]);
} catch (PDOException $e) {
    if ((int)$e->errorInfo[1] === 1062) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'A list with this name already exists.']);
        exit;
    }

    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Could not create list.']);
}
