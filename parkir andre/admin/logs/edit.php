<?php
// admin/logs/edit.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Check permissions
if ($user['role'] !== 'admin') {
    header('Location: index.php?error=Anda tidak memiliki akses');
    exit();
}

// Check if id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?error=ID log tidak valid');
    exit();
}

$log_id = (int)$_GET['id'];

// Get log data
$query = "SELECT l.*, u.nama_lengkap, u.username 
          FROM tb_log_activity l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          WHERE l.id_log = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $log_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$log = mysqli_fetch_assoc($result);

if (!$log) {
    header('Location: index.php?error=Log tidak ditemukan');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_type = mysqli_real_escape_string($conn, $_POST['activity_type']);
    $activity_description = mysqli_real_escape_string($conn, $_POST['activity_description']);
    $ip_address = mysqli_real_escape_string($conn, $_POST['ip_address']);
    
    // Update log
    $update_query = "UPDATE tb_log_activity 
                     SET activity_type = ?, 
                         activity_description = ?, 
                         ip_address = ?
                     WHERE id_log = ?";
    
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($stmt, "sssi", $activity_type, $activity_description, $ip_address, $log_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Log the update activity
        logActivity('update', 'Memperbarui log aktivitas ID: ' . $log_id, [
            'old_type' => $log['activity_type'],
            'new_type' => $activity_type
        ]);
        
        header('Location: index.php?success=Log berhasil diperbarui');
        exit();
    } else {
        header('Location: edit.php?id=' . $log_id . '&error=Gagal memperbarui log');
        exit();
    }
}

// Get activity types
$types_query = "SELECT DISTINCT activity_type FROM tb_log_activity 
                WHERE activity_type IS NOT NULL AND activity_type != '' 
                ORDER BY activity_type";
$types_result = mysqli_query($conn, $types_query);
$activity_types = [];
while ($row = mysqli_fetch_assoc($types_result)) {
    $activity_types[] = $row['activity_type'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Log Aktivitas - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #f39c12 0%, #d35400 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-content {
            flex: 1;
        }
        
        .header h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 5px;
        }
        
        .header-info {
            display: flex;
            gap: 20px;
            font-size: 13px;
            opacity: 0.9;
        }
        
        .back-btn {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 6px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateX(-5px);
        }
        
        .form-container {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .info-box {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .info-item {
            text-align: center;
        }
        
        .info-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 14px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 14px;
        }
        
        .required::after {
            content: " *";
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background: #f8f9fa;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #f39c12;
            background: white;
            box-shadow: 0 0 0 3px rgba(243, 156, 18, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
            font-family: monospace;
            font-size: 13px;
        }
        
        .form-help {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            flex: 1;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .readonly-field {
            background: #f8f9fa;
            border-color: #ddd;
            color: #666;
            cursor: not-allowed;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1><i class="fas fa-edit"></i> Edit Log Aktivitas</h1>
                <div class="header-info">
                    <span><i class="fas fa-hashtag"></i> ID: <?php echo $log['id_log']; ?></span>
                    <span><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?></span>
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($log['nama_lengkap'] ?: 'Unknown'); ?></span>
                </div>
            </div>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <div class="form-container">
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
            
            <div class="info-box">
                <div class="info-item">
                    <div class="info-label">User Agent</div>
                    <div class="info-value" style="font-size: 12px; font-family: monospace;">
                        <?php echo htmlspecialchars(substr($log['user_agent'] ?: 'N/A', 0, 50)); ?>...
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">IP Address</div>
                    <div class="info-value"><?php echo $log['ip_address'] ?: 'N/A'; ?></div>
                </div>
            </div>
            
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Perhatian!</strong> Hanya edit informasi log jika benar-benar diperlukan. 
                    Perubahan akan dicatat dalam log sistem.
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="activity_type" class="required">Jenis Aktivitas</label>
                    <select id="activity_type" name="activity_type" class="form-control" required>
                        <option value="">Pilih Jenis Aktivitas</option>
                        <?php foreach ($activity_types as $type): ?>
                            <option value="<?php echo $type; ?>" <?php echo $log['activity_type'] == $type ? 'selected' : ''; ?>>
                                <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if (!empty($log['activity_type']) && !in_array($log['activity_type'], $activity_types)): ?>
                            <option value="<?php echo $log['activity_type']; ?>" selected>
                                <?php echo ucfirst(str_replace('_', ' ', $log['activity_type'])); ?> (Custom)
                            </option>
                        <?php endif; ?>
                    </select>
                    <div class="form-help">
                        <i class="fas fa-info-circle"></i>
                        Pilih jenis aktivitas yang sesuai
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="activity_description" class="required">Deskripsi Aktivitas</label>
                    <textarea id="activity_description" name="activity_description" 
                              class="form-control" required><?php echo htmlspecialchars($log['activity_description'] ?: $log['aktivitas']); ?></textarea>
                    <div class="form-help">
                        <i class="fas fa-info-circle"></i>
                        Deskripsi lengkap aktivitas yang dilakukan
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="ip_address">IP Address</label>
                    <input type="text" id="ip_address" name="ip_address" 
                           class="form-control"
                           value="<?php echo htmlspecialchars($log['ip_address']); ?>"
                           placeholder="Contoh: 192.168.1.1">
                    <div class="form-help">
                        <i class="fas fa-info-circle"></i>
                        Alamat IP pengguna (format IPv4 atau IPv6)
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Informasi User</label>
                    <input type="text" class="form-control readonly-field" readonly
                           value="<?php echo htmlspecialchars($log['nama_lengkap'] ?: 'Unknown'); ?> (<?php echo $log['username'] ?: 'N/A'; ?>)">
                </div>
                
                <div class="form-group">
                    <label>Waktu Aktivitas</label>
                    <input type="text" class="form-control readonly-field" readonly
                           value="<?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>">
                </div>
                
                <div class="btn-group">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const activityType = document.getElementById('activity_type').value;
            const activityDesc = document.getElementById('activity_description').value;
            
            if (!activityType) {
                alert('Jenis aktivitas harus dipilih!');
                e.preventDefault();
                return;
            }
            
            if (!activityDesc.trim()) {
                alert('Deskripsi aktivitas harus diisi!');
                e.preventDefault();
                return;
            }
            
            if (!confirm('Apakah Anda yakin ingin menyimpan perubahan pada log ini?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>