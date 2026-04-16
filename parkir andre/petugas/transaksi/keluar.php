<?php
// petugas/transaksi/keluar.php
session_start();
require_once '../../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$id_user = $_SESSION['user_id'];
$nama_petugas = $_SESSION['nama_lengkap'] ?? 'Petugas';

$error = '';
$success = '';
$data_kendaraan = null;

// Proses cari kendaraan berdasarkan plat nomor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cari'])) {
    $plat_nomor = strtoupper(trim($_POST['plat_nomor']));
    
    // Cari nama field id di tb_transaksi
    $check_id = mysqli_query($conn, "DESCRIBE tb_transaksi");
    $id_field = 'id_transaksi';
    if ($check_id) {
        while ($field = mysqli_fetch_assoc($check_id)) {
            if (strpos($field['Field'], 'id') !== false && ($field['Field'] == 'id' || $field['Field'] == 'id_transaksi' || $field['Field'] == 'id_parkir')) {
                $id_field = $field['Field'];
                break;
            }
        }
    }
    
    // Query dengan field yang benar
    $query = "SELECT t.*, 
                     k.plat_nomor, 
                     k.jenis_kendaraan, 
                     k.warna,
                     a.nama_area, 
                     a.id_area, 
                     tr.tarif_per_jam as tarif,
                     tr.jenis_kendaraan as tarif_jenis,
                     TIMESTAMPDIFF(MINUTE, t.waktu_masuk, NOW()) as durasi_menit,
                     TIMESTAMPDIFF(SECOND, t.waktu_masuk, NOW()) as durasi_detik
              FROM tb_transaksi t
              JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
              JOIN tb_area_parkir a ON t.id_area = a.id_area
              JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif
              WHERE k.plat_nomor = '$plat_nomor' 
              AND t.status = 'masuk'
              ORDER BY t.waktu_masuk DESC LIMIT 1";
    
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        $error = "Error query: " . mysqli_error($conn);
    } elseif (mysqli_num_rows($result) > 0) {
        $data_kendaraan = mysqli_fetch_assoc($result);
        
        $durasi_menit = (int)$data_kendaraan['durasi_menit'];
        $durasi_detik = (int)$data_kendaraan['durasi_detik'];
        $biaya_total = $data_kendaraan['tarif'];
        
        $waktu_masuk = new DateTime($data_kendaraan['waktu_masuk']);
        $waktu_sekarang = new DateTime();
        $selisih = $waktu_masuk->diff($waktu_sekarang);
        
        $durasi_detail = "";
        if ($selisih->days > 0) {
            $durasi_detail .= $selisih->days . " hari ";
        }
        $durasi_detail .= $selisih->h . " jam " . $selisih->i . " menit " . $selisih->s . " detik";
        
        $data_kendaraan['durasi_detail'] = $durasi_detail;
        $data_kendaraan['waktu_format'] = $waktu_masuk->format('d/m/Y H:i:s');
        $data_kendaraan['biaya_total'] = $biaya_total;
        $data_kendaraan['id_field_name'] = $id_field;
        $data_kendaraan['durasi_menit_aktual'] = $durasi_menit;
        $data_kendaraan['durasi_detik_aktual'] = $durasi_detik;
        $data_kendaraan['keterangan_tarif'] = "Tarif untuk " . $data_kendaraan['jenis_kendaraan'];
        
    } else {
        $error = "Kendaraan dengan plat nomor $plat_nomor tidak ditemukan atau sudah keluar!";
    }
}

