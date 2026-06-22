<?php
include 'config/database.php';
include 'includes/auth_check.php';
include 'includes/db_helpers.php';

// Pastikan kolom is_seen_admin ada
ensure_column($conn, 'transaksi', 'is_seen_admin', 'TINYINT(1) NOT NULL DEFAULT 0');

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
                                    <td><?php echo $row['no_invoice']; ?></td>
                                    <td><?php echo $row['nama_pelanggan']; ?></td>
                                    <td><?php echo status_badge($row['status_lunas']); ?></td>
                                    <td class="fw-bold">Rp <?php echo format_rupiah($row['total_belanja']); ?></td>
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

<script src="assets/js/batch_actions.js"></script>
<script>
function toggleSelectAllTransaksi(master) {
    toggleSelectAll(master, '.transaksi-checkbox');
}

function deleteSelectedTransaksi() {
    batchDelete(
        '.transaksi-checkbox:checked',
        'api/delete_transactions.php',
        'Hapus transaksi yang dipilih secara permanen?',
        'Gagal menghapus transaksi.',
        'Silakan pilih minimal satu transaksi yang akan dihapus.'
    );
}
</script>

<?php include 'includes/footer.php'; ?>
