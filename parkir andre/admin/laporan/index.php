<?php
// admin/laporan/index.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Filter parameters dengan default values
$tanggal_awal = isset($_GET['tanggal_awal']) && !empty($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) && !empty($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$jenis_laporan = isset($_GET['jenis']) && !empty($_GET['jenis']) ? $_GET['jenis'] : 'transaksi';
$export = isset($_GET['export']) ? $_GET['export'] : '';

// Inisialisasi variabel
$data = [];
$total_pendapatan = 0;
$total_transaksi = 0;

// Query data berdasarkan jenis laporan
if ($jenis_laporan == 'transaksi') {
    // Laporan Transaksi
    $query = "SELECT t.*, 
                     k.plat_nomor, 
                     k.jenis_kendaraan,
                     a.nama_area,
                     u.nama_lengkap as petugas,
                     TIMESTAMPDIFF(MINUTE, t.waktu_masuk, t.waktu_keluar) as durasi_menit
              FROM tb_transaksi t
              LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
              LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
              LEFT JOIN tb_user u ON t.id_user = u.id_user
              WHERE DATE(t.waktu_masuk) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
              ORDER BY t.waktu_masuk DESC";
    
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            // Hitung total biaya jika belum ada
            if ($row['status'] == 'keluar' && empty($row['total_biaya'])) {
                // Ambil tarif dari database
                $query_tarif = "SELECT tr.tarif_per_jam 
                               FROM tb_kendaraan k 
                               LEFT JOIN tb_tarif tr ON k.id_tarif = tr.id_tarif 
                               WHERE k.id_kendaraan = '{$row['id_kendaraan']}'";
                $result_tarif = mysqli_query($conn, $query_tarif);
                if ($result_tarif && mysqli_num_rows($result_tarif) > 0) {
                    $tarif_data = mysqli_fetch_assoc($result_tarif);
                    $tarif_per_jam = $tarif_data['tarif_per_jam'] ?? 5000;
                } else {
                    $tarif_per_jam = 5000;
                }
                
                $durasi_jam = ceil($row['durasi_menit'] / 60);
                if ($durasi_jam < 1 && $row['durasi_menit'] > 0) $durasi_jam = 1;
                $row['total_biaya'] = $durasi_jam * $tarif_per_jam;
            }
            $data[] = $row;
            if ($row['status'] == 'keluar' && isset($row['total_biaya'])) {
                $total_pendapatan += $row['total_biaya'];
                $total_transaksi++;
            }
        }
    }
} elseif ($jenis_laporan == 'kendaraan') {
    // Laporan Kendaraan
    $query = "SELECT k.*, 
                     COUNT(t.id) as total_transaksi,
                     SUM(CASE WHEN t.status = 'keluar' THEN 1 ELSE 0 END) as transaksi_selesai,
                     SUM(CASE WHEN t.status = 'masuk' THEN 1 ELSE 0 END) as transaksi_aktif
              FROM tb_kendaraan k
              LEFT JOIN tb_transaksi t ON k.id_kendaraan = t.id_kendaraan
              GROUP BY k.id_kendaraan
              ORDER BY k.created_at DESC";
    
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }
} elseif ($jenis_laporan == 'pendapatan') {
    // Laporan Pendapatan Harian
    $query = "SELECT DATE(waktu_masuk) as tanggal,
                     COUNT(*) as total_transaksi,
                     SUM(total_biaya) as pendapatan
              FROM tb_transaksi
              WHERE status = 'keluar' 
                AND DATE(waktu_masuk) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
              GROUP BY DATE(waktu_masuk)
              ORDER BY tanggal DESC";
    
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
            $total_pendapatan += isset($row['pendapatan']) ? $row['pendapatan'] : 0;
            $total_transaksi += isset($row['total_transaksi']) ? $row['total_transaksi'] : 0;
        }
    }
}

// Handle Export
if ($export == 'excel') {
    exportToExcel($data, $jenis_laporan, $tanggal_awal, $tanggal_akhir);
} elseif ($export == 'pdf') {
    exportToPDF($data, $jenis_laporan, $tanggal_awal, $tanggal_akhir, $total_pendapatan, $total_transaksi, $user);
}

