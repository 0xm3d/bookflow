<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'] ?? 'Manager';

$errors = [];

$memberId = '';
$bookId = '';
$borrowDate = date('Y-m-d');
$dueDate = date('Y-m-d', strtotime('+14 days'));

// Retrieve active members
$stmt = $pdo->prepare("
    SELECT member_id, first_name, last_name
    FROM members
    WHERE status = 'active'
    ORDER BY first_name ASC
");

$stmt->execute();
$members = $stmt->fetchAll();

// Retrieve available books
$stmt = $pdo->prepare("
    SELECT book_id, title, author, copies
    FROM books
    WHERE copies > 0
    ORDER BY title ASC
");

$stmt->execute();
$books = $stmt->fetchAll();

// Handle loan creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $memberId = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);
    $bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

    $borrowDate = trim($_POST['borrow_date'] ?? '');
    $dueDate = trim($_POST['due_date'] ?? '');

    if (!$memberId || $memberId < 1) {
        $errors[] = 'Please select a valid member.';
    }

    if (!$bookId || $bookId < 1) {
        $errors[] = 'Please select a valid book.';
    }

    // Validate dates strictly
    $borrowDateObject = DateTime::createFromFormat('!Y-m-d', $borrowDate);
    $dueDateObject = DateTime::createFromFormat('!Y-m-d', $dueDate);

    if (
        !$borrowDateObject ||
        $borrowDateObject->format('Y-m-d') !== $borrowDate ||
        !$dueDateObject ||
        $dueDateObject->format('Y-m-d') !== $dueDate
    ) {
        $errors[] = 'Please provide valid dates.';
    } elseif ($dueDate < $borrowDate) {
        $errors[] = 'The due date cannot be before the borrow date.';
    }

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Check that the member exists and is active
            $stmt = $pdo->prepare("
                SELECT member_id
                FROM members
                WHERE member_id = ? AND status = 'active'
            ");

            $stmt->execute([$memberId]);

            if (!$stmt->fetch()) {
                throw new Exception('The selected member is not available.');
            }

            // Check book availability and lock its row
            $stmt = $pdo->prepare("
                SELECT copies
                FROM books
                WHERE book_id = ?
                FOR UPDATE
            ");

            $stmt->execute([$bookId]);
            $book = $stmt->fetch();

            if (!$book || $book['copies'] < 1) {
                throw new Exception('The selected book is not available.');
            }

            // Insert the loan
            $stmt = $pdo->prepare("
                INSERT INTO loans (member_id, book_id, borrow_date, due_date)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $memberId,
                $bookId,
                $borrowDate,
                $dueDate
            ]);

            // Decrease available copies
            $stmt = $pdo->prepare("
                UPDATE books
                SET copies = copies - 1
                WHERE book_id = ? AND copies > 0
            ");

            $stmt->execute([$bookId]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('No copies are available for this book.');
            }

            $pdo->commit();

            header('Location: loans.php?created=1');
            exit;
        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e instanceof PDOException
                ? 'Something went wrong while creating the loan.'
                : $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow - Add Loan</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="min-h-screen bg-zinc-950 text-zinc-100">

    <div class="flex min-h-screen">

        <!-- Sidebar -->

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
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Categories
            </a>

            <a href="loans.php"
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Loans
            </a>

            <a href="add_loan.php"
                class="mt-2 block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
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

        <!-- Main content -->

        <main class="min-w-0 flex-1 p-8">

            <div class="mb-8">

                <a href="loans.php"
                    class="text-sm text-zinc-400 hover:text-white">
                    ← Back to loans
                </a>

                <h1 class="mt-5 text-3xl font-bold">
                    Create a loan
                </h1>

                <p class="mt-2 text-zinc-400">
                    Register a new book loan for a library member.
                </p>

            </div>

            <!-- Error messages -->

            <?php if (!empty($errors)): ?>

                <div class="mb-6 rounded-lg border border-red-800 bg-red-950 p-4 text-sm text-red-300">

                    <?php foreach ($errors as $error): ?>
                        <p><?= escape($error) ?></p>
                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <?php if (empty($members) || empty($books)): ?>

                <div class="mb-6 rounded-lg border border-yellow-800 bg-yellow-950/40 p-4 text-sm text-yellow-300">

                    <?php if (empty($members)): ?>
                        No active members available.
                    <?php endif; ?>

                    <?php if (empty($books)): ?>
                        No books with available copies.
                    <?php endif; ?>

                </div>

            <?php endif; ?>

            <form method="POST" action="add_loan.php"
                class="max-w-2xl space-y-6 rounded-xl border border-zinc-800 bg-zinc-900 p-8">

                <!-- Member -->

                <div>

                    <label for="member_id"
                        class="mb-2 block text-sm font-medium text-zinc-300">
                        Select member
                    </label>

                    <select
                        id="member_id"
                        name="member_id"
                        required
                        class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                        <option value="">Choose a member</option>

                        <?php foreach ($members as $member): ?>

                            <option
                                value="<?= escape($member['member_id']) ?>"
                                <?= (string) $memberId === (string) $member['member_id'] ? 'selected' : '' ?>>

                                <?= escape($member['first_name'] . ' ' . $member['last_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Book -->

                <div>

                    <label for="book_id"
                        class="mb-2 block text-sm font-medium text-zinc-300">
                        Select book
                    </label>

                    <select
                        id="book_id"
                        name="book_id"
                        required
                        class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                        <option value="">Choose a book</option>

                        <?php foreach ($books as $book): ?>

                            <option
                                value="<?= escape($book['book_id']) ?>"
                                <?= (string) $bookId === (string) $book['book_id'] ? 'selected' : '' ?>>

                                <?= escape($book['title']) ?>
                                — <?= escape($book['author']) ?>
                                (<?= escape($book['copies']) ?> available)

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Borrow date -->

                <div>

                    <label for="borrow_date"
                        class="mb-2 block text-sm font-medium text-zinc-300">
                        Borrow date
                    </label>

                    <input
                        type="date"
                        id="borrow_date"
                        name="borrow_date"
                        value="<?= escape($borrowDate) ?>"
                        required
                        class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                </div>

                <!-- Due date -->

                <div>

                    <label for="due_date"
                        class="mb-2 block text-sm font-medium text-zinc-300">
                        Due date
                    </label>

                    <input
                        type="date"
                        id="due_date"
                        name="due_date"
                        value="<?= escape($dueDate) ?>"
                        required
                        class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm outline-none focus:border-zinc-500">

                </div>

                <!-- Buttons -->

                <div class="flex items-center justify-end gap-3 pt-4">

                    <a href="loans.php"
                        class="rounded-lg border border-zinc-700 px-5 py-3 text-sm font-medium text-zinc-300 hover:bg-zinc-800">
                        Cancel
                    </a>

                    <button
                        type="submit"
                        <?= empty($members) || empty($books) ? 'disabled' : '' ?>
                        class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-900 hover:bg-zinc-200 disabled:cursor-not-allowed disabled:opacity-50">
                        Create loan
                    </button>

                </div>

            </form>

        </main>

    </div>

</body>

</html>