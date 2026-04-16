<?php
// admin/transaksi/struk_transaksi.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Pastikan hanya petugas yang bisa akses
if ($user['role'] !== 'petugas') {
    header('Location: ../dashboard.php?error=Akses ditolak');
    exit();
}

// Check if id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?error=ID transaksi tidak valid');
    exit();
}

$id_transaksi = (int)$_GET['id'];

// Get transaksi data with all related info
$query = "SELECT 
            t.*,
            k.plat_nomor,
            k.jenis_kendaraan,
            k.warna,
            k.pemilik,
            k.kontak,
            p.nama_parkiran,
            p.alamat as alamat_parkiran,
            p.tarif_per_jam,
            a.nama_area,
            u.nama_lengkap as petugas_nama
          FROM tb_transaksi t
          LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
          LEFT JOIN tb_parkiran p ON t.id_parkiran = p.id_parkiran
          LEFT JOIN tb_area a ON t.id_area = a.id_area
          LEFT JOIN tb_user u ON t.id_user = u.id_user
          WHERE t.id_transaksi = $id_transaksi";

$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Transaksi tidak ditemukan");
}

$transaksi = mysqli_fetch_assoc($result);

// PERBAIKAN: Hitung durasi dengan benar menggunakan timestamp
$waktu_masuk = strtotime($transaksi['tanggal_masuk']);
$waktu_keluar = $transaksi['tanggal_keluar'] ? strtotime($transaksi['tanggal_keluar']) : time();

$selisih_detik = $waktu_keluar - $waktu_masuk;

// Hitung total jam dengan pembulatan ke atas
$total_jam = ceil($selisih_detik / 3600); // 3600 detik = 1 jam

// Minimal 1 jam
if ($total_jam < 1) {
    $total_jam = 1;
}

// Hitung total biaya
$tarif_per_jam = $transaksi['tarif_per_jam'] ?? 5000; // Default 5000 jika tidak ada
$total_biaya = $total_jam * $tarif_per_jam;

// Untuk debugging - hapus setelah yakin berhasil
// echo "<!-- Debug: Selisih detik: $selisih_detik, Total jam: $total_jam -->";

// Format waktu menggunakan DateTime untuk tampilan
$tanggal_masuk = new DateTime($transaksi['tanggal_masuk']);
$tanggal_keluar = $transaksi['tanggal_keluar'] ? new DateTime($transaksi['tanggal_keluar']) : new DateTime();
$durasi = $tanggal_masuk->diff($tanggal_keluar);

// Format durasi untuk tampilan
$durasi_formatted = '';
if ($durasi->days > 0) {
    $durasi_formatted .= $durasi->days . ' hari ';
}
$durasi_formatted .= $durasi->h . ' jam ' . $durasi->i . ' menit';

// Format waktu
$masuk_formatted = $tanggal_masuk->format('d/m/Y H:i:s');
$keluar_formatted = $tanggal_keluar->format('d/m/Y H:i:s');

