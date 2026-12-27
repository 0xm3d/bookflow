<?php

require __DIR__ . '/../config/database.php';

$userName = readline("Enter a username: ");

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$userName]);
$existingUser = $stmt->fetch();

if ($existingUser) {
    die("Username already exists!\n");
}

$email = readline("Enter your email: ");

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$existingEmail = $stmt->fetch();

if ($existingEmail) {
    die("Email already exists!\n");
}

$password = readline("Enter your password: ");

do {
    $confirmation = readline("Verify your password: ");
} while ($confirmation !== $password);

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$role = "manager";

$stmt = $pdo->prepare(
    "INSERT INTO users (username, email, password_hash, user_role)
    VALUES (?, ?, ?, ?)"
);

$stmt->execute([$userName, $email, $hashedPassword, $role]);

echo "Manager account created successfully!\n";
