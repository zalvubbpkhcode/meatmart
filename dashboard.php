<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$dataFile = 'data.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, '[]');
}

$items = json_decode(file_get_contents($dataFile), true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sisir Kantor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .navbar-brand { font-weight: bold; }
        .card-img-top { height: 200px; object-fit: cover; background: #eee; }
        .badge-stock { position: absolute; top: 10px; right: 10px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top mb-4">
        <div class="container">
            <a class="navbar-brand" href="#">Sisir Kantor</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3">Admin: <?php 
                    $username = $_SESSION['user'];
                    if (is_array($username)) {
                        $username = $username['username'] ?? 'Admin';
                    }
                    echo htmlspecialchars((string)$username); 
                ?></span>
                <a href="logout.php" class="btn btn-light btn-sm text-primary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Add Item Form -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Tambah Barang Baru</h5>
            </div>
            <div class="card-body">
                <form action="actions.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Nama Barang</label>
                            <input type="text" class="form-control" name="name" required placeholder="Contoh: Kursi Kantor">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="category" required>
                                <option value="">Pilih...</option>
                                <option value="Furniture">Furniture</option>
                                <option value="Elektronik">Elektronik</option>
                                <option value="ATK">ATK</option>
                                <option value="Dokumen">Dokumen</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Jumlah</label>
                            <input type="number" class="form-control" name="quantity" required min="0" value="1">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Lokasi</label>
                            <input type="text" class="form-control" name="location" placeholder="Contoh: Ruang Rapat">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Merk Barang</label>
                            <input type="text" class="form-control" name="brand" placeholder="Contoh: IKEA, Samsung">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pengguna</label>
                            <input type="text" class="form-control" name="assigned_to" placeholder="Contoh: Budi, Divisi IT">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun Beli/Dapat</label>
                            <input type="number" class="form-control" name="purchase_year" placeholder="2024" min="1900" max="2099">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Foto Barang (Maksimal 2)</label>
                            <input type="file" class="form-control" name="photos[]" multiple accept="image/*" max="2">
                            <div class="form-text">Format: JPG, PNG, WEBP. Maksimal 2 foto.</div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Simpan Barang</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Inventory List -->
        <h4 class="mb-3">Daftar Barang</h4>
        
        <?php if (empty($items)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="bi bi-box-seam display-4 d-block mb-3"></i>
                Belum ada barang di inventaris.
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($items as $item): ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm">
                            <?php if (!empty($item['photos'])): ?>
                                <?php if (count($item['photos']) > 1): ?>
                                    <div id="carousel-<?php echo $item['id']; ?>" class="carousel slide" data-bs-ride="carousel">
                                        <div class="carousel-inner">
                                            <?php foreach ($item['photos'] as $index => $photo): ?>
                                                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                                    <img src="<?php echo htmlspecialchars($photo); ?>" class="card-img-top" alt="Foto Barang">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <button class="carousel-control-prev" type="button" data-bs-target="#carousel-<?php echo $item['id']; ?>" data-bs-slide="prev">
                                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                            <span class="visually-hidden">Previous</span>
                                        </button>
                                        <button class="carousel-control-next" type="button" data-bs-target="#carousel-<?php echo $item['id']; ?>" data-bs-slide="next">
                                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                            <span class="visually-hidden">Next</span>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars($item['photos'][0]); ?>" class="card-img-top" alt="Foto Barang">
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="card-img-top d-flex align-items-center justify-content-center text-secondary">
                                    <i class="bi bi-image display-4"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title text-truncate mb-0" style="max-width: 70%;"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <span class="badge <?php echo $item['quantity'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                        Stok: <?php echo $item['quantity']; ?>
                                    </span>
                                </div>
                                <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($item['category']); ?></h6>
                                <div class="mb-2 text-secondary small">
                                    <?php if (!empty($item['brand'])): ?>
                                        <div><i class="bi bi-tag me-1"></i> Merk: <?php echo htmlspecialchars($item['brand']); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['assigned_to'])): ?>
                                        <div><i class="bi bi-person me-1"></i> Pengguna: <?php echo htmlspecialchars($item['assigned_to']); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['purchase_year'])): ?>
                                        <div><i class="bi bi-calendar me-1"></i> Tahun: <?php echo htmlspecialchars($item['purchase_year']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <p class="card-text small text-secondary">
                                    <i class="bi bi-geo-alt me-1"></i> <?php echo htmlspecialchars($item['location']); ?>
                                </p>
                                <p class="card-text text-muted small">
                                    Ditambahkan: <?php echo htmlspecialchars($item['date_added']); ?>
                                </p>
                            </div>
                            <div class="card-footer bg-white border-top-0 d-flex justify-content-end">
                                <form action="actions.php" method="POST" onsubmit="return confirm('Hapus barang ini?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>