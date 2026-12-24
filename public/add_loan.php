<?php

session_start();

require_once '/var/www/bookflow/config/database.php';
require_once '/var/www/bookflow/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];

$errors = [];
$success = '';

$stmt = $pdo->query("SELECT * FROM members ORDER BY first_name ASC");
$members = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM books WHERE copies > 0 ORDER BY title ASC");
$books = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $member_id = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);
    $book_id = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
    $borrow_date = trim($_POST['borrow_date'] ?? '');

    // validate member
    $stmt = $pdo->prepare("SELECT member_id FROM members WHERE member_id = ?");
    $stmt->execute([$member_id]);

    if (!$member_id || !$stmt->fetch()) {
        $errors[] = "Please select a valid member.";
    }

    // validate borrow date
    $date = DateTime::createFromFormat('!Y-m-d', $borrow_date);

    if (!$date || $date->format('Y-m-d') !== $borrow_date) {
        $errors[] = "Please enter a valid borrow date.";
    } elseif ($date > new DateTime('today')) {
        $errors[] = "Borrow date cannot be in the future.";
    }

    // calculate due date
    if (empty($errors)) {
        $due_date = clone $date;
        $due_date->modify('+14 days');
        $due_date = $due_date->format('Y-m-d');

        try {
            $pdo->beginTransaction();

            // check book availability
            $stmt = $pdo->prepare("
                SELECT book_id
                FROM books
                WHERE book_id = ? AND copies > 0
                FOR UPDATE
            ");

            $stmt->execute([$book_id]);

            if (!$book_id || !$stmt->fetch()) {
                throw new Exception("The selected book is unavailable.");
            }

            // create loan
            $stmt = $pdo->prepare("
                INSERT INTO loans (borrow_date, due_date, member_id, book_id)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $borrow_date,
                $due_date,
                $member_id,
                $book_id
            ]);

            $pdo->commit();

            $success = "Loan created successfully.";
        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();
        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Something went wrong while creating the loan.";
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
                class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Add a book
            </a>

            <a href="loans.php"
                class="block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Loans
            </a>

            <a href="add_loan.php"
                class="block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
                Add loans
            </a>

            <div class="mt-10 border-t border-zinc-800 pt-6">
                <p class="text-sm font-medium"><?= escape($username) ?></p>
                <p class="mt-1 text-xs text-zinc-500">Manager account</p>

                <a href="logout.php"
                    class="mt-5 block text-sm text-red-400 hover:text-red-300">
                    Logout
                </a>
            </div>

        </aside>

        <main class="min-w-0 flex-1 p-8">

            <div class="mb-8">
                <h1 class="text-3xl font-bold">Create a Loan</h1>
                <p class="mt-2 text-zinc-400">
                    Assign a book to a library member.
                </p>
            </div>

            <div class="max-w-2xl rounded-xl border border-zinc-800 bg-zinc-900 p-6">

                <?php if (!empty($errors)): ?>
                    <div class="mb-6 rounded-lg border border-red-800 bg-red-950 p-4 text-sm text-red-300">
                        <?php foreach ($errors as $error): ?>
                            <p><?= escape($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                    <div class="mb-6 rounded-lg border border-green-800 bg-green-950 p-4 text-sm text-green-300">
                        <?= escape($success) ?>
                        <a href="loans.php" class="ml-2 underline">View loans</a>
                    </div>
                <?php endif; ?>

                <form action="add_loan.php" method="POST" class="space-y-6">

                    <div>
                        <label for="member_id"
                            class="mb-2 block text-sm font-medium text-zinc-300">
                            Select Member
                        </label>

                        <select name="member_id" id="member_id" required
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-800 px-4 py-3 text-sm text-white outline-none focus:border-zinc-500">

                            <option value="">Choose a member</option>

                            <?php foreach ($members as $member): ?>
                                <option value="<?= escape($member['member_id']) ?>"
                                    <?= isset($member_id) && (int) $member_id === (int) $member['member_id'] ? 'selected' : '' ?>>
                                    <?= escape($member['first_name'] . ' ' . $member['last_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="book_id"
                            class="mb-2 block text-sm font-medium text-zinc-300">
                            Select Book
                        </label>

                        <select name="book_id" id="book_id" required
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-800 px-4 py-3 text-sm text-white outline-none focus:border-zinc-500">

                            <option value="">Choose a book</option>

                            <?php foreach ($books as $book): ?>
                                <option value="<?= escape($book['book_id']) ?>"
                                    <?= isset($book_id) && (int) $book_id === (int) $book['book_id'] ? 'selected' : '' ?>>
                                    <?= escape($book['title']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label for="borrow_date"
                            class="mb-2 block text-sm font-medium text-zinc-300">
                            Borrow Date
                        </label>

                        <input type="date" name="borrow_date" id="borrow_date" required
                            value="<?= escape($borrow_date ?? '') ?>"
                            class="w-full rounded-lg border border-zinc-700 bg-zinc-800 px-4 py-3 text-sm text-white outline-none focus:border-zinc-500">
                    </div>

                    <p class="text-sm text-zinc-500">
                        The due date will automatically be set to 14 days after the borrow date.
                    </p>

                    <div class="flex items-center justify-end gap-3 border-t border-zinc-800 pt-6">

                        <a href="loans.php"
                            class="rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                            Cancel
                        </a>

                        <button type="submit"
                            class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-zinc-950 hover:bg-zinc-200">
                            Create Loan
                        </button>

                    </div>

                </form>

            </div>

        </main>

    </div>

</body>

</html>