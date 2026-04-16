<?php
// admin/ajax/get_log_details.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID log tidak valid');
}

$log_id = (int)$_GET['id'];

// Query untuk mengambil detail log
$query = "SELECT 
            l.*,
            u.nama_lengkap,
            u.username,
            u.email,
            u.role,
            u.status as user_status
          FROM tb_log_activity l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          WHERE l.id_log = ?";
          
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $log_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    // Tentukan badge class berdasarkan activity type
    $badge_class = 'badge-unknown';
    $activity_type = $row['activity_type'] ?: 'unknown';
    $badge_text = ucfirst(str_replace('_', ' ', $activity_type));
    
    if (strpos($activity_type, 'login') !== false) {
        $badge_class = 'badge-login';
    } elseif (strpos($activity_type, 'logout') !== false) {
        $badge_class = 'badge-logout';
    } elseif (strpos($activity_type, 'create') !== false) {
        $badge_class = 'badge-create';
    } elseif (strpos($activity_type, 'update') !== false) {
        $badge_class = 'badge-update';
    } elseif (strpos($activity_type, 'delete') !== false) {
        $badge_class = 'badge-delete';
    } elseif (strpos($activity_type, 'access') !== false) {
        $badge_class = 'badge-access';
    } elseif (strpos($activity_type, 'error') !== false) {
        $badge_class = 'badge-error';
    } elseif (strpos($activity_type, 'system') !== false) {
        $badge_class = 'badge-system';
    }
    
    // Gunakan kolom yang tersedia (support kedua nama kolom)
    $activity_desc = $row['activity_description'] ?: $row['aktivitas'];
    
    // Parse additional data jika ada
    $additional_data = null;
    if (strpos($activity_desc, '| Data:') !== false) {
        $parts = explode('| Data:', $activity_desc);
        $activity_desc = trim($parts[0]);
        if (isset($parts[1])) {
            $additional_data = trim($parts[1]);
            // Coba decode JSON
            $decoded = json_decode($additional_data, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $additional_data = $decoded;
            }
        }
    }
    
    // Format waktu
    $created_at = date('d/m/Y H:i:s', strtotime($row['created_at']));
    
    // Info user
    $user_name = !empty($row['nama_lengkap']) ? $row['nama_lengkap'] : 'Unknown User';
    $username = !empty($row['username']) ? $row['username'] : 'N/A';
    $user_role = !empty($row['role']) ? $row['role'] : 'N/A';
    $user_status = !empty($row['user_status']) ? $row['user_status'] : 'N/A';
    
    // IP Address
    $ip_address = !empty($row['ip_address']) ? $row['ip_address'] : 'N/A';
    
    // User Agent
    $user_agent = !empty($row['user_agent']) ? $row['user_agent'] : 'N/A';
    ?>
    
    <div class="detail-grid">
        <div class="detail-section">
            <h4>Informasi Log</h4>
            <div class="detail-row">
                <span class="detail-label">ID Log:</span>
                <span class="detail-value">#<?php echo $row['id_log']; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Waktu:</span>
                <span class="detail-value"><?php echo $created_at; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Jenis Aktivitas:</span>
                <span class="detail-value">
                    <span style="padding: 3px 8px; border-radius: 12px; background: #3498db; color: white; font-size: 11px;">
                        <?php echo $badge_text; ?>
                    </span>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">IP Address:</span>
                <span class="detail-value">
                    <code style="background: #2c3e50; color: white; padding: 2px 6px; border-radius: 3px;">
                        <?php echo $ip_address; ?>
                    </code>
                </span>
            </div>
        </div>
        
        <div class="detail-section">
            <h4>Informasi User</h4>
            <div class="detail-row">
                <span class="detail-label">Nama:</span>
                <span class="detail-value"><?php echo htmlspecialchars($user_name); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Username:</span>
                <span class="detail-value"><?php echo $username; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Role:</span>
                <span class="detail-value"><?php echo $user_role; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value">
                    <span style="color: <?php echo $user_status === 'aktif' ? '#2ecc71' : '#e74c3c'; ?>;">
                        <?php echo ucfirst($user_status); ?>
                    </span>
                </span>
            </div>
        </div>
    </div>
    
    <div class="detail-section">
        <h4>Deskripsi Aktivitas</h4>
        <div style="background: #e8f4fc; padding: 15px; border-radius: 5px; margin-top: 10px;">
            <?php echo nl2br(htmlspecialchars($activity_desc)); ?>
        </div>
    </div>
    
    <?php if ($additional_data): ?>
    <div class="detail-section">
        <h4>Data Tambahan</h4>
        <pre><?php 
        if (is_array($additional_data)) {
            echo htmlspecialchars(json_encode($additional_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            echo htmlspecialchars($additional_data);
        }
        ?></pre>
    </div>
    <?php endif; ?>
    
    <div class="detail-section">
        <h4>Informasi Browser/Device</h4>
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px; font-family: monospace; font-size: 12px;">
            <?php echo htmlspecialchars($user_agent); ?>
        </div>
    </div>
    
    <div style="background: #e8f4fc; padding: 15px; border-radius: 5px; margin-top: 20px; border-left: 4px solid #3498db;">
        <small>
            <i class="fas fa-info-circle"></i> 
            <strong>Catatan:</strong> Log ini digunakan untuk audit trail dan monitoring aktivitas sistem.
        </small>
    </div>
    
    <?php
} else {
    echo '<div style="text-align: center; padding: 40px; color: #666;">';
    echo '<i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 15px;"></i>';
    echo '<h4>Log Tidak Ditemukan</h4>';
    echo '<p>Data log dengan ID tersebut tidak ditemukan dalam database.</p>';
    echo '</div>';
}
?>