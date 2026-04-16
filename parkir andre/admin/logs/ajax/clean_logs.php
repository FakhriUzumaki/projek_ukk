<?php
// admin/logs/ajax/clean_logs.php
require_once '../../includes/auth_check.php';
require_once '../../../koneksi.php';

header('Content-Type: application/json');

// Check if user is admin
$user = getUserData();
if ($user['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit();
}

// Get days parameter
$days = isset($_GET['days']) ? (int)$_GET['days'] : 90;
if ($days < 1) {
    $days = 90;
}

// Count logs to be deleted
$count_query = "SELECT COUNT(*) as count FROM tb_log_activity 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
$count_stmt = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($count_stmt, "i", $days);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count = mysqli_fetch_assoc($count_result)['count'];

// Delete old logs
$delete_query = "DELETE FROM tb_log_activity 
                 WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
$stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($stmt, "i", $days);

if (mysqli_stmt_execute($stmt)) {
    // Log the cleanup activity
    logActivity('system', 'Membersihkan ' . $count . ' log aktivitas yang lebih lama dari ' . $days . ' hari');
    
    echo json_encode([
        'success' => true, 
        'message' => 'Berhasil membersihkan ' . $count . ' log yang lebih lama dari ' . $days . ' hari'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal membersihkan log']);
}
?>