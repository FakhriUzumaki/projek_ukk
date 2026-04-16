<?php
// admin/kendaraan/create.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = mysqli_real_escape_string($conn, $_POST['plat_nomor']);
    $jenis_kendaraan = mysqli_real_escape_string($conn, $_POST['jenis_kendaraan']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // DEBUG: Cek apakah user data valid
    if (!$user || !isset($user['id_user'])) {
        header('Location: index.php?error=User tidak valid atau belum login');
        exit();
    }
    
    $id_user = $user['id_user'];
    
    // Check if plat nomor already exists
    $check_query = "SELECT id_kendaraan FROM tb_kendaraan WHERE plat_nomor = '$plat_nomor'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        header('Location: index.php?error=Plat nomor sudah terdaftar');
        exit();
    }
    
    // DEBUG: Cek apakah user ID ada di tabel user
    $check_user_query = "SELECT id_user FROM tb_user WHERE id_user = $id_user";
    $check_user_result = mysqli_query($conn, $check_user_query);
    
    if (mysqli_num_rows($check_user_result) === 0) {
        header('Location: index.php?error=User ID tidak valid di database');
        exit();
    }
    
    // Insert new kendaraan
    $query = "INSERT INTO tb_kendaraan (plat_nomor, jenis_kendaraan, keterangan, id_user, created_at) 
              VALUES ('$plat_nomor', '$jenis_kendaraan', '$keterangan', '$id_user', NOW())";
    
    if (mysqli_query($conn, $query)) {
        $id_kendaraan = mysqli_insert_id($conn);
        header('Location: detail.php?id=' . $id_kendaraan . '&success=Kendaraan berhasil ditambahkan');
        exit();
    } else {
        $error_message = mysqli_error($conn);
        error_log("Error tambah kendaraan: " . $error_message);
        header('Location: index.php?error=Gagal menambahkan kendaraan: ' . urlencode($error_message));
        exit();
    }
}

