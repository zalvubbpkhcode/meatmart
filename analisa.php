<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
include 'includes/header.php';

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'hari';
$date   = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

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
        p.nama_produk,
        SUM(td.qty) AS total_qty,
        SUM(td.subtotal) AS total_nominal
    FROM transaksi_detail td
    JOIN transaksi t ON td.transaksi_id = t.id
    JOIN produk p ON td.produk_id = p.id
    WHERE t.tanggal BETWEEN ? AND ?
    GROUP BY td.produk_id
    ORDER BY total_qty DESC
    LIMIT 5");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

$produkNames = [];
$produkQty   = [];
$produkNom   = [];
while ($row = $result->fetch_assoc()) {
    $produkNames[] = $row['nama_produk'];
    $produkQty[]   = (int)$row['total_qty'];
    $produkNom[]   = (float)$row['total_nominal'];
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chart-line text-danger"></i> Analisa Produk Terlaris</h2>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form class="row g-3 align-items-end" method="GET">
                <div class="col-md-3">
                    <label class="form-label">Periode Analisa</label>
                    <select name="filter" class="form-select">
                        <option value="hari"   <?php echo $filter === 'hari' ? 'selected' : ''; ?>>Harian</option>
                        <option value="minggu" <?php echo $filter === 'minggu' ? 'selected' : ''; ?>>Mingguan</option>
                        <option value="bulan"  <?php echo $filter === 'bulan' ? 'selected' : ''; ?>>Bulanan</option>
                        <option value="tahun"  <?php echo $filter === 'tahun' ? 'selected' : ''; ?>>Tahunan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Acuan</label>
                    <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Terapkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm" style="height:260px;">
                <div class="card-body p-3" style="height:100%;">
                    <h5 class="mb-2">Top Produk Berdasarkan Qty</h5>
                    <div style="height:190px;">
                        <canvas id="chartProdukQty"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="mb-3">Produk Terlaris (Qty)</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Produk</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($produkNames) > 0): ?>
                                    <?php for ($i = 0; $i < count($produkNames); $i++): ?>
                                        <tr>
                                            <td><?php echo $i + 1; ?></td>
                                            <td><?php echo $produkNames[$i]; ?></td>
                                            <td class="text-end"><?php echo number_format($produkQty[$i], 0, ',', '.'); ?></td>
                                            <td class="text-end">Rp <?php echo number_format($produkNom[$i], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3">Belum ada penjualan pada periode ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    var produkLabels = <?php echo json_encode($produkNames); ?>;
    var produkQty = <?php echo json_encode($produkQty); ?>;

    if (produkLabels.length > 0) {
        var ctx = document.getElementById('chartProdukQty').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: produkLabels,
                datasets: [{
                    label: 'Qty Terjual',
                    data: produkQty,
                    backgroundColor: 'rgba(220, 38, 38, 0.7)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
