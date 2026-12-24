<?php
session_start();

require_once '/var/www/bookflow/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

if (!$bookId || $bookId < 1) {
    header('Location: dashboard.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "DELETE FROM book_categories WHERE book_id = ?"
    );
    $stmt->execute([$bookId]);

    $stmt = $pdo->prepare(
        "DELETE FROM books WHERE book_id = ?"
    );
    $stmt->execute([$bookId]);

    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        header('Location: dashboard.php');
        exit;
    }

    $pdo->commit();

    header('Location: dashboard.php?deleted=1');
    exit;
} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {
        header('Location: dashboard.php?error=related');
    } else {
        header('Location: dashboard.php?error=general');
    }

    exit;
}
