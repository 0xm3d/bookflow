
<?php

session_start();

require_once '/var/www/bookflow/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

$categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    header('Location: categories.php');
    exit;
}

try {

    // Check whether this category is assigned to any books.
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM book_categories WHERE category_id = ?"
    );

    $stmt->execute([$categoryId]);

    $booksCount = $stmt->fetchColumn();

    if ($booksCount > 0) {
        header('Location: categories.php?error=linked');
        exit;
    }

    // Delete the category.
    $stmt = $pdo->prepare(
        "DELETE FROM categories WHERE category_id = ?"
    );

    $stmt->execute([$categoryId]);

    if ($stmt->rowCount() === 0) {
        header('Location: categories.php?error=general');
        exit;
    }

    header('Location: categories.php?success=deleted');
    exit;
} catch (PDOException $e) {

    header('Location: categories.php?error=general');
    exit;
}
