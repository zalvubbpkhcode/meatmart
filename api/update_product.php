<?php
include '../config/database.php';
include '../includes/db_helpers.php';
include '../includes/image_upload.php';

ensure_columns($conn, 'produk', [
    'harga_modal' => "DOUBLE NOT NULL DEFAULT 0",
    'diskon_persen' => "INT NOT NULL DEFAULT 0",
    'deskripsi_diskon' => "VARCHAR(255) NULL",
    'harga_diskon' => "DOUBLE NULL"
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $nama = $_POST['nama_produk'];
    $kategori = $_POST['kategori_id'];
    $harga_modal = isset($_POST['harga_modal']) ? floatval($_POST['harga_modal']) : 0;
    $harga = isset($_POST['harga']) ? floatval($_POST['harga']) : 0;
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];
    $harga_diskon_input = isset($_POST['harga_diskon']) ? floatval($_POST['harga_diskon']) : 0;
    $discount = calculate_discount($harga, $harga_diskon_input);
    $diskon = $discount['diskon_persen'];
    $harga_diskon = $discount['harga_diskon'];
    $ket_diskon = isset($_POST['deskripsi_diskon']) ? $_POST['deskripsi_diskon'] : '';
    
    $gambar = handle_image_upload('gambar', '../assets/img/');

    if ($gambar !== null) {
        $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, kategori_id=?, harga_modal=?, harga=?, stok=?, gambar=?, deskripsi=?, diskon_persen=?, deskripsi_diskon=?, harga_diskon=? WHERE id=?");
        $stmt->bind_param(
            "siddissisdi",
            $nama,        // s
            $kategori,    // i
            $harga_modal, // d
            $harga,       // d
            $stok,        // i
            $gambar,      // s
            $deskripsi,   // s
            $diskon,      // i
            $ket_diskon,  // s
            $harga_diskon,// d
            $id           // i
        );
    } else {
        $stmt = $conn->prepare("UPDATE produk SET nama_produk=?, kategori_id=?, harga_modal=?, harga=?, stok=?, deskripsi=?, diskon_persen=?, deskripsi_diskon=?, harga_diskon=? WHERE id=?");
        $stmt->bind_param(
            "siddisisdi",
            $nama,        // s
            $kategori,    // i
            $harga_modal, // d
            $harga,       // d
            $stok,        // i
            $deskripsi,   // s
            $diskon,      // i
            $ket_diskon,  // s
            $harga_diskon,// d
            $id           // i
        );
    }
    
    if ($stmt->execute()) {
        header("Location: ../master.php?status=updated");
    } else {
        echo "Error: " . $conn->error;
    }
}

