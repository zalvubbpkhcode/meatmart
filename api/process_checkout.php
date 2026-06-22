<?php
include '../config/database.php';

$xenditHelperPath = __DIR__ . '/xendit_helper.php';
if (file_exists($xenditHelperPath)) {
    include $xenditHelperPath;
} else {
    if (!function_exists('createXenditInvoice')) {
        function createXenditInvoice($external_id, $amount, $payer_email = 'customer@meatmart.com', $description = 'MeatMart Payment') {
            return [
                'status' => 'error',
                'message' => 'Xendit belum dikonfigurasi'
            ];
        }
    }
}

ob_start();
set_error_handler(function($severity, $message, $file, $line) {
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

header('Content-Type: application/json');

if (!isset($_POST['cart']) || !isset($_POST['payment_type'])) {
    echo json_encode(['status' => 'error', 'message' => 'Data cart dan payment_type diperlukan']);
    exit;
}

$cart = json_decode($_POST['cart'], true);
if ($cart === null && json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['status' => 'error', 'message' => 'Format cart tidak valid: ' . json_last_error_msg()]);
    exit;
}
$payment_type = $_POST['payment_type'];
$cash_amount = isset($_POST['cash_amount']) ? floatval($_POST['cash_amount']) : 0;
$customer_name = isset($_POST['customer_name']) ? trim($_POST['customer_name']) : 'Umum';
$note = isset($_POST['note']) ? trim($_POST['note']) : '';
$alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
$latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? $_POST['latitude'] : null;
$longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? $_POST['longitude'] : null;
$bukti_transfer = '';

if (empty($cart)) {
    echo json_encode(['status' => 'error', 'message' => 'Keranjang kosong']);
    exit;
}

$conn->begin_transaction();

try {
    // 1. Hitung Total
    $total_belanja = 0;
    foreach ($cart as $item) {
        $total_belanja += $item['price'] * $item['qty'];
        
        $stmt_check = $conn->prepare("SELECT stok FROM produk WHERE id = ? FOR UPDATE");
        if (!$stmt_check) {
            throw new Exception("Gagal menyiapkan pengecekan stok: " . $conn->error);
        }
        $stmt_check->bind_param("i", $item['id']);
        $stmt_check->execute();
        $stmt_check->bind_result($stok);
        if (!$stmt_check->fetch()) {
            $stmt_check->close();
            throw new Exception("Produk dengan ID " . $item['id'] . " tidak ditemukan.");
        }
        $stmt_check->close();
        
        if ($stok < $item['qty']) {
            throw new Exception("Stok untuk produk " . $item['name'] . " tidak mencukupi. Sisa: " . $stok);
        }
    }

    $kembalian = 0;
    $status_lunas = 1;
    $bayar = 0;

    if ($payment_type === 'hutang') {
        $status_lunas = 0;
        $bayar = 0; 
    } elseif ($payment_type === 'transfer') {
        // Handle Upload Bukti Transfer
        if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../assets/bukti_transfer/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $ext = pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION);
            $filename = 'transfer_' . time() . '_' . rand(100,999) . '.' . $ext;
            
            if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $uploadDir . $filename)) {
                $bukti_transfer = $filename;
            } else {
                throw new Exception("Gagal upload bukti transfer");
            }
        }
        
        $bayar = $total_belanja; // Asumsi transfer pas
        $status_lunas = 1; // Anggap lunas jika sudah upload bukti
    } else {
        // Tunai
        if ($cash_amount < $total_belanja) {
            throw new Exception("Uang tunai kurang!");
        }
        $bayar = $cash_amount;
        $kembalian = $cash_amount - $total_belanja;
    }

    // 2. Buat Transaksi Header
    $no_invoice = 'INV-' . date('YmdHis') . '-' . rand(100, 999);
    
    // Handle Xendit Payment
    $xendit_id = null;
    $payment_url = null;
    
    if ($payment_type === 'xendit') {
        $status_lunas = 0; // Belum lunas sampai dibayar
        $xendit_response = createXenditInvoice($no_invoice, $total_belanja);
        
        if (isset($xendit_response['id'])) {
            $xendit_id = $xendit_response['id'];
            $payment_url = $xendit_response['invoice_url'];
        } else {
             throw new Exception("Gagal membuat Invoice Xendit: " . ($xendit_response['message'] ?? 'Unknown Error'));
        }
    }

    // Pastikan kolom-kolom tambahan ada di tabel transaksi
    $transaksiColumns = [
        'alamat'        => "TEXT NULL",
        'bukti_transfer'=> "VARCHAR(255) NULL",
        'latitude'      => "VARCHAR(50) NULL",
        'longitude'     => "VARCHAR(50) NULL",
        'xendit_id'     => "VARCHAR(100) NULL",
        'payment_url'   => "TEXT NULL",
        'is_seen_admin' => "TINYINT(1) NOT NULL DEFAULT 0"
    ];

    foreach ($transaksiColumns as $col => $def) {
        $checkCol = $conn->query("SHOW COLUMNS FROM transaksi LIKE '{$col}'");
        if (!$checkCol || $checkCol->num_rows === 0) {
            $conn->query("ALTER TABLE transaksi ADD COLUMN {$col} {$def}");
        }
    }

    $query = "INSERT INTO transaksi (no_invoice, total_belanja, bayar, kembalian, tipe_pembayaran, nama_pelanggan, catatan, status_lunas, alamat, bukti_transfer, latitude, longitude, xendit_id, payment_url, is_seen_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Gagal menyiapkan query transaksi: " . $conn->error);
    }
    $stmt->bind_param("sdddsssisssdss", $no_invoice, $total_belanja, $bayar, $kembalian, $payment_type, $customer_name, $note, $status_lunas, $alamat, $bukti_transfer, $latitude, $longitude, $xendit_id, $payment_url);
    
    if (!$stmt->execute()) {
        throw new Exception("Gagal simpan transaksi: " . $stmt->error);
    }
    
    $transaksi_id = $conn->insert_id;

    // 3. Masukkan Detail & Kurangi Stok
    $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (transaksi_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt_detail) {
        throw new Exception("Gagal menyiapkan query detail: " . $conn->error);
    }
    $stmt_update_stok = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
    if (!$stmt_update_stok) {
        throw new Exception("Gagal menyiapkan query update stok: " . $conn->error);
    }

    foreach ($cart as $item) {
        $subtotal = $item['price'] * $item['qty'];
        $stmt_detail->bind_param("iiidd", $transaksi_id, $item['id'], $item['qty'], $item['price'], $subtotal);
        if (!$stmt_detail->execute()) {
            throw new Exception("Gagal menyimpan detail transaksi untuk produk ID " . $item['id'] . ": " . $stmt_detail->error);
        }

        $stmt_update_stok->bind_param("ii", $item['qty'], $item['id']);
        if (!$stmt_update_stok->execute()) {
            throw new Exception("Gagal mengupdate stok untuk produk ID " . $item['id'] . ": " . $stmt_update_stok->error);
        }
    }

    $conn->commit();
    ob_end_clean();
    echo json_encode([
        'status' => 'success', 
        'invoice_id' => $no_invoice,
        'payment_url' => $payment_url
    ]);

} catch (Exception $e) {
    $conn->rollback();
    if (ob_get_length()) {
        ob_end_clean();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
