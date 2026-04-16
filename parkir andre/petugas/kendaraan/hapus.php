<?php
// petugas/kendaraan/hapus.php
session_start();
require_once '../../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$nama_petugas = $_SESSION['nama_lengkap'] ?? 'Petugas';
$id_user = $_SESSION['user_id'];

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=ID kendaraan tidak ditemukan');
    exit();
}

$id_kendaraan = (int)$_GET['id'];

// Ambil data kendaraan untuk ditampilkan
$query = "SELECT * FROM tb_kendaraan WHERE id_kendaraan = $id_kendaraan";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: index.php?error=Data kendaraan tidak ditemukan');
    exit();
}

$kendaraan = mysqli_fetch_assoc($result);

// Cek apakah kendaraan sedang parkir
$cekParkir = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi 
                                   WHERE id_kendaraan = $id_kendaraan AND status = 'masuk'");
$sedangParkir = mysqli_fetch_assoc($cekParkir)['total'];

// Proses hapus data
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    // Mulai transaksi
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Hapus semua transaksi kendaraan
        $hapusTransaksi = mysqli_query($conn, "DELETE FROM tb_transaksi WHERE id_kendaraan = $id_kendaraan");
        if (!$hapusTransaksi) throw new Exception("Gagal menghapus transaksi");
        
        // 2. Hapus data kendaraan
        $hapusKendaraan = mysqli_query($conn, "DELETE FROM tb_kendaraan WHERE id_kendaraan = $id_kendaraan");
        if (!$hapusKendaraan) throw new Exception("Gagal menghapus kendaraan");
        
        // Commit transaksi
        mysqli_commit($conn);
        
        // Redirect dengan pesan sukses
        header('Location: index.php?success=Data kendaraan dengan plat ' . urlencode($kendaraan['plat_nomor']) . ' berhasil dihapus');
        exit();
        
    } catch (Exception $e) {
        // Rollback jika terjadi error
        mysqli_rollback($conn);
        $error = "Gagal menghapus data: " . $e->getMessage();
    }
}

// Ambil jumlah transaksi
$queryJumlah = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_kendaraan = $id_kendaraan";
$resultJumlah = mysqli_query($conn, $queryJumlah);
$totalTransaksi = mysqli_fetch_assoc($resultJumlah)['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hapus Data Kendaraan</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        }

        .navbar {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 25px 30px;
        }

        .card-header h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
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

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #555;
        }

        .info-value {
            color: #333;
            font-weight: 500;
        }

        .plate-number {
            font-family: monospace;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            background: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            letter-spacing: 2px;
        }

        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .warning-box i {
            font-size: 30px;
            color: #856404;
        }

        .warning-box .warning-text h3 {
            color: #856404;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .warning-box .warning-text p {
            color: #856404;
            font-size: 13px;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            flex: 1;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
            flex: 1;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-trash-alt"></i> HAPUS KENDARAAN
        </div>
        <div class="user-info">
            <span><i class="fas fa-user"></i> <?= htmlspecialchars($nama_petugas) ?></span>
            <a href="../../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>
                    <i class="fas fa-exclamation-triangle"></i>
                    Konfirmasi Hapus Data
                </h1>
            </div>
            
            <div class="card-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($sedangParkir > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>PERHATIAN!</strong> Kendaraan ini sedang PARKIR. Harus keluar terlebih dahulu sebelum dihapus!
                    </div>
                <?php endif; ?>

                <div class="plate-number">
                    <?= htmlspecialchars($kendaraan['plat_nomor']) ?>
                </div>

                <div class="info-box">
                    <div class="info-row">
                        <span class="info-label">ID Kendaraan</span>
                        <span class="info-value"><?= $kendaraan['id_kendaraan'] ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Jenis Kendaraan</span>
                        <span class="info-value"><?= htmlspecialchars($kendaraan['jenis_kendaraan']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Warna</span>
                        <span class="info-value"><?= htmlspecialchars($kendaraan['warna'] ?: '-') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tanggal Daftar</span>
                        <span class="info-value"><?= date('d/m/Y H:i:s', strtotime($kendaraan['created_at'])) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Transaksi</span>
                        <span class="info-value">
                            <span class="badge badge-info"><?= number_format($totalTransaksi) ?> transaksi</span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <span class="info-value">
                            <?php if ($sedangParkir > 0): ?>
                                <span class="badge badge-warning">
                                    <i class="fas fa-parking"></i> Sedang Parkir
                                </span>
                            <?php else: ?>
                                <span class="badge badge-info">
                                    <i class="fas fa-check-circle"></i> Tidak Parkir
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="warning-text">
                        <h3>⚠️ PERINGATAN PENTING!</h3>
                        <p>• Data yang dihapus TIDAK DAPAT DIKEMBALIKAN!</p>
                        <p>• Semua riwayat transaksi kendaraan ini akan ikut terhapus (<?= number_format($totalTransaksi) ?> transaksi)</p>
                        <?php if ($totalTransaksi > 0): ?>
                            <p>• Laporan parkir akan berubah karena data transaksi hilang</p>
                        <?php endif; ?>
                        <p>• Pastikan kendaraan TIDAK sedang parkir sebelum menghapus</p>
                    </div>
                </div>

                <?php if ($sedangParkir > 0): ?>
                    <div class="button-group">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <div class="button-group">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Batal
                            </a>
                            <button type="submit" name="confirm_delete" class="btn btn-danger" 
                                    onclick="return confirm('Anda yakin ingin menghapus kendaraan ini secara permanen?\n\nData yang dihapus tidak dapat dikembalikan!')">
                                <i class="fas fa-trash-alt"></i> Ya, Hapus Data
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>