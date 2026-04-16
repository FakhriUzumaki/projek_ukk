<?php
// login.php - Halaman utama pilih role login
session_start();

// Jika sudah login, redirect ke dashboard sesuai role
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION['role'] === 'petugas') {
        header("Location: petugas/dashboard.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Parkir - Pilih Role Login</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            width: 100%;
            text-align: center;
        }
        
        .header {
            color: white;
            margin-bottom: 50px;
        }
        
        .header h1 {
            font-size: 42px;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header p {
            font-size: 18px;
            opacity: 0.9;
        }
        
        .role-selection {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .role-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            width: 350px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            text-decoration: none;
            color: #333;
            display: block;
        }
        
        .role-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .role-card.admin {
            border-top: 5px solid #e74c3c;
        }
        
        .role-card.petugas {
            border-top: 5px solid #3498db;
        }
        
        .role-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .role-card.admin .role-icon {
            color: #e74c3c;
        }
        
        .role-card.petugas .role-icon {
            color: #3498db;
        }
        
        .role-title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .role-description {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.5;
        }
        
        .btn-login {
            display: inline-block;
            padding: 12px 30px;
            background: #2c3e50;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 16px;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        .role-card.admin .btn-login:hover {
            background: #e74c3c;
        }
        
        .role-card.petugas .btn-login:hover {
            background: #3498db;
        }
        
        .footer {
            margin-top: 50px;
            color: white;
            opacity: 0.8;
            font-size: 14px;
        }
        
        .system-info {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            margin-top: 30px;
            color: white;
            font-size: 13px;
        }
        
        @media (max-width: 768px) {
            .role-selection {
                flex-direction: column;
                align-items: center;
            }
            
            .role-card {
                width: 100%;
                max-width: 350px;
            }
            
            .header h1 {
                font-size: 32px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏢 SISTEM PARKIR</h1>
            <p>Pilih role untuk masuk ke sistem</p>
        </div>
        
        <div class="role-selection">
            <!-- Card Login Admin -->
            <a href="admin/login.php" class="role-card admin">
                <div class="role-icon">👨‍💼</div>
                <div class="role-title">Administrator</div>
                <div class="role-description">
                    Akses penuh untuk mengelola sistem parkir, user, tarif, area, dan melihat laporan.
                </div>
                <div class="btn-login">Login sebagai Admin</div>
            </a>
            
            <!-- Card Login Petugas -->
            <a href="petugas/login.php" class="role-card petugas">
                <div class="role-icon">👮‍♂️</div>
                <div class="role-title">Petugas Parkir</div>
                <div class="role-description">
                    Input transaksi parkir masuk/keluar, cetak struk, dan kelola data kendaraan.
                </div>
                <div class="btn-login">Login sebagai Petugas</div>
            </a>
        </div>
        
        <div class="system-info">
            <p>ℹ️ <strong>Informasi Sistem:</strong> Versi 1.0 | Database: MySQL | PHP: <?php echo phpversion(); ?></p>
            <p style="margin-top: 5px;">
                <a href="test_connection.php" style="color: #fff; text-decoration: underline;">Test Koneksi Database</a> | 
                <a href="install.php" style="color: #fff; text-decoration: underline;">Install Database</a>
            </p>
        </div>
        
        <div class="footer">
            <p>© 2024 Sistem Parkir - All Rights Reserved</p>
        </div>
    </div>
</body>
</html>