<?php
session_start();

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

// Credentials check
// User: Asenk
// Pass: LoveLan99
if ($username === 'Asenk' && $password === 'LoveLan99') {
    $_SESSION['user'] = $username;
    header("Location: dashboard.php");
    exit;
} else {
    header("Location: index.php?error=1");
    exit;
}
?>