<?php
include '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $produk_ids     = isset($_POST['produk_id']) && is_array($_POST['produk_id']) ? $_POST['produk_id'] : [];
    $qtys           = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : [];
    $catatan        = isset($_POST['catatan']) ? trim($_POST['catatan']) : '';

    if ($nama_pelanggan === '' || empty($produk_ids) || empty($qtys) || count($produk_ids) !== count($qtys)) {
        die('Data tidak valid');
    }

    $conn->begin_transaction();

    try {
        $items = [];
        $total_belanja = 0;

        for ($i = 0; $i < count($produk_ids); $i++) {
            $pid = (int)$produk_ids[$i];
            $qty = (int)$qtys[$i];
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }

            $stmt_produk = $conn->prepare("SELECT harga, harga_diskon, stok FROM produk WHERE id = ? FOR UPDATE");
            $stmt_produk->bind_param("i", $pid);
            $stmt_produk->execute();
            $res_produk = $stmt_produk->get_result();
            $produk = $res_produk->fetch_assoc();

            if (!$produk) {
                throw new Exception('Produk tidak ditemukan');
            }

            if ($produk['stok'] < $qty) {
                throw new Exception('Stok tidak mencukupi');
            }

            $harga_normal = (float)$produk['harga'];
            $harga_diskon = $produk['harga_diskon'] !== null ? (float)$produk['harga_diskon'] : 0;
            $harga_satuan = $harga_diskon > 0 && $harga_diskon < $harga_normal ? $harga_diskon : $harga_normal;
            $subtotal = $harga_satuan * $qty;
            $total_belanja += $subtotal;

            $items[] = [
                'produk_id' => $pid,
                'qty' => $qty,
                'harga_satuan' => $harga_satuan,
                'subtotal' => $subtotal
            ];
        }

        if ($total_belanja <= 0 || empty($items)) {
            throw new Exception('Item hutang tidak valid');
        }

        $no_invoice   = 'INV-HUT-' . date('YmdHis') . '-' . rand(100, 999);
        $tipe_bayar   = 'hutang';
        $status_lunas = 0;
        $bayar        = 0;
        $kembalian    = 0;

        $stmt = $conn->prepare("INSERT INTO transaksi (no_invoice, total_belanja, bayar, kembalian, tipe_pembayaran, nama_pelanggan, catatan, status_lunas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "sdddsssi",
            $no_invoice,
            $total_belanja,
            $bayar,
            $kembalian,
            $tipe_bayar,
            $nama_pelanggan,
            $catatan,
            $status_lunas
        );

        if (!$stmt->execute()) {
            throw new Exception('Gagal simpan transaksi');
        }

        $transaksi_id = $conn->insert_id;

        $stmt_detail = $conn->prepare("INSERT INTO transaksi_detail (transaksi_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt_detail) {
            throw new Exception('Gagal menyiapkan query detail: ' . $conn->error);
        }
        $stmt_update = $conn->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
        if (!$stmt_update) {
            throw new Exception('Gagal menyiapkan query update stok: ' . $conn->error);
        }

        foreach ($items as $it) {
            $stmt_detail->bind_param("iiidd", $transaksi_id, $it['produk_id'], $it['qty'], $it['harga_satuan'], $it['subtotal']);
            if (!$stmt_detail->execute()) {
                throw new Exception('Gagal menyimpan detail hutang: ' . $stmt_detail->error);
            }

            $stmt_update->bind_param("ii", $it['qty'], $it['produk_id']);
            if (!$stmt_update->execute()) {
                throw new Exception('Gagal mengupdate stok: ' . $stmt_update->error);
            }
        }

        $conn->commit();
        header('Location: ../hutang.php?status=manual_created');
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>
