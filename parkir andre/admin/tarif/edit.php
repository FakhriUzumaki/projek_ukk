<?php
// admin/tarif/edit.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID tarif tidak valid");
    exit();
}

$id_tarif = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data tarif yang akan diedit
$query = "SELECT * FROM tb_tarif WHERE id_tarif = '$id_tarif' LIMIT 1";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    header("Location: index.php?error=Tarif tidak ditemukan");
    exit();
}

$tarif_data = mysqli_fetch_assoc($result);

// Cek apakah tarif digunakan dalam transaksi
$query_check = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_tarif = '$id_tarif'";
$result_check = mysqli_query($conn, $query_check);
$check_data = mysqli_fetch_assoc($result_check);
$is_used = $check_data['total'] > 0;

$error = '';
$success = '';

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis_kendaraan = trim($_POST['jenis_kendaraan']);
    $tarif_per_jam = trim($_POST['tarif_per_jam']);
    
    // Validasi
    $errors = [];
    
    if (empty($jenis_kendaraan)) {
        $errors[] = "Jenis kendaraan harus diisi";
    } elseif (!in_array($jenis_kendaraan, ['Roda Dua', 'Roda Empat'])) {
        $errors[] = "Jenis kendaraan harus Roda Dua atau Roda Empat";
    }
    
    if (empty($tarif_per_jam)) {
        $errors[] = "Tarif per jam harus diisi";
    } elseif (!is_numeric($tarif_per_jam)) {
        $errors[] = "Tarif harus berupa angka";
    } elseif ($tarif_per_jam <= 0) {
        $errors[] = "Tarif harus lebih dari 0";
    }
    
    // Jika tidak ada error, update ke database
    if (empty($errors)) {
        // Escape data
        $jenis_kendaraan = mysqli_real_escape_string($conn, $jenis_kendaraan);
        $tarif_per_jam = mysqli_real_escape_string($conn, $tarif_per_jam);
        
        // Get old data for logging
        $old_jenis = $tarif_data['jenis_kendaraan'];
        $old_tarif = $tarif_data['tarif_per_jam'];
        
        $query = "UPDATE tb_tarif SET 
                 jenis_kendaraan = '$jenis_kendaraan',
                 tarif_per_jam = '$tarif_per_jam'
                 WHERE id_tarif = '$id_tarif'";
        
        if (mysqli_query($conn, $query)) {
            // Log aktivitas
            $aktivitas = "Mengedit tarif: $old_jenis (Rp " . number_format($old_tarif, 0, ',', '.') . 
                        ") → $jenis_kendaraan (Rp " . number_format($tarif_per_jam, 0, ',', '.') . ")";
            $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                        VALUES ('{$user['id']}', '$aktivitas', NOW())";
            mysqli_query($conn, $logQuery);
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=Tarif berhasil diperbarui!");
            exit();
        } else {
            $error = "Gagal memperbarui tarif: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
    
    // Update data yang ditampilkan dengan input baru
    $tarif_data['jenis_kendaraan'] = $_POST['jenis_kendaraan'];
    $tarif_data['tarif_per_jam'] = $_POST['tarif_per_jam'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tarif Parkir - Admin</title>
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
            max-width: 800px;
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
            font-size: 24px;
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
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .tarif-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .tarif-info h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tarif-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        
        .detail-label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-weight: 500;
            color: #2c3e50;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group label.required::after {
            content: ' *';
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .form-control.error {
            border-color: #e74c3c;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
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
        
        .preview-box {
            background: #e8f4fc;
            border: 1px solid #3498db;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            text-align: center;
        }
        
        .preview-box h3 {
            color: #2980b9;
            margin-bottom: 15px;
        }
        
        .preview-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 10px;
            background: white;
            border-radius: 5px;
        }
        
        .preview-label {
            color: #666;
        }
        
        .preview-value {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .usage-info {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 0 6px 6px 0;
            margin-bottom: 20px;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .type-selector {
                flex-direction: column;
            }
            
            .container {
                padding: 10px;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-money-bill-wave"></i> Edit Tarif Parkir</h1>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <!-- Usage Warning -->
        <?php if ($is_used): ?>
            <div class="alert-warning" style="padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>PERHATIAN:</strong> Tarif ini sedang digunakan dalam <?php echo $check_data['total']; ?> transaksi.
                Perubahan tarif hanya akan mempengaruhi transaksi baru, bukan transaksi yang sudah ada.
            </div>
        <?php endif; ?>
        
        <!-- Tarif Info -->
        <div class="tarif-info">
            <h3><i class="fas fa-info-circle"></i> Informasi Tarif Saat Ini</h3>
            <div class="tarif-details">
                <div class="detail-item">
                    <span class="detail-label">ID Tarif</span>
                    <span class="detail-value">#<?php echo $tarif_data['id_tarif']; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Tanggal Dibuat</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($tarif_data['created_at'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Digunakan dalam Transaksi</span>
                    <span class="detail-value"><?php echo $check_data['total']; ?> transaksi</span>
                </div>
            </div>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <div class="card">
            <form method="POST" action="" id="editTarifForm">
                <div class="form-group">
                    <label class="required">Jenis Kendaraan</label>
                    <input type="hidden" id="jenis_kendaraan" name="jenis_kendaraan" value="<?php echo htmlspecialchars($tarif_data['jenis_kendaraan']); ?>">
                    
                    <div class="type-selector">
                        <div class="type-option <?php echo $tarif_data['jenis_kendaraan'] == 'Roda Dua' ? 'selected' : ''; ?>" onclick="selectType('Roda Dua')">
                            <i class="fas fa-motorcycle"></i>
                            <div class="type-label">Roda Dua</div>
                            <div class="type-desc">Sepeda Motor, Skuter</div>
                        </div>
                        <div class="type-option <?php echo $tarif_data['jenis_kendaraan'] == 'Roda Empat' ? 'selected' : ''; ?>" onclick="selectType('Roda Empat')">
                            <i class="fas fa-car"></i>
                            <div class="type-label">Roda Empat</div>
                            <div class="type-desc">Mobil, SUV, Minibus</div>
                        </div>
                    </div>
                    <div class="error-message" id="jenis_kendaraan_error"></div>
                </div>
                
                <div class="form-group">
                    <label for="tarif_per_jam" class="required">Tarif per Jam</label>
                    <div style="position: relative;">
                        <i class="fas fa-money-bill" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #666;"></i>
                        <input type="number" id="tarif_per_jam" name="tarif_per_jam" 
                               class="form-control" 
                               placeholder="Masukkan tarif per jam"
                               min="0"
                               step="100"
                               value="<?php echo htmlspecialchars($tarif_data['tarif_per_jam']); ?>"
                               required
                               oninput="updatePreview()"
                               style="padding-left: 40px;">
                    </div>
                    <div class="error-message" id="tarif_per_jam_error"></div>
                </div>
                
                <div class="form-group">
                    <label>Perubahan Tarif</label>
                    <div style="padding: 10px; background: #f8f9fa; border-radius: 6px;">
                        <?php 
                        $old_tarif = $tarif_data['tarif_per_jam'];
                        $new_tarif = isset($_POST['tarif_per_jam']) ? $_POST['tarif_per_jam'] : $old_tarif;
                        $selisih = $new_tarif - $old_tarif;
                        $persentase = $old_tarif > 0 ? ($selisih / $old_tarif) * 100 : 0;
                        ?>
                        <div id="changeInfo">
                            <?php if ($selisih != 0): ?>
                                <span style="color: <?php echo $selisih > 0 ? '#e74c3c' : '#2ecc71'; ?>;">
                                    <?php echo $selisih > 0 ? '↑ Naik' : '↓ Turun'; ?> 
                                    Rp <?php echo number_format(abs($selisih), 0, ',', '.'); ?>
                                    (<?php echo number_format(abs($persentase), 1); ?>%)
                                </span>
                            <?php else: ?>
                                <span style="color: #666;">Tidak ada perubahan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Preview -->
                <div class="preview-box">
                    <h3><i class="fas fa-eye"></i> Preview Tarif Baru</h3>
                    <div class="preview-item">
                        <span class="preview-label">Jenis Kendaraan:</span>
                        <span class="preview-value" id="previewJenis"><?php echo htmlspecialchars($tarif_data['jenis_kendaraan']); ?></span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Tarif per Jam:</span>
                        <span class="preview-value" id="previewTarifJam">Rp <?php echo number_format($tarif_data['tarif_per_jam'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Tarif per Hari (24 Jam):</span>
                        <span class="preview-value" id="previewTarifHari">Rp <?php echo number_format($tarif_data['tarif_per_jam'] * 24, 0, ',', '.'); ?></span>
                    </div>
                </div>
                
                <div class="form-actions">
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
            
            updatePreview();
        }
        
        function updatePreview() {
            const jenis = document.getElementById('jenis_kendaraan').value;
            const tarifPerJam = parseFloat(document.getElementById('tarif_per_jam').value) || 0;
            const tarifPerHari = tarifPerJam * 24;
            
            document.getElementById('previewJenis').textContent = jenis;
            document.getElementById('previewTarifJam').textContent = formatRupiah(tarifPerJam);
            document.getElementById('previewTarifHari').textContent = formatRupiah(tarifPerHari);
            
            updateChangeInfo();
        }
        
        function updateChangeInfo() {
            const oldTarif = <?php echo $tarif_data['tarif_per_jam']; ?>;
            const newTarif = parseFloat(document.getElementById('tarif_per_jam').value) || 0;
            const selisih = newTarif - oldTarif;
            const persentase = oldTarif > 0 ? (selisih / oldTarif) * 100 : 0;
            
            const changeInfo = document.getElementById('changeInfo');
            
            if (selisih !== 0) {
                changeInfo.innerHTML = `
                    <span style="color: ${selisih > 0 ? '#e74c3c' : '#2ecc71'};">
                        ${selisih > 0 ? '↑ Naik' : '↓ Turun'} 
                        Rp ${Math.abs(selisih).toLocaleString('id-ID')}
                        (${Math.abs(persentase).toFixed(1)}%)
                    </span>
                `;
            } else {
                changeInfo.innerHTML = '<span style="color: #666;">Tidak ada perubahan</span>';
            }
        }
        
        function formatRupiah(amount) {
            return 'Rp ' + amount.toLocaleString('id-ID');
        }
        
        document.getElementById('editTarifForm').addEventListener('submit', function(e) {
            let valid = true;
            const errors = {};
            
            document.querySelectorAll('.error-message').forEach(el => {
                el.textContent = '';
                el.style.display = 'none';
            });
            document.querySelectorAll('.form-control.error').forEach(el => {
                el.classList.remove('error');
            });
            
            const jenis = document.getElementById('jenis_kendaraan').value.trim();
            if (!jenis) {
                errors.jenis_kendaraan = 'Jenis kendaraan harus dipilih';
                valid = false;
            } else if (jenis !== 'Roda Dua' && jenis !== 'Roda Empat') {
                errors.jenis_kendaraan = 'Jenis kendaraan harus Roda Dua atau Roda Empat';
                valid = false;
            }
            
            const tarif = document.getElementById('tarif_per_jam').value;
            if (!tarif) {
                errors.tarif_per_jam = 'Tarif per jam harus diisi';
                valid = false;
            } else if (isNaN(tarif) || parseFloat(tarif) <= 0) {
                errors.tarif_per_jam = 'Tarif harus berupa angka dan lebih dari 0';
                valid = false;
            }
            
            Object.keys(errors).forEach(key => {
                const errorElement = document.getElementById(key + '_error');
                const inputElement = document.getElementById(key);
                
                if (errorElement) {
                    errorElement.textContent = errors[key];
                    errorElement.style.display = 'block';
                }
                if (inputElement && key === 'tarif_per_jam') {
                    inputElement.classList.add('error');
                }
            });
            
            if (!valid) {
                e.preventDefault();
            }
        });
        
        updatePreview();
    </script>
</body>
</html>