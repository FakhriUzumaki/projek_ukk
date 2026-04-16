<?php
// admin/kendaraan/index.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Search filter
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

// Filter by jenis kendaraan
$jenis_filter = '';
if (isset($_GET['jenis']) && !empty($_GET['jenis'])) {
    $jenis_filter = mysqli_real_escape_string($conn, $_GET['jenis']);
}

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Query untuk total data
$query_total = "SELECT COUNT(*) as total FROM tb_kendaraan k 
                LEFT JOIN tb_user u ON k.id_user = u.id_user 
                WHERE 1=1";
if (!empty($search)) {
    $query_total .= " AND (k.plat_nomor LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if (!empty($jenis_filter)) {
    $query_total .= " AND k.jenis_kendaraan = '$jenis_filter'";
}
$result_total = mysqli_query($conn, $query_total);
$total_data = mysqli_fetch_assoc($result_total)['total'];
$total_pages = ceil($total_data / $limit);

// Query untuk data
$query = "SELECT k.*, u.nama_lengkap as nama_petugas, 
          (SELECT COUNT(*) FROM tb_transaksi WHERE id_kendaraan = k.id_kendaraan) as total_transaksi,
          (SELECT COUNT(*) FROM tb_transaksi WHERE id_kendaraan = k.id_kendaraan AND status = 'masuk') as parkir_aktif
          FROM tb_kendaraan k 
          LEFT JOIN tb_user u ON k.id_user = u.id_user 
          WHERE 1=1";
if (!empty($search)) {
    $query .= " AND (k.plat_nomor LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if (!empty($jenis_filter)) {
    $query .= " AND k.jenis_kendaraan = '$jenis_filter'";
}
$query .= " ORDER BY k.created_at DESC LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// Get statistics
$query_stats = "SELECT 
                COUNT(*) as total_kendaraan,
                COUNT(DISTINCT plat_nomor) as total_plat_unik,
                COUNT(DISTINCT jenis_kendaraan) as total_jenis,
                (SELECT COUNT(*) FROM tb_transaksi WHERE status = 'masuk') as total_parkir_aktif
                FROM tb_kendaraan";
$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Get jenis kendaraan untuk filter
$query_jenis = "SELECT DISTINCT jenis_kendaraan FROM tb_kendaraan ORDER BY jenis_kendaraan";
$result_jenis = mysqli_query($conn, $query_jenis);
$jenis_list = [];
while ($row = mysqli_fetch_assoc($result_jenis)) {
    $jenis_list[] = $row['jenis_kendaraan'];
}

// Get kendaraan dengan transaksi terbanyak
$query_top = "SELECT k.plat_nomor, 
              COUNT(t.id_parkir) as jumlah_transaksi
              FROM tb_kendaraan k
              LEFT JOIN tb_transaksi t ON k.id_kendaraan = t.id_kendaraan
              GROUP BY k.id_kendaraan
              ORDER BY jumlah_transaksi DESC
              LIMIT 5";
