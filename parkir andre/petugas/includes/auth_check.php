<?php
// petugas/includes/auth_check.php
session_start();

// Cek jika belum login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Simpan URL saat ini untuk redirect setelah login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect ke login petugas
    header("Location: ../login.php");
    exit();
}

// Cek role harus petugas
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    // Jika bukan petugas, redirect sesuai role
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: ../../admin/dashboard.php");
    } else {
        // Role tidak dikenal, redirect ke login petugas
        header("Location: ../login.php?error=Hanya untuk Petugas Parkir");
    }
    exit();
}

// Fungsi untuk mendapatkan data user
function getUserData() {
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'role' => $_SESSION['role']
    ];
}

// Set session timeout (8 jam untuk petugas)
$timeout = 28800; // 8 jam dalam detik

// Cek jika session expired
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $timeout)) {
    // Log aktivitas logout karena timeout
    require_once '../../koneksi.php';
    if (isset($conn) && $conn) {
        $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                    VALUES ('{$_SESSION['user_id']}', 'Logout (Session Timeout)', NOW())";
        mysqli_query($conn, $logQuery);
    }
    
    session_unset();
    session_destroy();
    header("Location: ../login.php?error=Session expired. Silakan login kembali.");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();
?>