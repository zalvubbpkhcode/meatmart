<?php
include 'config/database.php';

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

if ($startDate === null || $endDate === null) {
    http_response_code(400);
    die("Filter tanggal tidak valid");
}

$stmt = $conn->prepare("SELECT tanggal, no_invoice, nama_pelanggan, tipe_pembayaran, status_lunas, total_belanja 
    FROM transaksi 
    WHERE tanggal BETWEEN ? AND ?
    ORDER BY tanggal ASC");
if (!$stmt) {
    http_response_code(500);
    die("Gagal menyiapkan query: " . $conn->error);
}
$stmt->bind_param("ss", $startDate, $endDate);
if (!$stmt->execute()) {
    http_response_code(500);
    die("Gagal mengeksekusi query: " . $stmt->error);
}
$result = $stmt->get_result();
if (!$result) {
    http_response_code(500);
    die("Gagal mengambil hasil query");
}

$filename = 'laporan_keuangan_' . $filter . '_' . str_replace('-', '', $date) . '.xls';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "Tanggal\tInvoice\tPelanggan\tMetode\tStatus\tTotal\n";

while ($row = $result->fetch_assoc()) {
    $tanggal = date('d-m-Y H:i', strtotime($row['tanggal']));
    $invoice = $row['no_invoice'];
    $pelanggan = $row['nama_pelanggan'];
    $metode = strtoupper($row['tipe_pembayaran']);
    $status = $row['status_lunas'] == 1 ? 'Lunas' : 'Hutang';
    $total = $row['total_belanja'];

    echo $tanggal . "\t" .
         $invoice . "\t" .
         $pelanggan . "\t" .
         $metode . "\t" .
         $status . "\t" .
         $total . "\n";
}

exit;

