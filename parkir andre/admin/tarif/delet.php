<?php
// admin/tarif/delete.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=ID tarif tidak ditemukan');
    exit;
}

$id_tarif = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data tarif yang akan dihapus untuk keperluan log
$query_tarif = "SELECT jenis_kendaraan FROM tb_tarif WHERE id_tarif = '$id_tarif'";
$result_tarif = mysqli_query($conn, $query_tarif);

if (mysqli_num_rows($result_tarif) == 0) {
    header('Location: index.php?error=Data tarif tidak ditemukan');
    exit;
}

$data_tarif = mysqli_fetch_assoc($result_tarif);
$jenis_kendaraan = $data_tarif['jenis_kendaraan'];

// Mulai transaction untuk memastikan semua operasi berhasil
mysqli_begin_transaction($conn);

try {
    // 1. Cek apakah ada transaksi yang menggunakan tarif ini
    $query_cek_transaksi = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_tarif = '$id_tarif'";
    $result_cek = mysqli_query($conn, $query_cek_transaksi);
    $cek = mysqli_fetch_assoc($result_cek);
    
    if ($cek['total'] > 0) {
        // Jika ada transaksi terkait, kita bisa memilih:
        // Opsi 1: Set NULL (jika kolom id_tarif di tb_transaksi boleh NULL)
        $query_update = "UPDATE tb_transaksi SET id_tarif = NULL WHERE id_tarif = '$id_tarif'";
        if (!mysqli_query($conn, $query_update)) {
            throw new Exception("Gagal memperbarui data transaksi");
        }
        
        // Atau Opsi 2: Hapus semua transaksi terkait (pilih salah satu)
        // $query_hapus_transaksi = "DELETE FROM tb_transaksi WHERE id_tarif = '$id_tarif'";
        // if (!mysqli_query($conn, $query_hapus_transaksi)) {
        //     throw new Exception("Gagal menghapus data transaksi terkait");
        // }
    }
    
    // 2. Hapus data tarif
    $query_hapus = "DELETE FROM tb_tarif WHERE id_tarif = '$id_tarif'";
    if (!mysqli_query($conn, $query_hapus)) {
        throw new Exception("Gagal menghapus data tarif");
    }
    
    // Commit transaction jika semua berhasil
    mysqli_commit($conn);
    
    // Redirect dengan pesan sukses
    header('Location: index.php?success=Tarif untuk "' . urlencode($jenis_kendaraan) . '" berhasil dihapus');
    exit;
    
} catch (Exception $e) {
    // Rollback jika ada error
    mysqli_rollback($conn);
    
    // Redirect dengan pesan error
    header('Location: index.php?error=Gagal menghapus tarif: ' . urlencode($e->getMessage()));
    exit;
}
?>