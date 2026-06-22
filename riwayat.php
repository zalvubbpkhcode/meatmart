<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

// Pastikan kolom is_seen_admin ada
$checkSeen = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'is_seen_admin'");
if (!$checkSeen || $checkSeen->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN is_seen_admin TINYINT(1) NOT NULL DEFAULT 0");
}

// Tandai semua order sebagai sudah dilihat ketika admin buka halaman riwayat
$conn->query("UPDATE transaksi SET is_seen_admin = 1 WHERE is_seen_admin = 0");

include 'includes/header.php';

// Ambil data riwayat
$query = "SELECT * FROM transaksi ORDER BY tanggal DESC";
$result = $conn->query($query);
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-history text-danger"></i> Riwayat Transaksi</h2>
        <button class="btn btn-outline-danger" type="button" onclick="deleteSelectedTransaksi()">
            <i class="fas fa-trash"></i> Hapus Dipilih
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px;">
                                <input type="checkbox" id="select_all_transaksi" onclick="toggleSelectAllTransaksi(this)">
                            </th>
                            <th>Tanggal</th>
                            <th>Invoice</th>
                            <th>Pelanggan</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="transaksi-checkbox" value="<?php echo $row['id']; ?>">
                                    </td>
                                    <td><?php echo date('d M Y H:i', strtotime($row['tanggal'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['no_invoice']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_pelanggan']); ?></td>
                                    <td>
                                        <?php if($row['status_lunas'] == 1): ?>
                                            <span class="badge bg-success">Lunas</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Hutang</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold">Rp <?php echo number_format($row['total_belanja'], 0, ',', '.'); ?></td>
                                    <td>
                                        <a href="invoice.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="fas fa-eye"></i> Detail / Print
                                        </a>
                                        <a href="invoice_client.php?customer=<?php echo urlencode($row['nama_pelanggan']); ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                                            <i class="fas fa-file-invoice-dollar"></i> Total Klien
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">Belum ada transaksi.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleSelectAllTransaksi(master) {
    var checks = document.querySelectorAll('.transaksi-checkbox');
    checks.forEach(function(ch) {
        ch.checked = master.checked;
    });
}

function deleteSelectedTransaksi() {
    var checks = document.querySelectorAll('.transaksi-checkbox:checked');
    if (!checks.length) {
        alert('Silakan pilih minimal satu transaksi yang akan dihapus.');
        return;
    }
    if (!confirm('Hapus transaksi yang dipilih secara permanen?')) {
        return;
    }
    var ids = [];
    checks.forEach(function(ch) {
        ids.push(ch.value);
    });
    fetch('api/delete_transactions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ids: ids })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.status === 'success') {
            location.reload();
        } else {
            alert('Gagal menghapus transaksi.');
        }
    })
    .catch(function() {
        alert('Terjadi kesalahan saat menghapus data.');
    });
}
</script>

<?php include 'includes/footer.php'; ?>