// Update total bayar di database jika belum ada
if (!$transaksi['total_bayar'] && $transaksi['tanggal_keluar']) {
    $update_query = "UPDATE tb_transaksi SET total_bayar = $total_biaya WHERE id_transaksi = $id_transaksi";
    mysqli_query($conn, $update_query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk Parkir</title>
    <style>
        /* Print Styles */
        @media print {
            body * {
                visibility: hidden;
            }
            .struk-container, .struk-container * {
                visibility: visible;
            }
            .struk-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        
        /* Screen Styles */
        @media screen {
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            
            .container {
                max-width: 800px;
                width: 100%;
                background: white;
                border-radius: 10px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.2);
                overflow: hidden;
            }
            
            .header {
                background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
                color: white;
                padding: 20px;
                text-align: center;
            }
            
            .actions {
                padding: 20px;
                background: #f8f9fa;
                border-bottom: 1px solid #ddd;
                display: flex;
                gap: 10px;
                justify-content: center;
            }
            
            .btn {
                padding: 10px 20px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-weight: 500;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                transition: all 0.3s;
            }
            
            .btn-print {
                background: #f39c12;
                color: white;
            }
            
            .btn-print:hover {
                background: #e67e22;
            }
            
            .btn-back {
                background: #95a5a6;
                color: white;
            }
            
            .btn-back:hover {
                background: #7f8c8d;
            }
        }
        
        /* Struk Styles (for both print and screen) */
        .struk-container {
            font-family: 'Courier New', monospace;
            max-width: 80mm;
            margin: 0 auto;
            padding: 10px;
            background: white;
        }
        
        .struk-header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .parkir-name {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }
        
        .parkir-address {
            font-size: 12px;
            margin: 5px 0;
        }
        
        .struk-title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 15px 0;
            text-transform: uppercase;
        }
        
        .struk-info {
            margin: 15px 0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .info-label {
            font-weight: bold;
        }
        
        .separator {
            border-bottom: 1px dashed #000;
            margin: 10px 0;
        }
        
        .divider {
            border-bottom: 2px dashed #000;
            margin: 15px 0;
        }
        
        .total-section {
            text-align: center;
            margin: 20px 0;
        }
        
        .total-label {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #e74c3c;
        }
        
        .payment-status {
            text-align: center;
            padding: 10px;
            border: 2px solid #000;
            margin: 15px 0;
            font-weight: bold;
            font-size: 16px;
        }
        
        .paid {
            background: #d4edda;
            color: #155724;
        }
        
        .unpaid {
            background: #f8d7da;
            color: #721c24;
        }
        
        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 20px;
            border-top: 1px dashed #000;
            padding-top: 10px;
        }
        
        .barcode {
            text-align: center;
            margin: 15px 0;
            font-family: 'Libre Barcode 128', cursive;
            font-size: 40px;
        }
        
        .thank-you {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin: 15px 0;
        }
        
        .parkir-logo {
            text-align: center;
            font-size: 30px;
            margin-bottom: 10px;
        }
        
        .plate-number {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 2px;
            background: #2c3e50;
            color: white;
            padding: 5px;
            margin: 10px 0;
            border-radius: 5px;
        }
        
        .duration-detail {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 13px;
        }
        
        .warning {
            font-size: 11px;
            color: #666;
            text-align: center;
            margin-top: 10px;
            font-style: italic;
        }
        
        .calculation-detail {
            font-size: 12px;
            color: #666;
            text-align: center;
            margin-top: 5px;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-receipt"></i> Cetak Struk Parkir</h1>
            <p>ID Transaksi: <?php echo $transaksi['id_transaksi']; ?></p>
        </div>
        
        <div class="actions no-print">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Cetak Struk
            </button>
            <button onclick="window.history.back()" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Kembali
            </button>
        </div>
        
        <!-- Struk untuk dicetak -->
        <div class="struk-container">
            <div class="struk-header">
                <div class="parkir-logo">🚗 P</div>
                <h2 class="parkir-name"><?php echo htmlspecialchars($transaksi['nama_parkiran']); ?></h2>
                <p class="parkir-address"><?php echo htmlspecialchars($transaksi['alamat_parkiran'] ?? 'Jl. Parkir No. 123'); ?></p>
                <p>Telp: 021-12345678</p>
            </div>
            
            <div class="divider"></div>
            
            <h3 class="struk-title">STRUK PARKIR</h3>
            
            <div class="plate-number">
                <?php echo htmlspecialchars($transaksi['plat_nomor']); ?>
            </div>
            
            <div class="struk-info">
                <div class="info-row">
                    <span class="info-label">ID Transaksi:</span>
                    <span>#<?php echo str_pad($transaksi['id_transaksi'], 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tanggal:</span>
                    <span><?php echo date('d/m/Y'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Waktu Cetak:</span>
                    <span><?php echo date('H:i:s'); ?></span>
                </div>
                
                <div class="separator"></div>
                
                <div class="info-row">
                    <span class="info-label">Jenis Kendaraan:</span>
                    <span><?php echo htmlspecialchars($transaksi['jenis_kendaraan']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Warna:</span>
                    <span><?php echo htmlspecialchars($transaksi['warna'] ?: '-'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Area Parkir:</span>
                    <span><?php echo htmlspecialchars($transaksi['nama_area']); ?></span>
                </div>
                
                <div class="separator"></div>
                
                <div class="info-row">
                    <span class="info-label">Waktu Masuk:</span>
                    <span><?php echo $masuk_formatted; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Waktu Keluar:</span>
                    <span><?php echo $keluar_formatted; ?></span>
                </div>
                
                <div class="duration-detail">
                    <div class="info-row">
                        <span class="info-label">Durasi Parkir:</span>
                        <span><?php echo $durasi_formatted; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Jam (dibulatkan):</span>
                        <span><strong><?php echo $total_jam; ?> jam</strong></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Rincian:</span>
                        <span><?php echo number_format($selisih_detik); ?> detik ÷ 3600 = <?php echo round($selisih_detik / 3600, 2); ?> jam</span>
                    </div>
                </div>
                
                <div class="separator"></div>
                
                <div class="info-row">
                    <span class="info-label">Tarif per Jam:</span>
                    <span>Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?></span>
                </div>
            </div>
            
            <div class="divider"></div>
            
            <div class="total-section">
                <div class="total-label">TOTAL BAYAR</div>
                <div class="total-amount">Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></div>
                <div class="calculation-detail">
                    <?php echo $total_jam; ?> jam × Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?> 
                    = Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?>
                </div>
            </div>
            
            <div class="payment-status <?php echo $transaksi['tanggal_keluar'] ? 'paid' : 'unpaid'; ?>">
                <?php echo $transaksi['tanggal_keluar'] ? '✓ LUNAS ✓' : 'BELUM BAYAR'; ?>
            </div>
            
            <div class="barcode">
                *<?php echo str_pad($transaksi['id_transaksi'], 10, '0', STR_PAD_LEFT); ?>*
            </div>
            
            <div class="footer">
                <p>Petugas: <?php echo htmlspecialchars($transaksi['petugas_nama']); ?></p>
                <p>Terima kasih atas kunjungan Anda</p>
                <p class="warning">Simpan struk ini sebagai bukti pembayaran</p>
                <p>*** Struk ini dicetak secara otomatis ***</p>
            </div>
        </div>
    </div>
    
    <script>
        // Auto print after 1 second (optional)
        window.onload = function() {
            // Uncomment line below to auto print when page loads
            // setTimeout(function() { window.print(); }, 1000);
        };
        
        // After print, go back
        window.onafterprint = function() {
            // Optional: Add code to go back or show message
            // window.history.back();
        };
    </script>
</body>
</html>