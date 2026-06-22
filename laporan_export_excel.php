<?php
include 'config/database.php';
include 'includes/date_filter.php';

$stmt = $conn->prepare("SELECT tanggal, no_invoice, nama_pelanggan, tipe_pembayaran, status_lunas, total_belanja 
    FROM transaksi 
    WHERE tanggal BETWEEN ? AND ?
    ORDER BY tanggal ASC");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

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

