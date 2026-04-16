<?php
// admin/tarif/delete.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID tarif tidak valid");
    exit();
}

$id_tarif = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data tarif yang akan dihapus
$query_tarif = "SELECT jenis_kendaraan, tarif_per_jam FROM tb_tarif WHERE id_tarif = '$id_tarif'";
$result_tarif = mysqli_query($conn, $query_tarif);

if (!$result_tarif || mysqli_num_rows($result_tarif) === 0) {
    header("Location: index.php?error=Tarif tidak ditemukan");
    exit();
}

$tarif_to_delete = mysqli_fetch_assoc($result_tarif);

// Cek apakah tarif digunakan dalam transaksi
$query_check = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_tarif = '$id_tarif'";
$result_check = mysqli_query($conn, $query_check);
$check_data = mysqli_fetch_assoc($result_check);

if ($check_data['total'] > 0) {
    header("Location: index.php?error=Tidak dapat menghapus tarif karena masih digunakan dalam " . $check_data['total'] . " transaksi");
    exit();
}

// Hapus tarif dari database
$query_delete = "DELETE FROM tb_tarif WHERE id_tarif = '$id_tarif'";

if (mysqli_query($conn, $query_delete)) {
    // Log aktivitas
    $aktivitas = "Menghapus tarif: {$tarif_to_delete['jenis_kendaraan']} (Rp " . 
                number_format($tarif_to_delete['tarif_per_jam'], 0, ',', '.') . "/jam)";
    $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                VALUES ('{$user['id']}', '$aktivitas', NOW())";
    mysqli_query($conn, $logQuery);
    
    // Redirect dengan pesan sukses
    header("Location: index.php?success=Tarif berhasil dihapus!");
    exit();
} else {
    // Redirect dengan pesan error
    header("Location: index.php?error=Gagal menghapus tarif: " . urlencode(mysqli_error($conn)));
    exit();
}
?>