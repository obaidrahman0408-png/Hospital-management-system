<?php
require_once __DIR__ . '/config.php';

$username = 'admin';
$passwordHash = password_hash('1234', PASSWORD_DEFAULT);

$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([$passwordHash, $existing['id']]);
    echo "Admin password updated to 1234.";
} else {
    $insert = $pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
    $insert->execute([$username, $passwordHash]);
    echo "Admin user created with password 1234.";
}