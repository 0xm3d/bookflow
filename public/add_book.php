<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$validCategoryIds = array_map(
    'intval',
    array_column($categories, 'category_id')
);

$errors = [];
$success = '';

$title = '';
$author = '';
$isbn = '';
$publicationYear = '';
$copies = '1';
$selectedCategories = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $publicationYear = trim($_POST['publication_year'] ?? '');
    $copies = $_POST['copies'] ?? '';
    $selectedCategories = $_POST['categories'] ?? [];

    if ($title === '' || strlen($title) > 255) {
        $errors[] = 'Title is required and must not exceed 255 characters.';
    }

    if ($author === '' || strlen($author) > 150) {
        $errors[] = 'Author is required and must not exceed 150 characters.';
    }

    if ($isbn === '' || strlen($isbn) > 20) {
        $errors[] = 'ISBN is required and must not exceed 20 characters.';
    }

    if (
        $publicationYear !== '' &&
        (
            filter_var($publicationYear, FILTER_VALIDATE_INT) === false ||
            $publicationYear < 1 ||
            $publicationYear > date('Y')
        )
    ) {
        $errors[] = 'Publication year is invalid.';
    }

    if (
        filter_var($copies, FILTER_VALIDATE_INT) === false ||
        $copies < 1
    ) {
        $errors[] = 'Copies must be a positive integer.';
    }

    if (!is_array($selectedCategories) || empty($selectedCategories)) {
        $errors[] = 'Select at least one category.';
    } else {

        foreach ($selectedCategories as $categoryId) {

            if (
                filter_var($categoryId, FILTER_VALIDATE_INT) === false ||
                !in_array((int) $categoryId, $validCategoryIds, true)
            ) {
                $errors[] = 'One or more selected categories are invalid.';
                break;
            }
        }
    }

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO books (title, author, isbn, publication_year, copies)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $title,
                $author,
                $isbn,
                $publicationYear === '' ? null : $publicationYear,
                $copies
            ]);

            $bookId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO book_categories (book_id, category_id)
                 VALUES (?, ?)"
            );

            foreach ($selectedCategories as $categoryId) {
                $stmt->execute([$bookId, $categoryId]);
            }

            $pdo->commit();

            header('Location: add_book.php?success=1');
            exit;
        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $errors[] = 'This ISBN already exists.';
            } else {
                $errors[] = 'Something went wrong while saving the book.';
            }
        }
    }
}

if (isset($_GET['success'])) {
    $success = 'Book added successfully!';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow - Add Book</title>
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
                class="mt-2 block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
                Add a book
            </a>

            <a href="categories.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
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
                    Workspace / Catalog / Add a book
                </p>

                <h2 class="mt-2 text-3xl font-bold">
                    Add a new book
                </h2>

                <p class="mt-2 text-zinc-400">
                    Add a book to your library collection.
                </p>

            </header>

            <section class="max-w-2xl rounded-xl border border-zinc-800 bg-zinc-900/50 p-8">

                <?php if ($success !== ''): ?>

                    <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                        <?= escape($success) ?>
                    </div>

                <?php endif; ?>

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

                <form method="POST" action="">

                    <div class="mb-5">

                        <label for="title" class="mb-2 block text-sm font-medium">
                            Title
                        </label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?= escape($title) ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    </div>

                    <div class="mb-5">

                        <label for="author" class="mb-2 block text-sm font-medium">
                            Author
                        </label>

                        <input
                            type="text"
                            id="author"
                            name="author"
                            value="<?= escape($author) ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    </div>

                    <div class="mb-5">

                        <label for="isbn" class="mb-2 block text-sm font-medium">
                            ISBN
                        </label>

                        <input
                            type="text"
                            id="isbn"
                            name="isbn"
                            value="<?= escape($isbn) ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    </div>

                    <div class="mb-5">

                        <label for="publication_year" class="mb-2 block text-sm font-medium">
                            Publication year
                        </label>

                        <input
                            type="number"
                            id="publication_year"
                            name="publication_year"
                            value="<?= escape($publicationYear) ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    </div>

                    <div class="mb-8">

                        <label for="copies" class="mb-2 block text-sm font-medium">
                            Number of copies
                        </label>

                        <input
                            type="number"
                            id="copies"
                            name="copies"
                            value="<?= escape($copies) ?>"
                            min="1"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    </div>

                    <div class="mb-8">

                        <p class="mb-3 text-sm font-medium">
                            Categories
                        </p>

                        <div class="grid grid-cols-2 gap-3">

                            <?php foreach ($categories as $category): ?>

                                <label class="flex items-center gap-3 rounded-lg border border-zinc-800 p-3 text-sm text-zinc-300 hover:bg-zinc-900">

                                    <input
                                        type="checkbox"
                                        name="categories[]"
                                        value="<?= escape($category['category_id']) ?>"
                                        <?= in_array(
                                            (int) $category['category_id'],
                                            array_map('intval', is_array($selectedCategories) ? $selectedCategories : []),
                                            true
                                        ) ? 'checked' : '' ?>
                                        class="h-4 w-4 accent-white">

                                    <?= escape($category['name']) ?>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <div class="flex gap-3">

                        <button
                            type="submit"
                            class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">
                            Add book
                        </button>

                        <a href="dashboard.php"
                            class="rounded-lg border border-zinc-700 px-5 py-3 text-sm hover:bg-zinc-800">
                            Cancel
                        </a>

                    </div>

                </form>

            </section>

        </main>

    </div>

</body>

</html>