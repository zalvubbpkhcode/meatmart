<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
include 'includes/header.php';

// Fetch Data
$products = $conn->query("SELECT p.*, k.nama_kategori FROM produk p LEFT JOIN kategori k ON p.kategori_id = k.id ORDER BY p.id DESC");
$categories = $conn->query("SELECT * FROM kategori ORDER BY id DESC");
?>

<div class="container-fluid">
    <h2 class="mb-4"><i class="fas fa-cog text-danger"></i> Master Data</h2>

    <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="produk-tab" data-bs-toggle="tab" data-bs-target="#produk" type="button">Produk</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="kategori-tab" data-bs-toggle="tab" data-bs-target="#kategori" type="button">Kategori</button>
        </li>
    </ul>

    <div class="tab-content" id="myTabContent">
        <!-- Tab Produk -->
        <div class="tab-pane fade show active" id="produk">
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addProdukModal">
                <i class="fas fa-plus"></i> Tambah Produk
            </button>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga Jual</th>
                                <th>Stok</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($p = $products->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($p['nama_produk']); ?></td>
                                <td><?php echo htmlspecialchars($p['nama_kategori']); ?></td>
                                <td>Rp <?php echo number_format($p['harga'],0,',','.'); ?></td>
                                <td><?php echo $p['stok']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editProduct(<?php echo json_encode($p); ?>)'><i class="fas fa-edit"></i></button>
                                    <a href="api/delete_product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab Kategori -->
        <div class="tab-pane fade" id="kategori">
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addKategoriModal">
                <i class="fas fa-plus"></i> Tambah Kategori
            </button>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <ul class="list-group">
                        <?php while($c = $categories->fetch_assoc()): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo htmlspecialchars($c['nama_kategori']); ?>
                            <a href="api/delete_category.php?id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></a>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Produk -->
<div class="modal fade" id="addProdukModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="api/save_product.php" method="POST" enctype="multipart/form-data">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Kategori</label>
                        <select name="kategori_id" class="form-select" required>
                            <?php 
                            $categories->data_seek(0); // Reset pointer
                            while($c = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c['nama_kategori']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Harga Modal</label>
                        <input type="number" name="harga_modal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Harga Jual</label>
                        <input type="number" name="harga" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Stok Awal</label>
                        <input type="number" name="stok" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Harga Setelah Diskon</label>
                            <input type="number" name="harga_diskon" class="form-control" placeholder="Kosongkan jika tidak ada diskon">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Ket. Diskon</label>
                            <input type="text" name="deskripsi_diskon" class="form-control" placeholder="Contoh: Promo Lebaran">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Gambar (Optional)</label>
                        <input type="file" name="gambar" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addKategoriModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="api/save_category.php" method="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Produk -->
<div class="modal fade" id="editProdukModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="api/update_product.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nama Produk</label>
                        <input type="text" name="nama_produk" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Kategori</label>
                        <select name="kategori_id" id="edit_kategori" class="form-select" required>
                            <?php 
                            $categories->data_seek(0); // Reset pointer
                            while($c = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c['nama_kategori']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Harga Modal</label>
                        <input type="number" name="harga_modal" id="edit_harga_modal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Harga Jual</label>
                        <input type="number" name="harga" id="edit_harga" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Stok</label>
                        <input type="number" name="stok" id="edit_stok" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Harga Setelah Diskon</label>
                            <input type="number" name="harga_diskon" id="edit_harga_diskon" class="form-control" placeholder="Kosongkan jika tidak ada diskon">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Ket. Diskon</label>
                            <input type="text" name="deskripsi_diskon" id="edit_ket_diskon" class="form-control" placeholder="Contoh: Promo Lebaran">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Ganti Gambar (Optional)</label>
                        <input type="file" name="gambar" class="form-control">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengganti gambar.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function editProduct(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.nama_produk;
    document.getElementById('edit_kategori').value = data.kategori_id;
    document.getElementById('edit_harga_modal').value = data.harga_modal || 0;
    document.getElementById('edit_harga').value = data.harga;
    document.getElementById('edit_stok').value = data.stok;
    document.getElementById('edit_deskripsi').value = data.deskripsi || '';
    document.getElementById('edit_harga_diskon').value = data.harga_diskon || '';
    document.getElementById('edit_ket_diskon').value = data.deskripsi_diskon || '';
    
    var myModal = new bootstrap.Modal(document.getElementById('editProdukModal'));
    myModal.show();
}
</script>

<?php include 'includes/footer.php'; ?>
