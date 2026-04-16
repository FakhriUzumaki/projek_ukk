<?php
// admin/area/index.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Search filter
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Query untuk total data
$query_total = "SELECT COUNT(*) as total FROM tb_area_parkir WHERE 1=1";
if (!empty($search)) {
    $query_total .= " AND nama_area LIKE '%$search%'";
}
$result_total = mysqli_query($conn, $query_total);
$total_data = mysqli_fetch_assoc($result_total)['total'];
$total_pages = ceil($total_data / $limit);

// Query untuk data dengan status ketersediaan
$query = "SELECT *, 
          (kapasitas - terisi) as tersedia,
          ROUND((terisi / kapasitas) * 100, 2) as persentase
          FROM tb_area_parkir 
          WHERE 1=1";
if (!empty($search)) {
    $query .= " AND nama_area LIKE '%$search%'";
}
$query .= " ORDER BY nama_area ASC LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// Get statistics
$query_stats = "SELECT 
                COUNT(*) as total_area,
                SUM(kapasitas) as total_kapasitas,
                SUM(terisi) as total_terisi,
                SUM(kapasitas - terisi) as total_tersedia,
                ROUND((SUM(terisi) / SUM(kapasitas)) * 100, 2) as total_persentase
                FROM tb_area_parkir";
$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Get area dengan status penuh
$query_full = "SELECT COUNT(*) as penuh FROM tb_area_parkir WHERE terisi >= kapasitas";
$result_full = mysqli_query($conn, $query_full);
$full_areas = mysqli_fetch_assoc($result_full)['penuh'];

