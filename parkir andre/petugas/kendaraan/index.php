<?php
// petugas/kendaraan/index.php
session_start();
require_once '../../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$nama_petugas = $_SESSION['nama_lengkap'] ?? 'Petugas';
$id_user = $_SESSION['user_id'];

// Parameter pencarian dan filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_jenis = isset($_GET['jenis']) ? mysqli_real_escape_string($conn, $_GET['jenis']) : '';
$filter_warna = isset($_GET['warna']) ? mysqli_real_escape_string($conn, $_GET['warna']) : '';
$status_parkir = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build query where clause
$where = [];
if (!empty($search)) {
    $where[] = "(k.plat_nomor LIKE '%$search%' OR k.keterangan LIKE '%$search%')";
}
if (!empty($filter_jenis)) {
    $where[] = "k.jenis_kendaraan = '$filter_jenis'";
}
if (!empty($filter_warna)) {
    $where[] = "k.warna = '$filter_warna'";
}
if (!empty($status_parkir)) {
    if ($status_parkir == 'parkir') {
        $where[] = "EXISTS (SELECT 1 FROM tb_transaksi t WHERE t.id_kendaraan = k.id_kendaraan AND t.status = 'masuk')";
    } elseif ($status_parkir == 'keluar') {
        $where[] = "NOT EXISTS (SELECT 1 FROM tb_transaksi t WHERE t.id_kendaraan = k.id_kendaraan AND t.status = 'masuk')";
    }
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Hitung total data
$countQuery = "SELECT COUNT(*) as total FROM tb_kendaraan k $where_clause";
$countResult = mysqli_query($conn, $countQuery);
$totalData = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalData / $limit);

// Ambil data kendaraan dengan join ke transaksi untuk mengetahui status parkir terakhir
$query = "SELECT k.*, 
          (SELECT MAX(t.waktu_masuk) FROM tb_transaksi t WHERE t.id_kendaraan = k.id_kendaraan) as terakhir_masuk,
          (SELECT t.status FROM tb_transaksi t WHERE t.id_kendaraan = k.id_kendaraan ORDER BY t.waktu_masuk DESC LIMIT 1) as status_terakhir,
          (SELECT a.nama_area FROM tb_transaksi t 
           JOIN tb_area_parkir a ON t.id_area = a.id_area 
           WHERE t.id_kendaraan = k.id_kendaraan AND t.status = 'masuk' 
           ORDER BY t.waktu_masuk DESC LIMIT 1) as area_sekarang,
          (SELECT COUNT(*) FROM tb_transaksi t WHERE t.id_kendaraan = k.id_kendaraan) as total_transaksi
          FROM tb_kendaraan k 
          $where_clause 
          ORDER BY k.created_at DESC 
          LIMIT $offset, $limit";

$result = mysqli_query($conn, $query);

