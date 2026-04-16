<?php
// admin/logs/index.php
session_start();
require_once '../../koneksi.php';

// Cek login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';

// Parameter pencarian dan filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_user = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$filter_tanggal = isset($_GET['tanggal']) ? mysqli_real_escape_string($conn, $_GET['tanggal']) : '';

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build query where clause
$where = [];
if (!empty($search)) {
    $where[] = "(l.aktivitas LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%' OR u.username LIKE '%$search%')";
}
if ($filter_user > 0) {
    $where[] = "l.id_user = '$filter_user'";
}
if (!empty($filter_tanggal)) {
    $where[] = "DATE(l.waktu_aktivitas) = '$filter_tanggal'";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Hitung total data
$countQuery = "SELECT COUNT(*) as total FROM tb_log_aktivitas l 
               LEFT JOIN tb_user u ON l.id_user = u.id_user 
               $where_clause";
$countResult = mysqli_query($conn, $countQuery);
$totalData = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalData / $limit);

// Ambil data log aktivitas dengan join ke user
$query = "SELECT l.*, u.nama_lengkap, u.username, u.role 
          FROM tb_log_aktivitas l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          $where_clause
          ORDER BY l.waktu_aktivitas DESC
          LIMIT $offset, $limit";
$result = mysqli_query($conn, $query);

// Ambil daftar user untuk filter
$userQuery = "SELECT id_user, nama_lengkap, username, role FROM tb_user ORDER BY nama_lengkap";
$userResult = mysqli_query($conn, $userQuery);

// Ambil statistik log
$statsQuery = "SELECT 
                COUNT(*) as total_log,
                COUNT(DISTINCT DATE(waktu_aktivitas)) as total_hari,
                MAX(waktu_aktivitas) as log_terakhir,
                MIN(waktu_aktivitas) as log_pertama
               FROM tb_log_aktivitas";
$statsResult = mysqli_query($conn, $statsQuery);
$stats = mysqli_fetch_assoc($statsResult);

// Hitung log per hari ini
$hariIni = date('Y-m-d');
$logHariIni = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE DATE(waktu_aktivitas) = '$hariIni'"
))['total'];

// Fungsi untuk mendapatkan icon berdasarkan aktivitas
function getIconByActivity($aktivitas) {
    $aktivitas = strtolower($aktivitas);
    if (strpos($aktivitas, 'login') !== false) {
        return 'fa-sign-in-alt';
    } elseif (strpos($aktivitas, 'logout') !== false) {
        return 'fa-sign-out-alt';
    } elseif (strpos($aktivitas, 'tambah') !== false || strpos($aktivitas, 'menambah') !== false) {
        return 'fa-plus-circle';
    } elseif (strpos($aktivitas, 'edit') !== false || strpos($aktivitas, 'mengedit') !== false) {
        return 'fa-edit';
    } elseif (strpos($aktivitas, 'hapus') !== false || strpos($aktivitas, 'menghapus') !== false) {
        return 'fa-trash';
    } elseif (strpos($aktivitas, 'parkir') !== false) {
        return 'fa-parking';
    } elseif (strpos($aktivitas, 'bayar') !== false) {
        return 'fa-money-bill';
    } else {
        return 'fa-history';
    }
}

