<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulasi Pembayaran Xendit (Dev Mode)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .payment-card { width: 100%; max-width: 400px; background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; }
        .amount { font-size: 2rem; font-weight: bold; color: #2c3e50; margin: 1rem 0; }
        .loader { display: none; }
    </style>
</head>
<body>

<div class="payment-card">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/c/c7/Xendit_Logo.png/800px-Xendit_Logo.png" alt="Xendit" style="height: 40px; margin-bottom: 20px;">
    
    <h5>Tagihan MeatMart</h5>
    <p class="text-muted mb-0">Invoice ID: <span id="invoiceId"><?php echo htmlspecialchars($_GET['id'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span></p>
    
    <div class="amount">Rp <?php echo number_format((int)($_GET['amount'] ?? 0), 0, ',', '.'); ?></div>
    
    <div class="d-grid gap-2 mt-4">
        <button id="btnPay" class="btn btn-primary btn-lg" onclick="simulateSuccess()">
            Bayar Sekarang (Simulasi)
        </button>
        <button class="btn btn-outline-secondary" onclick="window.location.href='index.php'">
            Batal
        </button>
    </div>

    <div id="loader" class="mt-3 loader text-primary">
        <div class="spinner-border" role="status"></div>
        <div class="mt-2">Memproses Pembayaran...</div>
    </div>
</div>

<script>
    function simulateSuccess() {
        const invoiceId = document.getElementById('invoiceId').innerText;
        const btn = document.getElementById('btnPay');
        const loader = document.getElementById('loader');

        if(invoiceId === '-') {
            alert('Invoice ID tidak valid');
            return;
        }

        // UI Feedback
        btn.disabled = true;
        btn.style.display = 'none';
        loader.style.display = 'block';

        // Simulate API Delay
        setTimeout(() => {
            // Call our local callback simulator
            fetch('api/xendit_callback.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    status: 'PAID',
                    external_id: invoiceId,
                    amount: <?php echo (int)($_GET['amount'] ?? 0); ?>,
                    id: 'xnd_sim_' + Date.now()
                })
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    alert('Pembayaran Berhasil!');
                    window.location.href = 'riwayat.php';
                } else {
                    alert('Gagal memproses pembayaran: ' + (data.message || 'Unknown error'));
                    btn.disabled = false;
                    btn.style.display = 'block';
                    loader.style.display = 'none';
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan jaringan');
                btn.disabled = false;
                btn.style.display = 'block';
                loader.style.display = 'none';
            });
        }, 2000);
    }
</script>

</body>
</html>