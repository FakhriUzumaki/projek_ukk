<?php
// admin/tarif/index.php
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

// Query untuk total data (hanya data yang belum dihapus jika pakai soft delete)
$query_total = "SELECT COUNT(*) as total FROM tb_tarif WHERE 1=1";
if (!empty($search)) {
    $query_total .= " AND jenis_kendaraan LIKE '%$search%'";
}
$result_total = mysqli_query($conn, $query_total);
$total_data = mysqli_fetch_assoc($result_total)['total'];
$total_pages = ceil($total_data / $limit);

// Query untuk data
$query = "SELECT * FROM tb_tarif WHERE 1=1";
if (!empty($search)) {
    $query .= " AND jenis_kendaraan LIKE '%$search%'";
}
$query .= " ORDER BY tarif_per_jam ASC, jenis_kendaraan ASC LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// Get statistics
$query_stats = "SELECT 
                COUNT(*) as total,
                SUM(tarif_per_jam) as total_tarif,
                MIN(tarif_per_jam) as min_tarif,
                MAX(tarif_per_jam) as max_tarif,
                AVG(tarif_per_jam) as avg_tarif
                FROM tb_tarif";
$result_stats = mysqli_query($conn, $query_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Debug: Cek nilai tarif dari database
// Uncomment untuk debugging
// $debug_query = "SELECT id_tarif, jenis_kendaraan, tarif_per_jam FROM tb_tarif";
// $debug_result = mysqli_query($conn, $debug_query);
// while($debug_row = mysqli_fetch_assoc($debug_result)) {
//     echo "ID: {$debug_row['id_tarif']}, Jenis: {$debug_row['jenis_kendaraan']}, Tarif: {$debug_row['tarif_per_jam']}<br>";
// }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Tarif Parkir - Admin</title>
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
        
        .stat-card.min {
            border-top: 4px solid #2ecc71;
        }
        
        .stat-card.max {
            border-top: 4px solid #e74c3c;
        }
        
        .stat-card.avg {
            border-top: 4px solid #f39c12;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .no-data img {
            width: 100px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .tarif-cell {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .tarif-icon {
            font-size: 20px;
            margin-right: 8px;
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
        
        /* Debug info style */
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            display: none;
        }
        
        .debug-info.show {
            display: block;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-money-bill-wave"></i> Manajemen Tarif Parkir</h1>
            <button onclick="toggleDebug()" class="btn btn-sm" style="background: #95a5a6; color: white;">
                <i class="fas fa-bug"></i> Debug
            </button>
        </div>
        
        <!-- Debug Info -->
        <div class="debug-info" id="debugInfo">
            <strong>Debug Info - Data Tarif dari Database:</strong><br>
            <?php
            $debug_query = "SELECT id_tarif, jenis_kendaraan, tarif_per_jam FROM tb_tarif";
            $debug_result = mysqli_query($conn, $debug_query);
            if ($debug_result && mysqli_num_rows($debug_result) > 0) {
                while($debug_row = mysqli_fetch_assoc($debug_result)) {
                    echo "ID: {$debug_row['id_tarif']} | Jenis: {$debug_row['jenis_kendaraan']} | Tarif: Rp " . number_format($debug_row['tarif_per_jam'], 0, ',', '.') . "<br>";
                }
            } else {
                echo "Tidak ada data tarif";
            }
            ?>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Jenis Kendaraan</h3>
                <div class="value"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card min">
                <h3>Tarif Termurah</h3>
                <div class="value">Rp <?php echo number_format($stats['min_tarif'] ?? 0, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card max">
                <h3>Tarif Termahal</h3>
                <div class="value">Rp <?php echo number_format($stats['max_tarif'] ?? 0, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card avg">
                <h3>Rata-rata Tarif</h3>
                <div class="value">Rp <?php echo number_format($stats['avg_tarif'] ?? 0, 0, ',', '.'); ?></div>
            </div>
        </div>
        
        <!-- Quick Summary -->
        <div class="quick-summary">
            <h3><i class="fas fa-chart-line"></i> Ringkasan Tarif</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <span class="summary-label">Total Jenis Kendaraan:</span>
                    <span class="summary-value"><?php echo $stats['total']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Rentang Tarif:</span>
                    <span class="summary-value">Rp <?php echo number_format($stats['min_tarif'] ?? 0, 0, ',', '.'); ?> - Rp <?php echo number_format($stats['max_tarif'] ?? 0, 0, ',', '.'); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Rata-rata per Jam:</span>
                    <span class="summary-value">Rp <?php echo number_format($stats['avg_tarif'] ?? 0, 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Cari Jenis Kendaraan</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Cari berdasarkan jenis kendaraan..."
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
        
        <!-- Tarif Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Tarif Parkir (<?php echo $total_data; ?> jenis kendaraan)</h3>
                <a href="create.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Tambah Baru
                </a>
            </div>
            
            <div class="card-body">
                <?php if ($total_data > 0): ?>
                    <table class="table">
                        <thead>
                            32<th>ID</th>
                                <th>Jenis Kendaraan</th>
                                <th>Tarif per Jam</th>
                                <th>Tarif per Hari (24 Jam)</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $tarif_per_jam = (int)$row['tarif_per_jam']; // Pastikan integer
                                $tarif_per_hari = $tarif_per_jam * 24;
                                $badge_class = match(true) {
                                    stripos($row['jenis_kendaraan'], 'motor') !== false => 'badge-motor',
                                    stripos($row['jenis_kendaraan'], 'mobil') !== false => 'badge-mobil',
                                    stripos($row['jenis_kendaraan'], 'truk') !== false => 'badge-truk',
                                    default => 'badge-lainnya'
                                };
                            ?>
                            <tr>
                                <td><?php echo $row['id_tarif']; ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php 
                                        $icon = match(true) {
                                            stripos($row['jenis_kendaraan'], 'motor') !== false => 'fas fa-motorcycle',
                                            stripos($row['jenis_kendaraan'], 'mobil') !== false => 'fas fa-car',
                                            stripos($row['jenis_kendaraan'], 'truk') !== false => 'fas fa-truck',
                                            default => 'fas fa-shuttle-van'
                                        };
                                        ?>
                                        <i class="<?php echo $icon; ?>"></i>
                                        <?php echo htmlspecialchars($row['jenis_kendaraan']); ?>
                                    </span>
                                </td>
                                <td class="tarif-cell">
                                    <i class="fas fa-money-bill tarif-icon"></i>
                                    Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?>/jam
                                </td>
                                <td>
                                    Rp <?php echo number_format($tarif_per_hari, 0, ',', '.'); ?>
                                    <small style="color: #666; font-size: 10px;">(<?php echo $tarif_per_jam; ?> x 24)</small>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $row['id_tarif']; ?>" 
                                           class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $row['id_tarif']; ?>, '<?php echo htmlspecialchars($row['jenis_kendaraan']); ?>')" 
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
                        <i class="fas fa-money-bill-wave" style="font-size: 60px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <h3>Belum ada data tarif</h3>
                        <p>Belum ada tarif parkir yang ditetapkan dalam sistem.</p>
                        <a href="create.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-plus-circle"></i> Tambah Tarif Pertama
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
                <i class="fas fa-plus-circle"></i> Tambah Tarif Baru
            </a>
        </div>
    </div>
    
    <script>
    // Toggle debug info
    function toggleDebug() {
        const debugInfo = document.getElementById('debugInfo');
        if (debugInfo.classList.contains('show')) {
            debugInfo.classList.remove('show');
        } else {
            debugInfo.classList.add('show');
        }
    }
    
    // Confirm delete function
    function confirmDelete(tarifId, jenisKendaraan) {
        // Cek apakah ada transaksi yang menggunakan tarif ini
        fetch(`check_transaksi.php?id=${tarifId}`)
            .then(response => response.json())
            .then(data => {
                let message = `Apakah Anda yakin ingin menghapus tarif untuk "${jenisKendaraan}"?\n\n`;
                
                if (data.total_transaksi > 0) {
                    message += `⚠️ PERINGATAN: Tarif ini digunakan dalam ${data.total_transaksi} transaksi.\n`;
                    message += `Data transaksi akan di-update (id_tarif menjadi NULL) jika Anda menghapus tarif ini.\n\n`;
                }
                
                message += `Tindakan ini tidak dapat dibatalkan!\n\n`;
                message += `Apakah Anda yakin ingin melanjutkan?`;
                
                if (confirm(message)) {
                    window.location.href = `delete.php?id=${tarifId}`;
                }
            })
            .catch(error => {
                // Fallback jika fetch gagal
                if (confirm(`Apakah Anda yakin ingin menghapus tarif untuk "${jenisKendaraan}"?\n\nTindakan ini tidak dapat dibatalkan!`)) {
                    window.location.href = `delete.php?id=${tarifId}`;
                }
            });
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
    const searchInput = document.getElementById('search');
    if (searchInput) {
        searchInput.focus();
    }
    </script>
</body>
</html>