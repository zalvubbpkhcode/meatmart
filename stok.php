<?php
include 'config/database.php';
if (empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}
include 'includes/header.php';

$query = "SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.kategori_id = k.id ORDER BY p.stok ASC";
$result = $conn->query($query);

$labels = [];
$data = [];
$backgroundColors = [];
$borderColors = [];

// Palette warna-warni
$palette = [
    'rgba(255, 99, 132, 0.7)',   // Pink
    'rgba(54, 162, 235, 0.7)',   // Blue
    'rgba(255, 206, 86, 0.7)',   // Yellow
    'rgba(75, 192, 192, 0.7)',   // Teal
    'rgba(153, 102, 255, 0.7)',  // Purple
    'rgba(255, 159, 64, 0.7)',   // Orange
    'rgba(23, 162, 184, 0.7)',   // Cyan
    'rgba(102, 16, 242, 0.7)',   // Indigo
    'rgba(214, 51, 132, 0.7)',   // Pink 2
    'rgba(253, 126, 20, 0.7)',   // Orange 2
    'rgba(32, 201, 151, 0.7)',   // Teal 2
];

$i = 0;
while($row = $result->fetch_assoc()) {
    $labels[] = $row['nama_produk'];
    $data[] = $row['stok'];
    
    // Ambil warna dari palette secara bergantian
    $color = $palette[$i % count($palette)];
    $backgroundColors[] = $color;
    $borderColors[] = str_replace('0.7', '1', $color);
    $i++;
}
?>

<div class="container-fluid">
    <h2 class="mb-4"><i class="fas fa-chart-bar text-danger"></i> Grafik Stok Daging</h2>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <canvas id="stockChart" style="max-height: 600px;"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('stockChart').getContext('2d');
    const stockChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                label: 'Jumlah Stok',
                data: <?php echo json_encode($data); ?>,
                backgroundColor: <?php echo json_encode($backgroundColors); ?>,
                borderColor: <?php echo json_encode($borderColors); ?>,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Jumlah Unit'
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Monitoring Stok Produk'
                }
            }
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
