<?php
include '../config/database.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: ../index.php');
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: ../master.php?status=deleted");
}
?>
