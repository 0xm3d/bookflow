<?php

session_start();

require_once '/var/www/bookflow/config/database.php';

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

// Validate member ID
$memberId = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);

if ($memberId === false || $memberId === null || $memberId < 1) {
    header('Location: dashboard.php');
    exit;
}

try {

    // Start transaction
    $pdo->beginTransaction();

    // Prepare deletion query
    $stmt = $pdo->prepare(
        "DELETE FROM members WHERE member_id = ?"
    );

    // Execute with the member ID
    $stmt->execute([$memberId]);

    // Check whether a member was deleted
    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        header('Location: dashboard.php');
        exit;
    }

    // Confirm deletion
    $pdo->commit();

    header('Location: dashboard.php?member_deleted=1');
    exit;
} catch (PDOException $e) {

    // Undo transaction if something failed
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Handle database errors
    if ($e->getCode() === '23000') {
        header('Location: dashboard.php?member_error=related');
    } else {
        header('Location: dashboard.php?member_error=general');
    }

    exit;
}
