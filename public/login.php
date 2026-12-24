<?php

session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {

        $stmt = $pdo->prepare(
            "SELECT * FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];

            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow — Sign in</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-[#09090b] text-zinc-100 flex items-center justify-center p-6">

    <main class="w-full max-w-md">

        <!-- Brand -->
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 mb-5">
                <span class="text-indigo-400 text-2xl font-bold">B</span>
            </div>

            <h1 class="text-3xl font-semibold tracking-tight">
                Bookflow
            </h1>

            <p class="text-sm text-zinc-500 mt-2">
                Library management, simplified.
            </p>
        </div>

        <!-- Login card -->
        <div class="bg-[#111113] border border-zinc-800 rounded-2xl p-8 shadow-2xl">

            <div class="mb-7">
                <h2 class="text-xl font-semibold">Welcome back</h2>
                <p class="text-sm text-zinc-500 mt-1">
                    Sign in to access your workspace.
                </p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="mb-5 rounded-lg border border-red-500/20 bg-red-500/10 px-4 py-3 text-sm text-red-400">
                    <?= escape($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-5">

                <div>
                    <label for="username" class="block text-sm font-medium text-zinc-300 mb-2">
                        Username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        required
                        autocomplete="username"
                        placeholder="Enter your username"
                        class="w-full rounded-lg border border-zinc-700 bg-[#09090b] px-4 py-3 text-sm text-white placeholder:text-zinc-600 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-zinc-300 mb-2">
                        Password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        class="w-full rounded-lg border border-zinc-700 bg-[#09090b] px-4 py-3 text-sm text-white placeholder:text-zinc-600 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-indigo-600 hover:bg-indigo-500 active:scale-[0.99] py-3 text-sm font-semibold text-white transition duration-200">
                    Sign in
                </button>

            </form>
        </div>

        <p class="text-center text-xs text-zinc-600 mt-8">
            Bookflow &copy; <?= date('Y') ?>. Internal management system.
        </p>

    </main>

</body>

</html>