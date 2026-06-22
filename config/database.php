<?php
$host = 'localhost';
$username = 'root';
$password = ''; // Sesuaikan dengan password database Anda
$database = 'meatmart';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Koneksi database gagal. Silakan hubungi administrator.");
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL (Sesuaikan jika di dalam folder)
$base_url = 'http://localhost:8000'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
