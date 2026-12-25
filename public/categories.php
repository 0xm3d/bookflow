<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get all categories and count their associated books.
$stmt = $pdo->query(
    "SELECT categories.category_id,
            categories.name,
            categories.description,
            COUNT(book_categories.book_id) AS books_count
     FROM categories
     LEFT JOIN book_categories
        ON categories.category_id = book_categories.category_id
     GROUP BY categories.category_id,
              categories.name,
              categories.description
     ORDER BY categories.name ASC"
);

$categories = $stmt->fetchAll();

$success = '';
$error = '';

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $success = 'Category added successfully!';
    } elseif ($_GET['success'] === 'updated') {
        $success = 'Category updated successfully!';
    } elseif ($_GET['success'] === 'deleted') {
        $success = 'Category deleted successfully!';
    }
}

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'linked') {
        $error = 'This category cannot be deleted because it is assigned to books.';
    } elseif ($_GET['error'] === 'general') {
        $error = 'Something went wrong. Please try again.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow - Categories</title>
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

            <header class="mb-10 flex items-center justify-between">

                <div>
                    <p class="text-sm text-zinc-500">
                        Workspace / Categories
                    </p>

                    <h2 class="mt-2 text-3xl font-bold">
                        Categories
                    </h2>

                    <p class="mt-2 text-zinc-400">
                        Manage the categories of your library.
                    </p>
                </div>

                <a href="add_category.php"
                    class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-950 hover:bg-zinc-200">
                    + Add category
                </a>

            </header>

            <?php if ($success !== ''): ?>

                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    <?= escape($success) ?>
                </div>

            <?php endif; ?>

            <?php if ($error !== ''): ?>

                <div class="mb-6 rounded-lg border border-red-900 bg-red-950/40 p-4 text-sm text-red-400">
                    <?= escape($error) ?>
                </div>

            <?php endif; ?>

            <section class="overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900/50">

                <div class="border-b border-zinc-800 p-6">

                    <h3 class="text-lg font-semibold">
                        All categories
                    </h3>

                    <p class="mt-1 text-sm text-zinc-500">
                        <?= count($categories) ?> categories in your library.
                    </p>

                </div>

                <?php if (empty($categories)): ?>

                    <div class="p-10 text-center">

                        <p class="text-zinc-400">
                            No categories found.
                        </p>

                        <a href="add_category.php"
                            class="mt-4 inline-block text-sm text-blue-400 hover:text-blue-300">
                            Add your first category
                        </a>

                    </div>

                <?php else: ?>

                    <div class="overflow-x-auto">

                        <table class="w-full text-left text-sm">

                            <thead class="border-b border-zinc-800 bg-zinc-900 text-xs uppercase tracking-wider text-zinc-500">

                                <tr>
                                    <th class="px-6 py-4">Name</th>
                                    <th class="px-6 py-4">Description</th>
                                    <th class="px-6 py-4">Books</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>

                            </thead>

                            <tbody class="divide-y divide-zinc-800">

                                <?php foreach ($categories as $category): ?>

                                    <tr class="hover:bg-zinc-800/40">

                                        <td class="px-6 py-5 font-medium">
                                            <?= escape($category['name']) ?>
                                        </td>

                                        <td class="max-w-md px-6 py-5 text-zinc-400">
                                            <?= escape($category['description'] ?? '') ?: 'No description' ?>
                                        </td>

                                        <td class="px-6 py-5">

                                            <span class="rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium">
                                                <?= (int) $category['books_count'] ?>
                                            </span>

                                        </td>

                                        <td class="px-6 py-5">

                                            <div class="flex items-center justify-end gap-4">

                                                <a href="edit_category.php?id=<?= (int) $category['category_id'] ?>"
                                                    class="text-blue-400 hover:text-blue-300">
                                                    Edit
                                                </a>

                                                <form action="delete_category.php" method="POST"
                                                    onsubmit="return confirm('Are you sure you want to delete this category?');">

                                                    <input type="hidden" name="category_id"
                                                        value="<?= (int) $category['category_id'] ?>">

                                                    <button type="submit"
                                                        class="text-red-400 hover:text-red-300">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</body>

</html>