<?php
include '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: ../master.php?status=error&message=" . urlencode("ID kategori tidak diberikan"));
    exit;
}

$id = (int) $_GET['id'];

$stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
if (!$stmt) {
    header("Location: ../master.php?status=error&message=" . urlencode("Gagal menyiapkan query: " . $conn->error));
    exit;
}

$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    header("Location: ../master.php?status=error&message=" . urlencode("Gagal menghapus kategori: " . $stmt->error));
    exit;
}

if ($stmt->affected_rows === 0) {
    header("Location: ../master.php?status=error&message=" . urlencode("Kategori dengan ID tersebut tidak ditemukan"));
    exit;
}

header("Location: ../master.php?status=deleted");
?>
