<?php
// petugas/dashboard.php
require_once 'includes/auth_check.php';
require_once '../koneksi.php';

$user = getUserData();

// Query statistik petugas
$today = date('Y-m-d');

// Transaksi petugas hari ini
$query_transaksi = "SELECT COUNT(*) as total FROM tb_transaksi 
                   WHERE id_user = '{$user['id']}' 
                   AND DATE(waktu_masuk) = '$today'";
$result_transaksi = mysqli_query($conn, $query_transaksi);
$total_transaksi = mysqli_fetch_assoc($result_transaksi)['total'];

// Parkir aktif petugas
$query_parkir = "SELECT COUNT(*) as total FROM tb_transaksi 
                WHERE id_user = '{$user['id']}' 
                AND status = 'masuk'";
$result_parkir = mysqli_query($conn, $query_parkir);
$parkir_aktif = mysqli_fetch_assoc($result_parkir)['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas</title>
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
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .user-info {
            text-align: right;
        }
        
        .user-info .name {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .user-info .role {
            color: #666;
            font-size: 14px;
        }
        
        .btn-logout {
            display: inline-block;
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 10px;
            font-size: 14px;
        }
        
        .btn-logout:hover {
            background: #c0392b;
        }
        
        .welcome-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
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
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card h3 {
            color: #666;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .stat-card .value {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .menu-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
            background: #f8f9fa;
        }
        
        .menu-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .menu-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .menu-card p {
            color: #666;
            font-size: 14px;
        }
        
        .recent-transactions {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .recent-transactions h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .transaction-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .transaction-item:last-child {
            border-bottom: none;
        }
        
        .transaction-info .plate {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .transaction-info .time {
            color: #666;
            font-size: 14px;
        }
        
        .transaction-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-masuk {
            background: #2ecc71;
            color: white;
        }
        
        .status-keluar {
            background: #3498db;
            color: white;
        }
        
        .clock {
            font-size: 48px;
            font-weight: bold;
            color: #2c3e50;
            text-align: center;
            margin: 20px 0;
        }
        
        .date {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <div class="logo">PARKIR SYSTEM</div>
            <div class="user-info">
                <div class="name"><?php echo $user['nama_lengkap']; ?></div>
                <div class="role">Petugas Parkir</div>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="welcome-card">
            <h1>Selamat Bekerja, <?php echo $user['nama_lengkap']; ?>!</h1>
            <p>Shift aktif sebagai Petugas Parkir</p>
            <div class="clock" id="clock">00:00:00</div>
            <div class="date" id="date">Minggu, 1 Januari 2024</div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Transaksi Hari Ini</h3>
                <div class="value"><?php echo $total_transaksi; ?></div>
            </div>
            
            <div class="stat-card">
                <h3>Kendaraan Sedang Parkir</h3>
                <div class="value"><?php echo $parkir_aktif; ?></div>
            </div>
            
            <?php
            // Total area parkir
            $query_area = "SELECT COUNT(*) as total FROM tb_area_parkir";
            $result_area = mysqli_query($conn, $query_area);
            $total_area = mysqli_fetch_assoc($result_area)['total'];
            ?>
            
            <div class="stat-card">
                <h3>Area Parkir Tersedia</h3>
                <div class="value"><?php echo $total_area; ?></div>
            </div>
        </div>
        
        <div class="menu-grid">
            <a href="transaksi/masuk.php" class="menu-card">
                <div class="menu-icon">🚗</div>
                <h3>Parkir Masuk</h3>
                <p>Input kendaraan masuk</p>
            </a>
            
            <a href="transaksi/keluar.php" class="menu-card">
                <div class="menu-icon">🚪</div>
                <h3>Parkir Keluar</h3>
                <p>Proses kendaraan keluar</p>
            </a>
            
            <a href="kendaraan/index.php" class="menu-card">
                <div class="menu-icon">📋</div>
                <h3>Data Kendaraan</h3>
                <p>Kelola data kendaraan</p>
            </a>
        </div>
    </div>
    
    <script>
        // Update clock
        function updateClock() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            
            document.getElementById('clock').textContent = 
                now.toLocaleTimeString('id-ID');
            document.getElementById('date').textContent = 
                now.toLocaleDateString('id-ID', options);
        }
        
        setInterval(updateClock, 1000);
        updateClock();
        
        function printStrukTerakhir() {
            alert('Fitur cetak struk terakhir akan dikembangkan!');
        }
    </script>
</body>
</html>