// Get area dengan status kosong
$query_empty = "SELECT COUNT(*) as kosong FROM tb_area_parkir WHERE terisi = 0";
$result_empty = mysqli_query($conn, $query_empty);
$empty_areas = mysqli_fetch_assoc($result_empty)['kosong'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Area Parkir - Admin</title>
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
            max-width: 1200px;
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
        
        .badge-available {
            background: #2ecc71;
            color: white;
        }
        
        .badge-warning {
            background: #f39c12;
            color: white;
        }
        
        .badge-full {
            background: #e74c3c;
            color: white;
        }
        
        .badge-empty {
            background: #3498db;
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
            grid-template-columns: 1fr auto;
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
        
        .stat-card.filled {
            border-top: 4px solid #e74c3c;
        }
        
        .stat-card.available {
            border-top: 4px solid #2ecc71;
        }
        
        .stat-card.full {
            border-top: 4px solid #f39c12;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .progress-container {
            width: 100%;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-bar {
            height: 8px;
            border-radius: 10px;
            transition: width 0.3s;
        }
        
        .progress-bar-success {
            background: #2ecc71;
        }
        
        .progress-bar-warning {
            background: #f39c12;
        }
        
        .progress-bar-danger {
            background: #e74c3c;
        }
        
        .capacity-info {
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            font-size: 12px;
            color: #666;
        }
        
        .area-icon {
            font-size: 20px;
            margin-right: 8px;
            color: #3498db;
        }
        
        .quick-summary {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .quick-summary h3 {
            color: #2980b9;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px;
            background: white;
            border-radius: 5px;
        }
        
        .summary-label {
            color: #666;
            font-size: 14px;
        }
        
        .summary-value {
            font-weight: 500;
            color: #2c3e50;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 500;
            margin-left: 5px;
        }
        
        .status-lots {
            background: #e8f4fc;
            color: #2980b9;
        }
        
        .status-medium {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-high {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-parking"></i> Manajemen Area Parkir</h1>
           
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Area Parkir</h3>
                <div class="value"><?php echo $stats['total_area']; ?></div>
            </div>
            <div class="stat-card total">
                <h3>Total Kapasitas</h3>
                <div class="value"><?php echo number_format($stats['total_kapasitas'], 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card filled">
                <h3>Terisi</h3>
                <div class="value"><?php echo number_format($stats['total_terisi'], 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card available">
                <h3>Tersedia</h3>
                <div class="value"><?php echo number_format($stats['total_tersedia'], 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <!-- Quick Summary -->
        <div class="quick-summary">
            <h3><i class="fas fa-chart-pie"></i> Ringkasan Ketersediaan</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <span class="summary-label">Area Penuh:</span>
                    <span class="summary-value"><?php echo $full_areas; ?> area</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Area Kosong:</span>
                    <span class="summary-value"><?php echo $empty_areas; ?> area</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Tingkat Keterisian:</span>
                    <span class="summary-value"><?php echo $stats['total_persentase']; ?>%</span>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Cari Area Parkir</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Cari berdasarkan nama area..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="height: 42px;">
                        <i class="fas fa-search"></i> Cari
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
        
        <!-- Area Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Area Parkir (<?php echo $total_data; ?> area)</h3>
                <a href="create.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Tambah Baru
                </a>
            </div>
            
            <div class="card-body">
                <?php if ($total_data > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Area</th>
                                <th>Kapasitas</th>
                                <th>Ketersediaan</th>
                                <th>Status</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $tersedia = $row['tersedia'];
                                $persentase = $row['persentase'];
                                
                                // Determine status
                                if ($tersedia == 0) {
                                    $status = 'Penuh';
                                    $badge_class = 'badge-full';
                                    $progress_class = 'progress-bar-danger';
                                    $status_badge = '<span class="status-badge status-high">PENUH</span>';
                                } elseif ($tersedia == $row['kapasitas']) {
                                    $status = 'Kosong';
                                    $badge_class = 'badge-empty';
                                    $progress_class = 'progress-bar-success';
                                    $status_badge = '<span class="status-badge status-lots">KOSONG</span>';
                                } elseif ($persentase >= 80) {
                                    $status = 'Hampir Penuh';
                                    $badge_class = 'badge-warning';
                                    $progress_class = 'progress-bar-warning';
                                    $status_badge = '<span class="status-badge status-high">↑↑↑</span>';
                                } elseif ($persentase >= 50) {
                                    $status = 'Sedang';
                                    $badge_class = 'badge-warning';
                                    $progress_class = 'progress-bar-warning';
                                    $status_badge = '<span class="status-badge status-medium">↑↑</span>';
                                } else {
                                    $status = 'Tersedia';
                                    $badge_class = 'badge-available';
                                    $progress_class = 'progress-bar-success';
                                    $status_badge = '<span class="status-badge status-lots">NORMAL</span>';
                                }
                            ?>
                            <tr>
                                <td><?php echo $row['id_area']; ?></td>
                                <td>
                                    <i class="fas fa-parking area-icon"></i>
                                    <strong><?php echo htmlspecialchars($row['nama_area']); ?></strong>
                                    <?php echo $status_badge; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 500;">
                                        <?php echo number_format($row['kapasitas'], 0, ',', '.'); ?> slot
                                    </div>
                                </td>
                                <td>
                                    <div class="capacity-info">
                                        <span><?php echo number_format($row['terisi'], 0, ',', '.'); ?> terisi</span>
                                        <span><?php echo number_format($tersedia, 0, ',', '.'); ?> tersedia</span>
                                    </div>
                                    <div class="progress-container">
                                        <div class="progress-bar <?php echo $progress_class; ?>" 
                                             style="width: <?php echo min($persentase, 100); ?>%"></div>
                                    </div>
                                    <div style="font-size: 11px; color: #666; text-align: center; margin-top: 3px;">
                                        <?php echo $persentase; ?>% terisi
                                    </div>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $row['id_area']; ?>" 
                                           class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $row['id_area']; ?>, '<?php echo htmlspecialchars($row['nama_area']); ?>')" 
                                                class="btn btn-danger btn-sm">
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
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-parking" style="font-size: 60px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <h3>Belum ada area parkir</h3>
                        <p>Belum ada area parkir yang ditambahkan dalam sistem.</p>
                        <a href="create.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-plus-circle"></i> Tambah Area Pertama
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
            <a href="../dashboard.php" class="btn" style="background: #95a5a6; color: white;">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <a href="create.php" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Tambah Area Baru
            </a>
        </div>
    </div>
    
    <script>
        // Confirm delete function
        function confirmDelete(areaId, areaName) {
            if (confirm(`Apakah Anda yakin ingin menghapus area "${areaName}"?\n\nTindakan ini tidak dapat dibatalkan dan akan mempengaruhi transaksi yang menggunakan area ini!`)) {
                window.location.href = `delete.php?id=${areaId}`;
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
        
        // Update progress bar colors dynamically
        document.querySelectorAll('.progress-bar').forEach(bar => {
            const width = parseInt(bar.style.width);
            if (width >= 80) {
                bar.classList.remove('progress-bar-success', 'progress-bar-warning');
                bar.classList.add('progress-bar-danger');
            } else if (width >= 50) {
                bar.classList.remove('progress-bar-success', 'progress-bar-danger');
                bar.classList.add('progress-bar-warning');
            }
        });
    </script>
</body>
</html>