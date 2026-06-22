<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
include 'includes/header.php';

$query = "SELECT * FROM transaksi WHERE status_lunas = 0 ORDER BY tanggal DESC";
$result = $conn->query($query);

$produk_query = "SELECT id, nama_produk, harga, 
    CASE 
        WHEN harga_diskon IS NOT NULL AND harga_diskon > 0 AND harga_diskon < harga 
        THEN harga_diskon 
        ELSE harga 
    END AS harga_jual
    FROM produk
    ORDER BY nama_produk ASC";
$produk_result = $conn->query($produk_query);
$produk_data = [];
if ($produk_result && $produk_result->num_rows > 0) {
    while ($row = $produk_result->fetch_assoc()) {
        $produk_data[] = $row;
    }
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-credit-card text-danger"></i> Daftar Hutang</h2>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-danger" type="button" onclick="deleteSelectedHutang()">
                <i class="fas fa-trash"></i> Hapus Dipilih
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addHutangModal">
                <i class="fas fa-plus"></i> Add New Hutang
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width:40px;">
                                <input type="checkbox" id="select_all_hutang" onclick="toggleSelectAllHutang(this)">
                            </th>
                            <th>Tanggal</th>
                            <th>Invoice</th>
                            <th>Pelanggan</th>
                            <th>Catatan</th>
                            <th>Total Tagihan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="hutang-checkbox" value="<?php echo $row['id']; ?>">
                                    </td>
                                    <td><?php echo date('d M Y H:i', strtotime($row['tanggal'])); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $row['no_invoice']; ?></span></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['nama_pelanggan']); ?></td>
                                    <td><?php echo htmlspecialchars($row['catatan']); ?></td>
                                    <td class="text-danger fw-bold">Rp <?php echo number_format($row['total_belanja'], 0, ',', '.'); ?></td>
                                    <td>
                                        <a href="invoice.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="fas fa-print"></i> Invoice
                                        </a>
                                        <button class="btn btn-sm btn-success" onclick="lunasiHutang(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-check"></i> Lunasi
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">Tidak ada data hutang.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Hutang Manual -->
<div class="modal fade" id="addHutangModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="api/create_manual_debt.php" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Hutang Manual</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Produk Hutang</label>
                        <div id="hutang_items"></div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addHutangItem()">Tambah Produk</button>
                    </div>
                    <div class="mb-3">
                        <label>Perkiraan Total Hutang</label>
                        <input type="text" id="hutang_total_preview" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label>Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Keterangan hutang (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Buat Invoice Hutang</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function lunasiHutang(id) {
    if(confirm('Apakah hutang ini sudah lunas?')) {
        // Simple AJAX to update status
        fetch('api/update_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'id=' + id + '&status=1'
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload();
            } else {
                alert('Gagal update');
            }
        });
    }
}

function toggleSelectAllHutang(master) {
    var checks = document.querySelectorAll('.hutang-checkbox');
    checks.forEach(function(ch) {
        ch.checked = master.checked;
    });
}

function deleteSelectedHutang() {
    var checks = document.querySelectorAll('.hutang-checkbox:checked');
    if (!checks.length) {
        alert('Silakan pilih minimal satu hutang yang akan dihapus.');
        return;
    }
    if (!confirm('Hapus hutang yang dipilih secara permanen?')) {
        return;
    }
    var ids = [];
    checks.forEach(function(ch) {
        ids.push(ch.value);
    });
    fetch('api/delete_debts.php', {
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
            alert('Gagal menghapus hutang.');
        }
    })
    .catch(function() {
        alert('Terjadi kesalahan saat menghapus data.');
    });
}

var hutangProducts = <?php echo json_encode($produk_data); ?>;

function addHutangItem() {
    var container = document.getElementById('hutang_items');
    if (!container || !hutangProducts || hutangProducts.length === 0) return;
    var row = document.createElement('div');
    row.className = 'row g-2 align-items-end mb-2 hutang-item';
    var selectCol = document.createElement('div');
    selectCol.className = 'col-7';
    var select = document.createElement('select');
    select.name = 'produk_id[]';
    select.required = true;
    select.className = 'form-select hutang-produk';
    var optEmpty = document.createElement('option');
    optEmpty.value = '';
    optEmpty.textContent = '-- Pilih Produk --';
    select.appendChild(optEmpty);
    hutangProducts.forEach(function(p) {
        var opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.nama_produk + ' - Rp ' + Number(p.harga_jual).toLocaleString('id-ID');
        opt.dataset.harga = p.harga_jual;
        select.appendChild(opt);
    });
    selectCol.appendChild(select);
    var qtyCol = document.createElement('div');
    qtyCol.className = 'col-3';
    var qtyInput = document.createElement('input');
    qtyInput.type = 'number';
    qtyInput.name = 'qty[]';
    qtyInput.className = 'form-control hutang-qty';
    qtyInput.value = '1';
    qtyInput.min = '1';
    qtyInput.required = true;
    qtyCol.appendChild(qtyInput);
    var delCol = document.createElement('div');
    delCol.className = 'col-2';
    var delBtn = document.createElement('button');
    delBtn.type = 'button';
    delBtn.className = 'btn btn-outline-danger w-100';
    delBtn.textContent = 'X';
    delBtn.onclick = function() {
        removeHutangItem(delBtn);
    };
    delCol.appendChild(delBtn);
    row.appendChild(selectCol);
    row.appendChild(qtyCol);
    row.appendChild(delCol);
    select.addEventListener('change', updatePreviewTotalHutang);
    qtyInput.addEventListener('input', updatePreviewTotalHutang);
    container.appendChild(row);
    updatePreviewTotalHutang();
}

function removeHutangItem(btn) {
    var row = btn.closest('.hutang-item');
    var container = document.getElementById('hutang_items');
    if (row && container) {
        container.removeChild(row);
        updatePreviewTotalHutang();
    }
}

function updatePreviewTotalHutang() {
    var rows = document.querySelectorAll('.hutang-item');
    var totalInput = document.getElementById('hutang_total_preview');
    if (!totalInput) return;
    var total = 0;
    rows.forEach(function(row) {
        var select = row.querySelector('.hutang-produk');
        var qtyEl = row.querySelector('.hutang-qty');
        if (!select || !qtyEl) return;
        var selected = select.options[select.selectedIndex];
        var harga = selected && selected.dataset.harga ? parseFloat(selected.dataset.harga) : 0;
        var qty = parseInt(qtyEl.value || '0', 10);
        if (harga > 0 && qty > 0) {
            total += harga * qty;
        }
    });
    if (total > 0) {
        totalInput.value = 'Rp ' + total.toLocaleString('id-ID');
    } else {
        totalInput.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    addHutangItem();
});
</script>

<?php include 'includes/footer.php'; ?>
