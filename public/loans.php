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
$success = '';

// Handle book return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_loan'])) {

    $loanId = filter_input(INPUT_POST, 'loan_id', FILTER_VALIDATE_INT);

    if (!$loanId || $loanId < 1) {
        $errors[] = 'Invalid loan ID.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT book_id
                FROM loans
                WHERE loan_id = ? AND return_date IS NULL
                FOR UPDATE
            ");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $pdo->rollBack();
                $errors[] = 'Loan not found or already returned.';
            } else {
                $stmt = $pdo->prepare("
                    UPDATE loans
                    SET return_date = CURDATE()
                    WHERE loan_id = ?
                ");
                $stmt->execute([$loanId]);

                $stmt = $pdo->prepare("
                    UPDATE books
                    SET copies = copies + 1
                    WHERE book_id = ?
                ");
                $stmt->execute([$loan['book_id']]);

                $pdo->commit();

                header('Location: loans.php?returned=1');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to return this book. Please try again.';
        }
    }
}

// Handle loan deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_loan'])) {

    $loanId = filter_input(INPUT_POST, 'loan_id', FILTER_VALIDATE_INT);

    if (!$loanId || $loanId < 1) {
        $errors[] = 'Invalid loan ID.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT book_id, return_date
                FROM loans
                WHERE loan_id = ?
                FOR UPDATE
            ");
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $pdo->rollBack();
                $errors[] = 'Loan not found.';
            } else {
                // Restore the copy only if the loan is still active
                if ($loan['return_date'] === null) {
                    $stmt = $pdo->prepare("
                        UPDATE books
                        SET copies = copies + 1
                        WHERE book_id = ?
                    ");
                    $stmt->execute([$loan['book_id']]);
                }

                $stmt = $pdo->prepare("
                    DELETE FROM loans
                    WHERE loan_id = ?
                ");
                $stmt->execute([$loanId]);

                $pdo->commit();

                header('Location: loans.php?deleted=1');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to delete this loan. Please try again.';
        }
    }
}

// Retrieve all loans
$stmt = $pdo->prepare("
    SELECT
        loans.*,
        members.first_name,
        members.last_name,
        books.title
    FROM loans
    INNER JOIN members ON loans.member_id = members.member_id
    INNER JOIN books ON loans.book_id = books.book_id
    ORDER BY loans.loan_id DESC
");

$stmt->execute();
$loans = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookflow - Loans</title>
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
                class="mt-2 block rounded-lg px-4 py-3 text-sm font-medium text-zinc-400 hover:bg-zinc-800 hover:text-white">
                Categories
            </a>

            <a href="loans.php"
                class="mt-2 block rounded-lg bg-zinc-800 px-4 py-3 text-sm font-medium">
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

            <div class="mb-8 flex items-center justify-between">

                <div>

                    <h1 class="text-3xl font-bold">
                        Loans Management
                    </h1>

                    <p class="mt-2 text-zinc-400">
                        Manage book loans and returns.
                    </p>

                </div>

                <a href="dashboard.php"
                    class="rounded-lg border border-zinc-700 px-4 py-2 text-sm hover:bg-zinc-800">
                    Back to dashboard
                </a>

            </div>

            <!-- Success messages -->

            <?php if (isset($_GET['returned'])): ?>

                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Book returned successfully.
                </div>

            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>

                <div class="mb-6 rounded-lg border border-green-800 bg-green-950/40 p-4 text-sm text-green-400">
                    Loan deleted successfully.
                </div>

            <?php endif; ?>

            <!-- Error messages -->

            <?php if (!empty($errors)): ?>

                <div class="mb-6 rounded-lg border border-red-800 bg-red-950 p-4 text-sm text-red-300">

                    <?php foreach ($errors as $error): ?>
                        <p><?= escape($error) ?></p>
                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <div class="overflow-hidden rounded-xl border border-zinc-800 bg-zinc-900">

                <div class="border-b border-zinc-800 px-6 py-4">

                    <h2 class="text-lg font-semibold">
                        All Loans
                    </h2>

                    <p class="text-sm text-zinc-400">
                        <?= count($loans) ?> loans found
                    </p>

                </div>

                <div class="overflow-x-auto">

                    <table class="w-full text-left text-sm">

                        <thead class="bg-zinc-800/60 text-zinc-400">

                            <tr>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Member</th>
                                <th class="px-6 py-4">Book</th>
                                <th class="px-6 py-4">Borrow Date</th>
                                <th class="px-6 py-4">Due Date</th>
                                <th class="px-6 py-4">Return Date</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-zinc-800">

                            <?php if (empty($loans)): ?>

                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-zinc-400">
                                        No loans found.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($loans as $loan): ?>

                                    <tr class="hover:bg-zinc-800/40">

                                        <td class="px-6 py-4 font-medium">
                                            <?= escape($loan['loan_id']) ?>
                                        </td>

                                        <td class="px-6 py-4 font-medium">
                                            <?= escape($loan['first_name'] . ' ' . $loan['last_name']) ?>
                                        </td>

                                        <td class="px-6 py-4">
                                            <?= escape($loan['title']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($loan['borrow_date']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= escape($loan['due_date']) ?>
                                        </td>

                                        <td class="px-6 py-4 text-zinc-400">
                                            <?= $loan['return_date'] !== null
                                                ? escape($loan['return_date'])
                                                : '—' ?>
                                        </td>

                                        <td class="px-6 py-4">

                                            <?php if ($loan['return_date'] === null): ?>

                                                <span class="rounded-full bg-yellow-500/10 px-3 py-1 text-xs font-medium text-yellow-400">
                                                    Borrowed
                                                </span>

                                            <?php else: ?>

                                                <span class="rounded-full bg-green-500/10 px-3 py-1 text-xs font-medium text-green-400">
                                                    Returned
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td class="px-6 py-4">

                                            <div class="flex items-center gap-3">

                                                <?php if ($loan['return_date'] === null): ?>

                                                    <form
                                                        method="POST"
                                                        action="loans.php"
                                                        onsubmit="return confirm('Are you sure you want to mark this book as returned?');">

                                                        <input
                                                            type="hidden"
                                                            name="loan_id"
                                                            value="<?= escape($loan['loan_id']) ?>">

                                                        <button
                                                            type="submit"
                                                            name="return_loan"
                                                            class="rounded-lg bg-green-600 px-3 py-2 text-xs font-medium text-white hover:bg-green-500">
                                                            Return Book
                                                        </button>

                                                    </form>

                                                <?php else: ?>

                                                    <span class="text-xs text-zinc-500">
                                                        Completed
                                                    </span>

                                                <?php endif; ?>

                                                <form
                                                    method="POST"
                                                    action="loans.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this loan?');">

                                                    <input
                                                        type="hidden"
                                                        name="loan_id"
                                                        value="<?= escape($loan['loan_id']) ?>">

                                                    <button
                                                        type="submit"
                                                        name="delete_loan"
                                                        class="text-red-400 hover:text-red-300">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>

    </div>

</body>

</html>