// Ambil data untuk filter dropdown
$jenisResult = mysqli_query($conn, "SELECT DISTINCT jenis_kendaraan FROM tb_kendaraan ORDER BY jenis_kendaraan");
$warnaResult = mysqli_query($conn, "SELECT DISTINCT warna FROM tb_kendaraan WHERE warna IS NOT NULL AND warna != '' ORDER BY warna");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Data Kendaraan</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

        .page-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            color: #2c3e50;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-tambah {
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

        .btn-tambah:hover {
            background: #229954;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39,174,96,0.3);
        }

        .btn-dashboard {
            background: #3498db;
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

        .btn-dashboard:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52,152,219,0.3);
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

        /* Table */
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
            font-size: 14px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
            font-size: 14px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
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

        .badge-primary {
            background: #3498db;
            color: white;
        }

        .status-parkir {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }

        .status-masuk {
            background: #27ae60;
            color: white;
        }

        .status-keluar {
            background: #7f8c8d;
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            color: white;
            transition: all 0.3s;
        }

        .btn-view {
            background: #3498db;
        }

        .btn-view:hover {
            background: #2980b9;
        }

        .btn-edit {
            background: #f39c12;
        }

        .btn-edit:hover {
            background: #e67e22;
        }

        .btn-history {
            background: #9b59b6;
        }

        .btn-history:hover {
            background: #8e44ad;
        }

        .btn-delete {
            background: #e74c3c;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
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

        /* Search info */
        .search-info {
            margin-bottom: 15px;
            color: #7f8c8d;
            font-size: 13px;
        }

        /* Empty state */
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

        /* Quick actions */
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .quick-btn {
            padding: 8px 15px;
            background: #ecf0f1;
            border-radius: 20px;
            text-decoration: none;
            color: #2c3e50;
            font-size: 13px;
            transition: all 0.3s;
        }

        .quick-btn:hover {
            background: #bdc3c7;
        }

        .quick-btn.active {
            background: #3498db;
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .header-buttons {
                flex-direction: column;
            }
            
            .btn-tambah, .btn-dashboard {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-car"></i> DATA KENDARAAN
        </div>
        <div class="user-info">
            <span><i class="fas fa-user"></i> <?= htmlspecialchars($nama_petugas) ?></span>
            <a href="../../logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-database"></i>
                Manajemen Data Kendaraan
            </h1>
            <div class="header-buttons">
                
                <a href="../dashboard.php" class="btn-dashboard">
                    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <?php
        $totalKendaraan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_kendaraan"))['total'];
        $sedangParkir = mysqli_fetch_assoc(mysqli_query($conn, 
            "SELECT COUNT(DISTINCT k.id_kendaraan) as total 
             FROM tb_kendaraan k 
             JOIN tb_transaksi t ON k.id_kendaraan = t.id_kendaraan 
             WHERE t.status = 'masuk'"))['total'];
        $jenisKendaraan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT jenis_kendaraan) as total FROM tb_kendaraan"))['total'];
        ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Kendaraan</h3>
                    <div class="stat-number"><?= number_format($totalKendaraan) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-car"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Sedang Parkir</h3>
                    <div class="stat-number"><?= number_format($sedangParkir) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-parking"></i>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Jenis Kendaraan</h3>
                    <div class="stat-number"><?= number_format($jenisKendaraan) ?></div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-motorcycle"></i>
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
                    <label>Cari</label>
                    <input type="text" name="search" placeholder="Plat nomor, keterangan..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="filter-group">
                    <label>Jenis Kendaraan</label>
                    <select name="jenis">
                        <option value="">Semua Jenis</option>
                        <?php 
                        mysqli_data_seek($jenisResult, 0);
                        while($jenis = mysqli_fetch_assoc($jenisResult)): ?>
                        <option value="<?= $jenis['jenis_kendaraan'] ?>" 
                                <?= $filter_jenis == $jenis['jenis_kendaraan'] ? 'selected' : '' ?>>
                            <?= $jenis['jenis_kendaraan'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Warna</label>
                    <select name="warna">
                        <option value="">Semua Warna</option>
                        <?php 
                        mysqli_data_seek($warnaResult, 0);
                        while($warna = mysqli_fetch_assoc($warnaResult)): ?>
                        <option value="<?= $warna['warna'] ?>" 
                                <?= $filter_warna == $warna['warna'] ? 'selected' : '' ?>>
                            <?= $warna['warna'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="parkir" <?= $status_parkir == 'parkir' ? 'selected' : '' ?>>Sedang Parkir</option>
                        <option value="keluar" <?= $status_parkir == 'keluar' ? 'selected' : '' ?>>Tidak Parkir</option>
                    </select>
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

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="index.php" class="quick-btn <?= empty($filter_jenis) && empty($search) && empty($status_parkir) ? 'active' : '' ?>">
                    <i class="fas fa-list"></i> Semua
                </a>
                <a href="?status=parkir" class="quick-btn <?= $status_parkir == 'parkir' ? 'active' : '' ?>">
                    <i class="fas fa-parking"></i> Sedang Parkir
                </a>
            </div>
        </div>

        <!-- Search Info -->
        <?php if (!empty($search) || !empty($filter_jenis) || !empty($filter_warna) || !empty($status_parkir)): ?>
        <div class="search-info">
            <i class="fas fa-info-circle"></i> 
            Ditemukan <?= number_format($totalData) ?> data kendaraan
            <?php if (!empty($search)): ?>dengan pencarian "<?= htmlspecialchars($search) ?>"<?php endif; ?>
            <?php if (!empty($filter_jenis)): ?>jenis <?= $filter_jenis ?><?php endif; ?>
            <?php if (!empty($filter_warna)): ?>warna <?= $filter_warna ?><?php endif; ?>
            <?php if (!empty($status_parkir)): ?>status <?= $status_parkir == 'parkir' ? 'sedang parkir' : 'tidak parkir' ?><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Table Data -->
        <div class="table-container">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Plat Nomor</th>
                        <th>Jenis</th>
                        <th>Warna</th>
                        <th>Status</th>
                        <th>Lokasi</th>
                        <th>Total Transaksi</th>
                        <th>Terakhir Masuk</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    while($row = mysqli_fetch_assoc($result)): 
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['plat_nomor']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($row['jenis_kendaraan']) ?></td>
                        <td>
                            <?php if (!empty($row['warna'])): ?>
                                <span style="display: inline-block; width: 12px; height: 12px; background: <?= strtolower($row['warna']) ?>; border-radius: 3px; margin-right: 5px;"></span>
                                <?= htmlspecialchars($row['warna']) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status_terakhir'] == 'masuk'): ?>
                                <span class="status-parkir status-masuk">
                                    <i class="fas fa-circle"></i> PARKIR
                                </span>
                            <?php else: ?>
                                <span class="status-parkir status-keluar">
                                    <i class="fas fa-circle"></i> KELUAR
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status_terakhir'] == 'masuk' && !empty($row['area_sekarang'])): ?>
                                <span class="badge badge-info">
                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['area_sekarang']) ?>
                                </span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge badge-primary"><?= $row['total_transaksi'] ?>x</span>
                        </td>
                        <td>
                            <?php if ($row['terakhir_masuk']): ?>
                                <?= date('d/m/Y', strtotime($row['terakhir_masuk'])) ?><br>
                                <small><?= date('H:i:s', strtotime($row['terakhir_masuk'])) ?></small>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="detail.php?id=<?= $row['id_kendaraan'] ?>" class="btn-action btn-view" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $row['id_kendaraan'] ?>" class="btn-action btn-edit" title="Edit Data">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="history.php?id=<?= $row['id_kendaraan'] ?>" class="btn-action btn-history" title="Riwayat Parkir">
                                    <i class="fas fa-history"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="hapusData(<?= $row['id_kendaraan'] ?>, '<?= $row['plat_nomor'] ?>')" 
                                   class="btn-action btn-delete" title="Hapus Data">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <a href="?page=1&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filter_jenis) ?>&warna=<?= urlencode($filter_warna) ?>&status=<?= urlencode($status_parkir) ?>" 
                   class="page-link <?= $page == 1 ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                
                <a href="?page=<?= max(1, $page-1) ?>&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filter_jenis) ?>&warna=<?= urlencode($filter_warna) ?>&status=<?= urlencode($status_parkir) ?>" 
                   class="page-link <?= $page == 1 ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-left"></i>
                </a>
                
                <?php
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filter_jenis) ?>&warna=<?= urlencode($filter_warna) ?>&status=<?= urlencode($status_parkir) ?>" 
                   class="page-link <?= $page == $i ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <a href="?page=<?= min($totalPages, $page+1) ?>&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filter_jenis) ?>&warna=<?= urlencode($filter_warna) ?>&status=<?= urlencode($status_parkir) ?>" 
                   class="page-link <?= $page == $totalPages ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-right"></i>
                </a>
                
                <a href="?page=<?= $totalPages ?>&search=<?= urlencode($search) ?>&jenis=<?= urlencode($filter_jenis) ?>&warna=<?= urlencode($filter_warna) ?>&status=<?= urlencode($status_parkir) ?>" 
                   class="page-link <?= $page == $totalPages ? 'disabled' : '' ?>">
                    <i class="fas fa-angle-double-right"></i>
                </a>
            </div>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 15px; color: #7f8c8d; font-size: 13px;">
                Menampilkan <?= ($offset + 1) ?> - <?= min($offset + $limit, $totalData) ?> 
                dari <?= number_format($totalData) ?> total kendaraan
            </div>

            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-car"></i>
                <h3>Tidak ada data kendaraan</h3>
                <p>Belum ada kendaraan yang terdaftar dalam sistem.</p>
                <a href="tambah.php" class="btn btn-primary" style="margin-top: 15px;">
                    <i class="fas fa-plus-circle"></i> Tambah Kendaraan Baru
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function hapusData(id, plat) {
            if (confirm('Apakah Anda yakin ingin menghapus kendaraan dengan plat ' + plat + '?\n\nPERHATIAN: Semua riwayat transaksi kendaraan ini juga akan terhapus!')) {
                window.location.href = 'hapus.php?id=' + id;
            }
        }
    </script>
</body>
</html>