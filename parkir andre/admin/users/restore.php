<?php
// admin/users/restore.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=ID user tidak ditemukan');
    exit;
}

$id_user = mysqli_real_escape_string($conn, $_GET['id']);
$current_user = getUserData();

// Restore user
$query_restore = "UPDATE tb_user SET deleted_at = NULL WHERE id_user = '$id_user'";

if (mysqli_query($conn, $query_restore)) {
    // Ambil nama user
    $query_user = "SELECT nama_lengkap FROM tb_user WHERE id_user = '$id_user'";
    $result = mysqli_query($conn, $query_user);
    $user = mysqli_fetch_assoc($result);
    
    header('Location: index.php?success=User "' . urlencode($user['nama_lengkap']) . '" berhasil diaktifkan kembali');
} else {
    header('Location: index.php?error=Gagal mengaktifkan user');
}
exit;
?>