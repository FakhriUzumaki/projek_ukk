<?php
// install.php - Setup database yang lebih simple
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Install Database</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; background: #dfd; padding: 10px; margin: 10px 0; border-radius: 5px; }
        .error { color: red; background: #fdd; padding: 10px; margin: 10px 0; border-radius: 5px; }
        .warning { color: orange; background: #ffd; padding: 10px; margin: 10px 0; border-radius: 5px; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 15px; background: #2196F3; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-success { background: #4CAF50; }
    </style>
</head>
<body>
    <h1>Install Database Sistem Parkir</h1>";

$host = "localhost";
$username = "root";
$password = "";

// Step 1: Koneksi ke MySQL
echo "<h2>Step 1: Koneksi ke MySQL Server</h2>";
$conn = mysqli_connect($host, $username, $password);

if (!$conn) {
    echo "<div class='error'>✗ Koneksi ke MySQL gagal: " . mysqli_connect_error() . "</div>";
    die("</body></html>");
}

echo "<div class='success'>✓ Terhubung ke MySQL Server</div>";

// Step 2: Buat database
echo "<h2>Step 2: Membuat Database</h2>";
$database = "db_parkir";

if (mysqli_select_db($conn, $database)) {
    echo "<div class='success'>✓ Database '$database' sudah ada</div>";
} else {
    $sql = "CREATE DATABASE IF NOT EXISTS $database 
            CHARACTER SET utf8mb4 
            COLLATE utf8mb4_unicode_ci";
    
    if (mysqli_query($conn, $sql)) {
        echo "<div class='success'>✓ Database '$database' berhasil dibuat</div>";
    } else {
        echo "<div class='error'>✗ Gagal membuat database: " . mysqli_error($conn) . "</div>";
        die("</body></html>");
    }
}

// Pilih database
mysqli_select_db($conn, $database);

// Step 3: Buat tabel
echo "<h2>Step 3: Membuat Tabel</h2>";

$tables_sql = [
    "tb_user" => "CREATE TABLE IF NOT EXISTS tb_user (
        id_user INT PRIMARY KEY AUTO_INCREMENT,
        nama_lengkap VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
        status_aktif BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "tb_tarif" => "CREATE TABLE IF NOT EXISTS tb_tarif (
        id_tarif INT PRIMARY KEY AUTO_INCREMENT,
        jenis_kendaraan VARCHAR(50) NOT NULL,
        tarif_per_jam DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "tb_area_parkir" => "CREATE TABLE IF NOT EXISTS tb_area_parkir (
        id_area INT PRIMARY KEY AUTO_INCREMENT,
        nama_area VARCHAR(50) NOT NULL,
        kapasitas INT NOT NULL,
        terisi INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "tb_kendaraan" => "CREATE TABLE IF NOT EXISTS tb_kendaraan (
        id_kendaraan INT PRIMARY KEY AUTO_INCREMENT,
        plat_nomor VARCHAR(20) UNIQUE NOT NULL,
        jenis_kendaraan VARCHAR(50) NOT NULL,
        warna VARCHAR(30),
        pemilik VARCHAR(100),
        id_user INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "tb_transaksi" => "CREATE TABLE IF NOT EXISTS tb_transaksi (
        id_parkir INT PRIMARY KEY AUTO_INCREMENT,
        id_kendaraan INT NOT NULL,
        waktu_masuk DATETIME NOT NULL,
        waktu_keluar DATETIME,
        id_tarif INT NOT NULL,
        durasi_jam INT,
        biaya_total DECIMAL(10,2),
        status ENUM('masuk', 'keluar') DEFAULT 'masuk',
        id_user INT,
        id_area INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_kendaraan) REFERENCES tb_kendaraan(id_kendaraan) ON DELETE CASCADE,
        FOREIGN KEY (id_tarif) REFERENCES tb_tarif(id_tarif),
        FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON DELETE SET NULL,
        FOREIGN KEY (id_area) REFERENCES tb_area_parkir(id_area)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    
    "tb_log_aktivitas" => "CREATE TABLE IF NOT EXISTS tb_log_aktivitas (
        id_log INT PRIMARY KEY AUTO_INCREMENT,
        id_user INT NOT NULL,
        aktivitas TEXT NOT NULL,
        waktu_aktivitas TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_user) REFERENCES tb_user(id_user) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables_sql as $table_name => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "<div class='success'>✓ Tabel '$table_name' berhasil dibuat</div>";
    } else {
        echo "<div class='error'>✗ Error membuat tabel '$table_name': " . mysqli_error($conn) . "</div>";
    }
}

