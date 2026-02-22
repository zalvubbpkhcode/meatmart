<?php
include 'config/database.php';
include 'includes/header.php';

// Ambil Kategori
$kategori_result = $conn->query("SELECT * FROM kategori");
$categories = [];
while($row = $kategori_result->fetch_assoc()) {
    $categories[] = $row;
}

// Ambil Produk
$produk_query = "SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id ORDER BY p.nama_produk ASC";
$produk_result = $conn->query($produk_query);
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-shopping-bag text-danger"></i> Kasir / Pesanan</h2>
        <button class="btn btn-primary" onclick="toggleCart()">
            <i class="fas fa-shopping-cart"></i> Lihat Keranjang <span id="btn-cart-count" class="badge bg-danger">0</span>
        </button>
    </div>

    <!-- Filter Kategori -->
    <div class="mb-4 overflow-auto pb-2">
        <div class="d-flex gap-2">
            <button class="btn btn-dark active" onclick="filterCategory('all')">Semua</button>
            <?php foreach($categories as $cat): ?>
                <button class="btn btn-outline-dark" onclick="filterCategory('<?php echo $cat['id']; ?>')">
                    <?php echo $cat['nama_kategori']; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="row g-4">
        <?php if ($produk_result->num_rows > 0): ?>
            <?php while($prod = $produk_result->fetch_assoc()): ?>
                <div class="col-6 col-md-4 col-lg-3 product-item" data-category="<?php echo $prod['kategori_id']; ?>">
                    <div class="product-card h-100" onclick='addToCart(<?php echo json_encode($prod); ?>, this)'>
                        <div class="product-img d-flex align-items-center justify-content-center text-muted">
                            <?php if($prod['gambar']): ?>
                                <img src="assets/img/<?php echo $prod['gambar']; ?>" alt="<?php echo $prod['nama_produk']; ?>" class="w-100 h-100 object-fit-cover">
                            <?php else: ?>
                                <i class="fas fa-drumstick-bite fa-3x"></i>
                            <?php endif; ?>
                            
                            <div class="product-description">
                                <span><?php echo !empty($prod['deskripsi']) ? $prod['deskripsi'] : $prod['nama_produk']; ?></span>
                            </div>
                        </div>
                        <div class="product-body">
                            <h6 class="card-title mb-1"><?php echo $prod['nama_produk']; ?></h6>
                            <small class="text-muted"><?php echo $prod['nama_kategori']; ?></small>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div>
                                    <?php 
                                        $harga_normal = $prod['harga'];
                                        $harga_diskon = isset($prod['harga_diskon']) ? $prod['harga_diskon'] : null;
                                    ?>
                                    <?php if($harga_diskon && $harga_diskon > 0 && $harga_diskon < $harga_normal): ?>
                                        <div class="text-decoration-line-through text-muted" style="font-size: 0.8rem;">
                                            Rp <?php echo number_format($harga_normal, 0, ',', '.'); ?>
                                        </div>
                                        <div class="price-tag">
                                            Rp <?php echo number_format($harga_diskon, 0, ',', '.'); ?>
                                        </div>
                                        <?php 
                                            $diskon_label = '';
                                            if ($harga_normal > 0) {
                                                $diskon_label = round((($harga_normal - $harga_diskon) / $harga_normal) * 100) . '%';
                                            }
                                        ?>
                                        <?php if(!empty($prod['deskripsi_diskon']) || $diskon_label): ?>
                                            <span class="badge bg-success" style="font-size: 0.6rem;">
                                                <?php echo !empty($prod['deskripsi_diskon']) ? $prod['deskripsi_diskon'] : ('Diskon ' . $diskon_label); ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="price-tag">Rp <?php echo number_format($harga_normal, 0, ',', '.'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">Stok: <?php echo $prod['stok']; ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <h4>Belum ada produk. Silakan tambah di Master Data.</h4>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Frontend Logic for Cart

    function filterCategory(catId) {
        const items = document.querySelectorAll('.product-item');
        items.forEach(item => {
            if (catId === 'all' || item.dataset.category === catId) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
        
        // Update active button state
        // (Simplified for now)
    }

    function addToCart(product, element) {
        // Cek stok
        if(product.stok <= 0) {
            alert('Stok Habis!');
            return;
        }

        // Animation Effect
        if (element) {
            // Coba cari gambar dulu, kalau tidak ada cari ikon
            let visualElement = element.querySelector('img');
            if (!visualElement) {
                visualElement = element.querySelector('.product-img i');
            }

            const targetBtn = document.querySelector('.btn-primary'); // Target button instead of just icon for bigger target
            
            if (visualElement && targetBtn) {
                flyToCart(visualElement, targetBtn);
            }
        }

        let finalPrice = parseFloat(product.harga);
        if (product.harga_diskon && parseFloat(product.harga_diskon) > 0 && parseFloat(product.harga_diskon) < finalPrice) {
            finalPrice = parseFloat(product.harga_diskon);
        } else if (product.diskon_persen && product.diskon_persen > 0) {
            const discountAmount = (finalPrice * product.diskon_persen) / 100;
            finalPrice = finalPrice - discountAmount;
        }

        const existingItem = cart.find(item => item.id === product.id);
        
        if (existingItem) {
            if(existingItem.qty >= product.stok) {
                alert('Stok tidak mencukupi!');
                return;
            }
            existingItem.qty++;
            existingItem.price = finalPrice; // Update price to latest
        } else {
            cart.push({
                id: product.id,
                name: product.nama_produk,
                price: finalPrice,
                qty: 1,
                max_stock: parseInt(product.stok)
            });
        }
        
        // Delay update UI to sync with animation end (1.5s)
        setTimeout(() => {
            saveCart(); // Save and Update UI
        }, 1200); // Update slightly before it finishes for better feel
        
        // Open cart sidebar automatically on first add or just notify
        const cartSidebar = document.getElementById('cartSidebar');
        if (!cartSidebar.classList.contains('open')) {
            // Optional: Don't auto open to let user enjoy the animation
            // toggleCart(); 
        }
    }

    function flyToCart(sourceEl, targetEl) {
        const flyEl = sourceEl.cloneNode(true); // Clone deep to get icon classes if it's an i tag
        const startRect = sourceEl.getBoundingClientRect();
        const endRect = targetEl.getBoundingClientRect();

        // Calculate center points to make animation smoother
        const startX = startRect.left + (startRect.width / 2);
        const startY = startRect.top + (startRect.height / 2);
        const endX = endRect.left + (endRect.width / 2);
        const endY = endRect.top + (endRect.height / 2);

        flyEl.style.position = 'fixed';
        flyEl.style.top = startRect.top + 'px';
        flyEl.style.left = startRect.left + 'px';
        flyEl.style.width = startRect.width + 'px';
        flyEl.style.height = startRect.height + 'px';
        flyEl.style.zIndex = '9999';
        
        // Adjust style if it's an icon
        if (sourceEl.tagName === 'I') {
            flyEl.style.display = 'flex';
            flyEl.style.alignItems = 'center';
            flyEl.style.justifyContent = 'center';
            flyEl.style.fontSize = '3rem'; // Keep size explicitly
            flyEl.style.color = '#6c757d'; // Text muted color
        } else {
            flyEl.style.borderRadius = '50%';
        }

        flyEl.style.opacity = '0.9';
        // Slowmotion effect: 1.5s duration with a smooth ease-in-out curve
        flyEl.style.transition = 'all 1.5s cubic-bezier(0.45, 0, 0.55, 1)'; 
        flyEl.style.pointerEvents = 'none';

        document.body.appendChild(flyEl);

        // Force reflow
        void flyEl.offsetWidth;

        // Move to center of target
        flyEl.style.top = (endY - 10) + 'px'; // -10 to center 20px height
        flyEl.style.left = (endX - 10) + 'px'; // -10 to center 20px width
        flyEl.style.width = '20px';
        flyEl.style.height = '20px';
        flyEl.style.opacity = '0.5'; // Don't disappear completely until end
        flyEl.style.transform = 'scale(0.1)'; // Shrink effect

        if (sourceEl.tagName === 'I') {
             flyEl.style.fontSize = '0.5rem';
        }

        flyEl.addEventListener('transitionend', () => {
            flyEl.remove();
            
            // Add a little shake effect to the cart button
            targetEl.classList.add('btn-warning'); // Flash color
            setTimeout(() => {
                targetEl.classList.remove('btn-warning');
            }, 200);
        });
    }

    function removeFromCart(id) {
        if(!confirm('Apakah Anda yakin ingin menghapus item ini dari keranjang?')) {
            return;
        }
        // Ensure type comparison works by checking both string and number
        cart = cart.filter(item => item.id != id); 
        saveCart();
    }

    function updateQty(id, change) {
        // Use non-strict equality to handle string/number mismatch
        const item = cart.find(item => item.id == id);
        if (item) {
            const newQty = item.qty + change;
            if (newQty > 0 && newQty <= item.max_stock) {
                item.qty = newQty;
            } else if (newQty <= 0) {
                 if(confirm('Hapus item ini?')) {
                    // Ensure type comparison works
                    cart = cart.filter(cartItem => cartItem.id != id);
                    saveCart();
                 }
                return; 
            } else {
                alert('Stok mentok!');
            }
            saveCart();
        }
    }

    function updateCartUI() {
        const container = document.getElementById('cartItemsContainer');
        const countBadge = document.getElementById('cart-count-badge');
        const btnBadge = document.getElementById('btn-cart-count');
        const totalEl = document.getElementById('cartTotal');
        
        container.innerHTML = '';
        let total = 0;
        let count = 0;

        if (cart.length === 0) {
            container.innerHTML = '<div class="text-center text-muted mt-5">Keranjang Kosong</div>';
        } else {
            cart.forEach(item => {
                const subtotal = item.price * item.qty;
                total += subtotal;
                count += item.qty;

                container.innerHTML += `
                    <div class="cart-item">
                        <div>
                            <strong>${item.name}</strong><br>
                            <small>Rp ${item.price.toLocaleString('id-ID')}</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-sm btn-light border" onclick="updateQty(${item.id}, -1)">-</button>
                            <span>${item.qty}</span>
                            <button class="btn btn-sm btn-light border" onclick="updateQty(${item.id}, 1)">+</button>
                            <button class="btn btn-sm text-danger" onclick="removeFromCart(${item.id})"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                `;
            });
        }

        // Update badges and total
        countBadge.innerText = count;
        countBadge.style.display = count > 0 ? 'inline-block' : 'none';
        btnBadge.innerText = count;
        totalEl.innerText = 'Rp ' + total.toLocaleString('id-ID');
        
        // Update Modal Total
        document.getElementById('modalTotal').value = 'Rp ' + total.toLocaleString('id-ID');
    }

    function showCheckoutModal() {
        if (cart.length === 0) {
            alert('Keranjang kosong!');
            return;
        }
        const modal = new bootstrap.Modal(document.getElementById('checkoutModal'));
        modal.show();
    }

    function processCheckout() {
        const form = document.getElementById('checkoutForm');
        const formData = new FormData(form);
        
        // Add cart data
        formData.append('cart', JSON.stringify(cart));
        
        // Basic validation
        const type = document.getElementById('paymentType').value;
        if (type === 'hutang') {
            const name = formData.get('customer_name');
            if (!name.trim()) {
                alert('Nama pelanggan wajib diisi untuk hutang!');
                return;
            }
        } else if (type === 'transfer') {
             const proof = formData.get('bukti_transfer');
             if (!proof || proof.size === 0) {
                 alert('Bukti transfer wajib diupload!');
                 return;
             }
        }

        fetch('api/process_checkout.php', {
            method: 'POST',
            body: formData
        })
        .then(async (response) => {
            const text = await response.text();
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Raw response:', text);
                throw new Error(text || 'Response bukan JSON');
            }
        })
        .then(data => {
            if (data.status === 'success') {
                if (data.payment_url) {
                    // Redirect to Xendit
                    window.location.href = data.payment_url;
                } else {
                    alert('Transaksi Berhasil! Invoice: ' + data.invoice_id);
                    cart = [];
                    saveCart();
                    location.reload(); // Reload to update stock
                }
            } else {
                alert('Gagal: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan: ' + (error.message || error));
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
