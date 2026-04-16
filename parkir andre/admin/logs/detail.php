<?php
// admin/logs/detail.php
session_start();
require_once '../../koneksi.php';

// Cek login dan role admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$id_log = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_log == 0) {
    header('Location: index.php');
    exit();
}

// Ambil detail log aktivitas
$query = "SELECT l.*, u.nama_lengkap, u.username, u.role 
          FROM tb_log_aktivitas l
          LEFT JOIN tb_user u ON l.id_user = u.id_user
          WHERE l.id_log = '$id_log'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: index.php');
    exit();
}

$log = mysqli_fetch_assoc($result);

// Ambil log sebelumnya
$prevQuery = "SELECT id_log, waktu_aktivitas, aktivitas 
              FROM tb_log_aktivitas 
              WHERE id_log < '$id_log' 
              ORDER BY id_log DESC 
              LIMIT 1";
$prevResult = mysqli_query($conn, $prevQuery);
$prevLog = mysqli_fetch_assoc($prevResult);

// Ambil log setelahnya
$nextQuery = "SELECT id_log, waktu_aktivitas, aktivitas 
              FROM tb_log_aktivitas 
              WHERE id_log > '$id_log' 
              ORDER BY id_log ASC 
              LIMIT 1";
$nextResult = mysqli_query($conn, $nextQuery);
$nextLog = mysqli_fetch_assoc($nextResult);

// Fungsi untuk mendapatkan warna berdasarkan aktivitas
function getActivityColor($aktivitas) {
    $aktivitas = strtolower($aktivitas);
    if (strpos($aktivitas, 'login') !== false) {
        return ['bg' => '#27ae60', 'icon' => 'fa-sign-in-alt', 'label' => 'Login'];
    } elseif (strpos($aktivitas, 'logout') !== false) {
        return ['bg' => '#7f8c8d', 'icon' => 'fa-sign-out-alt', 'label' => 'Logout'];
    } elseif (strpos($aktivitas, 'tambah') !== false || strpos($aktivitas, 'menambah') !== false) {
        return ['bg' => '#3498db', 'icon' => 'fa-plus-circle', 'label' => 'Tambah Data'];
    } elseif (strpos($aktivitas, 'edit') !== false || strpos($aktivitas, 'mengedit') !== false) {
        return ['bg' => '#f39c12', 'icon' => 'fa-edit', 'label' => 'Edit Data'];
    } elseif (strpos($aktivitas, 'hapus') !== false || strpos($aktivitas, 'menghapus') !== false) {
        return ['bg' => '#e74c3c', 'icon' => 'fa-trash', 'label' => 'Hapus Data'];
    } elseif (strpos($aktivitas, 'parkir') !== false) {
        return ['bg' => '#9b59b6', 'icon' => 'fa-parking', 'label' => 'Parkir'];
    } elseif (strpos($aktivitas, 'bayar') !== false) {
        return ['bg' => '#f1c40f', 'icon' => 'fa-money-bill', 'label' => 'Pembayaran'];
    } else {
        return ['bg' => '#95a5a6', 'icon' => 'fa-history', 'label' => 'Aktivitas'];
    }
}

$activityInfo = getActivityColor($log['aktivitas']);

// Parse aktivitas untuk mendapatkan detail
function parseActivityDetails($aktivitas) {
    $details = [];
    
    // Deteksi jenis aktivitas
    if (strpos($aktivitas, 'Login') !== false) {
        $details['jenis'] = 'Login';
        $details['icon'] = 'fa-sign-in-alt';
    } elseif (strpos($aktivitas, 'Logout') !== false) {
        $details['jenis'] = 'Logout';
        $details['icon'] = 'fa-sign-out-alt';
    } elseif (strpos($aktivitas, 'Menambah') !== false || strpos($aktivitas, 'menambah') !== false) {
        $details['jenis'] = 'Menambah';
        $details['icon'] = 'fa-plus-circle';
    } elseif (strpos($aktivitas, 'Mengedit') !== false || strpos($aktivitas, 'mengedit') !== false) {
        $details['jenis'] = 'Mengedit';
        $details['icon'] = 'fa-edit';
    } elseif (strpos($aktivitas, 'Menghapus') !== false || strpos($aktivitas, 'menghapus') !== false) {
        $details['jenis'] = 'Menghapus';
        $details['icon'] = 'fa-trash';
    } elseif (strpos($aktivitas, 'Parkir') !== false) {
        $details['jenis'] = 'Parkir';
        $details['icon'] = 'fa-parking';
    } else {
        $details['jenis'] = 'Aktivitas';
        $details['icon'] = 'fa-history';
    }
    
    // Ekstrak informasi tambahan
    if (preg_match('/:?\s*(.+)/', $aktivitas, $matches)) {
        $details['deskripsi'] = trim($matches[1]);
    } else {
        $details['deskripsi'] = $aktivitas;
    }
    
    return $details;
}