// Step 4: Insert data default
echo "<h2>Step 4: Insert Data Default</h2>";

// Insert users
$users_sql = "INSERT INTO tb_user (nama_lengkap, username, password, role, status_aktif) VALUES 
             ('Administrator', 'admin', 'admin123', 'admin', 1),
             ('Petugas Parkir', 'petugas', 'petugas123', 'petugas', 1),
             ('Budi Santoso', 'budi', 'budi123', 'petugas', 1)
             ON DUPLICATE KEY UPDATE 
             password = VALUES(password),
             status_aktif = VALUES(status_aktif)";

if (mysqli_query($conn, $users_sql)) {
    echo "<div class='success'>✓ Data user berhasil diinsert/diupdate</div>";
} else {
    echo "<div class='error'>✗ Error insert user: " . mysqli_error($conn) . "</div>";
}

// Insert tarif
$tarif_sql = "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) VALUES 
             ('Motor', 2000),
             ('Mobil', 5000),
             ('Truk', 10000)
             ON DUPLICATE KEY UPDATE tarif_per_jam = VALUES(tarif_per_jam)";

if (mysqli_query($conn, $tarif_sql)) {
    echo "<div class='success'>✓ Data tarif berhasil diinsert/diupdate</div>";
} else {
    echo "<div class='error'>✗ Error insert tarif: " . mysqli_error($conn) . "</div>";
}

// Insert area parkir
$area_sql = "INSERT INTO tb_area_parkir (nama_area, kapasitas) VALUES 
            ('Area Motor', 100),
            ('Area Mobil', 50),
            ('Area Truk', 20)
            ON DUPLICATE KEY UPDATE kapasitas = VALUES(kapasitas)";

if (mysqli_query($conn, $area_sql)) {
    echo "<div class='success'>✓ Data area parkir berhasil diinsert/diupdate</div>";
} else {
    echo "<div class='error'>✗ Error insert area: " . mysqli_error($conn) . "</div>";
}

// Step 5: Verifikasi
echo "<h2>Step 5: Verifikasi Instalasi</h2>";

// Cek semua tabel
$result = mysqli_query($conn, "SHOW TABLES");
$tables = [];
while ($row = mysqli_fetch_array($result)) {
    $tables[] = $row[0];
}

echo "<p>Total tabel yang dibuat: " . count($tables) . "</p>";
echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

// Cek struktur tabel log_aktivitas
echo "<h3>Struktur Tabel tb_log_aktivitas:</h3>";
$result = mysqli_query($conn, "DESCRIBE tb_log_aktivitas");
echo "<table border='1' cellpadding='5' cellspacing='0'>
        <tr>
            <th>Field</th>
            <th>Type</th>
            <th>Null</th>
            <th>Key</th>
            <th>Default</th>
            <th>Extra</th>
        </tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Cek user
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_user");
$row = mysqli_fetch_assoc($result);
echo "<p>Total user: " . $row['total'] . "</p>";

// Tutup koneksi
mysqli_close($conn);

echo "<hr>";
echo "<h2>Instalasi Selesai!</h2>";
echo "<div class='success' style='padding: 20px; text-align: center;'>
        <h3>✓ Database berhasil diinstall!</h3>
        <p>Silakan login dengan kredensial berikut:</p>
        <ul style='text-align: left; display: inline-block;'>
            <li><strong>Admin:</strong> username: admin | password: admin123</li>
            <li><strong>Petugas:</strong> username: petugas | password: petugas123</li>
        </ul>
      </div>";

echo "<p style='text-align: center; margin-top: 20px;'>
        <a href='test_connection.php' class='btn'>Test Koneksi</a>
        <a href='login.php' class='btn btn-success'>Login ke Sistem</a>
      </p>";

echo "</body></html>";
?>