<?php
require_once __DIR__ . '/config.php';

$stmt = $pdo->prepare('SELECT id, username, password, CHAR_LENGTH(password) AS len FROM users WHERE username = ?');
$stmt->execute(['admin']);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo "Result: admin row users table mein nahi mili.";
    exit;
}

echo "ID: " . (int)$row['id'] . "<br>";
echo "Hash length: " . (int)$row['len'] . "<br>";
echo "Verify 1234: " . (password_verify('1234', $row['password']) ? 'TRUE (OK)' : 'FALSE (FAIL)') . "<br>";