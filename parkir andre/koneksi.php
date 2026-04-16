<?php
// koneksi.php

$host = "localhost";
$username = "root";
$password = "";
$database = "db_parkir";

// Membuat koneksi
$conn = mysqli_connect($host, $username, $password, $database);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

// Fungsi untuk escape string dengan penanganan NULL
function escape($conn, $data) {
    if ($data === null) {
        return 'NULL';
    }
    
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = escape($conn, $value);
        }
        return $data;
    }
    
    // Trim dan escape
    $data = trim($data);
    return mysqli_real_escape_string($conn, $data);
}

// Fungsi untuk log aktivitas dengan pengecekan koneksi
function logActivity($conn, $userId, $aktivitas) {
    if (!$conn) {
        return false;
    }
    
    $userId = escape($conn, $userId);
    $aktivitas = escape($conn, $aktivitas);
    
    // PERBAIKAN: Menggunakan waktu_aktivitas yang benar
    $query = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
              VALUES ('$userId', '$aktivitas', NOW())";
    
    return mysqli_query($conn, $query);
}

// Fungsi untuk query dengan error handling
function executeQuery($conn, $sql) {
    if (!$conn) {
        die("Koneksi database tidak tersedia");
    }
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        // Hanya tampilkan error di development
        if (isset($_SESSION['debug_mode']) && $_SESSION['debug_mode'] === true) {
            die("Query Error: " . mysqli_error($conn) . "<br>SQL: " . $sql);
        }
        return false;
    }
    
    return $result;
}

// Fungsi untuk mendapatkan single row
function getSingleRow($conn, $sql) {
    $result = executeQuery($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// Fungsi untuk mendapatkan multiple rows
function getMultipleRows($conn, $sql) {
    $result = executeQuery($conn, $sql);
    $rows = array();
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    
    return $rows;
}

// Fungsi untuk redirect dengan base URL
function redirect($url) {
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . 
                "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
    
    // Hapus trailing slash
    $base_url = rtrim($base_url, '/');
    
    // Jika URL dimulai dengan /, tambahkan base URL
    if (strpos($url, '/') === 0) {
        $url = $base_url . $url;
    } elseif (strpos($url, 'http') !== 0) {
        $url = $base_url . '/' . $url;
    }
    
    header("Location: " . $url);
    exit();
}

// Fungsi untuk cek koneksi
function isConnected($conn) {
    return $conn && mysqli_ping($conn);
}

// Auto close connection ketika script selesai
register_shutdown_function(function() use ($conn) {
    if (isset($conn) && $conn instanceof mysqli) {
        mysqli_close($conn);
    }
});

// Konstanta untuk memudahkan
define('DB_HOST', $host);
define('DB_USER', $username);
define('DB_PASS', $password);
define('DB_NAME', $database);

// Debug mode (set false di production)
define('DEBUG_MODE', true);

// Enable error reporting jika debug mode aktif
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Test koneksi saat pertama kali load (hanya untuk debugging)
if (DEBUG_MODE && isset($_GET['testdb'])) {
    echo "<pre>";
    echo "Database Connection Test:\n";
    echo "Host: " . DB_HOST . "\n";
    echo "Database: " . DB_NAME . "\n";
    echo "Status: " . (isConnected($conn) ? "Connected ✓" : "Disconnected ✗") . "\n";
    
    // Test query
    $testQuery = "SHOW TABLES";
    $result = executeQuery($conn, $testQuery);
    
    if ($result) {
        echo "Tables in database:\n";
        while ($row = mysqli_fetch_array($result)) {
            echo "- " . $row[0] . "\n";
        }
    }
    echo "</pre>";
    exit();
}

// Pastikan tidak ada output sebelum header
ob_start();
?>