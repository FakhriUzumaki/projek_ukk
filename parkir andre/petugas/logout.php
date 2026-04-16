<?php
// petugas/logout.php
session_start();

// Include koneksi untuk log aktivitas
require_once '../koneksi.php';

// Log aktivitas logout jika user sudah login
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'petugas') {
    if (isset($conn) && $conn) {
        $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                    VALUES ('{$_SESSION['user_id']}', 'Logout dari sistem', NOW())";
        mysqli_query($conn, $logQuery);
    }
}

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke halaman login petugas
header("Location: ../login.php");
exit();
?>