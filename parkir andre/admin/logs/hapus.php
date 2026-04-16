<?php
// admin/logs/hapus.php
session_start();
require_once '../../koneksi.php';

// Cek login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$id_log = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_log == 0) {
    header('Location: index.php');
    exit();
}

// Ambil data log untuk konfirmasi dan log aktivitas penghapusan
$query = "SELECT * FROM tb_log_aktivitas WHERE id_log = '$id_log'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: index.php?error=Log tidak ditemukan');
    exit();
}

$log = mysqli_fetch_assoc($result);

// Hapus log
$deleteQuery = "DELETE FROM tb_log_aktivitas WHERE id_log = '$id_log'";

if (mysqli_query($conn, $deleteQuery)) {
    // Catat aktivitas penghapusan log
    $admin_id = $_SESSION['user_id'];
    $aktivitas = "Menghapus log aktivitas: " . $log['aktivitas'];
    $waktu = date('Y-m-d H:i:s');
    
    mysqli_query($conn, "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                         VALUES ('$admin_id', '$aktivitas', '$waktu')");
    
    header('Location: index.php?success=Log berhasil dihapus');
} else {
    header('Location: index.php?error=Gagal menghapus log');
}
exit();