// Get list of jenis kendaraan from existing data for suggestions
$query_jenis = "SELECT DISTINCT jenis_kendaraan FROM tb_kendaraan ORDER BY jenis_kendaraan";
$result_jenis = mysqli_query($conn, $query_jenis);
$jenis_suggestions = [];
while ($row = mysqli_fetch_assoc($result_jenis)) {
    $jenis_suggestions[] = $row['jenis_kendaraan'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kendaraan - Admin</title>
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
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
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
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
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
            flex: 1;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .plate-preview {
            font-family: monospace;
            font-size: 20px;
            font-weight: bold;
            text-align: center;
            padding: 15px;
            background: #2c3e50;
            color: white;
            border-radius: 8px;
            margin-bottom: 20px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .form-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-top: 20px;
        }
        
        .quick-btn {
            padding: 10px;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }
        
        .quick-btn:hover {
            border-color: #3498db;
            background: #f0f8ff;
        }
        
        .quick-btn.active {
            border-color: #3498db;
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .user-info {
            background: #e8f4fc;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .info-card {
            background: #f0f7ff;
            border: 1px solid #bbdefb;
            border-radius: 6px;
            padding: 12px 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1976d2;
        }
        
        .info-card i {
            font-size: 18px;
        }
        
        .type-selector {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        
        .type-option {
            flex: 1;
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
            background: white;
        }
        
        .type-option:hover {
            border-color: #3498db;
            background: #f0f8ff;
        }
        
        .type-option.selected {
            border-color: #3498db;
            background: #e3f2fd;
        }
        
        .type-option i {
            font-size: 48px;
            margin-bottom: 10px;
            display: block;
        }
        
        .type-option .type-label {
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .type-option .type-desc {
            font-size: 12px;
            color: #666;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-plus-circle"></i> Tambah Kendaraan Baru</h1>
            <a href="index.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <div class="form-container">
            <div class="user-info">
                <i class="fas fa-user"></i>
                <span>Petugas: <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong></span>
            </div>
            
            <div class="info-card">
                <i class="fas fa-info-circle"></i>
                <span>Isi data kendaraan dengan lengkap. Field bertanda <span style="color: #e74c3c;">*</span> wajib diisi.</span>
            </div>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="kendaraanForm">
                <!-- Plat Nomor Section -->
                <div class="form-section">
                    <h3><i class="fas fa-id-card"></i> Informasi Plat Nomor</h3>
                    <div class="plate-preview" id="platePreview">
                        [Plat Nomor akan muncul di sini]
                    </div>
                    <div class="form-group">
                        <label for="plat_nomor" class="required">Plat Nomor</label>
                        <input type="text" id="plat_nomor" name="plat_nomor" 
                               class="form-control" required 
                               placeholder="Contoh: B 1234 XYZ" 
                               maxlength="15"
                               oninput="updatePlatePreview()">
                        <div class="form-help">
                            <i class="fas fa-info-circle"></i>
                            Masukkan plat nomor sesuai format resmi
                        </div>
                    </div>
                    
                    <div class="quick-actions">
                        <div class="quick-btn" onclick="formatPlate('B', this)">
                            <div style="font-weight: bold;">B (Jakarta)</div>
                        </div>
                        <div class="quick-btn" onclick="formatPlate('D', this)">
                            <div style="font-weight: bold;">D (Bandung)</div>
                        </div>
                        <div class="quick-btn" onclick="formatPlate('F', this)">
                            <div style="font-weight: bold;">F (Bogor)</div>
                        </div>
                        <div class="quick-btn" onclick="formatPlate('Z', this)">
                            <div style="font-weight: bold;">Z (Luar Kota)</div>
                        </div>
                    </div>
                </div>
                
                <!-- Jenis Kendaraan Section -->
                <div class="form-section">
                    <h3><i class="fas fa-car"></i> Jenis Kendaraan</h3>
                    <div class="form-group">
                        <label class="required">Pilih Jenis Kendaraan</label>
                        <input type="hidden" id="jenis_kendaraan" name="jenis_kendaraan" value="">
                        
                        <div class="type-selector">
                            <div class="type-option" onclick="selectType('Roda Dua')">
                                <i class="fas fa-motorcycle"></i>
                                <div class="type-label">Roda Dua</div>
                                <div class="type-desc">Sepeda Motor, Skuter</div>
                            </div>
                            <div class="type-option" onclick="selectType('Roda Empat')">
                                <i class="fas fa-car"></i>
                                <div class="type-label">Roda Empat</div>
                                <div class="type-desc">Mobil, SUV, Minibus</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Keterangan -->
                <div class="form-section">
                    <h3><i class="fas fa-sticky-note"></i> Keterangan Tambahan</h3>
                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" 
                                  class="form-control"
                                  placeholder="Catatan khusus atau identifikasi lainnya (opsional)"></textarea>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='index.php'">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Kendaraan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function formatPlate(prefix, element) {
            const platInput = document.getElementById('plat_nomor');
            platInput.value = prefix + ' ';
            
            document.querySelectorAll('.quick-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            element.classList.add('active');
            
            updatePlatePreview();
            platInput.focus();
        }
        
        function updatePlatePreview() {
            const platInput = document.getElementById('plat_nomor');
            const preview = document.getElementById('platePreview');
            preview.textContent = platInput.value || '[Plat Nomor akan muncul di sini]';
        }
        
        function selectType(type) {
            document.getElementById('jenis_kendaraan').value = type;
            
            document.querySelectorAll('.type-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            if (type === 'Roda Dua') {
                document.querySelectorAll('.type-option')[0].classList.add('selected');
            } else if (type === 'Roda Empat') {
                document.querySelectorAll('.type-option')[1].classList.add('selected');
            }
        }
        
        document.getElementById('kendaraanForm').addEventListener('submit', function(e) {
            const platNomor = document.getElementById('plat_nomor').value.trim();
            const jenis = document.getElementById('jenis_kendaraan').value.trim();
            
            if (!platNomor) {
                alert('Plat nomor harus diisi!');
                e.preventDefault();
                return;
            }
            
            if (!jenis) {
                alert('Jenis kendaraan harus dipilih (Roda Dua atau Roda Empat)!');
                e.preventDefault();
                return;
            }
            
            document.getElementById('plat_nomor').value = platNomor.replace(/\s+/g, ' ').toUpperCase();
            
            return confirm('Apakah Anda yakin ingin menyimpan data kendaraan ini?');
        });
        
        updatePlatePreview();
        document.getElementById('plat_nomor').focus();
        
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>