// Fungsi Export Excel
function exportToExcel($data, $jenis, $tgl_awal, $tgl_akhir) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="laporan_' . $jenis . '_' . date('Y-m-d') . '.xls"');
    
    echo '<table border="1">';
    echo '<tr><th colspan="10" style="text-align: center; font-size: 16px;">LAPORAN PARKIR SYSTEM</th></tr>';
    echo '<tr><th colspan="10" style="text-align: center;">Periode: ' . date('d/m/Y', strtotime($tgl_awal)) . ' - ' . date('d/m/Y', strtotime($tgl_akhir)) . '</th></tr>';
    echo '<tr><td colspan="10"></td></tr>';
    
    // Header
    if ($jenis == 'transaksi') {
        echo '<tr>
                <th>No</th>
                <th>ID Transaksi</th>
                <th>Plat Nomor</th>
                <th>Jenis Kendaraan</th>
                <th>Area Parkir</th>
                <th>Waktu Masuk</th>
                <th>Waktu Keluar</th>
                <th>Durasi</th>
                <th>Total Biaya</th>
                <th>Status</th>
                <th>Petugas</th>
              </tr>';
        
        $no = 1;
        foreach ($data as $row) {
            $durasi = '';
            if (isset($row['durasi_menit']) && $row['durasi_menit']) {
                $jam = floor($row['durasi_menit'] / 60);
                $menit = $row['durasi_menit'] % 60;
                $durasi = "{$jam} jam {$menit} menit";
            }
            
            echo '<tr>
                    <td>' . $no++ . '</td>
                    <td>' . (isset($row['id']) ? $row['id'] : '') . '</td>
                    <td>' . (isset($row['plat_nomor']) ? $row['plat_nomor'] : '') . '</td>
                    <td>' . (isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : '') . '</td>
                    <td>' . (isset($row['nama_area']) ? $row['nama_area'] : '') . '</td>
                    <td>' . (isset($row['waktu_masuk']) ? date('d/m/Y H:i', strtotime($row['waktu_masuk'])) : '') . '</td>
                    <td>' . (isset($row['waktu_keluar']) && $row['waktu_keluar'] ? date('d/m/Y H:i', strtotime($row['waktu_keluar'])) : '-') . '</td>
                    <td>' . $durasi . '</td>
                    <td>' . (isset($row['total_biaya']) && $row['total_biaya'] ? 'Rp ' . number_format($row['total_biaya'], 0, ',', '.') : '-') . '</td>
                    <td>' . (isset($row['status']) && $row['status'] == 'masuk' ? 'Parkir' : 'Selesai') . '</td>
                    <td>' . (isset($row['petugas']) ? $row['petugas'] : '') . '</td>
                  </tr>';
        }
    } elseif ($jenis == 'kendaraan') {
        echo '<tr>
                <th>No</th>
                <th>ID Kendaraan</th>
                <th>Plat Nomor</th>
                <th>Jenis Kendaraan</th>
                <th>Warna</th>
                <th>Total Transaksi</th>
                <th>Transaksi Selesai</th>
                <th>Transaksi Aktif</th>
                <th>Tanggal Daftar</th>
              </tr>';
        
        $no = 1;
        foreach ($data as $row) {
            echo '<tr>
                    <td>' . $no++ . '</td>
                    <td>' . (isset($row['id_kendaraan']) ? $row['id_kendaraan'] : '') . '</td>
                    <td>' . (isset($row['plat_nomor']) ? $row['plat_nomor'] : '') . '</td>
                    <td>' . (isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : '') . '</td>
                    <td>' . (isset($row['warna']) && $row['warna'] ? $row['warna'] : '-') . '</td>
                    <td>' . (isset($row['total_transaksi']) ? $row['total_transaksi'] : 0) . '</td>
                    <td>' . (isset($row['transaksi_selesai']) ? $row['transaksi_selesai'] : 0) . '</td>
                    <td>' . (isset($row['transaksi_aktif']) ? $row['transaksi_aktif'] : 0) . '</td>
                    <td>' . (isset($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '') . '</td>
                  </tr>';
        }
    } elseif ($jenis == 'pendapatan') {
        echo '<tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Total Transaksi</th>
                <th>Pendapatan</th>
              </tr>';
        
        $no = 1;
        foreach ($data as $row) {
            echo '<tr>
                    <td>' . $no++ . '</td>
                    <td>' . (isset($row['tanggal']) ? date('d/m/Y', strtotime($row['tanggal'])) : '') . '</td>
                    <td>' . (isset($row['total_transaksi']) ? $row['total_transaksi'] : 0) . '</td>
                    <td>Rp ' . number_format(isset($row['pendapatan']) ? $row['pendapatan'] : 0, 0, ',', '.') . '</td>
                  </tr>';
        }
    }
    
    echo '</table>';
    exit;
}