// Fungsi untuk mendapatkan warna badge
function getBadgeColor($aktivitas) {
    $aktivitas = strtolower($aktivitas);
    if (strpos($aktivitas, 'login') !== false) {
        return 'success';
    } elseif (strpos($aktivitas, 'logout') !== false) {
        return 'secondary';
    } elseif (strpos($aktivitas, 'tambah') !== false || strpos($aktivitas, 'menambah') !== false) {
        return 'primary';
    } elseif (strpos($aktivitas, 'edit') !== false || strpos($aktivitas, 'mengedit') !== false) {
        return 'warning';
    } elseif (strpos($aktivitas, 'hapus') !== false || strpos($aktivitas, 'menghapus') !== false) {
        return 'danger';
    } elseif (strpos($aktivitas, 'parkir') !== false) {
        return 'info';
    } else {
        return 'dark';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f6fa;
        }

        .navbar {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-size: 24px;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .btn-logout {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(255,255,255,0.3);
        }

        .container {
            padding: 30px;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Page Header */
        .page-header {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            color: #2c3e50;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-export {
            background: #27ae60;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-export:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39,174,96,0.3);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-info h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
        }

        .stat-icon {
            font-size: 40px;
            color: #3498db;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filter-group label {
            font-size: 13px;
            color: #7f8c8d;
            font-weight: 500;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #3498db;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Table Container */
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            color: #2c3e50;
            font-weight: 600;
            font-size: 13px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
            font-size: 13px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        /* Badge Styles */
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-primary {
            background: #cce5ff;
            color: #004085;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-secondary {
            background: #e2e3e5;
            color: #383d41;
        }

        .badge-dark {
            background: #d6d8d9;
            color: #1e1e2f;
        }

        /* Role Badge */
        .role-badge {
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .role-admin {
            background: #e74c3c;
            color: white;
        }

        .role-petugas {
            background: #3498db;
            color: white;
        }

        /* Activity Icon */
        .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }

        .icon-login { background: #27ae60; }
        .icon-logout { background: #7f8c8d; }
        .icon-tambah { background: #3498db; }
        .icon-edit { background: #f39c12; }
        .icon-hapus { background: #e74c3c; }
        .icon-parkir { background: #9b59b6; }
        .icon-default { background: #95a5a6; }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #3498db;
            transition: all 0.3s;
        }

        .page-link:hover {
            background: #f8f9fa;
        }

        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }

        .page-link.disabled {
            color: #999;
            pointer-events: none;
        }

        /* Search Info */
        .search-info {
            margin-bottom: 15px;
            color: #7f8c8d;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-delete-all {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
        }

        .empty-state i {
            font-size: 60px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Quick Stats */
        .quick-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .stat-tag {
            background: #ecf0f1;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            color: #2c3e50;
        }

        .stat-tag i {
            margin-right: 5px;
            color: #3498db;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-history"></i> LOG AKTIVITAS
        </div>
        <div class="user-info">
            <span><i class="fas fa-user-cog"></i> <?= htmlspecialchars($nama_admin) ?> (Admin)</span>
            <a href="../../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-history"></i>
                Log Aktivitas Sistem
            </h1>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Log</h3>
                    <div class="stat-number"><?= number_format($stats['total_log']) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-database"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Log Hari Ini</h3>
                    <div class="stat-number"><?= number_format($logHariIni) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Hari</h3>
                    <div class="stat-number"><?= number_format($stats['total_hari']) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Halaman</h3>
                    <div class="stat-number"><?= $page ?>/<?= $totalPages ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-file"></i>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Cari Aktivitas</label>
                    <input type="text" name="search" placeholder="Cari deskripsi, petugas..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="filter-group">
                    <label>Filter User</label>
                    <select name="user_id">
                        <option value="">Semua User</option>
                        <?php while($user = mysqli_fetch_assoc($userResult)): ?>
                        <option value="<?= $user['id_user'] ?>" 
                                <?= $filter_user == $user['id_user'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($user['nama_lengkap']) ?> 
                            (<?= ucfirst($user['role']) ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Filter Tanggal</label>
                    <input type="date" name="tanggal" value="<?= $filter_tanggal ?>">
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>
                </div>
            </form>
        <!-- Search Info -->
        <?php if (!empty($search) || $filter_user > 0 || !empty($filter_tanggal)): ?>
        <div class="search-info">
            <div>
                <i class="fas fa-info-circle"></i> 
                Ditemukan <?= number_format($totalData) ?> log aktivitas
                <?php if (!empty($search)): ?>dengan pencarian "<?= htmlspecialchars($search) ?>"<?php endif; ?>
                <?php if ($filter_user > 0): ?>untuk user yang dipilih<?php endif; ?>
                <?php if (!empty($filter_tanggal)): ?>pada tanggal <?= date('d/m/Y', strtotime($filter_tanggal)) ?><?php endif; ?>
            </div>
            <?php if ($totalData > 0): ?>
            <a href="hapus_semua.php" class="btn-delete-all" onclick="return confirm('HAPUS SEMUA LOG?\n\nPERINGATAN: Semua log aktivitas akan dihapus permanen!')">
                <i class="fas fa-trash"></i> Hapus Semua Log
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Table Data -->
        <div class="table-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aktivitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    while($row = mysqli_fetch_assoc($result)): 
                        $iconClass = getIconByActivity($row['aktivitas']);
                        $badgeColor = getBadgeColor($row['aktivitas']);
                    ?>
                    <tr>
                        <td>#<?= $row['id_log'] ?></td>
                        <td>
                            <div style="font-weight: 500;"><?= date('d/m/Y', strtotime($row['waktu_aktivitas'])) ?></div>
                            <div style="font-size: 11px; color: #7f8c8d;"><?= date('H:i:s', strtotime($row['waktu_aktivitas'])) ?></div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div class="activity-icon icon-<?= strtolower($badgeColor) ?>" style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #3498db; color: white;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <div style="font-weight: 600;"><?= htmlspecialchars($row['nama_lengkap'] ?: 'System') ?></div>
                                    <div style="font-size: 11px;">
                                        <span class="role-badge role-<?= $row['role'] ?? 'petugas' ?>">
                                            <?= ucfirst($row['role'] ?? 'Unknown') ?>
                                        </span>
                                        <span style="color: #7f8c8d; margin-left: 5px;">@<?= htmlspecialchars($row['username'] ?: 'system') ?></span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div class="activity-icon icon-<?= $badgeColor ?>" style="background: <?php 
                                    if($badgeColor == 'success') echo '#27ae60';
                                    elseif($badgeColor == 'primary') echo '#3498db';
                                    elseif($badgeColor == 'warning') echo '#f39c12';
                                    elseif($badgeColor == 'danger') echo '#e74c3c';
                                    elseif($badgeColor == 'info') echo '#9b59b6';
                                    else echo '#95a5a6';
                                ?>;">
                                    <i class="fas <?= $iconClass ?>"></i>
                                </div>
                                <div>
                                    <span class="badge badge-<?= $badgeColor ?>">
                                        <?php 
                                        if(strpos($row['aktivitas'], 'Login') !== false) echo 'LOGIN';
                                        elseif(strpos($row['aktivitas'], 'Logout') !== false) echo 'LOGOUT';
                                        elseif(strpos($row['aktivitas'], 'Menambah') !== false) echo 'TAMBAH';
                                        elseif(strpos($row['aktivitas'], 'Mengedit') !== false) echo 'EDIT';
                                        elseif(strpos($row['aktivitas'], 'Menghapus') !== false) echo 'HAPUS';
                                        elseif(strpos($row['aktivitas'], 'Parkir') !== false) echo 'PARKIR';
                                        else echo 'AKTIVITAS';
                                        ?>
                                    </span>
                                    <div style="margin-top: 5px; max-width: 400px; word-break: break-word;">
                                        <?= htmlspecialchars($row['aktivitas']) ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="detail.php?id=<?= $row['id_log'] ?>" class="btn" style="background: #3498db; color: white; padding: 5px 10px; font-size: 11px; text-decoration: none; border-radius: 3px;">
                                <i class="fas fa-eye"></i> Detail
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <a href="?page=1&search=<?= urlencode($search) ?>&user_id=<?= $filter_user ?>&tanggal=<?= urlencode($filter_tanggal) ?>" 
                   class="page-link <?= $page == 1 ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                
                <a href="?page=<?= max(1, $page-1) ?>&search=<?= urlencode($search) ?>&user_id=<?= $filter_user ?>&tanggal=<?= urlencode($filter_tanggal) ?>" 
                   class="page-link <?= $page == 1 ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-left"></i>
                </a>
                
                <?php
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&user_id=<?= $filter_user ?>&tanggal=<?= urlencode($filter_tanggal) ?>" 
                   class="page-link <?= $page == $i ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <a href="?page=<?= min($totalPages, $page+1) ?>&search=<?= urlencode($search) ?>&user_id=<?= $filter_user ?>&tanggal=<?= urlencode($filter_tanggal) ?>" 
                   class="page-link <?= $page == $totalPages ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-right"></i>
                </a>
                
                <a href="?page=<?= $totalPages ?>&search=<?= urlencode($search) ?>&user_id=<?= $filter_user ?>&tanggal=<?= urlencode($filter_tanggal) ?>" 
                   class="page-link <?= $page == $totalPages ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-double-right"></i>
                </a>
            </div>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 15px; color: #7f8c8d; font-size: 13px;">
                Menampilkan <?= ($offset + 1) ?> - <?= min($offset + $limit, $totalData) ?> 
                dari <?= number_format($totalData) ?> total log aktivitas
            </div>

            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <h3>Tidak ada log aktivitas</h3>
                <p>Belum ada aktivitas yang tercatat dalam sistem.</p>
                <?php if (!empty($search) || $filter_user > 0 || !empty($filter_tanggal)): ?>
                <a href="index.php" class="btn btn-primary" style="margin-top: 15px;">
                    <i class="fas fa-undo"></i> Reset Filter
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info Log Terakhir -->
        <div style="margin-top: 20px; background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
            <div>
                <i class="fas fa-clock"></i> 
                Log Pertama: <strong><?= $stats['log_pertama'] ? date('d/m/Y H:i:s', strtotime($stats['log_pertama'])) : '-' ?></strong>
            </div>
            <div>
                <i class="fas fa-clock"></i> 
                Log Terakhir: <strong><?= $stats['log_terakhir'] ? date('d/m/Y H:i:s', strtotime($stats['log_terakhir'])) : '-' ?></strong>
            </div>
            <div>
                <i class="fas fa-database"></i> 
                Total Data: <strong><?= number_format($totalData) ?></strong>
            </div>
        </div>
    </div>

    <script>
        // Auto submit form when select changes (opsional)
        document.querySelectorAll('.filter-group select, .filter-group input[type="date"]').forEach(element => {
            element.addEventListener('change', function() {
                // this.form.submit();
            });
        });

        // Konfirmasi hapus semua log
        document.querySelectorAll('.btn-delete-all').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('PERINGATAN!\n\nSemua log aktivitas akan dihapus permanen.\nData yang sudah dihapus tidak dapat dikembalikan.\n\nLanjutkan?')) {
                    e.preventDefault();
                }
            });
        });

        // Tooltip sederhana
        document.querySelectorAll('[title]').forEach(element => {
            element.addEventListener('mouseenter', function(e) {
                // Implementasi tooltip bisa ditambahkan
            });
        });
    </script>
</body>
</html>