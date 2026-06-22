<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
include 'includes/header.php';

// Default filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'hari';
$date   = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Pastikan kolom harga_modal sudah ada di tabel produk
$checkHargaModal = $conn->query("SHOW COLUMNS FROM produk LIKE 'harga_modal'");
if (!$checkHargaModal || $checkHargaModal->num_rows === 0) {
    $conn->query("ALTER TABLE produk ADD COLUMN harga_modal DOUBLE NOT NULL DEFAULT 0");
}

$startDate = null;
$endDate   = null;

if ($filter === 'hari') {
    $startDate = $date . ' 00:00:00';
    $endDate   = $date . ' 23:59:59';
} elseif ($filter === 'minggu') {
    $timestamp = strtotime($date);
    $startDate = date('Y-m-d 00:00:00', strtotime('monday this week', $timestamp));
    $endDate   = date('Y-m-d 23:59:59', strtotime('sunday this week', $timestamp));
} elseif ($filter === 'bulan') {
    $startDate = date('Y-m-01 00:00:00', strtotime($date));
    $endDate   = date('Y-m-t 23:59:59', strtotime($date));
} elseif ($filter === 'tahun') {
    $year      = date('Y', strtotime($date));
    $startDate = $year . '-01-01 00:00:00';
    $endDate   = $year . '-12-31 23:59:59';
}

$stmt = $conn->prepare("SELECT 
        COUNT(*) AS total_transaksi,
        SUM(total_belanja) AS total_omzet,
        SUM(CASE WHEN status_lunas = 1 THEN total_belanja ELSE 0 END) AS total_lunas,
        SUM(CASE WHEN status_lunas = 0 THEN total_belanja ELSE 0 END) AS total_hutang
    FROM transaksi
    WHERE tanggal BETWEEN ? AND ?");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$profitStmt = $conn->prepare("SELECT 
        SUM(td.qty * COALESCE(p.harga_modal, 0)) AS total_modal
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE t.tanggal BETWEEN ? AND ?");
$profitStmt->bind_param("ss", $startDate, $endDate);
$profitStmt->execute();
$profitData = $profitStmt->get_result()->fetch_assoc();
$total_modal = isset($profitData['total_modal']) ? (float)$profitData['total_modal'] : 0;
$laba_kotor = (float)($summary['total_omzet'] ?? 0) - $total_modal;

$detailStmt = $conn->prepare("SELECT * FROM transaksi WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal DESC");
$detailStmt->bind_param("ss", $startDate, $endDate);
$detailStmt->execute();
$details = $detailStmt->get_result();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chart-bar text-danger"></i> Laporan Keuangan</h2>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-9">
                    <form class="row g-3 align-items-end" method="GET">
                        <div class="col-md-4">
                            <label class="form-label">Jenis Laporan</label>
                            <select name="filter" class="form-select">
                                <option value="hari"   <?php echo $filter === 'hari' ? 'selected' : ''; ?>>Harian</option>
                                <option value="minggu" <?php echo $filter === 'minggu' ? 'selected' : ''; ?>>Mingguan</option>
                                <option value="bulan"  <?php echo $filter === 'bulan' ? 'selected' : ''; ?>>Bulanan</option>
                                <option value="tahun"  <?php echo $filter === 'tahun' ? 'selected' : ''; ?>>Tahunan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Acuan</label>
                            <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Terapkan
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-3 text-md-end">
                    <a href="laporan_export_excel.php?filter=<?php echo urlencode($filter); ?>&date=<?php echo urlencode($date); ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Download Excel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Total Transaksi</h6>
                    <h3><?php echo (int)($summary['total_transaksi'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Total Omzet (Penjualan)</h6>
                    <h3>Rp <?php echo number_format($summary['total_omzet'] ?? 0, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Sudah Lunas</h6>
                    <h3>Rp <?php echo number_format($summary['total_lunas'] ?? 0, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Piutang (Hutang)</h6>
                    <h3>Rp <?php echo number_format($summary['total_hutang'] ?? 0, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Perkiraan Laba Kotor</h6>
                    <h3>Rp <?php echo number_format($laba_kotor, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="mb-3">Detail Transaksi</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Invoice</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($details->num_rows > 0): ?>
                            <?php while($row = $details->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('d M Y H:i', strtotime($row['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['no_invoice']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_pelanggan']); ?></td>
                                    <td><?php echo strtoupper($row['tipe_pembayaran']); ?></td>
                                    <td>
                                        <?php if($row['status_lunas'] == 1): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Hutang</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold">Rp <?php echo number_format($row['total_belanja'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">Tidak ada transaksi pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
