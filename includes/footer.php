<?php if (!empty($_SESSION['is_admin'])): ?>
<audio id="orderNotifAudio" src="<?php echo $base_url; ?>/public/notif_order.mp3.mp3" loop></audio>
<?php endif; ?>

</div> <!-- End Main Content -->

<!-- Cart Sidebar -->
<div class="cart-sidebar" id="cartSidebar">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Keranjang</h4>
        <button class="btn btn-sm btn-outline-danger" onclick="toggleCart()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="cart-items" id="cartItemsContainer">
        <!-- Items will be loaded here via JS -->
        <div class="text-center text-muted mt-5">Keranjang Kosong</div>
    </div>

    <div class="cart-footer mt-auto">
        <div class="d-flex justify-content-between mb-2">
            <strong>Total:</strong>
            <span class="text-danger fw-bold" id="cartTotal">Rp 0</span>
        </div>
        <button class="btn btn-primary w-100 py-2" onclick="showCheckoutModal()">
            Bayar / Checkout
        </button>
    </div>
</div>

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="checkoutForm" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text" class="form-control" name="customer_name" id="customerName" placeholder="Nama Pelanggan">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat Pengiriman</label>
                        <textarea class="form-control" name="alamat" id="alamat" rows="2" placeholder="Alamat Lengkap"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Total Tagihan</label>
                        <input type="text" class="form-control" id="modalTotal" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select class="form-select" name="payment_type" id="paymentType" onchange="togglePaymentFields()">
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                    
                    <div id="tunaiFields" style="display:none;">
                        <div class="mb-3">
                            <label class="form-label">Uang Diterima</label>
                            <input type="number" class="form-control" name="cash_amount" id="cashAmount">
                        </div>
                    </div>

                    <div id="transferFields">
                        <div class="mb-3">
                            <label class="form-label">Informasi Rekening Tujuan</label>
                            <div class="border rounded p-2 mb-2">
                                <div><strong>Bank CIMB Niaga Syariah</strong></div>
                                <div>No. Rekening: <strong>762203246800</strong></div>
                                <div>a.n. <strong>Annisa Gatiyono</strong></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bukti Transfer</label>
                            <input type="file" class="form-control" name="bukti_transfer" accept="image/*">
                            <small class="text-muted">Upload foto bukti transfer setelah pembayaran</small>
                        </div>
                    </div>

                    <div id="hutangFields" style="display:none;">
                        <div class="mb-3">
                            <label class="form-label">Catatan</label>
                            <textarea class="form-control" name="note" rows="2"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="processCheckout()">Proses Transaksi</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
    // Global Cart State
    let cart = JSON.parse(localStorage.getItem('meatmart_cart')) || [];

    // Save cart to local storage whenever it changes
    function saveCart() {
        localStorage.setItem('meatmart_cart', JSON.stringify(cart));
        updateCartUI(); // Ensure UI is updated
    }
    
    // Auto load cart UI on page load
    document.addEventListener('DOMContentLoaded', function() {
        if(cart.length > 0) {
            updateCartUI();
        }
        togglePaymentFields();
    });

    function toggleCart() {
        document.getElementById('cartSidebar').classList.toggle('open');
    }

    function toggleSidebarMobile() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;
        sidebar.classList.toggle('open');
    }

    function togglePaymentFields() {
        const paymentSelect = document.getElementById('paymentType');
        if (!paymentSelect) return;

        const type = paymentSelect.value;
        document.getElementById('tunaiFields').style.display = 'none';
        document.getElementById('hutangFields').style.display = 'none';
        document.getElementById('transferFields').style.display = 'none';

        if(type === 'tunai') {
            document.getElementById('tunaiFields').style.display = 'block';
        } else if(type === 'hutang') {
            document.getElementById('hutangFields').style.display = 'block';
        } else if(type === 'transfer') {
            document.getElementById('transferFields').style.display = 'block';
        }
    }

    <?php if (!empty($_SESSION['is_admin'])): ?>
    // Notifikasi order baru untuk admin
    let lastOrderCount = 0;
    let orderNotifReady = false;

    function prepareOrderNotifAudio() {
        const audio = document.getElementById('orderNotifAudio');
        if (!audio || orderNotifReady) return;

        function activateAudioOnce() {
            audio.play().then(function () {
                audio.pause();
                audio.currentTime = 0;
                orderNotifReady = true;
            }).catch(function () {
                // Jika gagal (misalnya belum diizinkan), biarkan saja; bisa coba lagi klik berikutnya
            });
            document.removeEventListener('click', activateAudioOnce);
        }

        document.addEventListener('click', activateAudioOnce);
    }

    function checkNewOrders() {
        fetch('api/get_new_orders.php')
            .then(res => res.json())
            .then(data => {
                if (!data || data.status !== 'success') return;
                const count = data.count || 0;
                const badge = document.getElementById('order-notif-badge');
                const audio = document.getElementById('orderNotifAudio');

                if (badge) {
                    if (count > 0) {
                        badge.style.display = 'inline-block';
                        badge.textContent = count;
                    } else {
                        badge.style.display = 'none';
                        badge.textContent = '0';
                    }
                }

                if (!audio) return;

                if (count > 0) {
                    // Mulai bunyi loop jika ada order baru
                    if (audio.paused && orderNotifReady) {
                        audio.currentTime = 0;
                        audio.play().catch(function(){});
                    }
                } else {
                    // Hentikan bunyi jika semua order sudah dibuka (ditandai di riwayat.php)
                    if (!audio.paused) {
                        audio.pause();
                        audio.currentTime = 0;
                    }
                }

                lastOrderCount = count;
            })
            .catch(function(e) {
                // Abaikan error jaringan
                console.error(e);
            });
    }

    // Cek setiap 5 detik
    setInterval(checkNewOrders, 5000);
    // Cek pertama kali setelah halaman load dan siapkan audio notif
    document.addEventListener('DOMContentLoaded', function () {
        prepareOrderNotifAudio();
        checkNewOrders();
    });
    <?php endif; ?>

    // More scripts will be added in main file
</script>

</body>
</html>
