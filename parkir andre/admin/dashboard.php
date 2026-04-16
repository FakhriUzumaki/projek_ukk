<?php
// admin/dashboard.php
require_once 'includes/auth_check.php';
require_once '../koneksi.php';

$user = getUserData();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f5f5;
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
        
        .btn-logout:hover {
            background: #c0392b;
        }
        
        .container {
            display: flex;
            min-height: calc(100vh - 70px);
        }
        
        .sidebar {
            width: 250px;
            background: white;
            border-right: 1px solid #ddd;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 25px;
            color: #333;
            text-decoration: none;
            border-left: 4px solid transparent;
        }
        
        .sidebar-menu a:hover {
            background: #f8f9fa;
            border-left-color: #3498db;
        }
        
        .sidebar-menu a.active {
            background: #e3f2fd;
            border-left-color: #3498db;
            color: #2980b9;
            font-weight: 500;
        }
        
        .main-content {
            flex: 1;
            padding: 30px;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .welcome-card h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .welcome-card p {
            color: #666;
            font-size: 18px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card.user { border-top: 4px solid #3498db; }
        .stat-card.transaksi { border-top: 4px solid #2ecc71; }
        .stat-card.pendapatan { border-top: 4px solid #e74c3c; }
        .stat-card.parkir { border-top: 4px solid #f39c12; }
        
        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .quick-actions h2 {
            color: #2c3e50;
            margin-bottom: 20px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 12px 25px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            display: inline-block;
        }
        
        .btn-action:hover {
            background: #2980b9;
        }
        
        .btn-action.secondary {
            background: #95a5a6;
        }
        
        .btn-action.secondary:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">SISTEM PARKIR</div>
        <div class="user-info">
            <span>Welcome, <?php echo $user['nama_lengkap']; ?> (Admin)</span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active">🏠 Dashboard</a></li>
                <li><a href="users/index.php">👥 Manajemen User</a></li>
                <li><a href="tarif/index.php">💰 Tarif Parkir</a></li>
                <li><a href="area/index.php">📍 Area Parkir</a></li>
                <li><a href="kendaraan/index.php">🚗 Data Kendaraan</a></li>
                <li><a href="logs/index.php">📊 Log Aktivitas</a></li>
                <li><a href="laporan/index.php">📊 laporan</a></li>
            </ul>
        </div>
        
        <div class="main-content">
            <div class="welcome-card">
                <h1>Selamat Datang, <?php echo $user['nama_lengkap']; ?>!</h1>
                <p>Anda login sebagai Administrator Sistem Parkir</p>
            </div>
            
            <?php
            // Query statistik
            $today = date('Y-m-d');
            
            // Total user aktif
            $query_user = "SELECT COUNT(*) as total FROM tb_user WHERE status_aktif = 1";
            $result_user = mysqli_query($conn, $query_user);
            $total_user = mysqli_fetch_assoc($result_user)['total'];
            
            // Total transaksi hari ini
            $query_transaksi = "SELECT COUNT(*) as total FROM tb_transaksi WHERE DATE(waktu_masuk) = '$today'";
            $result_transaksi = mysqli_query($conn, $query_transaksi);
            $total_transaksi = mysqli_fetch_assoc($result_transaksi)['total'];
            
            // Total pendapatan hari ini
            $query_pendapatan = "SELECT SUM(biaya_total) as total FROM tb_transaksi 
                                WHERE DATE(waktu_masuk) = '$today' AND status = 'keluar'";
            $result_pendapatan = mysqli_query($conn, $query_pendapatan);
            $total_pendapatan = mysqli_fetch_assoc($result_pendapatan)['total'] ?? 0;
            
            // Kendaraan sedang parkir
            $query_parkir = "SELECT COUNT(*) as total FROM tb_transaksi WHERE status = 'masuk'";
            $result_parkir = mysqli_query($conn, $query_parkir);
            $parkir_aktif = mysqli_fetch_assoc($result_parkir)['total'];
            ?>
            
            <div class="stats-grid">
                <div class="stat-card user">
                    <h3>Total User Aktif</h3>
                    <div class="value"><?php echo $total_user; ?></div>
                </div>
                
                <div class="stat-card transaksi">
                    <h3>Transaksi Hari Ini</h3>
                    <div class="value"><?php echo $total_transaksi; ?></div>
                </div>
                
                <div class="stat-card pendapatan">
                    <h3>Pendapatan Hari Ini</h3>
                    <div class="value">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></div>
                </div>
                
                <div class="stat-card parkir">
                    <h3>Sedang Parkir</h3>
                    <div class="value"><?php echo $parkir_aktif; ?></div>
                </div>
            </div>
            
            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-buttons">
                    <a href="users/create.php" class="btn-action">➕ Tambah User Baru</a>
                    <a href="tarif/create.php" class="btn-action">💰 Tambah Tarif</a>
                    <a href="area/create.php" class="btn-action">📍 Tambah Area Parkir</a>
                    <a href="kendaraan/create.php" class="btn-action">🚗 Tambah Kendaraan</a>
                    <a href="logs/index.php" class="btn-action secondary">📊 Lihat Log Aktivitas</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>