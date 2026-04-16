<?php
// admin/logs/ajax/get_log_details.php
require_once '../../includes/auth_check.php';
require_once '../../../koneksi.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID log tidak valid');
}

$log_id = (int)$_GET['id'];

// Get log details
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
    // Determine badge class
    $badge_class = 'badge-unknown';
    $activity_type = $row['activity_type'] ?: 'unknown';
    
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
    
    $activity_desc = $row['activity_description'] ?: $row['aktivitas'];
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
                <span class="detail-value"><?php echo date('d/m/Y H:i:s', strtotime($row['created_at'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Jenis:</span>
                <span class="detail-value">
                    <span style="padding: 3px 8px; border-radius: 12px; background: #3498db; color: white; font-size: 11px;">
                        <?php echo ucfirst(str_replace('_', ' ', $activity_type)); ?>
                    </span>
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">IP Address:</span>
                <span class="detail-value">
                    <code style="background: #2c3e50; color: white; padding: 2px 6px; border-radius: 3px;">
                        <?php echo $row['ip_address'] ?: 'N/A'; ?>
                    </code>
                </span>
            </div>
        </div>
        
        <div class="detail-section">
            <h4>Informasi User</h4>
            <div class="detail-row">
                <span class="detail-label">Nama:</span>
                <span class="detail-value"><?php echo htmlspecialchars($row['nama_lengkap'] ?: 'Unknown'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Username:</span>
                <span class="detail-value"><?php echo $row['username'] ?: 'N/A'; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Role:</span>
                <span class="detail-value"><?php echo $row['role'] ?: 'N/A'; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value">
                    <span style="color: <?php echo ($row['user_status'] ?? '') === 'aktif' ? '#2ecc71' : '#e74c3c'; ?>;">
                        <?php echo ucfirst($row['user_status'] ?? 'N/A'); ?>
                    </span>
                </span>
            </div>
        </div>
    </div>
    
    <div class="detail-section">
        <h4>Deskripsi Aktivitas</h4>
        <div style="background: #e8f4fc; padding: 15px; border-radius: 5px; margin-top: 10px; font-size: 13px; line-height: 1.5;">
            <?php echo nl2br(htmlspecialchars($activity_desc)); ?>
        </div>
    </div>
    
    <?php if (!empty($row['user_agent'])): ?>
    <div class="detail-section">
        <h4>Informasi Browser/Device</h4>
        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px; font-family: monospace; font-size: 12px; word-break: break-all;">
            <?php echo htmlspecialchars($row['user_agent']); ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php
} else {
    echo '<div style="text-align: center; padding: 40px; color: #666;">';
    echo '<i class="fas fa-exclamation-circle" style="font-size: 48px; margin-bottom: 15px;"></i>';
    echo '<h4>Log Tidak Ditemukan</h4>';
    echo '<p>Data log dengan ID tersebut tidak ditemukan dalam database.</p>';
    echo '</div>';
}
?>