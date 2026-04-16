<?php
// admin/log_aktivitas.php
require_once 'includes/auth_check.php';
require_once '../koneksi.php';

$user = getUserData();

// Check permissions
if ($user['role'] !== 'admin') {
    header('Location: dashboard.php?error=' . urlencode('Anda tidak memiliki akses'));
    exit();
}

// Filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$user_filter = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Pagination
$limit = 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Ensure page is at least 1
$offset = ($page - 1) * $limit;

// Build query with prepared statements
$where = ["1=1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where[] = "(l.activity_description LIKE ? OR u.nama_lengkap LIKE ? OR u.username LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if ($user_filter > 0) {
    $where[] = "l.id_user = ?";
    $params[] = $user_filter;
    $types .= "i";
}

if (!empty($type_filter)) {
    $where[] = "l.activity_type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

if (!empty($date_from)) {
    $where[] = "DATE(l.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $where[] = "DATE(l.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_clause = implode(" AND ", $where);

// Total records - dengan prepared statement
$count_query = "SELECT COUNT(*) as total 
                FROM tb_log_activity l
                LEFT JOIN tb_user u ON l.id_user = u.id_user
                WHERE $where_clause";

$count_stmt = mysqli_prepare($conn, $count_query);
if ($count_stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($count_stmt, $types, ...$params);
    }
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_data = mysqli_fetch_assoc($count_result)['total'] ?? 0;
    mysqli_stmt_close($count_stmt);
} else {
    $total_data = 0;
}
$total_pages = $total_data > 0 ? ceil($total_data / $limit) : 1;

// Get logs - dengan prepared statement
$query = "SELECT 
            l.*,
            u.nama_lengkap,
            u.username,
            u.role
          FROM tb_log_activity l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          WHERE $where_clause
          ORDER BY l.created_at DESC
          LIMIT ? OFFSET ?";

// Gabungkan parameter untuk query log
$log_params = $params;
$log_types = $types;
$log_params[] = $limit;
$log_params[] = $offset;
$log_types .= "ii";

$stmt = mysqli_prepare($conn, $query);
$result = null;

if ($stmt) {
    if (!empty($log_params)) {
        mysqli_stmt_bind_param($stmt, $log_types, ...$log_params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = false;
}

// Get unique activity types for filter
$activity_types = [];
$types_query = "SELECT DISTINCT activity_type FROM tb_log_activity WHERE activity_type IS NOT NULL AND activity_type != '' ORDER BY activity_type";
$types_result = mysqli_query($conn, $types_query);
if ($types_result) {
    while ($row = mysqli_fetch_assoc($types_result)) {
        $activity_types[] = $row['activity_type'];
    }
}

// Get users for filter
$users = [];
$users_query = "SELECT id_user, nama_lengkap, username FROM tb_user ORDER BY nama_lengkap";
$users_result = mysqli_query($conn, $users_query);
if ($users_result) {
    while ($row = mysqli_fetch_assoc($users_result)) {
        $users[] = $row;
    }
}

// Get statistics dengan prepared statement
$stats = ['total_activities' => 0, 'total_users' => 0];
$stats_query = "SELECT 
                COUNT(*) as total_activities,
                COUNT(DISTINCT id_user) as total_users
                FROM tb_log_activity
                WHERE 1=1";
$stats_params = [];
$stats_types = "";

if (!empty($date_from)) {
    $stats_query .= " AND DATE(created_at) >= ?";
    $stats_params[] = $date_from;
    $stats_types .= "s";
}
if (!empty($date_to)) {
    $stats_query .= " AND DATE(created_at) <= ?";
    $stats_params[] = $date_to;
    $stats_types .= "s";
}

$stats_stmt = mysqli_prepare($conn, $stats_query);
if ($stats_stmt) {
    if (!empty($stats_params)) {
        mysqli_stmt_bind_param($stats_stmt, $stats_types, ...$stats_params);
    }
    mysqli_stmt_execute($stats_stmt);
    $stats_result = mysqli_stmt_get_result($stats_stmt);
    $stats = mysqli_fetch_assoc($stats_result);
    mysqli_stmt_close($stats_stmt);
}

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    exportToExcel($conn, $where_clause, $params, $types);
    exit();
}

// Handle print
if (isset($_GET['print']) && $_GET['print'] == '1') {
    displayPrintView($conn, $where_clause, $params, $types, $date_from, $date_to, $user_filter, $type_filter, $search);
    exit();
}

// Fungsi export ke Excel
function exportToExcel($conn, $where_clause, $params, $types) {
    $query = "SELECT 
                l.created_at as Waktu,
                u.nama_lengkap as Nama,
                u.username as Username,
                l.activity_type as 'Jenis Aktivitas',
                l.activity_description as Deskripsi,
                l.ip_address as 'IP Address',
                l.user_agent as 'User Agent'
              FROM tb_log_activity l
              LEFT JOIN tb_user u ON l.id_user = u.id_user
              WHERE $where_clause
              ORDER BY l.created_at DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        // Set header untuk download Excel
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="log_aktivitas_' . date('Y-m-d') . '.xls"');
        header('Cache-Control: max-age=0');
        
        // Output header
        echo "Waktu\tNama\tUsername\tJenis Aktivitas\tDeskripsi\tIP Address\tUser Agent\n";
        
        // Output data
        while ($row = mysqli_fetch_assoc($result)) {
            echo date('Y-m-d H:i:s', strtotime($row['Waktu'])) . "\t";
            echo $row['Nama'] . "\t";
            echo $row['Username'] . "\t";
            echo $row['Jenis Aktivitas'] . "\t";
            echo str_replace(["\n", "\r", "\t"], " ", $row['Deskripsi']) . "\t";
            echo $row['IP Address'] . "\t";
            echo str_replace(["\n", "\r", "\t"], " ", $row['User Agent']) . "\n";
        }
        mysqli_stmt_close($stmt);
    }
}

// Fungsi tampilan print
function displayPrintView($conn, $where_clause, $params, $types, $date_from, $date_to, $user_filter, $type_filter, $search) {
    $query = "SELECT 
                l.*,
                u.nama_lengkap,
                u.username
              FROM tb_log_activity l
              LEFT JOIN tb_user u ON l.id_user = u.id_user
              WHERE $where_clause
              ORDER BY l.created_at DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print Log Aktivitas</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h1 { color: #2c3e50; }
                .header { margin-bottom: 20px; }
                .filter-info { background: #f8f9fa; padding: 10px; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th { background: #3498db; color: white; padding: 10px; text-align: left; }
                td { padding: 8px; border: 1px solid #ddd; }
                tr:nth-child(even) { background: #f9f9f9; }
                @media print {
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Laporan Log Aktivitas</h1>
                <p>Tanggal Cetak: <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
            
            <div class="filter-info">
                <h3>Filter yang diterapkan:</h3>
                <p>
                    <?php if ($search) echo "Pencarian: $search<br>"; ?>
                    <?php if ($user_filter) echo "User ID: $user_filter<br>"; ?>
                    <?php if ($type_filter) echo "Jenis: $type_filter<br>"; ?>
                    <?php if ($date_from) echo "Dari Tanggal: $date_from<br>"; ?>
                    <?php if ($date_to) echo "Sampai Tanggal: $date_to<br>"; ?>
                    <?php if (!$search && !$user_filter && !$type_filter && !$date_from && !$date_to) echo "Semua data<br>"; ?>
                </p>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Jenis</th>
                        <th>Aktivitas</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i:s', strtotime($row['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($row['nama_lengkap'] ?? 'Unknown'); ?> (<?php echo $row['username'] ?? 'N/A'; ?>)</td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $row['activity_type'] ?? 'unknown')); ?></td>
                        <td><?php echo htmlspecialchars($row['activity_description'] ?? ''); ?></td>
                        <td><?php echo $row['ip_address'] ?? 'N/A'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <div class="no-print" style="margin-top: 20px;">
                <button onclick="window.print()">Cetak</button>
                <button onclick="window.close()">Tutup</button>
            </div>
            
            <script>
                window.onload = function() {
                    // Auto print
                    // window.print();
                }
            </script>
        </body>
        </html>
        <?php
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Sistem Parkir</title>
    <style>
        /* CSS tetap sama seperti sebelumnya, ditambahkan beberapa perbaikan */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: #333;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #4a6491 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }
        
        .table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .badge-login { background: #2ecc71; color: white; }
        .badge-logout { background: #e74c3c; color: white; }
        .badge-create { background: #3498db; color: white; }
        .badge-update { background: #f39c12; color: white; }
        .badge-delete { background: #c0392b; color: white; }
        .badge-access { background: #9b59b6; color: white; }
        .badge-system { background: #34495e; color: white; }
        .badge-error { background: #e74c3c; color: white; }
        .badge-unknown { background: #95a5a6; color: white; }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #495057;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #3498db;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background: #f8f9fa;
            border-color: #3498db;
        }
        
        .pagination .active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card.total { border-top: 4px solid #3498db; }
        .stat-card.users { border-top: 4px solid #2ecc71; }
        
        .type-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }
        
        .type-btn {
            padding: 5px 10px;
            background: #e9ecef;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .type-btn:hover, .type-btn.active {
            background: #3498db;
            color: white;
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
        
        .log-time {
            font-family: monospace;
            color: #666;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .ip-badge {
            font-family: monospace;
            background: #2c3e50;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 11px;
        }
        
        .activity-desc {
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .modal-content {
            background: white;
            width: 90%;
            max-width: 800px;
            border-radius: 10px;
            padding: 20px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        
        .modal-header h3 {
            color: #2c3e50;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
        }
        
        .close-btn:hover {
            color: #e74c3c;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .detail-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .detail-section h4 {
            color: #495057;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #666;
            font-weight: 500;
        }
        
        .detail-value {
            color: #2c3e50;
            font-weight: 500;
            text-align: right;
        }
        
        pre {
            background: #2c3e50;
            color: #fff;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-size: 12px;
            margin-top: 10px;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-history"></i> Log Aktivitas Sistem</h1>
            <div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>
        
        <!-- Tampilkan pesan error/success -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> 
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> 
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Aktivitas</h3>
                <div class="value"><?php echo number_format($stats['total_activities'] ?? 0, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card users">
                <h3>Total User Aktif</h3>
                <div class="value"><?php echo number_format($stats['total_users'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <!-- Filter Form -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-filter"></i> Filter Log</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label for="search">Cari Aktivitas</label>
                        <input type="text" id="search" name="search" class="form-control" 
                               placeholder="Cari deskripsi atau user..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="user_id">Filter User</label>
                        <select id="user_id" name="user_id" class="form-control">
                            <option value="">Semua User</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id_user']; ?>" <?php echo $user_filter == $u['id_user'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['nama_lengkap'] ?? ''); ?> (<?php echo htmlspecialchars($u['username'] ?? ''); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Jenis Aktivitas</label>
                        <select id="type" name="type" class="form-control">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($activity_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $type_filter === $type ? 'selected' : ''; ?>>
                                    <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($type))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_from">Tanggal Dari</label>
                        <input type="date" id="date_from" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_to">Tanggal Sampai</label>
                        <input type="date" id="date_to" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to ?? ''); ?>">
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <div class="type-filter">
                            <small>Filter Cepat:</small>
                            <?php 
                            $quick_filters = [
                                'login' => 'Login',
                                'logout' => 'Logout', 
                                'create' => 'Buat Data',
                                'update' => 'Update Data',
                                'delete' => 'Hapus Data'
                            ];
                            
                            foreach ($quick_filters as $key => $label): ?>
                                <button type="button" class="type-btn <?php echo $type_filter === $key ? 'active' : ''; ?>" 
                                        onclick="setTypeFilter('<?php echo $key; ?>')">
                                    <?php echo $label; ?>
                                </button>
                            <?php endforeach; ?>
                            <button type="button" class="type-btn" onclick="clearFilters()">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group" style="display: flex; gap: 10px; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="log_aktivitas.php" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Log Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Aktivitas (<?php echo number_format($total_data, 0, ',', '.'); ?> log)</h3>
                <div>
                    <button onclick="exportToExcel()" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel"></i> Export
                    </button>
                    <button onclick="printLogs()" class="btn btn-info btn-sm">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
            
            <div class="card-body">
                <?php if ($total_data > 0 && $result && mysqli_num_rows($result) > 0): ?>
                    <div class="table-responsive">
                        <table class="table" id="logTable">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>User</th>
                                    <th>Jenis</th>
                                    <th>Aktivitas</th>
                                    <th>IP Address</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): 
                                    // Tentukan badge class berdasarkan activity_type
                                    $badge_class = 'badge-unknown';
                                    $activity_type = $row['activity_type'] ?: 'unknown';
                                    
                                    if (strpos($activity_type, 'login') !== false) {
                                        $badge_class = 'badge-login';
                                    } elseif (strpos($activity_type, 'logout') !== false) {
                                        $badge_class = 'badge-logout';
                                    } elseif (strpos($activity_type, 'create') !== false || strpos($activity_type, 'tambah') !== false) {
                                        $badge_class = 'badge-create';
                                    } elseif (strpos($activity_type, 'update') !== false || strpos($activity_type, 'ubah') !== false) {
                                        $badge_class = 'badge-update';
                                    } elseif (strpos($activity_type, 'delete') !== false || strpos($activity_type, 'hapus') !== false) {
                                        $badge_class = 'badge-delete';
                                    } elseif (strpos($activity_type, 'access') !== false) {
                                        $badge_class = 'badge-access';
                                    } elseif (strpos($activity_type, 'error') !== false) {
                                        $badge_class = 'badge-error';
                                    } elseif (strpos($activity_type, 'system') !== false) {
                                        $badge_class = 'badge-system';
                                    }
                                    
                                    $initials = !empty($row['nama_lengkap']) ? strtoupper(substr($row['nama_lengkap'], 0, 2)) : '??';
                                    $user_name = !empty($row['nama_lengkap']) ? $row['nama_lengkap'] : 'Unknown User';
                                    $username = !empty($row['username']) ? $row['username'] : 'unknown';
                                    $activity_desc = $row['activity_description'] ?? $row['aktivitas'] ?? 'No description';
                                ?>
                                <tr>
                                    <td class="log-time">
                                        <div><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></div>
                                        <div style="font-size: 12px; color: #999;"><?php echo date('H:i:s', strtotime($row['created_at'])); ?></div>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar" title="<?php echo htmlspecialchars($user_name); ?>">
                                                <?php echo $initials; ?>
                                            </div>
                                            <div>
                                                <div style="font-weight: 500;"><?php echo htmlspecialchars($user_name); ?></div>
                                                <div style="font-size: 12px; color: #666;">@<?php echo htmlspecialchars($username); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($activity_type))); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="activity-desc" title="<?php echo htmlspecialchars($activity_desc); ?>">
                                            <?php echo htmlspecialchars(mb_strimwidth($activity_desc, 0, 100, '...')); ?>
                                        </div>
                                        <?php if (!empty($row['user_agent'])): ?>
                                            <div style="font-size: 11px; color: #666; margin-top: 5px;">
                                                <i class="fas fa-desktop"></i> <?php echo htmlspecialchars(mb_strimwidth($row['user_agent'], 0, 50, '...')); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="ip-badge">
                                            <?php echo !empty($row['ip_address']) ? htmlspecialchars($row['ip_address']) : 'N/A'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="showLogDetails(<?php echo (int)($row['id_log'] ?? 0); ?>)" 
                                                class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=1&search=<?php echo urlencode($search); ?>&user_id=<?php echo $user_filter; ?>&type=<?php echo urlencode($type_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $user_filter; ?>&type=<?php echo urlencode($type_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $user_filter; ?>&type=<?php echo urlencode($type_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $user_filter; ?>&type=<?php echo urlencode($type_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $user_filter; ?>&type=<?php echo urlencode($type_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-history" style="font-size: 60px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <h3>Tidak ada log aktivitas</h3>
                        <p>Tidak ada aktivitas yang tercatat dalam periode yang dipilih.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Export Buttons -->
        <div class="export-buttons">
            <button onclick="exportToExcel()" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export ke Excel
            </button>
            <button onclick="printLogs()" class="btn btn-info">
                <i class="fas fa-print"></i> Cetak Laporan
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
    
    <!-- Modal untuk Detail Log -->
    <div id="logModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Detail Log Aktivitas</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div id="logDetailsContent">
                <!-- Konten akan diisi oleh JavaScript -->
            </div>
        </div>
    </div>
    
    <script>
        // Quick filter buttons
        function setTypeFilter(type) {
            document.getElementById('type').value = type;
            document.querySelectorAll('.type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (event && event.target) {
                event.target.classList.add('active');
            }
        }
        
        function clearFilters() {
            window.location.href = 'log_aktivitas.php';
        }
        
        // Show log details dengan AJAX
        function showLogDetails(logId) {
            if (!logId || logId === 0) {
                alert('ID Log tidak valid');
                return;
            }
            
            // Tampilkan loading
            document.getElementById('logDetailsContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin fa-3x" style="color: #3498db;"></i>
                    <p style="margin-top: 20px; color: #666;">Memuat detail log...</p>
                </div>
            `;
            
            document.getElementById('logModal').style.display = 'flex';
            
            // Fetch data log
            fetch('ajax/get_log_details.php?id=' + logId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(data => {
                    document.getElementById('logDetailsContent').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('logDetailsContent').innerHTML = `
                        <div style="text-align: center; padding: 30px;">
                            <i class="fas fa-exclamation-circle fa-3x" style="color: #e74c3c;"></i>
                            <p style="margin-top: 20px; color: #e74c3c; font-weight: 500;">Gagal memuat detail log</p>
                            <p style="font-size: 12px; color: #666; margin-top: 10px;">${error.message}</p>
                            <button onclick="closeModal()" class="btn btn-primary" style="margin-top: 20px;">
                                <i class="fas fa-times"></i> Tutup
                            </button>
                        </div>
                    `;
                });
        }
        
        function closeModal() {
            document.getElementById('logModal').style.display = 'none';
        }
        
        // Export to Excel
        function exportToExcel() {
            const params = new URLSearchParams({
                export: 'excel',
                search: '<?php echo addslashes($search); ?>',
                user_id: '<?php echo $user_filter; ?>',
                type: '<?php echo addslashes($type_filter); ?>',
                date_from: '<?php echo addslashes($date_from); ?>',
                date_to: '<?php echo addslashes($date_to); ?>'
            });
            
            window.open('log_aktivitas.php?' + params.toString(), '_blank');
        }
        
        // Print logs
        function printLogs() {
            const params = new URLSearchParams({
                print: '1',
                search: '<?php echo addslashes($search); ?>',
                user_id: '<?php echo $user_filter; ?>',
                type: '<?php echo addslashes($type_filter); ?>',
                date_from: '<?php echo addslashes($date_from); ?>',
                date_to: '<?php echo addslashes($date_to); ?>'
            });
            
            window.open('log_aktivitas.php?' + params.toString(), '_blank');
        }
        
        // Close modal on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
        
        // Close modal on background click
        const modal = document.getElementById('logModal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });
        }
        
        // Auto-hide success/error messages after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 500);
            });
        }, 5000);
        
        // Validasi form filter
        document.querySelector('.filter-form')?.addEventListener('submit', function(e) {
            const dateFrom = document.getElementById('date_from')?.value;
            const dateTo = document.getElementById('date_to')?.value;
            
            if (dateFrom && dateTo && dateFrom > dateTo) {
                e.preventDefault();
                alert('Tanggal "Dari" tidak boleh lebih besar dari tanggal "Sampai"');
            }
        });
    </script>
</body>
</html>
<?php
// Tutup statement dan koneksi
if (isset($stmt) && $stmt) {
    mysqli_stmt_close($stmt);
}
if (isset($count_stmt) && $count_stmt) {
    mysqli_stmt_close($count_stmt);
}
if (isset($conn)) {
    mysqli_close($conn);
}
?>