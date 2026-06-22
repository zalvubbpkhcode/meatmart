<?php
include '../config/database.php';

if (empty($_SESSION['is_admin'])) {
    http_response_code(403);
    exit('Forbidden');
}

$columnDefs = [
    'harga_modal' => "DOUBLE NOT NULL DEFAULT 0",
    'diskon_persen' => "INT NOT NULL DEFAULT 0",
    'deskripsi_diskon' => "VARCHAR(255) NULL",
    'harga_diskon' => "DOUBLE NULL"
];

foreach ($columnDefs as $col => $def) {
    $check = $conn->query("SHOW COLUMNS FROM produk LIKE '{$col}'");
    if (!$check || $check->num_rows === 0) {
        $conn->query("ALTER TABLE produk ADD COLUMN {$col} {$def}");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama_produk'];
    $kategori = $_POST['kategori_id'];
    $harga_modal = isset($_POST['harga_modal']) ? floatval($_POST['harga_modal']) : 0;
    $harga = isset($_POST['harga']) ? floatval($_POST['harga']) : 0;
    $stok = $_POST['stok'];
    $deskripsi = $_POST['deskripsi'];
    $harga_diskon = isset($_POST['harga_diskon']) ? floatval($_POST['harga_diskon']) : 0;
    $diskon = 0;
    if ($harga_diskon > 0 && $harga_diskon < $harga) {
        $diskon = round((($harga - $harga_diskon) / $harga) * 100);
    } else {
        $harga_diskon = null;
    }
    $ket_diskon = isset($_POST['deskripsi_diskon']) ? $_POST['deskripsi_diskon'] : '';
    $gambar = '';

    // Upload Gambar
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $target_dir = "../assets/img/";
        $filename = time() . "_" . basename($_FILES["gambar"]["name"]);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($ext, $allowed_ext) && $_FILES['gambar']['size'] <= 5 * 1024 * 1024) {
            $target_file = $target_dir . $filename;
            if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
                $gambar = $filename;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO produk (nama_produk, kategori_id, harga_modal, harga, stok, gambar, deskripsi, diskon_persen, deskripsi_diskon, harga_diskon) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "siddissisd",
        $nama,          // s
        $kategori,      // i
        $harga_modal,   // d
        $harga,         // d
        $stok,          // i
        $gambar,        // s
        $deskripsi,     // s
        $diskon,        // i
        $ket_diskon,    // s
        $harga_diskon   // d
    );
    
    if ($stmt->execute()) {
        header("Location: ../master.php?status=success");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
