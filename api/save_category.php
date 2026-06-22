<?php
include '../config/database.php';

if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    exit('Forbidden');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama_kategori'];

    $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
    $stmt->bind_param("s", $nama);
    
    if ($stmt->execute()) {
        header("Location: ../master.php?status=success");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
