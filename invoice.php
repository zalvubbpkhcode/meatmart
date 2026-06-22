<?php
include 'config/database.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['id'])) {
    die("ID Transaksi tidak ditemukan");
}

$id = $_GET['id'];
$query = "SELECT * FROM transaksi WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();

if (!$transaksi) {
    die("Transaksi tidak ditemukan");
}

// Ambil Detail
$query_detail = "SELECT td.*, p.nama_produk FROM transaksi_detail td JOIN produk p ON td.produk_id = p.id WHERE td.transaksi_id = ?";
$stmt_detail = $conn->prepare($query_detail);
$stmt_detail->bind_param("i", $id);
$stmt_detail->execute();
$details = $stmt_detail->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $transaksi['no_invoice']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #eee; font-family: monospace; }
        .invoice-box {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            background: white;
        }
        @media print {
            body { background: white; }
            .invoice-box { box-shadow: none; border: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="row mb-4">
        <div class="col-8">
            <h2>MeatMart</h2>
            <p>Jalan Daging Segar No. 1<br>Jakarta, Indonesia</p>
        </div>
        <div class="col-4 text-end">
            <h4>INVOICE</h4>
            <p>
                No: <strong><?php echo $transaksi['no_invoice']; ?></strong><br>
                Tanggal: <?php echo date('d/m/Y H:i', strtotime($transaksi['tanggal'])); ?><br>
                Pelanggan: <?php echo htmlspecialchars($transaksi['nama_pelanggan']); ?>
            </p>
        </div>
    </div>

    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th>Produk</th>
                <th class="text-end">Harga</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while($item = $details->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['nama_produk']); ?></td>
                <td class="text-end">Rp <?php echo number_format($item['harga_satuan'], 0, ',', '.'); ?></td>
                <td class="text-center"><?php echo $item['qty']; ?></td>
                <td class="text-end">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-end fw-bold">Total Tagihan</td>
                <td class="text-end fw-bold">Rp <?php echo number_format($transaksi['total_belanja'], 0, ',', '.'); ?></td>
            </tr>
            <?php if($transaksi['tipe_pembayaran'] == 'tunai'): ?>
            <tr>
                <td colspan="3" class="text-end">Bayar</td>
                <td class="text-end">Rp <?php echo number_format($transaksi['bayar'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="3" class="text-end">Kembali</td>
                <td class="text-end">Rp <?php echo number_format($transaksi['kembalian'], 0, ',', '.'); ?></td>
            </tr>
            <?php endif; ?>
        </tfoot>
    </table>

    <div class="row mt-4">
        <div class="col-6">
            <p><strong>Metode Pembayaran:</strong> <?php echo strtoupper($transaksi['tipe_pembayaran']); ?></p>
            <p><strong>Status:</strong> <?php echo ($transaksi['status_lunas'] == 1) ? '<span class="text-success">LUNAS</span>' : '<span class="text-danger">BELUM LUNAS</span>'; ?></p>
            <?php if($transaksi['catatan']): ?>
                <p><strong>Catatan:</strong> <?php echo htmlspecialchars($transaksi['catatan']); ?></p>
            <?php endif; ?>
        </div>
        <div class="col-6 text-end mt-5">
            <p>( Tanda Tangan )</p>
        </div>
    </div>

    <div class="text-center mt-5 no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak Invoice</button>
        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </div>
</div>

</body>
</html>
