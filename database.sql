-- Database: meatmart

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------

-- Tabel Kategori
CREATE TABLE `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Produk
CREATE TABLE `produk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kategori_id` int(11) NOT NULL,
  `nama_produk` varchar(200) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `deskripsi` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`kategori_id`) REFERENCES `kategori`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Transaksi
CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_invoice` varchar(50) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_belanja` decimal(15,2) NOT NULL,
  `bayar` decimal(15,2) NOT NULL DEFAULT 0,
  `kembalian` decimal(15,2) NOT NULL DEFAULT 0,
  `tipe_pembayaran` enum('tunai','hutang') NOT NULL DEFAULT 'tunai',
  `nama_pelanggan` varchar(100) DEFAULT 'Umum',
  `catatan` text,
  `status_lunas` tinyint(1) DEFAULT 1, -- 1: Lunas, 0: Belum Lunas (Hutang)
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel Detail Transaksi
CREATE TABLE `transaksi_detail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaksi_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`produk_id`) REFERENCES `produk`(`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dummy Data Kategori
INSERT INTO `kategori` (`nama_kategori`) VALUES
('Daging Sapi'),
('Daging Ayam'),
('Olahan Daging'),
('Bumbu');

-- Dummy Data Produk
INSERT INTO `produk` (`kategori_id`, `nama_produk`, `harga`, `stok`) VALUES
(1, 'Daging Sapi Sirloin 1kg', 120000, 50),
(1, 'Daging Sapi Tenderloin 1kg', 140000, 30),
(2, 'Dada Ayam Fillet 1kg', 55000, 100),
(3, 'Sosis Sapi Premium', 45000, 200),
(4, 'Bumbu Rendang Spesial', 15000, 50);

COMMIT;
