<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    header('Location: categories.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT * FROM categories WHERE category_id = ?"
);

$stmt->execute([$categoryId]);

$category = $stmt->fetch();

if (!$category) {
    header('Location: categories.php');
    exit;
}

$name = $category['name'];
$description = $category['description'] ?? '';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Category name is required and must not exceed 100 characters.';
    }

    if (empty($errors)) {

        try {

            $stmt = $pdo->prepare(
                "UPDATE categories
                 SET name = ?, description = ?
                 WHERE category_id = ?"
            );

            $stmt->execute([
                $name,
                $description === '' ? null : $description,
                $categoryId
            ]);

            header('Location: categories.php?success=updated');
            exit;
        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $errors[] = 'This category name already exists.';
            } else {
                $errors[] = 'Something went wrong while updating the category.';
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
    <title>Bookflow - Edit Category</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-zinc-950 text-zinc-100">

    <div class="flex min-h-screen">

        <aside class="w-64 shrink-0 border-r border-zinc-800 bg-zinc-900 p-6">

            <h1 class="mb-10 text-2xl font-bold">Bookflow</h1>

            <p class="mb-2 text-xs uppercase tracking-wider text-zinc-500">
                Workspace
            </p>

            <a href="dashboard.php"
                class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Dashboard
            </a>

            <a href="add_book.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Add a book
            </a>

            <a href="categories.php"
                class="mt-2 block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
                Categories
            </a>

            <a href="loans.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Loans
            </a>

            <a href="add_loan.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Add loans
            </a>

            <div class="mt-10 border-t border-zinc-800 pt-6">

                <p class="text-sm font-medium">
                    <?= escape($_SESSION['username'] ?? 'Manager') ?>
                </p>

                <p class="mt-1 text-xs text-zinc-500">
                    Manager account
                </p>

                <a href="logout.php"
                    class="mt-5 block text-sm text-red-400 hover:text-red-300">
                    Logout
                </a>

            </div>

        </aside>

        <main class="min-w-0 flex-1 p-8">

            <header class="mb-10">

                <p class="text-sm text-zinc-500">
                    Workspace / Categories / Edit
                </p>

                <h2 class="mt-2 text-3xl font-bold">
                    Edit category
                </h2>

                <p class="mt-2 text-zinc-400">
                    Update the information for this category.
                </p>

            </header>

            <section class="max-w-2xl rounded-xl border border-zinc-800 bg-zinc-900/50 p-8">

                <?php if (!empty($errors)): ?>

                    <div class="mb-6 rounded-lg border border-red-900 bg-red-950/40 p-4">

                        <p class="mb-2 text-sm font-semibold text-red-400">
                            Please fix the following errors:
                        </p>

                        <ul class="list-inside list-disc space-y-1 text-sm text-red-300">

                            <?php foreach ($errors as $error): ?>

                                <li><?= escape($error) ?></li>

                            <?php endforeach; ?>

                        </ul>

                    </div>

                <?php endif; ?>

                <form action="edit_category.php?id=<?= (int) $categoryId ?>" method="POST" class="space-y-6">

                    <div>

                        <label for="name" class="mb-2 block text-sm font-medium">
                            Category name
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="100"
                            required
                            value="<?= escape($name) ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-blue-500">

                    </div>

                    <div>

                        <label for="description" class="mb-2 block text-sm font-medium">
                            Description
                            <span class="text-zinc-500">(Optional)</span>
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            class="w-full resize-y rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-blue-500"><?= escape($description) ?></textarea>

                    </div>

                    <div class="flex items-center gap-4 pt-2">

                        <button
                            type="submit"
                            class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-950 hover:bg-zinc-200">
                            Save changes
                        </button>

                        <a href="categories.php"
                            class="text-sm text-zinc-400 hover:text-white">
                            Cancel
                        </a>

                    </div>

                </form>

            </section>

        </main>

    </div>

</body>

</html>