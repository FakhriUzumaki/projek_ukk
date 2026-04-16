<?php
// admin/users/check_dependencies.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

if (isset($_GET['id'])) {
    $id_user = mysqli_real_escape_string($conn, $_GET['id']);
    
    $dependencies = [];
    
    // Cek transaksi
    $query = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user = '$id_user'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    if ($data['total'] > 0) {
        $dependencies[] = [
            'table' => 'tb_transaksi',
            'count' => $data['total'],
            'label' => 'Transaksi Parkir'
        ];
    }
    
    // Cek kendaraan
    $query = "SELECT COUNT(*) as total FROM tb_kendaraan WHERE id_user = '$id_user'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    if ($data['total'] > 0) {
        $dependencies[] = [
            'table' => 'tb_kendaraan',
            'count' => $data['total'],
            'label' => 'Data Kendaraan'
        ];
    }
    
    // Cek log aktivitas
    $query = "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE id_user = '$id_user'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    if ($data['total'] > 0) {
        $dependencies[] = [
            'table' => 'tb_log_aktivitas',
            'count' => $data['total'],
            'label' => 'Log Aktivitas'
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode(['dependencies' => $dependencies]);
    exit;
}

echo json_encode(['dependencies' => []]);
?>