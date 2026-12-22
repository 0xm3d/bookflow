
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
    die("Email already exists!");
}

$password = readline("Enter your password: ");

do {
    $confirmation = readline("Verify your password: ");
} while ($confirmation !== $password);

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

do {
    $role = readline("Choose your role: 1- manager  2- librarian => ");
} while ($role !== '1' && $role !== '2');

if ($role === '1') {
    $role = "manager";
} else {
    $role = "librarian";
}

$stmt = $pdo->prepare(
    "INSERT INTO users (username, email, password_hash, user_role)
    VALUES (?, ?, ?, ?)"
);

$stmt->execute([$userName, $email, $hashedPassword, $role]);

echo "Account created successfully!\n";