// Fungsi Export PDF
function exportToPDF($data, $jenis, $tgl_awal, $tgl_akhir, $total_pendapatan, $total_transaksi, $user) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Parkir</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 20px;
            }
            h1, h2, h3 {
                text-align: center;
                margin: 5px 0;
            }
            .header {
                margin-bottom: 30px;
            }
            .info {
                margin-bottom: 20px;
                padding: 10px;
                background: #f5f5f5;
                border: 1px solid #ddd;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 8px;
                text-align: left;
            }
            th {
                background-color: #4CAF50;
                color: white;
            }
            .footer {
                margin-top: 30px;
                text-align: center;
                font-size: 12px;
            }
            .total {
                margin-top: 20px;
                text-align: right;
                font-size: 16px;
                font-weight: bold;
                padding: 10px;
                background: #e8f4fc;
            }
            @media print {
                .no-print {
                    display: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>LAPORAN PARKIR SYSTEM</h1>
            <h2>Periode: <?php echo date('d/m/Y', strtotime($tgl_awal)); ?> - <?php echo date('d/m/Y', strtotime($tgl_akhir)); ?></h2>
            <h3>Jenis Laporan: <?php echo ucfirst($jenis); ?></h3>
        </div>
        
        <div class="info">
            <strong>Informasi Laporan:</strong><br>
            Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?><br>
            Total Data: <?php echo count($data); ?><br>
            Dicetak oleh: <?php echo isset($user['nama_lengkap']) ? $user['nama_lengkap'] : 'Admin'; ?>
        </div>
        
        <table>
            <thead>
                 <tr>
                    <?php if ($jenis == 'transaksi'): ?>
                        <th>No</th>
                        <th>ID Transaksi</th>
                        <th>Plat Nomor</th>
                        <th>Jenis Kendaraan</th>
                        <th>Area Parkir</th>
                        <th>Waktu Masuk</th>
                        <th>Waktu Keluar</th>
                        <th>Total Biaya</th>
                        <th>Status</th>
                    <?php elseif ($jenis == 'kendaraan'): ?>
                        <th>No</th>
                        <th>Plat Nomor</th>
                        <th>Jenis Kendaraan</th>
                        <th>Warna</th>
                        <th>Total Transaksi</th>
                        <th>Tanggal Daftar</th>
                    <?php elseif ($jenis == 'pendapatan'): ?>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Total Transaksi</th>
                        <th>Pendapatan</th>
                    <?php endif; ?>
                 </tr>
            </thead>
            <tbody>
                <?php if ($jenis == 'transaksi'): ?>
                    <?php $no = 1; foreach ($data as $row): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo isset($row['id']) ? $row['id'] : ''; ?></td>
                        <td><?php echo isset($row['plat_nomor']) ? $row['plat_nomor'] : ''; ?></td>
                        <td><?php echo isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : ''; ?></td>
                        <td><?php echo isset($row['nama_area']) ? $row['nama_area'] : ''; ?></td>
                        <td><?php echo isset($row['waktu_masuk']) ? date('d/m/Y H:i', strtotime($row['waktu_masuk'])) : ''; ?></td>
                        <td><?php echo isset($row['waktu_keluar']) && $row['waktu_keluar'] ? date('d/m/Y H:i', strtotime($row['waktu_keluar'])) : '-'; ?></td>
                        <td><?php echo isset($row['total_biaya']) && $row['total_biaya'] ? 'Rp ' . number_format($row['total_biaya'], 0, ',', '.') : '-'; ?></td>
                        <td><?php echo isset($row['status']) && $row['status'] == 'masuk' ? 'Parkir' : 'Selesai'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php elseif ($jenis == 'kendaraan'): ?>
                    <?php $no = 1; foreach ($data as $row): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo isset($row['plat_nomor']) ? $row['plat_nomor'] : ''; ?></td>
                        <td><?php echo isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : ''; ?></td>
                        <td><?php echo isset($row['warna']) && $row['warna'] ? $row['warna'] : '-'; ?></td>
                        <td><?php echo isset($row['total_transaksi']) ? $row['total_transaksi'] : 0; ?></td>
                        <td><?php echo isset($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : ''; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php elseif ($jenis == 'pendapatan'): ?>
                    <?php $no = 1; foreach ($data as $row): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo isset($row['tanggal']) ? date('d/m/Y', strtotime($row['tanggal'])) : ''; ?></td>
                        <td><?php echo isset($row['total_transaksi']) ? $row['total_transaksi'] : 0; ?></td>
                        <td>Rp <?php echo number_format(isset($row['pendapatan']) ? $row['pendapatan'] : 0, 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <?php if ($total_pendapatan > 0 || $total_transaksi > 0): ?>
        <div class="total">
            <p>Total Transaksi: <?php echo $total_transaksi; ?></p>
            <p>Total Pendapatan: Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></p>
            <p>Rata-rata per Transaksi: Rp <?php echo $total_transaksi > 0 ? number_format($total_pendapatan / $total_transaksi, 0, ',', '.') : '0'; ?></p>
        </div>
        <?php endif; ?>
        
        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> Sistem Parkir</p>
        </div>
        
        <div class="no-print" style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #4CAF50; color: white; border: none; cursor: pointer; margin: 5px;">
                <i class="fas fa-print"></i> Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #f44336; color: white; border: none; cursor: pointer; margin: 5px;">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Parkir - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
        }
        
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn-logout {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        
        .container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        
        .card-header h2 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #495057;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            font-size: 14px;
        }
        
        .table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            font-size: 13px;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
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
        
        .total-info {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .total-info {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="logo">SISTEM PARKIR</div>
        <div class="user-info">
            <span>Welcome, <?php echo isset($user['nama_lengkap']) ? $user['nama_lengkap'] : 'Admin'; ?></span>
            <a href="../logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Filter Form -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-filter"></i> Filter Laporan</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label>Jenis Laporan</label>
                        <select name="jenis" class="form-control">
                            <option value="transaksi" <?php echo $jenis_laporan == 'transaksi' ? 'selected' : ''; ?>>Laporan Transaksi</option>
                            <option value="kendaraan" <?php echo $jenis_laporan == 'kendaraan' ? 'selected' : ''; ?>>Laporan Kendaraan</option>
                            <option value="pendapatan" <?php echo $jenis_laporan == 'pendapatan' ? 'selected' : ''; ?>>Laporan Pendapatan Harian</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Awal</label>
                        <input type="date" name="tanggal_awal" class="form-control" value="<?php echo $tanggal_awal; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Akhir</label>
                        <input type="date" name="tanggal_akhir" class="form-control" value="<?php echo $tanggal_akhir; ?>">
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Tampilkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Export Buttons -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-download"></i> Export Laporan</h2>
            </div>
            <div class="card-body">
                <div class="action-buttons">
                    <a href="?jenis=<?php echo $jenis_laporan; ?>&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&export=excel" 
                       class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export ke Excel
                    </a>
                    <a href="?jenis=<?php echo $jenis_laporan; ?>&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&export=pdf" 
                       class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Export ke PDF
                    </a>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Tabel Data -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-chart-line"></i> 
                    Data Laporan: <?php echo ucfirst($jenis_laporan); ?>
                    <small style="font-size: 12px; color: #666;">Periode: <?php echo date('d/m/Y', strtotime($tanggal_awal)); ?> - <?php echo date('d/m/Y', strtotime($tanggal_akhir)); ?></small>
                </h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <?php if ($jenis_laporan == 'transaksi'): ?>
                            32<th>No</th>
                                <th>ID Transaksi</th>
                                <th>Plat Nomor</th>
                                <th>Jenis Kendaraan</th>
                                <th>Area Parkir</th>
                                <th>Waktu Masuk</th>
                                <th>Waktu Keluar</th>
                                <th>Durasi</th>
                                <th>Total Biaya</th>
                                <th>Status</th>
                                <th>Petugas</th>
                            </tr>
                            </thead>
                            <tbody>
                                <?php if (count($data) > 0): ?>
                                <?php $no = 1; foreach ($data as $row): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo isset($row['id']) ? $row['id'] : ''; ?></td>
                                    <td><strong><?php echo isset($row['plat_nomor']) ? $row['plat_nomor'] : ''; ?></strong></td>
                                    <td><?php echo isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : ''; ?></td>
                                    <td><?php echo isset($row['nama_area']) ? $row['nama_area'] : ''; ?></td>
                                    <td><?php echo isset($row['waktu_masuk']) ? date('d/m/Y H:i', strtotime($row['waktu_masuk'])) : ''; ?></td>
                                    <td><?php echo isset($row['waktu_keluar']) && $row['waktu_keluar'] ? date('d/m/Y H:i', strtotime($row['waktu_keluar'])) : '-'; ?></td>
                                    <td>
                                        <?php if (isset($row['durasi_menit']) && $row['durasi_menit']): ?>
                                        <?php 
                                        $jam = floor($row['durasi_menit'] / 60);
                                        $menit = $row['durasi_menit'] % 60;
                                        echo "{$jam} jam {$menit} menit";
                                        ?>
                                        <?php else: echo '-'; endif; ?>
                                    </td>
                                    <td class="tarif-cell">
                                        <?php echo isset($row['total_biaya']) && $row['total_biaya'] ? 'Rp ' . number_format($row['total_biaya'], 0, ',', '.') : '-'; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo (isset($row['status']) && $row['status'] == 'masuk') ? 'badge-warning' : 'badge-success'; ?>">
                                            <?php echo (isset($row['status']) && $row['status'] == 'masuk') ? 'Parkir' : 'Selesai'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo isset($row['petugas']) ? $row['petugas'] : ''; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="11" style="text-align: center;">Tidak ada data transaksi</td>
                                </tr>
                                <?php endif; ?>
                            
                            <?php elseif ($jenis_laporan == 'kendaraan'): ?>
                            32<th>No</th>
                                <th>ID Kendaraan</th>
                                <th>Plat Nomor</th>
                                <th>Jenis Kendaraan</th>
                                <th>Warna</th>
                                <th>Total Transaksi</th>
                                <th>Transaksi Selesai</th>
                                <th>Transaksi Aktif</th>
                                <th>Tanggal Daftar</th>
                            </tr>
                            </thead>
                            <tbody>
                                <?php if (count($data) > 0): ?>
                                <?php $no = 1; foreach ($data as $row): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo isset($row['id_kendaraan']) ? $row['id_kendaraan'] : ''; ?></td>
                                    <td><strong><?php echo isset($row['plat_nomor']) ? $row['plat_nomor'] : ''; ?></strong></td>
                                    <td><?php echo isset($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : ''; ?></td>
                                    <td><?php echo isset($row['warna']) && $row['warna'] ? $row['warna'] : '-'; ?></td>
                                    <td><?php echo isset($row['total_transaksi']) ? $row['total_transaksi'] : 0; ?></td>
                                    <td><?php echo isset($row['transaksi_selesai']) ? $row['transaksi_selesai'] : 0; ?></td>
                                    <td><?php echo isset($row['transaksi_aktif']) ? $row['transaksi_aktif'] : 0; ?></td>
                                    <td><?php echo isset($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : ''; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center;">Tidak ada data kendaraan</td>
                                </tr>
                                <?php endif; ?>
                            
                            <?php elseif ($jenis_laporan == 'pendapatan'): ?>
                            32<th>No</th>
                                <th>Tanggal</th>
                                <th>Total Transaksi</th>
                                <th>Pendapatan</th>
                            </tr>
                            </thead>
                            <tbody>
                                <?php if (count($data) > 0): ?>
                                <?php $no = 1; foreach ($data as $row): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo isset($row['tanggal']) ? date('d/m/Y', strtotime($row['tanggal'])) : ''; ?></td>
                                    <td><?php echo isset($row['total_transaksi']) ? $row['total_transaksi'] : 0; ?>\\
                                    <td class="tarif-cell">Rp <?php echo number_format(isset($row['pendapatan']) ? $row['pendapatan'] : 0, 0, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">Tidak ada data pendapatan</td>
                                </tr>
                                <?php endif; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Total Info -->
                <?php if ($total_pendapatan > 0 || $total_transaksi > 0): ?>
                <div class="total-info">
                    <div>
                        <strong>Total Transaksi:</strong> <?php echo $total_transaksi; ?>
                    </div>
                    <div>
                        <strong>Total Pendapatan:</strong> Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?>
                    </div>
                    <div>
                        <strong>Rata-rata per Transaksi:</strong> Rp <?php echo $total_transaksi > 0 ? number_format($total_pendapatan / $total_transaksi, 0, ',', '.') : '0'; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>