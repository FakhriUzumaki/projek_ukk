<?php
// admin/users/index.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Search filter
$search = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

// Filter by role
$role_filter = '';
if (isset($_GET['role']) && !empty($_GET['role'])) {
    $role_filter = mysqli_real_escape_string($conn, $_GET['role']);
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Query untuk total data
$query_total = "SELECT COUNT(*) as total FROM tb_user WHERE 1=1";
if (!empty($search)) {
    $query_total .= " AND (nama_lengkap LIKE '%$search%' OR username LIKE '%$search%')";
}
if (!empty($role_filter)) {
    $query_total .= " AND role = '$role_filter'";
}
$result_total = mysqli_query($conn, $query_total);
$total_data = mysqli_fetch_assoc($result_total)['total'];
$total_pages = ceil($total_data / $limit);

// Query untuk data
$query = "SELECT * FROM tb_user WHERE 1=1";
if (!empty($search)) {
    $query .= " AND (nama_lengkap LIKE '%$search%' OR username LIKE '%$search%')";
}
if (!empty($role_filter)) {
    $query .= " AND role = '$role_filter'";
}
$query .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $query);

// Get role statistics
$query_stats = "SELECT role, COUNT(*) as count FROM tb_user WHERE status_aktif = 1 GROUP BY role";
$result_stats = mysqli_query($conn, $query_stats);
$stats = [];
while ($row = mysqli_fetch_assoc($result_stats)) {
    $stats[$row['role']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - Admin</title>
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
        
        .badge-admin {
            background: #e74c3c;
            color: white;
        }
        
        .badge-petugas {
            background: #3498db;
            color: white;
        }
        
        .badge-active {
            background: #2ecc71;
            color: white;
        }
        
        .badge-inactive {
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
        
        .stat-card.admin {
            border-top: 4px solid #e74c3c;
        }
        
        .stat-card.petugas {
            border-top: 4px solid #3498db;
        }
        
        .stat-card.total {
            border-top: 4px solid #2ecc71;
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
        
        .confirm-delete {
            background: #fff3cd;
            color: #856404;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 10px;
            display: none;
        }
        
        .confirm-delete.show {
            display: block;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-users"></i> Manajemen User</h1>
            
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total User</h3>
                <div class="value"><?php echo $total_data; ?></div>
            </div>
            <div class="stat-card admin">
                <h3>Administrator</h3>
                <div class="value"><?php echo $stats['admin'] ?? 0; ?></div>
            </div>
            <div class="stat-card petugas">
                <h3>Petugas</h3>
                <div class="value"><?php echo $stats['petugas'] ?? 0; ?></div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Cari User</label>
                    <input type="text" id="search" name="search" class="form-control" 
                           placeholder="Cari berdasarkan nama atau username..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <label for="role">Filter Role</label>
                    <select id="role" name="role" class="form-control">
                        <option value="">Semua Role</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="petugas" <?php echo $role_filter === 'petugas' ? 'selected' : ''; ?>>Petugas</option>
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
        
        <!-- User Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar User (<?php echo $total_data; ?> user)</h3>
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
                                <th>Nama Lengkap</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Tanggal Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?php echo $row['id_user']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['nama_lengkap']); ?></strong>
                                    <?php if ($row['id_user'] == $user['id']): ?>
                                        <span style="color: #3498db; font-size: 12px;">(Anda)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $row['role']; ?>">
                                        <i class="fas fa-<?php echo $row['role'] === 'admin' ? 'user-tie' : 'user-shield'; ?>"></i>
                                        <?php echo ucfirst($row['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $row['status_aktif'] ? 'badge-active' : 'badge-inactive'; ?>">
                                        <?php echo $row['status_aktif'] ? 'Aktif' : 'Nonaktif'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit.php?id=<?php echo $row['id_user']; ?>" 
                                           class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($row['id_user'] != $user['id']): ?>
                                        <button onclick="confirmDelete(<?php echo $row['id_user']; ?>, '<?php echo htmlspecialchars($row['nama_lengkap']); ?>')" 
                                                class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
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
                            <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&role=<?php echo $role_filter; ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&role=<?php echo $role_filter; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&role=<?php echo $role_filter; ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-users" style="font-size: 60px; margin-bottom: 20px; opacity: 0.3;"></i>
                        <h3>Tidak ada data user</h3>
                        <p>Belum ada user yang terdaftar dalam sistem.</p>
                        <a href="create.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-user-plus"></i> Tambah User Pertama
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
                <i class="fas fa-user-plus"></i> Tambah User Baru
            </a>
        </div>
    </div>
    
   <script>
    // Confirm delete function with dependency check
    function confirmDelete(userId, userName) {
        // Cek dependensi terlebih dahulu
        fetch(`check_dependencies.php?id=${userId}`)
            .then(response => response.json())
            .then(data => {
                let message = `Apakah Anda yakin ingin menghapus user "${userName}"?\n\n`;
                
                if (data.dependencies && data.dependencies.length > 0) {
                    message += `⚠️ PERINGATAN: User ini memiliki data terkait:\n`;
                    data.dependencies.forEach(dep => {
                        message += `- ${dep.label}: ${dep.count} data\n`;
                    });
                    message += `\nData tersebut akan DIHAPUS SEMUA jika Anda melanjutkan!\n\n`;
                }
                
                message += `Tindakan ini tidak dapat dibatalkan!\n\n`;
                message += `Apakah Anda yakin ingin melanjutkan?`;
                
                if (confirm(message)) {
                    window.location.href = `delete.php?id=${userId}`;
                }
            })
            .catch(error => {
                // Fallback jika fetch gagal
                if (confirm(`Apakah Anda yakin ingin menghapus user "${userName}"?\n\nTindakan ini tidak dapat dibatalkan!`)) {
                    window.location.href = `delete.php?id=${userId}`;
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
    
    // Export to CSV (optional feature)
    function exportToCSV() {
        const table = document.querySelector('.table');
        const rows = table.querySelectorAll('tr');
        const csv = [];
        
        rows.forEach(row => {
            const rowData = [];
            const cols = row.querySelectorAll('td, th');
            cols.forEach(col => {
                rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
            });
            csv.push(rowData.join(','));
        });
        
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'users_export.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
</script>
</body>
</html>