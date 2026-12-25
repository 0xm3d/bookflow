<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$firstName = '';
$lastName = '';
$email = '';
$phone = '';
$status = 'active';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if ($firstName === '' || $lastName === '' || $email === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($status, ['active', 'suspended'], true)) {
        $error = 'Invalid member status.';
    } else {

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO members
                    (first_name, last_name, email, phone, status)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $firstName,
                $lastName,
                $email,
                $phone !== '' ? $phone : null,
                $status
            ]);

            header('Location: dashboard.php?member_added=1');
            exit;
        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $error = 'This email address is already registered.';
            } else {
                $error = 'Something went wrong while creating the member.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Member - Bookflow</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-zinc-950 text-zinc-100">

    <div class="mx-auto max-w-2xl px-6 py-12">

        <header class="mb-8">
            <a href="dashboard.php"
                class="text-sm text-zinc-400 hover:text-white">
                ← Back to dashboard
            </a>

            <h1 class="mt-6 text-3xl font-bold">
                Add a member
            </h1>

            <p class="mt-2 text-zinc-400">
                Register a new library member.
            </p>
        </header>

        <?php if ($error !== ''): ?>
            <div class="mb-6 rounded-lg border border-red-900 bg-red-950/40 p-4 text-sm text-red-300">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="add_member.php"
            class="space-y-6 rounded-xl border border-zinc-800 bg-zinc-900 p-8">

            <div>
                <label for="first_name"
                    class="mb-2 block text-sm font-medium text-zinc-300">
                    First name *
                </label>

                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    value="<?= escape($firstName) ?>"
                    maxlength="100"
                    required
                    class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">
            </div>

            <div>
                <label for="last_name"
                    class="mb-2 block text-sm font-medium text-zinc-300">
                    Last name *
                </label>

                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    value="<?= escape($lastName) ?>"
                    maxlength="100"
                    required
                    class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">
            </div>

            <div>
                <label for="email"
                    class="mb-2 block text-sm font-medium text-zinc-300">
                    Email *
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= escape($email) ?>"
                    maxlength="255"
                    required
                    class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">
            </div>

            <div>
                <label for="phone"
                    class="mb-2 block text-sm font-medium text-zinc-300">
                    Phone
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?= escape($phone) ?>"
                    maxlength="20"
                    class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">
            </div>

            <div>
                <label for="status"
                    class="mb-2 block text-sm font-medium text-zinc-300">
                    Status
                </label>

                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>
                        Suspended
                    </option>

                </select>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4">

                <a href="dashboard.php"
                    class="rounded-lg border border-zinc-700 px-5 py-3 text-sm font-medium text-zinc-300 hover:bg-zinc-800">
                    Cancel
                </a>

                <button
                    type="submit"
                    class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">
                    Create member
                </button>

            </div>

        </form>

    </div>

</body>

</html>