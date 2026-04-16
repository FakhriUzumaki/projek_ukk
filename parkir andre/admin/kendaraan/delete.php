<?php
// admin/kendaraan/delete.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Check if id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?error=ID kendaraan tidak valid');
    exit();
}

$id_kendaraan = (int)$_GET['id'];

// Get kendaraan data for confirmation
$query = "SELECT k.*, u.nama_lengkap as petugas, 
          (SELECT COUNT(*) FROM tb_transaksi WHERE id_kendaraan = k.id_kendaraan) as total_transaksi
          FROM tb_kendaraan k 
          LEFT JOIN tb_user u ON k.id_user = u.id_user 
          WHERE k.id_kendaraan = $id_kendaraan";
$result = mysqli_query($conn, $query);
$kendaraan = mysqli_fetch_assoc($result);

if (!$kendaraan) {
    header('Location: index.php?error=Kendaraan tidak ditemukan');
    exit();
}

// Check if there are active parking transactions
$query_active = "SELECT COUNT(*) as active FROM tb_transaksi 
                 WHERE id_kendaraan = $id_kendaraan AND status = 'masuk'";
$result_active = mysqli_query($conn, $query_active);
$active = mysqli_fetch_assoc($result_active)['active'];

// Handle delete confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_delete'])) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // First delete all related transactions
            $delete_transaksi = "DELETE FROM tb_transaksi WHERE id_kendaraan = $id_kendaraan";
            if (!mysqli_query($conn, $delete_transaksi)) {
                throw new Exception('Gagal menghapus transaksi terkait');
            }
            
            // Then delete the kendaraan
            $delete_kendaraan = "DELETE FROM tb_kendaraan WHERE id_kendaraan = $id_kendaraan";
            if (!mysqli_query($conn, $delete_kendaraan)) {
                throw new Exception('Gagal menghapus data kendaraan');
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            // Log the deletion
            $log_message = "Kendaraan " . $kendaraan['plat_nomor'] . " dihapus oleh " . $user['nama_lengkap'];
            $log_query = "INSERT INTO tb_log_activity (id_user, activity, created_at) 
                          VALUES (" . $user['id_user'] . ", '$log_message', NOW())";
            mysqli_query($conn, $log_query);
            
            header('Location: index.php?success=Kendaraan berhasil dihapus');
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            mysqli_rollback($conn);
            header('Location: detail.php?id=' . $id_kendaraan . '&error=' . urlencode($e->getMessage()));
            exit();
        }
    } else {
        // User cancelled
        header('Location: detail.php?id=' . $id_kendaraan);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Kendaraan - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 600px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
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
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 2px solid #e9ecef;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            color: #2c3e50;
            font-weight: 600;
        }
        
        .warning-section {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .warning-section h3 {
            color: #856404;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .warning-list {
            list-style: none;
            padding-left: 0;
        }
        
        .warning-list li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #856404;
        }
        
        .consequences {
            background: #f8d7da;
            border: 2px solid #e74c3c;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .consequences h3 {
            color: #721c24;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 16px;
            flex: 1;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        
        .confirmation-check {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid #e9ecef;
        }
        
        .confirmation-check input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .confirmation-check label {
            color: #2c3e50;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
        }
        
        .plate-display {
            font-family: monospace;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            padding: 15px;
            background: #2c3e50;
            color: white;
            border-radius: 8px;
            margin: 20px 0;
            letter-spacing: 2px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-danger {
            background: #e74c3c;
            color: white;
        }
        
        .badge-warning {
            background: #f39c12;
            color: white;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-exclamation-triangle"></i> Konfirmasi Penghapusan</h1>
            <p>Anda akan menghapus data kendaraan dari sistem</p>
        </div>
        
        <div class="content">
            <?php if ($active > 0): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>PERINGATAN!</strong> Kendaraan ini sedang dalam status parkir aktif. 
                    Anda tidak dapat menghapus kendaraan yang sedang parkir.
                </div>
                
                <div class="btn-group">
                    <a href="detail.php?id=<?php echo $id_kendaraan; ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali ke Detail
                    </a>
                </div>
                
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>PERHATIAN!</strong> Tindakan ini akan menghapus data secara permanen dan tidak dapat dikembalikan.
                </div>
                
                <div class="plate-display">
                    <?php echo htmlspecialchars($kendaraan['plat_nomor']); ?>
                </div>
                
                <div class="info-box">
                    <div class="info-item">
                        <span class="info-label">ID Kendaraan</span>
                        <span class="info-value">#<?php echo $kendaraan['id_kendaraan']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jenis Kendaraan</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['jenis_kendaraan']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Pemilik</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['pemilik']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Didaftarkan Oleh</span>
                        <span class="info-value"><?php echo htmlspecialchars($kendaraan['petugas']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Daftar</span>
                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($kendaraan['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Transaksi</span>
                        <span class="info-value">
                            <span class="badge <?php echo $kendaraan['total_transaksi'] > 0 ? 'badge-warning' : 'badge-danger'; ?>">
                                <?php echo $kendaraan['total_transaksi']; ?> transaksi
                            </span>
                        </span>
                    </div>
                </div>
                
                <?php if ($kendaraan['total_transaksi'] > 0): ?>
                <div class="warning-section">
                    <h3><i class="fas fa-history"></i> Data yang Akan Terhapus</h3>
                    <ul class="warning-list">
                        <li><i class="fas fa-trash"></i> Semua riwayat transaksi kendaraan ini (<?php echo $kendaraan['total_transaksi']; ?> data)</li>
                        <li><i class="fas fa-file-invoice"></i> Laporan keuangan terkait transaksi ini</li>
                        <li><i class="fas fa-chart-line"></i> Statistik dan data analitik terkait</li>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="consequences">
                    <h3><i class="fas fa-ban"></i> Konsekuensi Penghapusan</h3>
                    <ul class="warning-list">
                        <li><i class="fas fa-exclamation-circle"></i> Data tidak dapat dipulihkan kembali</li>
                        <li><i class="fas fa-file-excel"></i> Laporan historis akan kehilangan data ini</li>
                        <li><i class="fas fa-chart-bar"></i> Statistik sistem akan berubah</li>
                        <li><i class="fas fa-database"></i> ID <?php echo $kendaraan['id_kendaraan']; ?> tidak dapat digunakan kembali</li>
                    </ul>
                </div>
                
                <form method="POST" action="" id="deleteForm">
                    <div class="confirmation-check">
                        <input type="checkbox" id="confirm_delete" name="confirm_delete" required>
                        <label for="confirm_delete">
                            Saya memahami konsekuensi dan yakin ingin menghapus data ini secara permanen
                        </label>
                    </div>
                    
                    <div class="btn-group">
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='detail.php?id=<?php echo $id_kendaraan; ?>'">
                            <i class="fas fa-times"></i> Batalkan
                        </button>
                        <button type="submit" class="btn btn-danger" id="deleteBtn" disabled>
                            <i class="fas fa-trash"></i> Hapus Permanen
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Enable/disable delete button based on checkbox
        const checkbox = document.getElementById('confirm_delete');
        const deleteBtn = document.getElementById('deleteBtn');
        
        checkbox.addEventListener('change', function() {
            deleteBtn.disabled = !this.checked;
            if (this.checked) {
                deleteBtn.style.opacity = '1';
                deleteBtn.style.cursor = 'pointer';
            } else {
                deleteBtn.style.opacity = '0.5';
                deleteBtn.style.cursor = 'not-allowed';
            }
        });
        
        // Confirm deletion
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            if (!checkbox.checked) {
                e.preventDefault();
                alert('Anda harus mencentang kotak konfirmasi terlebih dahulu!');
                return;
            }
            
            if (!confirm('APAKAH ANDA BENAR-BENAR YAKIN?\n\nTindakan ini akan menghapus data secara permanen dan tidak dapat dibatalkan!')) {
                e.preventDefault();
            }
        });
        
        // Add visual feedback
        deleteBtn.addEventListener('mouseenter', function() {
            if (!this.disabled) {
                this.style.transform = 'scale(1.02)';
            }
        });
        
        deleteBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    </script>
</body>
</html>