$result_top = mysqli_query($conn, $query_top);
$top_kendaraan = [];
while ($row = mysqli_fetch_assoc($result_top)) {
    $top_kendaraan[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kendaraan - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-warning {
            background: #f39c12;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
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
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            padding: 0;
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
            border-bottom: 1px solid #dee2e6;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-motor {
            background: #3498db;
            color: white;
        }
        
        .badge-mobil {
            background: #2ecc71;
            color: white;
        }
        
        .badge-truk {
            background: #e74c3c;
            color: white;
        }
        
        .badge-lainnya {
            background: #95a5a6;
            color: white;
        }
        
        .badge-success {
            background: #2ecc71;
            color: white;
        }
        
        .badge-warning {
            background: #f39c12;
            color: white;
        }
        
        .badge-danger {
            background: #e74c3c;
            color: white;
        }
        
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 15px;
            align-items: end;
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
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-decoration: none;
            color: #3498db;
            border-radius: 4px;
        }
        
        .pagination a:hover {
            background: #f8f9fa;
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
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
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
        
        .stat-card.total {
            border-top: 4px solid #3498db;
        }
        
        .stat-card.unique {
            border-top: 4px solid #2ecc71;
        }
        
        .stat-card.types {
            border-top: 4px solid #e74c3c;
        }
        
        .stat-card.parked {
            border-top: 4px solid #17a2b8;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .kendaraan-icon {
            font-size: 20px;
            margin-right: 8px;
        }
        
        .quick-summary {
            background: #e8f4fc;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .quick-summary h3 {
            color: #2980b9;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .summary-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .summary-label {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .summary-value {
            font-weight: 500;
            color: #2c3e50;
            font-size: 18px;
        }
        
        .top-kendaraan {
            background: #fff3cd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #f39c12;
        }
        
        .top-kendaraan h3 {
            color: #856404;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .top-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .top-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: white;
            border-radius: 5px;
            border-left: 4px solid #3498db;
        }
        
        .top-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .top-rank {
            background: #3498db;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        
        .plat-badge {
            background: #2c3e50;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-family: monospace;
            font-size: 12px;
        }
        
        .transaksi-count {
            background: #e8f4fc;
            color: #2980b9;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        .status-parked {
            background: #e74c3c;
            animation: pulse 2s infinite;
        }
        
        .status-free {
            background: #2ecc71;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 10px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-car"></i> Manajemen Kendaraan</h1>
            <div style="display: flex; gap: 10px;">
               
            
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Kendaraan</h3>
                <div class="value"><?php echo number_format($stats['total_kendaraan'], 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card unique">
                <h3>Plat Unik</h3>
                <div class="value"><?php echo number_format($stats['total_plat_unik'], 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card types">
                <h3>Jenis Kendaraan</h3>
                <div class="value"><?php echo number_format($stats['total_jenis'], 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card parked">
                <h3>Sedang Parkir</h3>
                <div class="value"><?php echo number_format($stats['total_parkir_aktif'], 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <!-- Top Kendaraan -->
        <?php if (!empty($top_kendaraan)): ?>
        <div class="top-kendaraan">
            <h3><i class="fas fa-trophy"></i> Top 5 Kendaraan dengan Transaksi Terbanyak</h3>
            <div class="top-list">
                <?php foreach ($top_kendaraan as $index => $kendaraan): ?>
                <div class="top-item">
                    <div class="top-info">
                        <div class="top-rank"><?php echo $index + 1; ?></div>
                        <div>
                            <div class="plat-badge"><?php echo htmlspecialchars($kendaraan['plat_nomor']); ?></div>
                            <div style="font-size: 12px; color: #666; margin-top: 3px;">
                                <?php echo $kendaraan['jumlah_transaksi']; ?> transaksi
                            </div>
                        </div>
                    </div>
                    <div class="transaksi-count">
                        <i class="fas fa-history"></i> <?php echo $kendaraan['jumlah_transaksi']; ?> transaksi
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Cari Kendaraan</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Cari plat nomor atau petugas..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="form-group">
                    <label for="jenis">Filter Jenis Kendaraan</label>
                    <select id="jenis" name="jenis" class="form-control">
                        <option value="">Semua Jenis</option>
                        <?php foreach ($jenis_list as $jenis): ?>
                            <option value="<?php echo htmlspecialchars($jenis); ?>" 
                                <?php echo $jenis_filter === $jenis ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($jenis); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="height: 42px;">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="index.php" class="btn" style="height: 42px; background: #95a5a6; color: white; margin-left: 10px;">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Success Message -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Error Message -->
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>
        
        <!-- Kendaraan Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Kendaraan (<?php echo $total_data; ?> kendaraan)</h3>
                <div style="display: flex; gap: 10px;">
                    <a href="create.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Baru
                    </a>
                    
                        
                    </button>
                </div>
            </div>
            
            <div class="card-body">
                <?php if ($total_data > 0): ?>
                    <table class="table" id="kendaraanTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Plat Nomor</th>
                                <th>Jenis</th>
                                <th>Warna</th>
                                <th>Petugas</th>
                                <th>Transaksi</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $badge_class = match(true) {
                                    stripos($row['jenis_kendaraan'], 'motor') !== false => 'badge-motor',
                                    stripos($row['jenis_kendaraan'], 'mobil') !== false => 'badge-mobil',
                                    stripos($row['jenis_kendaraan'], 'truk') !== false => 'badge-truk',
                                    default => 'badge-lainnya'
                                };
                                
                                $status = $row['parkir_aktif'] > 0 ? 'parkir' : 'bebas';
                                $status_color = $row['parkir_aktif'] > 0 ? 'status-parked' : 'status-free';
                                $status_text = $row['parkir_aktif'] > 0 ? 'Sedang Parkir' : 'Tidak Parkir';
                            ?>
                            <tr>
                                <td><?php echo $row['id_kendaraan']; ?></td>
                                <td>
                                    <div style="font-family: monospace; font-weight: bold; font-size: 14px;">
                                        <?php echo htmlspecialchars($row['plat_nomor']); ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <i class="fas fa-<?php echo strtolower($row['jenis_kendaraan']) === 'motor' ? 'motorcycle' : 'car'; ?>"></i>
                                        <?php echo htmlspecialchars($row['jenis_kendaraan']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($row['warna'])): ?>
                                        <div style="display: flex; align-items: center; gap: 5px;">
                                            <div style="width: 15px; height: 15px; border-radius: 50%; background: <?php echo strtolower($row['warna']); ?>;"></div>
                                            <?php echo htmlspecialchars($row['warna']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo !empty($row['nama_petugas']) ? htmlspecialchars($row['nama_petugas']) : '<span style="color: #999;">-</span>'; ?>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 3px;">
                                        <span class="badge badge-info">
                                            Total: <?php echo $row['total_transaksi']; ?>
                                        </span>
                                        <?php if ($row['parkir_aktif'] > 0): ?>
                                            <span class="badge badge-danger">
                                                Aktif: <?php echo $row['parkir_aktif']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <span class="status-indicator <?php echo $status_color; ?>"></span>
                                        <?php echo $status_text; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($row['created_at'])); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="detail.php?id=<?php echo $row['id_kendaraan']; ?>" 
                                           class="btn btn-info btn-sm" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id_kendaraan']; ?>" 
                                           class="btn btn-warning btn-sm" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $row['id_kendaraan']; ?>, '<?php echo htmlspecialchars($row['plat_nomor']); ?>')" 
                                                class="btn btn-danger btn-sm" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&jenis=<?php echo $jenis_filter; ?>">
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
                                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&jenis=<?php echo $jenis_filter; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&jenis=<?php echo $jenis_filter; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-car" style="font-size: 60px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <h3>Belum ada data kendaraan</h3>
                        <p>Belum ada kendaraan yang terdaftar dalam sistem.</p>
                        <a href="create.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-plus-circle"></i> Tambah Kendaraan Pertama
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Export Buttons -->
        <div class="export-buttons">
        
            <a href="../dashboard.php" class="btn" style="background: #95a5a6; color: white;">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
    
    <script>
        // Confirm delete function
        function confirmDelete(kendaraanId, platNomor) {
            if (confirm(`Apakah Anda yakin ingin menghapus kendaraan dengan plat "${platNomor}"?\n\nTindakan ini tidak dapat dibatalkan dan akan menghapus semua transaksi terkait!`)) {
                window.location.href = `delete.php?id=${kendaraanId}`;
            }
        }
        
        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Search focus
        document.getElementById('search').focus();
        
        // Export to Excel
        function exportToExcel() {
            const table = document.getElementById('kendaraanTable');
            const rows = table.querySelectorAll('tr');
            const csv = [];
            
            rows.forEach(row => {
                const rowData = [];
                const cols = row.querySelectorAll('td, th');
                cols.forEach(col => {
                    // Remove HTML tags and get text content
                    const text = col.innerText.replace(/\n/g, ' ').trim();
                    rowData.push(text);
                });
                csv.push(rowData.join(','));
            });
            
            const csvContent = csv.join('\n');
            const blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'data_kendaraan_' + new Date().toISOString().slice(0,10) + '.csv';
            a.click();
        }
        
        // Print table
        function printTable() {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Laporan Kendaraan</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        h1 { color: #2c3e50; text-align: center; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th { background: #f8f9fa; padding: 10px; border: 1px solid #ddd; }
                        td { padding: 10px; border: 1px solid #ddd; }
                        .badge { padding: 3px 8px; border-radius: 3px; font-size: 12px; }
                        .badge-motor { background: #3498db; color: white; }
                        .badge-mobil { background: #2ecc71; color: white; }
                        .badge-truk { background: #e74c3c; color: white; }
                        .badge-lainnya { background: #95a5a6; color: white; }
                        .print-info { margin-bottom: 20px; text-align: center; color: #666; }
                    </style>
                </head>
                <body>
                    <h1>Laporan Data Kendaraan</h1>
                    <div class="print-info">
                        <p>Tanggal: ${new Date().toLocaleDateString('id-ID')}</p>
                        <p>Total Data: <?php echo $total_data; ?> kendaraan</p>
                    </div>
                    ${document.getElementById('kendaraanTable').outerHTML}
                    <script>
                        window.print();
                        window.onafterprint = function() { window.close(); }
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
        
        // Quick filter by status
        function filterByStatus(status) {
            const rows = document.querySelectorAll('#kendaraanTable tbody tr');
            rows.forEach(row => {
                const statusText = row.cells[6].textContent.trim(); // Changed from 7 to 6
                if (status === 'all' || statusText === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>