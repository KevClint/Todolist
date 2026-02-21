<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function auth_ensure_column(PDO $conn, string $table, string $column, string $definition): void
{
    $stmt = $conn->prepare("SHOW COLUMNS FROM {$table} LIKE ?");
    $stmt->execute([$column]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $conn->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
    }
}

function auth_ensure_schema(PDO $conn): void
{
    $conn->exec("CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(120) NOT NULL,
        email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_users_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $conn->exec("CREATE TABLE IF NOT EXISTS lists (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        name VARCHAR(120) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_lists_user_name (user_id, name),
        KEY idx_lists_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    auth_ensure_column($conn, 'todos', 'user_id', 'INT UNSIGNED NULL DEFAULT NULL');
    auth_ensure_column($conn, 'todos', 'important', 'TINYINT(1) NOT NULL DEFAULT 0');
    auth_ensure_column($conn, 'todos', 'reminder_at', 'DATETIME NULL DEFAULT NULL');
    auth_ensure_column($conn, 'todos', 'list_id', 'INT UNSIGNED NULL DEFAULT NULL');
    auth_ensure_column($conn, 'lists', 'user_id', 'INT UNSIGNED NULL DEFAULT NULL');

    $legacyUnique = $conn->query("SHOW INDEX FROM lists WHERE Key_name = 'uniq_lists_name'")->fetch(PDO::FETCH_ASSOC);
    if ($legacyUnique) {
        $conn->exec("ALTER TABLE lists DROP INDEX uniq_lists_name");
    }

    $scopedUnique = $conn->query("SHOW INDEX FROM lists WHERE Key_name = 'uniq_lists_user_name'")->fetch(PDO::FETCH_ASSOC);
    if (!$scopedUnique) {
        $conn->exec("ALTER TABLE lists ADD UNIQUE KEY uniq_lists_user_name (user_id, name)");
    }
}

function auth_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function auth_require_user(bool $api = false): array
{
    $user = auth_user();
    if (!$user) {
        if ($api) {
            header('Content-Type: application/json');
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
            exit;
        }
        header('Location: login.php');
        exit;
    }
    return $user;
}

function auth_redirect_if_logged_in(string $to = 'index.php'): void
{
    if (auth_user()) {
        header('Location: ' . $to);
        exit;
    }
}

function auth_login(array $user): void
{
    $_SESSION['auth_user'] = [
        'id' => (int)$user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
    ];
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
