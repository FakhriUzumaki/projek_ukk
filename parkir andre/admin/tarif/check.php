<?php
// admin/tarif/check_transaksi.php
require_once '../../koneksi.php';

if (isset($_GET['id'])) {
    $id_tarif = mysqli_real_escape_string($conn, $_GET['id']);
    
    $query = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_tarif = '$id_tarif'";
    $result = mysqli_query($conn, $query);
    $data = mysqli_fetch_assoc($result);
    
    header('Content-Type: application/json');
    echo json_encode(['total_transaksi' => $data['total']]);
    exit;
}

echo json_encode(['total_transaksi' => 0]);
?>