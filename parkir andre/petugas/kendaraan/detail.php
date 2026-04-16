<?php
// petugas/kendaraan/detail.php
session_start();
require_once '../../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$id_kendaraan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_kendaraan == 0) {
    header('Location: index.php');
    exit();
}

// Ambil data kendaraan
$query = "SELECT k.*, u.nama_lengkap as input_by 
          FROM tb_kendaraan k 
          LEFT JOIN tb_user u ON k.id_user = u.id_user 
          WHERE k.id_kendaraan = '$id_kendaraan'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: index.php');
    exit();
}

$kendaraan = mysqli_fetch_assoc($result);

// Ambil riwayat transaksi
$riwayatQuery = "SELECT t.*, a.nama_area, tr.tarif_per_jam,
                 TIMESTAMPDIFF(HOUR, t.waktu_masuk, t.waktu_keluar) as durasi
                 FROM tb_transaksi t
                 LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
                 LEFT JOIN tb_tarif tr ON t.id_tarif = tr.id_tarif
                 WHERE t.id_kendaraan = '$id_kendaraan'
                 ORDER BY t.waktu_masuk DESC";
$riwayatResult = mysqli_query($conn, $riwayatQuery);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Detail Kendaraan</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .plat-besar {
            background: #2c3e50;
            color: white;
            font-size: 32px;
            font-weight: bold;
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            letter-spacing: 3px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-item {
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 10px;
        }
        
        .info-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 500;
            color: #2c3e50;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-size: 13px;
            color: #2c3e50;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            font-size: 13px;
        }
        
        .btn-back {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-edit {
            background: #f39c12;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-print {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .status-masuk {
            color: #27ae60;
            font-weight: bold;
        }
        
        .status-keluar {
            color: #7f8c8d;
        }
        
        .text-right {
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-car"></i>
                    Detail Kendaraan
                </h2>
                <div class="action-buttons">
                    <a href="edit.php?id=<?= $id_kendaraan ?>" class="btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="print_detail.php?id=<?= $id_kendaraan ?>" class="btn-print" target="_blank">
                        <i class="fas fa-print"></i> Cetak
                    </a>
                    <a href="index.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
            
            <div class="card-body">
                <div class="plat-besar">
                    <?= htmlspecialchars($kendaraan['plat_nomor']) ?>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Jenis Kendaraan</div>
                        <div class="info-value"><?= htmlspecialchars($kendaraan['jenis_kendaraan']) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Warna</div>
                        <div class="info-value">
                            <span style="display: inline-block; width: 16px; height: 16px; background: <?= strtolower($kendaraan['warna']) ?>; border-radius: 3px; margin-right: 5px;"></span>
                            <?= htmlspecialchars($kendaraan['warna'] ?: '-') ?>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Pemilik</div>
                        <div class="info-value"><?= htmlspecialchars($kendaraan['pemilik'] ?: '-') ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Kontak</div>
                        <div class="info-value"><?= htmlspecialchars($kendaraan['kontak'] ?: '-') ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Keterangan</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($kendaraan['keterangan'] ?: '-')) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Input Oleh</div>
                        <div class="info-value"><?= htmlspecialchars($kendaraan['input_by'] ?: '-') ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Tanggal Input</div>
                        <div class="info-value"><?= date('d/m/Y H:i:s', strtotime($kendaraan['created_at'])) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Terakhir Update</div>
                        <div class="info-value"><?= $kendaraan['updated_at'] ? date('d/m/Y H:i:s', strtotime($kendaraan['updated_at'])) : '-' ?></div>
                    </div>
                </div>
                
                <h3 style="margin-top: 30px; margin-bottom: 15px;">
                    <i class="fas fa-history"></i> Riwayat Parkir
                </h3>
                
                <?php if (mysqli_num_rows($riwayatResult) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Parkir</th>
                            <th>Area</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Durasi</th>
                            <th>Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($row = mysqli_fetch_assoc($riwayatResult)): 
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>#<?= str_pad($row['id_parkir'], 6, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($row['nama_area'] ?: '-') ?></td>
                            <td>
                                <?= date('d/m/Y', strtotime($row['waktu_masuk'])) ?><br>
                                <small><?= date('H:i:s', strtotime($row['waktu_masuk'])) ?></small>
                            </td>
                            <td>
                                <?php if ($row['waktu_keluar']): ?>
                                    <?= date('d/m/Y', strtotime($row['waktu_keluar'])) ?><br>
                                    <small><?= date('H:i:s', strtotime($row['waktu_keluar'])) ?></small>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] == 'keluar'): ?>
                                    <?= $row['durasi'] ?> jam
                                <?php else: ?>
                                    <span class="status-masuk">Sedang Parkir</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($row['biaya_total']): ?>
                                    Rp <?= number_format($row['biaya_total'], 0, ',', '.') ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] == 'masuk'): ?>
                                    <span class="badge badge-success">MASUK</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">KELUAR</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="text-align: center; padding: 30px; color: #7f8c8d;">
                    <i class="fas fa-info-circle"></i> Belum ada riwayat parkir untuk kendaraan ini.
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>