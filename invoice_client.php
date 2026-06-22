<?php
include 'config/database.php';

if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['customer'])) {
    die("Pelanggan tidak ditemukan");
}

$customer = $_GET['customer'];

$stmt = $conn->prepare("SELECT 
        COUNT(*) AS total_transaksi,
        SUM(total_belanja) AS total_omzet,
        SUM(CASE WHEN status_lunas = 1 THEN total_belanja ELSE 0 END) AS total_lunas,
        SUM(CASE WHEN status_lunas = 0 THEN total_belanja ELSE 0 END) AS total_hutang
    FROM transaksi
    WHERE nama_pelanggan = ?");
$stmt->bind_param("s", $customer);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$detailStmt = $conn->prepare("SELECT * FROM transaksi WHERE nama_pelanggan = ? ORDER BY tanggal ASC");
$detailStmt->bind_param("s", $customer);
$detailStmt->execute();
$details = $detailStmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Invoice <?php echo htmlspecialchars($customer); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #eee; font-family: monospace; }
        .invoice-box {
            max-width: 900px;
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
            <h4>REKAP PEMBELIAN PELANGGAN</h4>
            <p>
                Pelanggan: <strong><?php echo htmlspecialchars($customer); ?></strong><br>
                Dicetak: <?php echo date('d/m/Y H:i'); ?>
            </p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <h6 class="text-muted mb-1">Total Transaksi</h6>
            <h4><?php echo (int)($summary['total_transaksi'] ?? 0); ?></h4>
        </div>
        <div class="col-md-4">
            <h6 class="text-muted mb-1">Total Pembelian</h6>
            <h4>Rp <?php echo number_format($summary['total_omzet'] ?? 0, 0, ',', '.'); ?></h4>
        </div>
        <div class="col-md-4">
            <h6 class="text-muted mb-1">Piutang (Belum Lunas)</h6>
            <h4>Rp <?php echo number_format($summary['total_hutang'] ?? 0, 0, ',', '.'); ?></h4>
        </div>
    </div>

    <table class="table table-bordered">
        <thead class="table-light">
            <tr>
                <th>Tanggal</th>
                <th>No Invoice</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($details->num_rows > 0): ?>
                <?php while($row = $details->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                        <td><?php echo $row['no_invoice']; ?></td>
                        <td><?php echo strtoupper($row['tipe_pembayaran']); ?></td>
                        <td>
                            <?php if($row['status_lunas'] == 1): ?>
                                <span class="text-success">LUNAS</span>
                            <?php else: ?>
                                <span class="text-danger">HUTANG</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">Rp <?php echo number_format($row['total_belanja'], 0, ',', '.'); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center py-3">Belum ada transaksi untuk pelanggan ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-end fw-bold">Total Pembelian</td>
                <td class="text-end fw-bold">Rp <?php echo number_format($summary['total_omzet'] ?? 0, 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
        <a href="riwayat.php" class="btn btn-secondary">Kembali</a>
    </div>
</div>

</body>
</html>

