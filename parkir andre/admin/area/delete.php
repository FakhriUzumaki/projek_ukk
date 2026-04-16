<?php
// admin/area/delete.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID area tidak valid");
    exit();
}

$id_area = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data area yang akan dihapus
$query_area = "SELECT nama_area, kapasitas, terisi FROM tb_area_parkir WHERE id_area = '$id_area'";
$result_area = mysqli_query($conn, $query_area);

if (!$result_area || mysqli_num_rows($result_area) === 0) {
    header("Location: index.php?error=Area tidak ditemukan");
    exit();
}

$area_to_delete = mysqli_fetch_assoc($result_area);

// Cek apakah area memiliki transaksi aktif (masih ada kendaraan parkir)
$query_check_active = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area = '$id_area' AND status = 'masuk'";
$result_check_active = mysqli_query($conn, $query_check_active);
$check_active = mysqli_fetch_assoc($result_check_active);

if ($check_active['total'] > 0) {
    header("Location: index.php?error=Tidak dapat menghapus area karena masih ada " . $check_active['total'] . " kendaraan yang parkir");
    exit();
}

// Cek apakah area digunakan dalam transaksi (semua status)
$query_check_all = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area = '$id_area'";
$result_check_all = mysqli_query($conn, $query_check_all);
$check_all = mysqli_fetch_assoc($result_check_all);

$has_transactions = $check_all['total'] > 0;

// Jika ada transaksi, tanyakan konfirmasi ekstra
if ($has_transactions && !isset($_GET['confirm'])) {
    header("Location: index.php?error=Area memiliki " . $check_all['total'] . " transaksi. Gunakan link konfirmasi untuk menghapus.");
    exit();
}

// Hapus area dari database
$query_delete = "DELETE FROM tb_area_parkir WHERE id_area = '$id_area'";

if (mysqli_query($conn, $query_delete)) {
    // Log aktivitas
    $aktivitas = "Menghapus area parkir: {$area_to_delete['nama_area']} (Kapasitas: {$area_to_delete['kapasitas']} slot, Terisi: {$area_to_delete['terisi']})";
    $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                VALUES ('{$user['id']}', '$aktivitas', NOW())";
    mysqli_query($conn, $logQuery);
    
    // Redirect dengan pesan sukses
    header("Location: index.php?success=Area parkir berhasil dihapus!");
    exit();
} else {
    // Redirect dengan pesan error
    header("Location: index.php?error=Gagal menghapus area: " . urlencode(mysqli_error($conn)));
    exit();
}
?>