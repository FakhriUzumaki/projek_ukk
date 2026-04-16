<?php
// admin/includes/auth_check.php
session_start();

// Cek jika belum login
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../login.php");
    exit();
}

// Cek role harus admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'petugas') {
        header("Location: ../../petugas/dashboard.php");
    } else {
        header("Location: ../login.php?error=Hanya untuk Administrator");
    }
    exit();
}

function getUserData() {
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'nama_lengkap' => $_SESSION['nama_lengkap'],
        'role' => $_SESSION['role']
    ];
}

// Session timeout 2 jam untuk admin
$timeout = 7200;

if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $timeout)) {
    require_once '../../koneksi.php';
    if (isset($conn) && $conn) {
        $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                    VALUES ('{$_SESSION['user_id']}', 'Logout (Session Timeout)', NOW())";
        mysqli_query($conn, $logQuery);
    }
    
    session_unset();
    session_destroy();
    header("Location: ../login.php?error=Session expired");
    exit();
}

$_SESSION['last_activity'] = time();
?>