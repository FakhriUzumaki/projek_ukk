<?php
// admin/kendaraan/detail.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Check if id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?error=ID kendaraan tidak valid');
    exit();
}

$id_kendaraan = (int)$_GET['id'];

// Get kendaraan data with user info
$query = "SELECT k.*, u.nama_lengkap as petugas 
          FROM tb_kendaraan k 
          LEFT JOIN tb_user u ON k.id_user = u.id_user 
          WHERE k.id_kendaraan = $id_kendaraan";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query error: " . mysqli_error($conn));
}

$kendaraan = mysqli_fetch_assoc($result);

if (!$kendaraan) {
    header('Location: index.php?error=Kendaraan tidak ditemukan');
    exit();
}

// Initialize variables
$result_transaksi = false;
$transaksi_count = 0;
$transaksi_data = [];

// Get transaksi history
$query_transaksi = "SELECT t.*, p.nama_parkiran, a.nama_area
                   FROM tb_transaksi t
                   LEFT JOIN tb_parkiran p ON t.id_parkiran = p.id_parkiran
                   LEFT JOIN tb_area a ON t.id_area = a.id_area
                   WHERE t.id_kendaraan = $id_kendaraan
                   ORDER BY t.tanggal_masuk DESC
                   LIMIT 10";
$result_transaksi = mysqli_query($conn, $query_transaksi);

if ($result_transaksi) {
    $transaksi_count = mysqli_num_rows($result_transaksi);
} else {
    // Jika query gagal, set result_transaksi ke false
    $result_transaksi = false;
    $transaksi_count = 0;
}

// Initialize stats array dengan nilai default
$stats = [
    'total_transaksi' => 0,
    'sedang_parkir' => 0,
    'selesai_parkir' => 0,
    'avg_durasi' => 0
];

// Get statistics - dengan pengecekan error
$query_stats = "SELECT 
                COUNT(*) as total_transaksi,
                SUM(CASE WHEN tanggal_keluar IS NULL THEN 1 ELSE 0 END) as sedang_parkir,
                SUM(CASE WHEN tanggal_keluar IS NOT NULL THEN 1 ELSE 0 END) as selesai_parkir,
                AVG(TIMESTAMPDIFF(MINUTE, tanggal_masuk, IFNULL(tanggal_keluar, NOW()))) as avg_durasi
                FROM tb_transaksi 
                WHERE id_kendaraan = $id_kendaraan";
$result_stats = mysqli_query($conn, $query_stats);

if ($result_stats && mysqli_num_rows($result_stats) > 0) {
    $stats = mysqli_fetch_assoc($result_stats);
    // Konversi NULL menjadi 0
    $stats['total_transaksi'] = (int)$stats['total_transaksi'];
    $stats['sedang_parkir'] = (int)$stats['sedang_parkir'];
    $stats['selesai_parkir'] = (int)$stats['selesai_parkir'];
    $stats['avg_durasi'] = (float)$stats['avg_durasi'];
}

// Get last transaction
$query_last = "SELECT t.*, p.nama_parkiran, a.nama_area
               FROM tb_transaksi t
               LEFT JOIN tb_parkiran p ON t.id_parkiran = p.id_parkiran
               LEFT JOIN tb_area a ON t.id_area = a.id_area
               WHERE t.id_kendaraan = $id_kendaraan 
               ORDER BY t.tanggal_masuk DESC 
               LIMIT 1";
$result_last = mysqli_query($conn, $query_last);
$last_transaksi = ($result_last && mysqli_num_rows($result_last) > 0) ? mysqli_fetch_assoc($result_last) : null;

