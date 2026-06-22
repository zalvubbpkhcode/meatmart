<?php
session_start();

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

$valid_user = getenv('APP_USER') ?: 'Asenk';
$valid_pass = getenv('APP_PASSWORD') ?: 'changeme';

if ($username === $valid_user && hash_equals($valid_pass, $password)) {
    $_SESSION['user'] = $username;
    header("Location: dashboard.php");
    exit;
} else {
    header("Location: index.php?error=1");
    exit;
}
?>