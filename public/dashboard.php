<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'Manager';

// Books search
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM books
         WHERE title LIKE ? OR author LIKE ?
         ORDER BY title ASC"
    );

    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM books ORDER BY title ASC"
    );
}

$books = $stmt->fetchAll();

// Members search
$memberSearch = trim($_GET['member_search'] ?? '');

if ($memberSearch !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM members
         WHERE first_name LIKE ?
         OR last_name LIKE ?
         OR email LIKE ?
         ORDER BY first_name ASC"
    );

    $stmt->execute([
        "%$memberSearch%",
        "%$memberSearch%",
        "%$memberSearch%"
    ]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM members ORDER BY first_name ASC"
    );
}

$members = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow - Dashboard</title>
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
                class="block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
                Dashboard
            </a>

            <a href="add_book.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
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
                    <?= escape($username) ?>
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
                    Workspace / Catalog
                </p>

                <h2 class="mt-2 text-3xl font-bold">
                    Library dashboard
                </h2>

                <p class="mt-2 text-zinc-400">
                    Manage and consult your library collection.
                </p>

            </header>

            <!-- Book success messages -->

            <?php if (isset($_GET['updated'])): ?>
                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Book updated successfully.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Book deleted successfully.
                </div>
            <?php endif; ?>

            <!-- Book error message -->

            <?php if (isset($_GET['error'])): ?>
                <div class="mb-6 rounded-lg border border-red-900 bg-red-950/40 p-4 text-sm text-red-300">
                    <?= escape(
                        $_GET['error'] === 'related'
                            ? 'This book cannot be deleted because it has related records.'
                            : 'Something went wrong.'
                    ) ?>
                </div>
            <?php endif; ?>

            <!-- Member success messages -->

            <?php if (isset($_GET['member_added'])): ?>
                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Member created successfully.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['member_deleted'])): ?>
                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Member deleted successfully.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['member_updated'])): ?>
                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Member updated successfully.
                </div>
            <?php endif; ?>

            <!-- Member error message -->

            <?php if (isset($_GET['member_error'])): ?>
                <div class="mb-6 rounded-lg border border-red-900 bg-red-950/40 p-4 text-sm text-red-300">
                    <?= escape(
                        $_GET['member_error'] === 'related'
                            ? 'This member cannot be deleted because they have related loans.'
                            : 'Unable to delete this member.'
                    ) ?>
                </div>
            <?php endif; ?>


            <!-- Books section -->

            <section>

                <div class="mb-6">
                    <h3 class="text-xl font-semibold">
                        Books catalog
                    </h3>

                    <p class="mt-1 text-sm text-zinc-500">
                        <?= count($books) ?> books found
                    </p>
                </div>

                <form method="GET" action="dashboard.php" class="mb-6 flex gap-3">

                    <input
                        type="text"
                        name="search"
                        value="<?= escape($search) ?>"
                        placeholder="Search by title or author..."
                        class="w-full max-w-md rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    <button
                        type="submit"
                        class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>
                        <a href="dashboard.php"
                            class="rounded-lg border border-zinc-700 px-5 py-3 text-sm hover:bg-zinc-900">
                            Clear
                        </a>
                    <?php endif; ?>

                </form>

                <div class="overflow-x-auto rounded-xl border border-zinc-800">

                    <table class="w-full text-left text-sm">

                        <thead class="bg-zinc-900 text-zinc-400">
                            <tr>
                                <th class="px-6 py-4 font-medium">Title</th>
                                <th class="px-6 py-4 font-medium">Author</th>
                                <th class="px-6 py-4 font-medium">ISBN</th>
                                <th class="px-6 py-4 font-medium">Year</th>
                                <th class="px-6 py-4 font-medium">Copies</th>
                                <th class="px-6 py-4 font-medium">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-zinc-800">

                            <?php if (!empty($books)): ?>

                                <?php foreach ($books as $book): ?>

                                    <tr class="hover:bg-zinc-900">

                                        <td class="px-6 py-4 font-medium">
                                            <?= escape($book['title']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($book['author']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($book['isbn']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($book['publication_year'] ?? '—') ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($book['copies']) ?>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">

                                                <a href="edit_book.php?id=<?= escape($book['book_id']) ?>"
                                                    class="text-blue-400 hover:text-blue-300">
                                                    Edit
                                                </a>

                                                <form method="POST" action="delete_book.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this book?');">

                                                    <input
                                                        type="hidden"
                                                        name="book_id"
                                                        value="<?= escape($book['book_id']) ?>">

                                                    <button
                                                        type="submit"
                                                        class="text-red-400 hover:text-red-300">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-zinc-500">
                                        No books found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <!-- Members section -->

            <section class="mt-12">

                <div class="mb-6 flex items-center justify-between">

                    <div>
                        <h3 class="text-xl font-semibold">
                            Members
                        </h3>

                        <p class="mt-1 text-sm text-zinc-500">
                            <?= count($members) ?> members found
                        </p>
                    </div>

                    <a href="add_member.php"
                        class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">
                        + Add member
                    </a>

                </div>

                <form method="GET" action="dashboard.php" class="mb-6 flex gap-3">

                    <input
                        type="text"
                        name="member_search"
                        value="<?= escape($memberSearch) ?>"
                        placeholder="Search by name or email..."
                        class="w-full max-w-md rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                    <button
                        type="submit"
                        class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200">
                        Search
                    </button>

                    <?php if ($memberSearch !== ''): ?>
                        <a href="dashboard.php"
                            class="rounded-lg border border-zinc-700 px-5 py-3 text-sm hover:bg-zinc-900">
                            Clear
                        </a>
                    <?php endif; ?>

                </form>

                <div class="overflow-x-auto rounded-xl border border-zinc-800">

                    <table class="w-full text-left text-sm">

                        <thead class="bg-zinc-900 text-zinc-400">
                            <tr>
                                <th class="px-6 py-4 font-medium">First name</th>
                                <th class="px-6 py-4 font-medium">Last name</th>
                                <th class="px-6 py-4 font-medium">Email</th>
                                <th class="px-6 py-4 font-medium">Phone</th>
                                <th class="px-6 py-4 font-medium">Joined At</th>
                                <th class="px-6 py-4 font-medium">Status</th>
                                <th class="px-6 py-4 font-medium">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-zinc-800">

                            <?php if (!empty($members)): ?>

                                <?php foreach ($members as $member): ?>

                                    <tr class="hover:bg-zinc-900">

                                        <td class="px-6 py-4 font-medium">
                                            <?= escape($member['first_name']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($member['last_name']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($member['email']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($member['phone'] ?? '—') ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($member['join_date'] ?? '—') ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($member['status'] ?? '—') ?>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">

                                                <a href="edit_member.php?id=<?= escape($member['member_id']) ?>"
                                                    class="text-blue-400 hover:text-blue-300">
                                                    Edit
                                                </a>

                                                <form method="POST" action="delete_member.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this member?');">

                                                    <input
                                                        type="hidden"
                                                        name="member_id"
                                                        value="<?= escape($member['member_id']) ?>">

                                                    <button
                                                        type="submit"
                                                        class="text-red-400 hover:text-red-300">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-zinc-500">
                                        No members found.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</body>

</html>