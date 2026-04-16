<?php
// admin/logs/export_logs.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Check permissions
if ($user['role'] !== 'admin') {
    die('Akses ditolak');
}

// Filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$user_filter = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$type_filter = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where = ["1=1"];

if (!empty($search)) {
    $where[] = "(l.activity_description LIKE '%$search%' OR l.aktivitas LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%' OR u.username LIKE '%$search%' OR l.ip_address LIKE '%$search%')";
}

if ($user_filter > 0) {
    $where[] = "l.id_user = $user_filter";
}

if (!empty($type_filter)) {
    $where[] = "l.activity_type = '$type_filter'";
}

if (!empty($date_from)) {
    $where[] = "DATE(l.created_at) >= '$date_from'";
}

if (!empty($date_to)) {
    $where[] = "DATE(l.created_at) <= '$date_to'";
}

$where_clause = implode(" AND ", $where);

// Get all logs for export
$query = "SELECT 
            l.id_log,
            l.created_at,
            u.nama_lengkap as user_name,
            u.username,
            IFNULL(l.activity_type, 'unknown') as activity_type,
            IFNULL(l.activity_description, l.aktivitas) as activity_description,
            l.ip_address,
            l.user_agent
          FROM tb_log_activity l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          WHERE $where_clause
          ORDER BY l.created_at DESC";
          
$result = mysqli_query($conn, $query);

// Set headers for Excel export
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="log_aktivitas_' . date('Y-m-d_H-i-s') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output Excel content
echo "<table border='1'>";
echo "<tr>";
echo "<th>No</th>";
echo "<th>ID Log</th>";
echo "<th>Tanggal/Waktu</th>";
echo "<th>User</th>";
echo "<th>Username</th>";
echo "<th>Jenis Aktivitas</th>";
echo "<th>Deskripsi</th>";
echo "<th>IP Address</th>";
echo "<th>User Agent</th>";
echo "</tr>";

$no = 1;
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . $row['id_log'] . "</td>";
    echo "<td>" . $row['created_at'] . "</td>";
    echo "<td>" . htmlspecialchars($row['user_name'] ?: 'Unknown') . "</td>";
    echo "<td>" . $row['username'] . "</td>";
    echo "<td>" . ucfirst(str_replace('_', ' ', $row['activity_type'])) . "</td>";
    echo "<td>" . htmlspecialchars($row['activity_description']) . "</td>";
    echo "<td>" . ($row['ip_address'] ?: 'N/A') . "</td>";
    echo "<td>" . htmlspecialchars(substr($row['user_agent'] ?: 'N/A', 0, 200)) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>