$activityDetails = parseActivityDetails($log['aktivitas']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Log Aktivitas - Admin</title>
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
            min-height: 100vh;
            padding: 30px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        /* Card Utama */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 30px;
        }

        /* Navigation */
        .nav-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-nav {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-nav:hover {
            background: rgba(255,255,255,0.3);
        }

        .btn-nav.disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            margin-bottom: 20px;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            transform: translateX(-5px);
        }

        /* Status Banner */
        .status-banner {
            background: <?= $activityInfo['bg'] ?>;
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .status-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .status-text {
            flex: 1;
        }

        .status-text h2 {
            font-size: 18px;
            margin-bottom: 5px;
            opacity: 0.9;
        }

        .status-text .aktivitas {
            font-size: 20px;
            font-weight: bold;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #3498db;
        }

        .info-item.full-width {
            grid-column: span 2;
        }

        .info-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            word-break: break-word;
        }

        .info-value small {
            font-size: 14px;
            font-weight: normal;
            color: #7f8c8d;
        }

        /* User Card */
        .user-card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            color: white;
            margin-bottom: 25px;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .user-info h3 {
            font-size: 16px;
            margin-bottom: 5px;
            opacity: 0.9;
        }

        .user-info .nama {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* Timeline */
        .timeline {
            margin-top: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .timeline h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .timeline-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .timeline-item {
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .timeline-item.prev {
            border-left: 4px solid #f39c12;
        }

        .timeline-item.next {
            border-left: 4px solid #3498db;
        }

        .timeline-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .timeline-aktivitas {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 14px;
        }

        .timeline-waktu {
            font-size: 12px;
            color: #95a5a6;
        }

        .empty-timeline {
            text-align: center;
            padding: 20px;
            color: #95a5a6;
            font-style: italic;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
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
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        /* Metadata */
        .metadata {
            display: flex;
            gap: 15px;
            margin-top: 15px;
            color: #7f8c8d;
            font-size: 13px;
        }

        .metadata i {
            margin-right: 5px;
        }

        /* Print Styles */
        @media print {
            .btn-back, .nav-buttons, .action-buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Tombol Kembali -->
        <a href="index.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Log
        </a>

        <!-- Card Utama -->
        <div class="card">
            <div class="card-header">
                <h1>
                    <i class="fas fa-history"></i>
                    Detail Log Aktivitas #<?= $id_log ?>
                </h1>
                
                <!-- Navigasi Previous/Next -->
                <div class="nav-buttons">
                    <?php if ($prevLog): ?>
                    <a href="detail.php?id=<?= $prevLog['id_log'] ?>" class="btn-nav" title="Log Sebelumnya">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <?php else: ?>
                    <span class="btn-nav disabled">
                        <i class="fas fa-chevron-left"></i> Previous
                    </span>
                    <?php endif; ?>
                    
                    <?php if ($nextLog): ?>
                    <a href="detail.php?id=<?= $nextLog['id_log'] ?>" class="btn-nav" title="Log Selanjutnya">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php else: ?>
                    <span class="btn-nav disabled">
                        Next <i class="fas fa-chevron-right"></i>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body">
                <!-- Status Banner -->
                <div class="status-banner">
                    <div class="status-icon">
                        <i class="fas <?= $activityInfo['icon'] ?>"></i>
                    </div>
                    <div class="status-text">
                        <h2>Jenis Aktivitas</h2>
                        <div class="aktivitas"><?= $activityInfo['label'] ?></div>
                    </div>
                </div>

                <!-- Informasi User -->
                <div class="user-card">
                    <div class="user-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="user-info">
                        <h3>User</h3>
                        <div class="nama"><?= htmlspecialchars($log['nama_lengkap'] ?: 'System') ?></div>
                        <div>
                            <span class="role-badge">
                                <i class="fas <?= $log['role'] == 'admin' ? 'fa-crown' : 'fa-user' ?>"></i>
                                <?= ucfirst($log['role'] ?? 'Unknown') ?>
                            </span>
                            <span style="margin-left: 10px; opacity: 0.8;">
                                @<?= htmlspecialchars($log['username'] ?: 'system') ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Grid Informasi -->
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">ID Log</div>
                        <div class="info-value">#<?= str_pad($log['id_log'], 5, '0', STR_PAD_LEFT) ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">ID User</div>
                        <div class="info-value">
                            <?= $log['id_user'] ? '#' . str_pad($log['id_user'], 3, '0', STR_PAD_LEFT) : '-' ?>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Waktu Aktivitas</div>
                        <div class="info-value">
                            <?= date('d F Y', strtotime($log['waktu_aktivitas'])) ?><br>
                            <small><?= date('H:i:s', strtotime($log['waktu_aktivitas'])) ?> WIB</small>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">Hari</div>
                        <div class="info-value">
                            <?php 
                            $hari = date('l', strtotime($log['waktu_aktivitas']));
                            $hariIndo = [
                                'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu',
                                'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
                                'Sunday' => 'Minggu'
                            ];
                            echo $hariIndo[$hari] ?? $hari;
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Detail Aktivitas Lengkap -->
                <div class="info-item full-width" style="margin-bottom: 20px;">
                    <div class="info-label">Deskripsi Aktivitas</div>
                    <div class="info-value" style="font-size: 20px; line-height: 1.5;">
                        <?= htmlspecialchars($log['aktivitas']) ?>
                    </div>
                </div>

                <!-- Metadata Tambahan -->
                <div class="metadata">
                    <span><i class="fas fa-clock"></i> Dicatat pada sistem</span>
                    <span><i class="fas fa-database"></i> Tabel: tb_log_aktivitas</span>
                    <span><i class="fas fa-hashtag"></i> Record ke-<?= $log['id_log'] ?></span>
                </div>

                <!-- Timeline Log Sebelum dan Sesudah -->
                <div class="timeline">
                    <h3>
                        <i class="fas fa-timeline"></i>
                        Timeline Aktivitas
                    </h3>
                    
                    <div class="timeline-grid">
                        <!-- Log Sebelumnya -->
                        <div class="timeline-item prev">
                            <div class="timeline-label">
                                <i class="fas fa-arrow-up"></i> Log Sebelumnya
                            </div>
                            <?php if ($prevLog): ?>
                                <div class="timeline-aktivitas">
                                    <?= htmlspecialchars(substr($prevLog['aktivitas'], 0, 50)) ?>...
                                </div>
                                <div class="timeline-waktu">
                                    <i class="far fa-clock"></i> <?= date('d/m/Y H:i:s', strtotime($prevLog['waktu_aktivitas'])) ?>
                                </div>
                                <a href="detail.php?id=<?= $prevLog['id_log'] ?>" style="margin-top: 10px; display: inline-block; font-size: 12px; color: #3498db;">
                                    Lihat Detail <i class="fas fa-arrow-right"></i>
                                </a>
                            <?php else: ?>
                                <div class="empty-timeline">
                                    <i class="fas fa-info-circle"></i> Ini adalah log pertama
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Log Selanjutnya -->
                        <div class="timeline-item next">
                            <div class="timeline-label">
                                <i class="fas fa-arrow-down"></i> Log Selanjutnya
                            </div>
                            <?php if ($nextLog): ?>
                                <div class="timeline-aktivitas">
                                    <?= htmlspecialchars(substr($nextLog['aktivitas'], 0, 50)) ?>...
                                </div>
                                <div class="timeline-waktu">
                                    <i class="far fa-clock"></i> <?= date('d/m/Y H:i:s', strtotime($nextLog['waktu_aktivitas'])) ?>
                                </div>
                                <a href="detail.php?id=<?= $nextLog['id_log'] ?>" style="margin-top: 10px; display: inline-block; font-size: 12px; color: #3498db;">
                                    Lihat Detail <i class="fas fa-arrow-right"></i>
                                </a>
                            <?php else: ?>
                                <div class="empty-timeline">
                                    <i class="fas fa-info-circle"></i> Ini adalah log terakhir
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Kembali ke Daftar
                    </a>
                    <a href="hapus.php?id=<?= $id_log ?>" class="btn btn-danger" 
                       onclick="return confirm('Hapus log ini?\n\nAktivitas: <?= htmlspecialchars($log['aktivitas']) ?>\n\nData yang dihapus tidak dapat dikembalikan!')">
                        <i class="fas fa-trash"></i> Hapus Log
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Cetak otomatis? (opsional)
        // window.onload = function() {
        //     // Uncomment untuk auto print
        //     // window.print();
        // };

        // Konfirmasi sebelum menghapus
        document.querySelectorAll('.btn-danger').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('PERINGATAN!\n\nAnda akan menghapus log aktivitas ini.\nData yang sudah dihapus tidak dapat dikembalikan.\n\nLanjutkan?')) {
                    e.preventDefault();
                }
            });
        });

        // Shortcut keyboard
        document.addEventListener('keydown', function(e) {
            // Left arrow untuk prev
            if (e.key === 'ArrowLeft' && <?= $prevLog ? 'true' : 'false' ?>) {
                window.location.href = 'detail.php?id=<?= $prevLog['id_log'] ?? 0 ?>';
            }
            // Right arrow untuk next
            if (e.key === 'ArrowRight' && <?= $nextLog ? 'true' : 'false' ?>) {
                window.location.href = 'detail.php?id=<?= $nextLog['id_log'] ?? 0 ?>';
            }
            // Ctrl+P untuk print
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>