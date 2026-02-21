<?php
require __DIR__ . '/../db_conn.php';
require __DIR__ . '/../includes/auth.php';

auth_ensure_schema($conn);
$currentUser = auth_require_user(true);
$currentUserId = (int)$currentUser['id'];
