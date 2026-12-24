<?php

session_start();

require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'Manager';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow — Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-[#09090b] text-zinc-100 flex items-center justify-center">

    <main class="text-center">
        <h1 class="text-3xl font-semibold mb-3">
            Welcome to Bookflow
        </h1>

        <p class="text-zinc-400 mb-6">
            Welcome back, <?= escape($username) ?>.
        </p>

        <a href="logout.php"
            class="inline-block rounded-lg bg-red-600 px-5 py-3 text-sm font-medium hover:bg-red-500">
            Sign out
        </a>
    </main>

</body>

</html>