<?php
// test_log.php - Testing log aktivitas
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Log Aktivitas</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; background: #dfd; padding: 10px; margin: 10px 0; border-radius: 5px; }
        .error { color: red; background: #fdd; padding: 10px; margin: 10px 0; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        tr:hover { background-color: #f5f5f5; }
    </style>
</head>
<body>
    <h1>Test Log Aktivitas</h1>";

require_once 'koneksi.php';

// Test 1: Cek struktur tabel
echo "<h2>1. Struktur Tabel tb_log_aktivitas</h2>";
$result = mysqli_query($conn, "DESCRIBE tb_log_aktivitas");

if (!$result) {
    echo "<div class='error'>Tabel tb_log_aktivitas tidak ditemukan!</div>";
    echo "<p>Error: " . mysqli_error($conn) . "</p>";
} else {
    echo "<table>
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
}

// Test 2: Test insert log
echo "<h2>2. Test Insert Log</h2>";

// Simpan user id untuk testing
$test_user_id = 1; // admin

// Test fungsi logActivity
if (logActivity($conn, $test_user_id, 'Testing log aktivitas dari test_log.php')) {
    echo "<div class='success'>✓ Log berhasil disimpan!</div>";
} else {
    echo "<div class='error'>✗ Gagal menyimpan log: " . mysqli_error($conn) . "</div>";
}

// Test 3: Tampilkan semua log
echo "<h2>3. Data Log Aktivitas</h2>";

$query = "SELECT 
            l.id_log,
            l.id_user,
            u.username,
            u.nama_lengkap,
            u.role,
            l.aktivitas,
            DATE_FORMAT(l.waktu_aktivitas, '%d-%m-%Y %H:%i:%s') as waktu
          FROM tb_log_aktivitas l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          ORDER BY l.waktu_aktivitas DESC
          LIMIT 10";

$result = mysqli_query($conn, $query);

if (!$result) {
    echo "<div class='error'>Error query log: " . mysqli_error($conn) . "</div>";
} else {
    $count = mysqli_num_rows($result);
    echo "<p>Total log: $count</p>";
    
    if ($count > 0) {
        echo "<table>
                <tr>
                    <th>ID Log</th>
                    <th>User ID</th>
                    <th>Username</th>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Aktivitas</th>
                    <th>Waktu</th>
                </tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id_log'] . "</td>";
            echo "<td>" . $row['id_user'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['nama_lengkap'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['aktivitas'] . "</td>";
            echo "<td>" . $row['waktu'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div class='warning'>Belum ada data log aktivitas</div>";
    }
}

// Test 4: Test manual insert
echo "<h2>4. Test Manual Insert Log</h2>";

// Test insert langsung
$test_query = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
               VALUES (2, 'Test manual insert log', NOW())";

if (mysqli_query($conn, $test_query)) {
    echo "<div class='success'>✓ Manual insert berhasil!</div>";
    echo "<p>ID Log baru: " . mysqli_insert_id($conn) . "</p>";
} else {
    echo "<div class='error'>✗ Manual insert gagal: " . mysqli_error($conn) . "</div>";
}

echo "<hr>";
echo "<p><a href='login.php' style='background: #2196F3; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Kembali ke Login</a></p>";

echo "</body></html>";
?>