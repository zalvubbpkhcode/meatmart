<?php
include 'config/database.php';
include 'includes/auth_check.php';
include 'includes/header.php';

include 'includes/db_helpers.php';
include 'includes/date_filter.php';

// Pastikan kolom harga_modal sudah ada di tabel produk
ensure_column($conn, 'produk', 'harga_modal', 'DOUBLE NOT NULL DEFAULT 0');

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
                    <h3>Rp <?php echo format_rupiah($summary['total_omzet'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Sudah Lunas</h6>
                    <h3>Rp <?php echo format_rupiah($summary['total_lunas'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Piutang (Hutang)</h6>
                    <h3>Rp <?php echo format_rupiah($summary['total_hutang'] ?? 0); ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">Perkiraan Laba Kotor</h6>
                    <h3>Rp <?php echo format_rupiah($laba_kotor); ?></h3>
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
                                    <td><?php echo $row['no_invoice']; ?></td>
                                    <td><?php echo $row['nama_pelanggan']; ?></td>
                                    <td><?php echo strtoupper($row['tipe_pembayaran']); ?></td>
                                    <td><?php echo status_badge($row['status_lunas']); ?></td>
                                    <td class="fw-bold">Rp <?php echo format_rupiah($row['total_belanja']); ?></td>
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
