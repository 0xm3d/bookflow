
<?php

session_start();

require_once '/var/www/bookflow/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: loans.php');
    exit;
}

$loanId = filter_input(INPUT_POST, 'loan_id', FILTER_VALIDATE_INT);

if ($loanId === false || $loanId === null || $loanId < 1) {
    header('Location: loans.php');
    exit;
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM loans WHERE loan_id = ?"
    );

    $stmt->execute([$loanId]);

    if ($stmt->rowCount() === 0) {
        header('Location: loans.php?loan_error=not_found');
        exit;
    }

    header('Location: loans.php?loan_deleted=1');
    exit;
} catch (PDOException $e) {

    header('Location: loans.php?loan_error=general');
    exit;
}
