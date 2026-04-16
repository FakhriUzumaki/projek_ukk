<?php
// petugas/transaksi/struk.php
session_start();

// Ambil data dari session
$struk = $_SESSION['struk_data'] ?? null;

if (!$struk) {
    header('Location: masuk.php');
    exit();
}

// Hapus session setelah diambil
unset($_SESSION['struk_data']);

// Format data
$id_parkir = str_pad($struk['id_parkir'], 6, '0', STR_PAD_LEFT);
$tanggal = date('d/m/Y', strtotime($struk['waktu_masuk']));
$jam = date('H:i:s', strtotime($struk['waktu_masuk']));
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Struk Parkir</title>
    <meta charset="UTF-8">
    <style>
        /* Style untuk tampilan di layar */
        body {
            font-family: 'Courier New', monospace;
            margin: 0;
            padding: 20px;
            background: #f0f0f0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        /* Style untuk struk */
        .struk {
            width: 80mm;
            background: white;
            padding: 10px;
            margin: 0 auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        /* Style cetak */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .struk {
                box-shadow: none;
                margin: 0;
                width: 100%;
            }
            .tombol {
                display: none;
            }
        }
        
        /* Teks */
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .text-large { font-size: 18px; }
        .text-xlarge { font-size: 22px; }
        
        /* Garis */
        .garis {
            border-bottom: 1px dashed black;
            margin: 10px 0;
        }
        .garis-tebal {
            border-bottom: 2px solid black;
            margin: 10px 0;
        }
        
        /* Header */
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .judul {
            font-size: 24px;
            font-weight: bold;
        }
        
        /* Plat nomor */
        .plat {
            background: black;
            color: white;
            font-size: 28px;
            font-weight: bold;
            text-align: center;
            padding: 10px;
            margin: 15px 0;
            border-radius: 5px;
        }
        
        /* Status */
        .status {
            background: #4CAF50;
            color: white;
            text-align: center;
            padding: 5px;
            font-weight: bold;
            border-radius: 3px;
        }
        
        /* Info */
        .info {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
            font-size: 12px;
        }
        .label {
            font-weight: bold;
        }
        
        /* Tarif */
        .tarif {
            text-align: center;
            margin: 15px 0;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
        }
        .nominal {
            font-size: 28px;
            font-weight: bold;
            color: #f44336;
            margin: 10px 0;
        }
        .keterangan {
            font-size: 10px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed black;
            font-size: 10px;
        }
        
        /* Tombol */
        .tombol {
            margin-top: 20px;
            text-align: center;
        }
        .btn {
            padding: 12px 30px;
            font-size: 16px;
            cursor: pointer;
            border: none;
            border-radius: 5px;
            margin: 0 5px;
        }
        .btn-print {
            background: #4CAF50;
            color: white;
        }
        .btn-back {
            background: #2196F3;
            color: white;
            text-decoration: none;
            display: inline-block;
            padding: 12px 30px;
            border-radius: 5px;
        }
        .btn-back:hover, .btn-print:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <!-- Struk Parkir -->
    <div class="struk" id="struk">
        <!-- Header -->
        <div class="header">
            <div class="judul">PARKIR SYSTEM</div>
            <div>Jl. Sudirman No. 123</div>
            <div>Jakarta</div>
        </div>
        
        <div class="garis-tebal"></div>
        
        <div class="text-center text-bold text-large">
            TIKET PARKIR MASUK
        </div>
        
        <!-- Plat Nomor -->
        <div class="plat">
            <?= htmlspecialchars($struk['plat_nomor']) ?>
        </div>
        
        <!-- Status -->
        <div class="status">
            STATUS: KENDARAAN MASUK
        </div>
        
        <!-- Info Transaksi -->
        <div class="info">
            <span class="label">ID Parkir:</span>
            <span><?= $id_parkir ?></span>
        </div>
        <div class="info">
            <span class="label">Tanggal:</span>
            <span><?= $tanggal ?></span>
        </div>
        <div class="info">
            <span class="label">Jam Masuk:</span>
            <span><?= $jam ?></span>
        </div>
        
        <div class="garis"></div>
        
        <!-- Info Kendaraan -->
        <div class="info">
            <span class="label">Jenis:</span>
            <span><?= htmlspecialchars($struk['jenis_kendaraan']) ?></span>
        </div>
        <div class="info">
            <span class="label">Warna:</span>
            <span><?= htmlspecialchars($struk['warna'] ?: '-') ?></span>
        </div>
        <div class="info">
            <span class="label">Area Parkir:</span>
            <span><?= htmlspecialchars($struk['nama_area']) ?></span>
        </div>
        
        <div class="garis"></div>
        
        <!-- Tarif Per Kendaraan -->
        <div class="tarif">
            <div class="text-bold">TARIF PARKIR</div>
            <div class="nominal">Rp <?= number_format($struk['tarif_per_jam'], 0, ',', '.') ?></div>
            <div class="keterangan">Tarif untuk <?= htmlspecialchars($struk['jenis_kendaraan']) ?></div>
        </div>
        
        <!-- Informasi Tambahan -->
        <div style="border: 1px dashed #999; padding: 8px; font-size: 10px; margin: 10px 0; background: #f9f9f9;">
            <strong>📋 INFORMASI:</strong><br>
            • Tarif sudah termasuk pajak<br>
            • Pembayaran saat keluar parkir<br>
            • Terima kasih telah menggunakan jasa parkir kami
        </div>
        
        <!-- Petunjuk -->
        <div style="border: 1px dashed #999; padding: 8px; font-size: 10px; margin: 10px 0; background: #fff3e0;">
            <strong>⚠️ PERHATIAN:</strong><br>
            • Simpan tiket ini dengan baik<br>
            • Tiket wajib dibawa saat keluar<br>
            • Kehilangan tiket dikenakan denda Rp 50.000
        </div>
        
        <!-- Barcode Sederhana -->
        <div style="text-align: center; font-size: 30px; margin: 10px 0; letter-spacing: 5px; font-family: monospace;">
            ||| <?= $id_parkir ?> |||
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div style="font-size: 12px; font-weight: bold;">TERIMA KASIH</div>
            <div>Petugas: <?= htmlspecialchars($struk['nama_petugas']) ?></div>
            <div><?= date('d/m/Y H:i:s') ?></div>
            <div style="margin-top: 5px; font-size: 8px;">*Struk ini sebagai bukti parkir masuk</div>
        </div>
    </div>
    
    <!-- Tombol Aksi -->
    <div class="tombol">
        <button onclick="window.print()" class="btn btn-print">
            🖨️ CETAK STRUK
        </button>
        <a href="masuk.php" class="btn-back">
            ← INPUT BARU
        </a>
    </div>
    
    <script>
        // Cetak otomatis setelah halaman dimuat
        window.onload = function() {
            setTimeout(function() {
                if (confirm('Cetak struk sekarang?')) {
                    window.print();
                }
            }, 500);
        };
        
        // Setelah mencetak, kasih notifikasi
        window.onafterprint = function() {
            setTimeout(function() {
                alert('Struk berhasil dicetak!');
            }, 100);
        };
    </script>
</body>
</html>