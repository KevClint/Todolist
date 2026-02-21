<?php
require __DIR__ . '/db_conn.php';
require __DIR__ . '/includes/auth.php';

auth_ensure_schema($conn);
auth_redirect_if_logged_in('index.php');

$errors = [];
$fullName = '';
$email = '';
$created = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!$errors) {
        try {
            $stmt = $conn->prepare('INSERT INTO users(full_name, email, password_hash) VALUES(?, ?, ?)');
            $stmt->execute([$fullName, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
            $created = true;
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $errors[] = 'Email is already registered.';
            } else {
                $errors[] = 'Could not create account right now.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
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
            <h1 class="mt-2 text-2xl font-semibold">Create your account</h1>
            <p class="mt-3 text-sm text-gray-600">Use the same clean workflow as your task dashboard.</p>
        </aside>
        <main class="flex items-center justify-center p-6">
            <div class="w-full max-w-md rounded-lg border border-gray-200 bg-white p-6">
                <?php if ($created): ?>
                    <div class="rounded-md border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                        Account created. Redirecting you to login...
                    </div>
                    <script>
                        setTimeout(function () {
                            window.location.href = 'login.php?signup=1';
                        }, 1500);
                    </script>
                <?php else: ?>
                    <h2 class="text-lg font-semibold">Sign Up</h2>
                    <?php if ($errors): ?>
                        <div class="mt-3 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                            <?php echo htmlspecialchars(implode(' ', $errors)); ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" class="mt-4 space-y-3">
                        <input name="full_name" value="<?php echo htmlspecialchars($fullName); ?>" class="h-11 w-full rounded-md border border-gray-300 px-3 text-sm outline-none focus:ring-2 focus:ring-blue-600" placeholder="Full name" required>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="h-11 w-full rounded-md border border-gray-300 px-3 text-sm outline-none focus:ring-2 focus:ring-blue-600" placeholder="Email" required>
                        <input type="password" name="password" class="h-11 w-full rounded-md border border-gray-300 px-3 text-sm outline-none focus:ring-2 focus:ring-blue-600" placeholder="Password" required>
                        <button class="h-11 w-full rounded-md bg-blue-600 text-sm font-medium text-white hover:bg-blue-700">Create account</button>
                    </form>
                    <p class="mt-4 text-sm text-gray-600">Already have an account? <a class="text-blue-700" href="login.php">Login</a></p>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
