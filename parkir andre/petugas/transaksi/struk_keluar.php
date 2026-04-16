<?php
// petugas/transaksi/struk_keluar.php
session_start();
require_once '../../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Cek data struk
if (!isset($_SESSION['struk_keluar'])) {
    header('Location: keluar.php');
    exit();
}

$struk = $_SESSION['struk_keluar'];

// Format waktu
$waktu_masuk = new DateTime($struk['waktu_masuk']);
$waktu_keluar = new DateTime($struk['waktu_keluar']);

// Hapus session struk setelah ditampilkan
unset($_SESSION['struk_keluar']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Parkir Keluar | Sistem Parkir</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Poppins', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="10" cy="10" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="30" cy="40" r="3" fill="rgba(255,255,255,0.1)"/><circle cx="70" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="85" cy="70" r="4" fill="rgba(255,255,255,0.1)"/><circle cx="45" cy="85" r="3" fill="rgba(255,255,255,0.1)"/></svg>');
            background-repeat: repeat;
            opacity: 0.3;
            pointer-events: none;
        }

        .container {
            max-width: 450px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* Card Style */
        .card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1), 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        /* Header */
        .card-header {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c0 100%);
            padding: 28px 24px;
            text-align: center;
        }

        .card-header h2 {
            color: white;
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .card-header h2 i {
            font-size: 32px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }

        /* Badge Status */
        .status-badge {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            display: inline-block;
            margin-top: 12px;
            font-size: 14px;
            font-weight: 600;
        }

        /* Card Body */
        .card-body {
            padding: 28px 24px;
        }

        /* Struk Content */
        .struk-content {
            border: 2px dashed #e2e8f0;
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }

        /* Header Struk */
        .struk-header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .struk-header h3 {
            color: #4a5568;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .struk-header .title {
            font-size: 24px;
            font-weight: bold;
            color: #5a67d8;
            margin: 8px 0;
        }

        .struk-header .subtitle {
            font-size: 12px;
            color: #a0aec0;
        }

        /* Info Row */
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #4a5568;
            font-size: 13px;
        }

        .info-label i {
            color: #667eea;
            margin-right: 8px;
            width: 20px;
        }

        .info-value {
            color: #2d3748;
            font-weight: 500;
            text-align: right;
        }

        .info-value strong {
            color: #5a67d8;
        }

        /* Plat Number */
        .plat-number {
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: #ffd966;
            padding: 12px;
            border-radius: 12px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 2px;
            font-family: monospace;
            margin: 15px 0;
        }

        /* Total Amount */
        .total-amount {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdef5 100%);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }

        .total-amount .label {
            font-size: 12px;
            color: #1976d2;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .total-amount .amount {
            font-size: 32px;
            font-weight: bold;
            color: #0d47a1;
        }

        .total-amount .detail {
            font-size: 11px;
            color: #546e7a;
            margin-top: 5px;
        }

        /* Footer */
        .struk-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px dashed #e2e8f0;
        }

        .struk-footer p {
            font-size: 12px;
            color: #718096;
            margin: 5px 0;
        }

        .struk-footer i {
            color: #667eea;
        }

        /* Buttons */
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
        }

        .btn-print {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c0 100%);
            color: white;
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(90, 103, 216, 0.3);
        }

        .btn-back {
            background: #f7fafc;
            color: #4a5568;
            border: 2px solid #e2e8f0;
        }

        .btn-back:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
            transform: translateY(-1px);
        }

        /* Print Style */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            
            body::before {
                display: none;
            }
            
            .container {
                max-width: 100%;
                padding: 0;
                margin: 0;
            }
            
            .card {
                box-shadow: none;
                border-radius: 0;
            }
            
            .card:hover {
                transform: none;
            }
            
            .button-group {
                display: none;
            }
            
            .btn-print, .btn-back {
                display: none;
            }
            
            .card-header {
                background: #5a67d8;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .status-badge {
                background: #48bb78;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .total-amount {
                background: #e3f2fd;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .plat-number {
                background: #2d3748;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color: #ffd966;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Responsive */
        @media (max-width: 560px) {
            body {
                padding: 20px 16px;
            }
            
            .card-header h2 {
                font-size: 22px;
            }
            
            .card-header h2 i {
                font-size: 26px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .total-amount .amount {
                font-size: 26px;
            }
            
            .plat-number {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-receipt"></i>
                    Struk Parkir Keluar
                </h2>
                <div class="status-badge">
                    <i class="fas fa-check-circle"></i> TRANSAKSI BERHASIL
                </div>
            </div>
            
            <div class="card-body">
                <div class="struk-content">
                    <div class="struk-header">
                        <h3>SISTEM PARKIR</h3>
                        <div class="title">PARKIR KELUAR</div>
                        <div class="subtitle">Bukti Pembayaran Resmi</div>
                    </div>
                    
                    <div class="plat-number">
                        <i class="fas fa-id-card"></i> <?= htmlspecialchars($struk['plat_nomor']) ?>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hashtag"></i> ID Transaksi</span>
                        <span class="info-value">#<?= str_pad($struk['id_transaksi'], 6, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-car"></i> Jenis Kendaraan</span>
                        <span class="info-value"><?= htmlspecialchars($struk['jenis_kendaraan']) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-palette"></i> Warna</span>
                        <span class="info-value"><?= htmlspecialchars($struk['warna'] ?: '-') ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-map-marker-alt"></i> Area Parkir</span>
                        <span class="info-value"><?= htmlspecialchars($struk['nama_area']) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-clock"></i> Waktu Masuk</span>
                        <span class="info-value"><?= date('d/m/Y H:i:s', strtotime($struk['waktu_masuk'])) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-clock"></i> Waktu Keluar</span>
                        <span class="info-value"><?= date('d/m/Y H:i:s', strtotime($struk['waktu_keluar'])) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hourglass-half"></i> Durasi Parkir</span>
                        <span class="info-value"><strong><?= htmlspecialchars($struk['durasi']) ?></strong></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-tag"></i> Tarif</span>
                        <span class="info-value"><?= htmlspecialchars($struk['keterangan_tarif']) ?></span>
                    </div>
                    
                    <div class="total-amount">
                        <div class="label">
                            <i class="fas fa-money-bill-wave"></i> TOTAL PEMBAYARAN
                        </div>
                        <div class="amount">
                            Rp <?= number_format($struk['biaya_total'], 0, ',', '.') ?>
                        </div>
                        <div class="detail">
                            <?= htmlspecialchars($struk['keterangan_tarif']) ?>: Rp <?= number_format($struk['tarif'], 0, ',', '.') ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-user-check"></i> Petugas</span>
                        <span class="info-value"><?= htmlspecialchars($struk['nama_petugas']) ?></span>
                    </div>
                    
                    <div class="struk-footer">
                        <p><i class="fas fa-check-circle"></i> Terima kasih telah menggunakan layanan parkir kami</p>
                        <p><i class="fas fa-clock"></i> Cetak: <?= date('d/m/Y H:i:s') ?></p>
                        <p style="font-size: 10px; color: #a0aec0;">Simpan struk ini sebagai bukti pembayaran</p>
                    </div>
                </div>
                
                <div class="button-group">
                    <button onclick="window.print()" class="btn btn-print">
                        <i class="fas fa-print"></i> Cetak Struk
                    </button>
                    <a href="keluar.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto print (opsional) - uncomment jika ingin auto print
        // window.onload = function() {
        //     window.print();
        // }
    </script>
</body>
</html>