// Proses pembayaran dan keluar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_keluar'])) {
    $id_transaksi = $_POST['id_transaksi'];
    $id_area = $_POST['id_area'];
    $plat_nomor = $_POST['plat_nomor'];
    $biaya_total = $_POST['biaya_total'];
    $id_field = $_POST['id_field'];
    $tarif = $_POST['tarif'];
    
    $waktu_keluar = date('Y-m-d H:i:s');
    
    $updateQuery = "UPDATE tb_transaksi SET 
                    waktu_keluar = '$waktu_keluar',
                    durasi = 1,
                    total_biaya = '$biaya_total',
                    status = 'keluar'
                    WHERE $id_field = '$id_transaksi'";
    
    if (mysqli_query($conn, $updateQuery)) {
        mysqli_query($conn, "UPDATE tb_area_parkir SET terisi = terisi - 1 WHERE id_area = '$id_area'");
        
        $_SESSION['struk_keluar'] = [
            'id_transaksi' => $id_transaksi,
            'plat_nomor' => $plat_nomor,
            'jenis_kendaraan' => $_POST['jenis_kendaraan'],
            'warna' => $_POST['warna'],
            'nama_area' => $_POST['nama_area'],
            'waktu_masuk' => $_POST['waktu_masuk'],
            'waktu_keluar' => $waktu_keluar,
            'durasi' => $_POST['durasi_detail'],
            'biaya_total' => $biaya_total,
            'tarif' => $tarif,
            'nama_petugas' => $nama_petugas,
            'keterangan_tarif' => $_POST['keterangan_tarif']
        ];
        
        header('Location: struk_keluar.php');
        exit();
        
    } else {
        $error = "Gagal memproses keluar kendaraan: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkir Keluar | Sistem Parkir</title>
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
            max-width: 750px;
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
            margin-bottom: 24px;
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

        /* Header untuk hasil kendaraan - warna biru */
        .card-header-info {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            padding: 24px 20px;
            text-align: center;
        }

        .card-header-info h2 {
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .card-header-info h2 i {
            font-size: 28px;
        }

        /* Info Petugas */
        .petugas-info {
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
            padding: 16px 24px;
            border-bottom: 1px solid rgba(102, 126, 234, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .petugas-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .petugas-badge i {
            color: #667eea;
            font-size: 18px;
        }

        .petugas-badge span {
            color: #4a5568;
            font-weight: 500;
        }

        .date-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #5a67d8;
            font-size: 14px;
            background: white;
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        /* Card Body */
        .card-body {
            padding: 28px 24px;
        }

        /* Form */
        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        label i {
            color: #667eea;
            margin-right: 8px;
            width: 20px;
        }

        input, select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            font-family: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Buttons */
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(33, 150, 243, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(76, 175, 80, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(244, 67, 54, 0.3);
        }

        .btn-secondary {
            background: #f7fafc;
            color: #4a5568;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
            transform: translateY(-1px);
        }

        /* Message */
        .error-message, .success-message {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #ffebee 100%);
            border-left: 4px solid #e53e3e;
            color: #c53030;
        }

        .success-message {
            background: linear-gradient(135deg, #e6fffa 0%, #e8f5e9 100%);
            border-left: 4px solid #38a169;
            color: #2e7d32;
        }

        /* Info Kendaraan */
        .plat-besar {
            font-size: 32px;
            font-weight: bold;
            text-align: center;
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: #ffd966;
            padding: 20px;
            border-radius: 16px;
            margin: 20px 0;
            letter-spacing: 4px;
            font-family: monospace;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .info-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 20px;
            margin: 20px 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #4a5568;
        }

        .info-label i {
            color: #667eea;
            margin-right: 8px;
            width: 24px;
        }

        .info-value {
            color: #2d3748;
            font-weight: 500;
        }

        /* Tarif Info */
        .tarif-info {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-radius: 16px;
            padding: 16px 20px;
            margin: 20px 0;
            border-left: 4px solid #4caf50;
        }

        .tarif-info strong {
            color: #2e7d32;
            display: block;
            margin-bottom: 8px;
        }

        /* Total Bayar */
        .total-bayar {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdef5 100%);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin: 20px 0;
        }

        .total-bayar .label {
            font-size: 14px;
            color: #1976d2;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .total-bayar .amount {
            font-size: 42px;
            font-weight: bold;
            color: #0d47a1;
            margin: 8px 0;
        }

        .total-bayar .detail {
            font-size: 12px;
            color: #546e7a;
            margin-top: 8px;
        }

        /* Warning Box */
        .warning-box {
            background: #fff8e7;
            border-left: 4px solid #ffc107;
            border-radius: 12px;
            padding: 14px 18px;
            margin: 20px 0;
            font-size: 13px;
            color: #856404;
        }

        .warning-box i {
            margin-right: 8px;
            color: #ffc107;
        }

        /* Button Group */
        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .button-group .btn {
            flex: 1;
        }

        /* Responsive */
        @media (max-width: 640px) {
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
            
            .petugas-info {
                flex-direction: column;
                align-items: stretch;
            }
            
            .petugas-badge, .date-badge {
                justify-content: center;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .plat-besar {
                font-size: 24px;
                letter-spacing: 2px;
            }
            
            .total-bayar .amount {
                font-size: 32px;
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

        .required::after {
            content: '*';
            color: #e53e3e;
            margin-left: 4px;
        }

        hr {
            margin: 20px 0;
            border: none;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Form Pencarian -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-sign-out-alt"></i>
                    Parkir Keluar
                </h2>
            </div>
            
            <div class="petugas-info">
                <div class="petugas-badge">
                    <i class="fas fa-user-circle"></i>
                    <span>Petugas: <?= htmlspecialchars($nama_petugas) ?></span>
                </div>
                <div class="date-badge">
                    <i class="far fa-calendar-alt"></i>
                    <span><?= date('d F Y, H:i') ?></span>
                </div>
            </div>
            
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <span><?= htmlspecialchars($success) ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label class="required">
                            <i class="fas fa-id-card"></i>
                            Plat Nomor
                        </label>
                        <input type="text" 
                               name="plat_nomor" 
                               placeholder="Contoh: B 1234 ABC" 
                               value="<?= isset($_POST['plat_nomor']) ? htmlspecialchars($_POST['plat_nomor']) : '' ?>" 
                               required 
                               style="text-transform: uppercase;">
                    </div>
                    <button type="submit" name="cari" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari Kendaraan
                    </button>
                </form>
                
                <hr>
                
                <a href="../dashboard.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
        
        <!-- Hasil Pencarian & Form Keluar -->
        <?php if ($data_kendaraan): ?>
        <div class="card">
            <div class="card-header-info">
                <h2>
                    <i class="fas fa-car"></i>
                    Detail Kendaraan
                </h2>
            </div>
            
            <div class="card-body">
                <div class="plat-besar">
                    <i class="fas fa-id-card"></i> <?= htmlspecialchars($data_kendaraan['plat_nomor']) ?>
                </div>
                
                <div class="info-card">
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hashtag"></i> ID Transaksi</span>
                        <span class="info-value">#<?= str_pad($data_kendaraan[$data_kendaraan['id_field_name']], 6, '0', STR_PAD_LEFT) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-motorcycle"></i> Jenis Kendaraan</span>
                        <span class="info-value"><?= htmlspecialchars($data_kendaraan['jenis_kendaraan']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-palette"></i> Warna</span>
                        <span class="info-value"><?= htmlspecialchars($data_kendaraan['warna'] ?: '-') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-map-marker-alt"></i> Area Parkir</span>
                        <span class="info-value"><?= htmlspecialchars($data_kendaraan['nama_area']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-clock"></i> Waktu Masuk</span>
                        <span class="info-value"><?= $data_kendaraan['waktu_format'] ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hourglass-half"></i> Durasi Parkir</span>
                        <span class="info-value"><strong><?= $data_kendaraan['durasi_detail'] ?></strong></span>
                    </div>
                </div>
                
                <div class="tarif-info">
                    <strong><i class="fas fa-money-bill-wave"></i> INFORMASI TARIF</strong>
                    <?= $data_kendaraan['keterangan_tarif'] ?>: 
                    <strong>Rp <?= number_format($data_kendaraan['tarif'], 0, ',', '.') ?></strong>
                    <div style="font-size: 11px; margin-top: 5px; color: #2e7d32;">
                        <i class="fas fa-info-circle"></i> Tarif berlaku untuk 1 kali parkir
                    </div>
                </div>
                
                <div class="total-bayar">
                    <div class="label">
                        <i class="fas fa-receipt"></i> TOTAL BIAYA PARKIR
                    </div>
                    <div class="amount">
                        Rp <?= number_format($data_kendaraan['biaya_total'], 0, ',', '.') ?>
                    </div>
                    <div class="detail">
                        <?= $data_kendaraan['keterangan_tarif'] ?>: Rp <?= number_format($data_kendaraan['tarif'], 0, ',', '.') ?>
                    </div>
                </div>
                
                <div class="warning-box">
                    <i class="fas fa-info-circle"></i>
                    <strong>Informasi:</strong> Tarif parkir dikenakan per kendaraan (bukan per jam).<br>
                    Pembayaran dilakukan saat kendaraan keluar.<br>
                    Durasi parkir: <strong><?= $data_kendaraan['durasi_detail'] ?></strong> (tidak mempengaruhi biaya)
                </div>
                
                <form method="POST">
                    <input type="hidden" name="id_transaksi" value="<?= $data_kendaraan[$data_kendaraan['id_field_name']] ?>">
                    <input type="hidden" name="id_field" value="<?= $data_kendaraan['id_field_name'] ?>">
                    <input type="hidden" name="id_area" value="<?= $data_kendaraan['id_area'] ?>">
                    <input type="hidden" name="plat_nomor" value="<?= $data_kendaraan['plat_nomor'] ?>">
                    <input type="hidden" name="jenis_kendaraan" value="<?= $data_kendaraan['jenis_kendaraan'] ?>">
                    <input type="hidden" name="warna" value="<?= $data_kendaraan['warna'] ?>">
                    <input type="hidden" name="nama_area" value="<?= $data_kendaraan['nama_area'] ?>">
                    <input type="hidden" name="waktu_masuk" value="<?= $data_kendaraan['waktu_masuk'] ?>">
                    <input type="hidden" name="durasi_detail" value="<?= $data_kendaraan['durasi_detail'] ?>">
                    <input type="hidden" name="biaya_total" value="<?= $data_kendaraan['biaya_total'] ?>">
                    <input type="hidden" name="tarif" value="<?= $data_kendaraan['tarif'] ?>">
                    <input type="hidden" name="keterangan_tarif" value="<?= $data_kendaraan['keterangan_tarif'] ?>">
                    
                    <div class="button-group">
                        <button type="submit" name="proses_keluar" class="btn btn-danger" 
                                onclick="return confirm('⚠️ KONFIRMASI PEMBAYARAN\n\nKendaraan: <?= $data_kendaraan['plat_nomor'] ?>\nJenis: <?= $data_kendaraan['jenis_kendaraan'] ?>\nDurasi: <?= $data_kendaraan['durasi_detail'] ?>\nTarif: Rp <?= number_format($data_kendaraan['tarif'], 0, ',', '.') ?>\nTotal Bayar: Rp <?= number_format($data_kendaraan['biaya_total'], 0, ',', '.') ?>\n\nApakah yakin ingin memproses keluar?')">
                            <i class="fas fa-credit-card"></i> Proses Keluar & Bayar
                        </button>
                        <a href="keluar.php" class="btn btn-secondary">
                            <i class="fas fa-sync-alt"></i> Cari Lagi
                        </a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>