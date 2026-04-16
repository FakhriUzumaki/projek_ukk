<?php
// admin/users/delete.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=ID user tidak ditemukan');
    exit;
}

$id_user = mysqli_real_escape_string($conn, $_GET['id']);

// Cek apakah user mencoba menghapus dirinya sendiri
$current_user = getUserData();
if ($id_user == $current_user['id']) {
    header('Location: index.php?error=Tidak dapat menghapus akun Anda sendiri');
    exit;
}

// Ambil data user yang akan dihapus dengan error handling
$query_user = "SELECT nama_lengkap, username FROM tb_user WHERE id_user = '$id_user'";
$result_user = mysqli_query($conn, $query_user);

// Cek apakah query berhasil
if (!$result_user) {
    header('Location: index.php?error=Error query: ' . urlencode(mysqli_error($conn)));
    exit;
}

// Cek apakah data ditemukan
if (mysqli_num_rows($result_user) == 0) {
    header('Location: index.php?error=Data user tidak ditemukan');
    exit;
}

$data_user = mysqli_fetch_assoc($result_user);
$nama_lengkap = $data_user['nama_lengkap'];
$username = $data_user['username'];

// Mulai transaction
mysqli_begin_transaction($conn);

try {
    // 1. Cek dan hapus data transaksi terkait
    $query_cek_transaksi = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user = '$id_user'";
    $result_cek_transaksi = mysqli_query($conn, $query_cek_transaksi);
    
    if (!$result_cek_transaksi) {
        throw new Exception("Gagal mengecek transaksi: " . mysqli_error($conn));
    }
    
    $cek_transaksi = mysqli_fetch_assoc($result_cek_transaksi);
    
    if ($cek_transaksi['total'] > 0) {
        // Hapus semua transaksi terkait
        $query_hapus_transaksi = "DELETE FROM tb_transaksi WHERE id_user = '$id_user'";
        if (!mysqli_query($conn, $query_hapus_transaksi)) {
            throw new Exception("Gagal menghapus data transaksi terkait: " . mysqli_error($conn));
        }
    }
    
    // 2. Cek dan hapus data kendaraan terkait
    $query_cek_kendaraan = "SELECT COUNT(*) as total FROM tb_kendaraan WHERE id_user = '$id_user'";
    $result_cek_kendaraan = mysqli_query($conn, $query_cek_kendaraan);
    
    if (!$result_cek_kendaraan) {
        throw new Exception("Gagal mengecek kendaraan: " . mysqli_error($conn));
    }
    
    $cek_kendaraan = mysqli_fetch_assoc($result_cek_kendaraan);
    
    if ($cek_kendaraan['total'] > 0) {
        // Hapus kendaraan terkait
        $query_hapus_kendaraan = "DELETE FROM tb_kendaraan WHERE id_user = '$id_user'";
        if (!mysqli_query($conn, $query_hapus_kendaraan)) {
            throw new Exception("Gagal menghapus data kendaraan terkait: " . mysqli_error($conn));
        }
    }
    
    // 3. Cek dan hapus data log aktivitas terkait (jika ada tabel ini)
    $query_cek_log = "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE id_user = '$id_user'";
    $result_cek_log = mysqli_query($conn, $query_cek_log);
    
    if ($result_cek_log) {
        $cek_log = mysqli_fetch_assoc($result_cek_log);
        
        if ($cek_log['total'] > 0) {
            // Hapus log aktivitas terkait
            $query_hapus_log = "DELETE FROM tb_log_aktivitas WHERE id_user = '$id_user'";
            if (!mysqli_query($conn, $query_hapus_log)) {
                throw new Exception("Gagal menghapus data log aktivitas terkait: " . mysqli_error($conn));
            }
        }
    }
    
    // 4. Hapus user
    $query_hapus_user = "DELETE FROM tb_user WHERE id_user = '$id_user'";
    if (!mysqli_query($conn, $query_hapus_user)) {
        throw new Exception("Gagal menghapus data user: " . mysqli_error($conn));
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Redirect dengan pesan sukses
    header('Location: index.php?success=User "' . urlencode($nama_lengkap) . '" (Username: ' . urlencode($username) . ') berhasil dihapus');
    exit;
    
} catch (Exception $e) {
    // Rollback jika ada error
    mysqli_rollback($conn);
    
    // Redirect dengan pesan error
    header('Location: index.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>