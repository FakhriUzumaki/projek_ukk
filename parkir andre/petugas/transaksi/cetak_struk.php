<?php
// petugas/transaksi/cetak_struk.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();
$id_parkir = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_parkir == 0) {
    header('Location: masuk.php?error=ID transaksi tidak valid');
    exit();
}

// Ambil data transaksi lengkap
$query = "SELECT t.*, 
          k.plat_nomor, 
          k.jenis_kendaraan, 
          k.warna,
          a.nama_area, 
          a.kode_area,
          u.nama_lengkap,
          tr.tarif_per_jam
          FROM tb_transaksi t
          LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
          LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
          LEFT JOIN tb_user u ON t.id_user = u.id_user
          LEFT JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif
          WHERE t.id_parkir = '$id_parkir'";

$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    header('Location: masuk.php?error=Data transaksi tidak ditemukan');
    exit();
}

$transaksi = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Parkir Masuk</title>
    <style>
        /* RESET CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            background: #f0f0f0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* STRUK THERMAL 80mm */
        .struk {
            width: 80mm;
            background: white;
            padding: 5px 8px;
            margin: 0 auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        /* TEXT STYLES */
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-uppercase { text-transform: uppercase; }
        .text-large { font-size: 16px; }
        .text-xlarge { font-size: 20px; }

        /* BORDERS */
        .divider {
            border-bottom: 1px dashed #000;
            margin: 8px 0;
        }
        .divider-double {
            border-bottom: 2px dashed #000;
            margin: 10px 0;
        }
        .divider-dotted {
            border-bottom: 1px dotted #000;
            margin: 6px 0;
        }

        /* HEADER */
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .parkir-name {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .parkir-address {
            font-size: 10px;
            margin-top: 2px;
        }

        /* PLAT NOMOR */
        .plat-nomor {
            background: black;
            color: white;
            font-size: 22px;
            font-weight: bold;
            text-align: center;
            padding: 8px;
            margin: 10px 0;
            letter-spacing: 3px;
        }

        /* STATUS */
        .status-masuk {
            background: black;
            color: white;
            text-align: center;
            padding: 5px;
            font-weight: bold;
            font-size: 14px;
            margin: 8px 0;
        }

        /* INFO ROWS */
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 11px;
        }
        .info-label {
            font-weight: bold;
        }

        /* TOTAL */
        .total-section {
            text-align: center;
            margin: 12px 0;
        }
        .total-label {
            font-size: 11px;
        }
        .total-amount {
            font-size: 20px;
            font-weight: bold;
            margin-top: 3px;
        }

        /* BARCODE */
        .barcode {
            text-align: center;
            font-family: 'Courier New', monospace;
            font-size: 32px;
            margin: 10px 0;
            letter-spacing: 5px;
        }

        /* INSTRUCTIONS */
        .instructions {
            border: 1px dashed #000;
            padding: 8px;
            margin: 12px 0;
            font-size: 10px;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            margin-top: 12px;
            padding-top: 8px;
            border-top: 1px dashed #000;
            font-size: 10px;
        }
        .thank-you {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .warning {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }

        /* PETUGAS INFO */
        .petugas-info {
            font-size: 10px;
            text-align: center;
            margin: 8px 0;
        }

        /* ACTION BUTTONS - Hanya muncul di layar */
        .action-buttons {
            width: 80mm;
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            color: white;
            font-family: Arial, sans-serif;
        }
        .btn-print {
            background: #27ae60;
        }
        .btn-print:hover {
            background: #229954;
        }
        .btn-back {
            background: #3498db;
        }
        .btn-back:hover {
            background: #2980b9;
        }

        /* PRINT STYLES - Menyembunyikan tombol saat print */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .struk {
                box-shadow: none;
                margin: 0;
            }
            .action-buttons {
                display: none;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- STRUK THERMAL PRINT -->
    <div class="struk">
        <!-- HEADER -->
        <div class="header">
            <div class="parkir-name">PARKIR SYSTEM</div>
            <div class="parkir-address">Jl. Sudirman No. 123, Jakarta</div>
            <div class="parkir-address">Telp: (021) 555-1212</div>
        </div>

        <div class="divider-double"></div>

        <!-- JUDUL -->
        <div class="text-center text-bold text-uppercase text-large">
            TIKET PARKIR MASUK
        </div>

        <!-- PLAT NOMOR -->
        <div class="plat-nomor">
            <?php echo htmlspecialchars($transaksi['plat_nomor']); ?>
        </div>

        <!-- STATUS -->
        <div class="status-masuk">
            STATUS: KENDARAAN MASUK
        </div>

        <!-- ID PARKIR -->
        <div class="info-row">
            <span class="info-label">ID Parkir:</span>
            <span><?php echo str_pad($transaksi['id_parkir'], 6, '0', STR_PAD_LEFT); ?></span>
        </div>

        <!-- TANGGAL & WAKTU -->
        <div class="info-row">
            <span class="info-label">Tanggal:</span>
            <span><?php echo date('d/m/Y', strtotime($transaksi['waktu_masuk'])); ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Jam Masuk:</span>
            <span><?php echo date('H:i:s', strtotime($transaksi['waktu_masuk'])); ?></span>
        </div>

        <div class="divider-dotted"></div>

        <!-- INFORMASI KENDARAAN -->
        <div class="info-row">
            <span class="info-label">Jenis:</span>
            <span><?php echo htmlspecialchars($transaksi['jenis_kendaraan']); ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Warna:</span>
            <span><?php echo !empty($transaksi['warna']) ? htmlspecialchars($transaksi['warna']) : '-'; ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Area Parkir:</span>
            <span><?php echo htmlspecialchars($transaksi['nama_area']); ?></span>
        </div>

        <div class="divider-dotted"></div>

        <!-- TARIF -->
        <div class="total-section">
            <div class="total-label">TARIF PER JAM</div>
            <div class="total-amount">Rp <?php echo number_format($transaksi['tarif_per_jam'], 0, ',', '.'); ?></div>
            <div style="font-size: 10px; margin-top: 3px;">*Pembulatan per jam</div>
        </div>

        <!-- PETUNJUK -->
        <div class="instructions">
            <strong>PERHATIAN:</strong><br>
            • Simpan tiket ini dengan baik<br>
            • Tiket wajib dibawa saat keluar<br>
            • Kehilangan tiket dikenakan denda<br>
            • Parkir maksimal 24 jam
        </div>

        <!-- BARCODE SEDERHANA -->
        <div class="barcode">
            ||| <?php echo str_pad($transaksi['id_parkir'], 8, '0', STR_PAD_LEFT); ?> |||
        </div>

        <!-- PETUGAS -->
        <div class="petugas-info">
            Petugas: <?php echo htmlspecialchars($transaksi['nama_lengkap']); ?><br>
            <?php echo date('d/m/Y H:i:s'); ?>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <div class="thank-you">TERIMA KASIH</div>
            <div class="warning">
                Tiket ini adalah bukti parkir yang sah
            </div>
        </div>
    </div>

    <!-- TOMBOL AKSI (HANYA MUNCUL DI LAYAR) -->
    <div class="action-buttons no-print">
        <button onclick="window.print()" class="btn btn-print">
            🖨️ Cetak Struk
        </button>
        <a href="masuk.php" class="btn btn-back">
            ← Parkir Baru
        </a>
    </div>

    <!-- JAVASCRIPT UNTUK AUTO PRINT -->
    <script>
        // Auto munculkan dialog print saat halaman dimuat
        window.onload = function() {
            // Munculkan dialog print setelah 1 detik
            setTimeout(function() {
                window.print();
            }, 500);
        };

        // Setelah print atau cancel, beri pilihan
        window.onafterprint = function() {
            // Tanya user apakah ingin kembali ke form atau tetap di sini
            if (confirm('Struk sudah dicetak? Klik OK untuk input parkir baru')) {
                window.location.href = 'masuk.php';
            }
        };

        // Untuk browser yang tidak mendukung onafterprint
        window.onbeforeunload = function() {
            // Tidak melakukan apa-apa
        };
    </script>
</body>
</html>