// Handle delete action
if (isset($_POST['delete'])) {
    // Check if there are transactions
    if ($stats['total_transaksi'] > 0) {
        header('Location: detail.php?id=' . $id_kendaraan . '&error=Kendaraan memiliki riwayat transaksi dan tidak dapat dihapus');
        exit();
    }
    
    // Delete kendaraan
    $delete_query = "DELETE FROM tb_kendaraan WHERE id_kendaraan = $id_kendaraan";
    if (mysqli_query($conn, $delete_query)) {
        header('Location: index.php?success=Kendaraan berhasil dihapus');
        exit();
    } else {
        header('Location: detail.php?id=' . $id_kendaraan . '&error=Gagal menghapus kendaraan: ' . mysqli_error($conn));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kendaraan - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-content h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .header-info {
            display: flex;
            gap: 20px;
            font-size: 13px;
            opacity: 0.9;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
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
            font-size: 14px;
        }
        
        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            transform: translateX(-5px);
        }
        
        .btn-edit {
            background: #f39c12;
            color: white;
        }
        
        .btn-edit:hover {
            background: #e67e22;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c0392b;
        }
        
        .content {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .plate-display {
            background: #2c3e50;
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .plate-number {
            font-family: monospace;
            font-size: 36px;
            font-weight: bold;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin: 10px 0;
        }
        
        .plate-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .info-card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-item {
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #ddd;
            padding-bottom: 8px;
        }
        
        .info-label {
            color: #666;
            font-size: 13px;
        }
        
        .info-value {
            color: #2c3e50;
            font-weight: 500;
            text-align: right;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-top: 4px solid #3498db;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
            margin: 10px 0;
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .history-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        
        .history-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .history-table {
            width: 100%;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .history-table th {
            background: #3498db;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }
        
        .history-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .history-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        
        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-cancel {
            background: #95a5a6;
            color: white;
        }
        
        .btn-confirm {
            background: #e74c3c;
            color: white;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .action-buttons {
                width: 100%;
                justify-content: center;
            }
            
            .plate-number {
                font-size: 24px;
            }
            
            .history-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-car"></i> Detail Kendaraan</h1>
                <div class="header-info">
                    <span><i class="fas fa-hashtag"></i> ID: <?php echo $kendaraan['id_kendaraan']; ?></span>
                    <span><i class="fas fa-calendar"></i> Didaftarkan: <?php echo date('d/m/Y', strtotime($kendaraan['created_at'])); ?></span>
                    <span><i class="fas fa-user-shield"></i> Petugas: <?php echo htmlspecialchars($kendaraan['petugas']); ?></span>
                </div>
            </div>
            <div class="action-buttons">
                <a href="index.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="edit.php?id=<?php echo $id_kendaraan; ?>" class="btn btn-edit">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <?php if ($stats['total_transaksi'] == 0): ?>
                <button onclick="showDeleteModal()" class="btn btn-delete">
                    <i class="fas fa-trash"></i> Hapus
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="content">
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Plate Display -->
            <div class="plate-display">
                <?php if ($last_transaksi && !$last_transaksi['tanggal_keluar']): ?>
                    <div class="plate-badge">
                        <i class="fas fa-parking"></i> SEDANG PARKIR
                    </div>
                <?php endif; ?>
                <div class="plate-number"><?php echo htmlspecialchars($kendaraan['plat_nomor']); ?></div>
                <p><i class="fas fa-car"></i> <?php echo htmlspecialchars($kendaraan['jenis_kendaraan']); ?> • <?php echo htmlspecialchars($kendaraan['warna']); ?></p>
            </div>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card" style="border-top-color: #3498db;">
                    <i class="fas fa-chart-bar fa-2x" style="color: #3498db;"></i>
                    <div class="stat-value"><?php echo $stats['total_transaksi']; ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                
                <div class="stat-card" style="border-top-color: #27ae60;">
                    <i class="fas fa-parking fa-2x" style="color: #27ae60;"></i>
                    <div class="stat-value"><?php echo $stats['sedang_parkir']; ?></div>
                    <div class="stat-label">Sedang Parkir</div>
                </div>
                
                <div class="stat-card" style="border-top-color: #8e44ad;">
                    <i class="fas fa-check-circle fa-2x" style="color: #8e44ad;"></i>
                    <div class="stat-value"><?php echo $stats['selesai_parkir']; ?></div>
                    <div class="stat-label">Selesai Parkir</div>
                </div>
                
                <div class="stat-card" style="border-top-color: #f39c12;">
                    <i class="fas fa-clock fa-2x" style="color: #f39c12;"></i>
                    <div class="stat-value">
                        <?php 
                        if ($stats['avg_durasi'] > 0) {
                            if ($stats['avg_durasi'] < 60) {
                                echo round($stats['avg_durasi']) . ' m';
                            } else {
                                echo round($stats['avg_durasi']/60, 1) . ' j';
                            }
                        } else {
                            echo '0 m';
                        }
                        ?>
                    </div>
                    <div class="stat-label">Rata-rata Durasi</div>
                </div>
            </div>
            
            <!-- Information Grid -->
            <div class="info-grid">
                <!-- Kendaraan Information -->
                <div class="info-card">
                    <h3><i class="fas fa-car"></i> Informasi Kendaraan</h3>
                    <div class="info-item">
                        <span class="info-label">Jenis Kendaraan:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['jenis_kendaraan']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Warna:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['warna'] ?: '-'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Keterangan:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['keterangan'] ?: '-'); ?></span>
                    </div>
                </div>
                
                <!-- Pemilik Information -->
                <div class="info-card">
                    <h3><i class="fas fa-user"></i> Informasi Pemilik</h3>
                    <div class="info-item">
                        <span class="info-label">Nama Pemilik:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['pemilik']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Kontak:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['kontak'] ?: '-'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <?php if ($last_transaksi && !$last_transaksi['tanggal_keluar']): ?>
                                <span class="status-badge status-active">Aktif Parkir</span>
                            <?php else: ?>
                                <span class="status-badge status-completed">Tidak Parkir</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                
                <!-- System Information -->
                <div class="info-card">
                    <h3><i class="fas fa-info-circle"></i> Informasi Sistem</h3>
                    <div class="info-item">
                        <span class="info-label">Dibuat:</span>
                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($kendaraan['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Diperbarui:</span>
                        <span class="info-value">
                            <?php echo $kendaraan['updated_at'] ? date('d/m/Y H:i', strtotime($kendaraan['updated_at'])) : 'Belum pernah'; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Petugas:</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['petugas']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Last Transaction Status -->
            <?php if ($last_transaksi): ?>
            <div class="info-card">
                <h3><i class="fas fa-history"></i> Status Parkir Terakhir</h3>
                <div class="info-item">
                    <span class="info-label">Lokasi:</span>
                    <span class="info-value">
                        <?php echo htmlspecialchars($last_transaksi['nama_parkiran'] . ' - ' . $last_transaksi['nama_area']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Masuk:</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($last_transaksi['tanggal_masuk'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Keluar:</span>
                    <span class="info-value">
                        <?php echo $last_transaksi['tanggal_keluar'] ? date('d/m/Y H:i', strtotime($last_transaksi['tanggal_keluar'])) : '-'; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="info-value">
                        <?php if (!$last_transaksi['tanggal_keluar']): ?>
                            <span class="status-badge status-active">MASIH PARKIR</span>
                        <?php else: ?>
                            <span class="status-badge status-completed">SELESAI</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Transaction History -->
            <div class="history-section">
                <h2><i class="fas fa-list-alt"></i> Riwayat Transaksi Terbaru</h2>
                
                <?php if ($result_transaksi !== false && $transaksi_count > 0): ?>
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Lokasi</th>
                                <th>Masuk</th>
                                <th>Keluar</th>
                                <th>Durasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaksi = mysqli_fetch_assoc($result_transaksi)): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($transaksi['tanggal_masuk'])); ?></td>
                                <td><?php echo htmlspecialchars($transaksi['nama_parkiran'] . ' - ' . $transaksi['nama_area']); ?></td>
                                <td><?php echo date('H:i', strtotime($transaksi['tanggal_masuk'])); ?></td>
                                <td>
                                    <?php echo $transaksi['tanggal_keluar'] ? date('H:i', strtotime($transaksi['tanggal_keluar'])) : '-'; ?>
                                </td>
                                <td>
                                    <?php 
                                    if ($transaksi['tanggal_keluar']) {
                                        $diff = strtotime($transaksi['tanggal_keluar']) - strtotime($transaksi['tanggal_masuk']);
                                        $hours = floor($diff / 3600);
                                        $minutes = floor(($diff % 3600) / 60);
                                        echo sprintf('%dj %dm', $hours, $minutes);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if (!$transaksi['tanggal_keluar']): ?>
                                        <span class="status-badge status-active">AKTIF</span>
                                    <?php else: ?>
                                        <span class="status-badge status-completed">SELESAI</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="../transaksi/detail.php?id=<?php echo $transaksi['id_transaksi']; ?>" 
                                       class="btn" style="padding: 5px 10px; font-size: 12px;">
                                        <i class="fas fa-eye"></i> Lihat
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <?php if ($stats['total_transaksi'] > 10): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="../transaksi/index.php?kendaraan=<?php echo $id_kendaraan; ?>" 
                           class="btn btn-edit" style="font-size: 13px;">
                            <i class="fas fa-list"></i> Lihat Semua Transaksi (<?php echo $stats['total_transaksi']; ?>)
                        </a>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h3>Belum Ada Riwayat Transaksi</h3>
                        <p>Kendaraan ini belum pernah melakukan transaksi parkir.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h2><i class="fas fa-exclamation-triangle" style="color: #e74c3c;"></i> Konfirmasi Penghapusan</h2>
            <p>Anda yakin ingin menghapus kendaraan ini?</p>
            <p><strong><?php echo htmlspecialchars($kendaraan['plat_nomor']); ?></strong> - <?php echo htmlspecialchars($kendaraan['jenis_kendaraan']); ?></p>
            <p style="color: #e74c3c; margin-top: 15px;">
                <i class="fas fa-info-circle"></i> Tindakan ini tidak dapat dibatalkan!
            </p>
            <form method="POST" class="modal-buttons">
                <button type="button" onclick="hideDeleteModal()" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="submit" name="delete" class="btn btn-confirm">
                    <i class="fas fa-trash"></i> Hapus Kendaraan
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Modal functions
        function showDeleteModal() {
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                hideDeleteModal();
            }
        }
        
        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Print functionality
        function printDetail() {
            window.print();
        }
    </script>
</body>
</html>