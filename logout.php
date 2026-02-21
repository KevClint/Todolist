<?php
require __DIR__ . '/db_conn.php';
require __DIR__ . '/includes/auth.php';

auth_ensure_schema($conn);
auth_logout();

header('Location: login.php?logged_out=1');
exit;
