<?php
require __DIR__ . '/db_conn.php';
require __DIR__ . '/includes/auth.php';

auth_ensure_schema($conn);
auth_redirect_if_logged_in('index.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id, full_name, email, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower($email)]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        auth_login($user);
        header('Location: index.php');
        exit;
    }

    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gray-50 text-gray-900">
    <div class="grid min-h-screen md:grid-cols-[380px_1fr]">
        <aside class="border-r border-gray-200 bg-white p-8">
            <p class="text-xs uppercase tracking-wide text-gray-500">Workspace</p>
            <h1 class="mt-2 text-2xl font-semibold">Welcome back</h1>
            <p class="mt-3 text-sm text-gray-600">Sign in to continue using your task workspace.</p>
        </aside>
        <main class="flex items-center justify-center p-6">
            <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold">Login</h2>
                <?php if (isset($_GET['signup'])): ?>
                    <div class="mt-3 rounded-md border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">Signup successful. Please login.</div>
                <?php endif; ?>
                <?php if (isset($_GET['logged_out'])): ?>
                    <div class="mt-3 rounded-md border border-gray-200 bg-gray-50 p-3 text-sm text-gray-700">You have signed out.</div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="mt-3 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post" class="mt-4 space-y-3">
                    <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="h-11 w-full rounded-md border border-gray-300 px-3 text-sm outline-none focus:ring-2 focus:ring-blue-600" placeholder="Email" required>
                    <input type="password" name="password" class="h-11 w-full rounded-md border border-gray-300 px-3 text-sm outline-none focus:ring-2 focus:ring-blue-600" placeholder="Password" required>
                    <button class="h-11 w-full rounded-md bg-blue-600 text-sm font-medium text-white hover:bg-blue-700">Sign in</button>
                </form>
                <p class="mt-4 text-sm text-gray-600">No account yet? <a class="text-blue-700" href="signup.php">Create one</a></p>
            </div>
        </main>
    </div>
</body>
</html>
