<?php
include '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: ../master.php?status=error&message=" . urlencode("ID produk tidak diberikan"));
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("DELETE FROM produk WHERE id = ?");
if (!$stmt) {
    header("Location: ../master.php?status=error&message=" . urlencode("Gagal menyiapkan query: " . $conn->error));
    exit;
}

$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    header("Location: ../master.php?status=error&message=" . urlencode("Gagal menghapus produk: " . $stmt->error));
    exit;
}

if ($stmt->affected_rows === 0) {
    header("Location: ../master.php?status=error&message=" . urlencode("Produk dengan ID tersebut tidak ditemukan"));
    exit;
}

header("Location: ../master.php?status=deleted");
?>
