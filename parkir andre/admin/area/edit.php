<?php
// admin/area/edit.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID area tidak valid");
    exit();
}

$id_area = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data area yang akan diedit
$query = "SELECT *, 
          (kapasitas - terisi) as tersedia,
          ROUND((terisi / kapasitas) * 100, 2) as persentase
          FROM tb_area_parkir 
          WHERE id_area = '$id_area' 
          LIMIT 1";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    header("Location: index.php?error=Area tidak ditemukan");
    exit();
}

$area_data = mysqli_fetch_assoc($result);

// Cek apakah area digunakan dalam transaksi aktif
$query_check = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area = '$id_area' AND status = 'masuk'";
$result_check = mysqli_query($conn, $query_check);
$check_data = mysqli_fetch_assoc($result_check);
$has_active_transactions = $check_data['total'] > 0;

// Cek total transaksi (semua status)
$query_total = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area = '$id_area'";
$result_total = mysqli_query($conn, $query_total);
$total_transactions = mysqli_fetch_assoc($result_total)['total'];

$error = '';
$success = '';

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_area = trim($_POST['nama_area']);
    $kapasitas = trim($_POST['kapasitas']);
    
    // Validasi
    $errors = [];
    
    if (empty($nama_area)) {
        $errors[] = "Nama area harus diisi";
    } else {
        // Cek nama area sudah ada atau belum (kecuali untuk area ini)
        $check_query = "SELECT id_area FROM tb_area_parkir WHERE nama_area = '" . mysqli_real_escape_string($conn, $nama_area) . "' AND id_area != '$id_area'";
        $result_check = mysqli_query($conn, $check_query);
        if (mysqli_num_rows($result_check) > 0) {
            $errors[] = "Nama area sudah ada";
        }
    }
    
    if (empty($kapasitas)) {
        $errors[] = "Kapasitas harus diisi";
    } elseif (!is_numeric($kapasitas)) {
        $errors[] = "Kapasitas harus berupa angka";
    } elseif ($kapasitas <= 0) {
        $errors[] = "Kapasitas harus lebih dari 0";
    } elseif ($kapasitas > 1000) {
        $errors[] = "Kapasitas maksimal 1000 slot";
    }
    
    // Validasi khusus: kapasitas baru tidak boleh kurang dari jumlah terisi
    if ($kapasitas < $area_data['terisi']) {
        $errors[] = "Kapasitas baru tidak boleh kurang dari jumlah kendaraan yang sedang parkir (" . $area_data['terisi'] . " slot)";
    }
    
    // Jika tidak ada error, update ke database
    if (empty($errors)) {
        // Escape data
        $nama_area = mysqli_real_escape_string($conn, $nama_area);
        $kapasitas = mysqli_real_escape_string($conn, $kapasitas);
        
        // Get old data for logging
        $old_nama = $area_data['nama_area'];
        $old_kapasitas = $area_data['kapasitas'];
        $old_terisi = $area_data['terisi'];
        
        $query = "UPDATE tb_area_parkir SET 
                 nama_area = '$nama_area',
                 kapasitas = '$kapasitas'
                 WHERE id_area = '$id_area'";
        
        if (mysqli_query($conn, $query)) {
            // Log aktivitas
            $aktivitas = "Mengedit area parkir: $old_nama ($old_kapasitas slot, $old_terisi terisi) → $nama_area ($kapasitas slot)";
            $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                        VALUES ('{$user['id']}', '$aktivitas', NOW())";
            mysqli_query($conn, $logQuery);
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=Area parkir berhasil diperbarui!");
            exit();
        } else {
            $error = "Gagal memperbarui area parkir: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
    
    // Update data yang ditampilkan dengan input baru
    $area_data['nama_area'] = $_POST['nama_area'];
    $area_data['kapasitas'] = $_POST['kapasitas'];
}

// Get existing areas for suggestions (excluding current one)
$query_existing = "SELECT DISTINCT nama_area FROM tb_area_parkir WHERE id_area != '$id_area' ORDER BY nama_area";
$result_existing = mysqli_query($conn, $query_existing);
$existing_areas = [];
while ($row = mysqli_fetch_assoc($result_existing)) {
    $existing_areas[] = $row['nama_area'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Area Parkir - Admin</title>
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
        
        .area-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .area-info h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .area-details {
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
        
        .usage-info {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 0 6px 6px 0;
            margin-bottom: 20px;
            color: #856404;
        }
        
        .usage-info ul {
            margin-top: 10px;
            padding-left: 20px;
        }
        
        .capacity-warning {
            background: #f8d7da;
            border-left: 4px solid #e74c3c;
            padding: 15px;
            border-radius: 0 6px 6px 0;
            margin-bottom: 20px;
            color: #721c24;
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
        
        .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon .icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
        
        .input-with-icon .form-control {
            padding-left: 40px;
        }
        
        .suggestions {
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin-top: 15px;
            display: none;
        }
        
        .suggestions.show {
            display: block;
        }
        
        .suggestions h4 {
            color: #495057;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .suggestions-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .suggestion-tag {
            background: white;
            border: 1px solid #3498db;
            color: #3498db;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .suggestion-tag:hover {
            background: #3498db;
            color: white;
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
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 500;
            margin-left: 5px;
        }
        
        .status-available {
            background: #d4edda;
            color: #155724;
        }
        
        .status-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-full {
            background: #f8d7da;
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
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
            <h1><i class="fas fa-parking"></i> Edit Area Parkir</h1>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <!-- Area Info -->
        <div class="area-info">
            <h3><i class="fas fa-info-circle"></i> Informasi Area Saat Ini</h3>
            <div class="area-details">
                <div class="detail-item">
                    <span class="detail-label">ID Area</span>
                    <span class="detail-value">#<?php echo $area_data['id_area']; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Tanggal Dibuat</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($area_data['created_at'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Total Transaksi</span>
                    <span class="detail-value"><?php echo $total_transactions; ?> transaksi</span>
                </div>
            </div>
        </div>
        
        <!-- Usage Warning -->
        <?php if ($has_active_transactions): ?>
            <div class="alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>PERHATIAN:</strong> Area ini sedang digunakan oleh <?php echo $check_data['total']; ?> kendaraan yang masih parkir.
                <ul>
                    <li>Kapasitas baru tidak boleh kurang dari jumlah kendaraan yang sedang parkir</li>
                    <li>Perubahan kapasitas akan mempengaruhi ketersediaan slot</li>
                </ul>
            </div>
        <?php endif; ?>
        
        <!-- Capacity Warning -->
        <div class="capacity-warning">
            <i class="fas fa-exclamation-circle"></i>
            <strong>Batasan Pengeditan:</strong>
            <ul>
                <li>Kapasitas minimum: <?php echo $area_data['terisi']; ?> slot (sesuai dengan kendaraan yang sedang parkir)</li>
                <li>Jika mengurangi kapasitas, pastikan ada cukup slot untuk kendaraan yang sedang parkir</li>
                <li>Meningkatkan kapasitas akan menambah slot tersedia</li>
            </ul>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <div class="card">
            <form method="POST" action="" id="editAreaForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_area" class="required">Nama Area Parkir</label>
                        <div class="input-with-icon">
                            <i class="fas fa-parking icon"></i>
                            <input type="text" id="nama_area" name="nama_area" 
                                   class="form-control" 
                                   placeholder="Contoh: Area A, Lantai 1, Outdoor, dll."
                                   value="<?php echo htmlspecialchars($area_data['nama_area']); ?>"
                                   required
                                   oninput="showSuggestions()">
                        </div>
                        <div class="error-message" id="nama_area_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="kapasitas" class="required">Kapasitas (slot)</label>
                        <div class="input-with-icon">
                            <i class="fas fa-car icon"></i>
                            <input type="number" id="kapasitas" name="kapasitas" 
                                   class="form-control" 
                                   placeholder="Jumlah slot parkir"
                                   min="<?php echo $area_data['terisi']; ?>"
                                   max="1000"
                                   step="1"
                                   value="<?php echo htmlspecialchars($area_data['kapasitas']); ?>"
                                   required
                                   oninput="updatePreview()">
                        </div>
                        <div class="error-message" id="kapasitas_error"></div>
                        <small style="color: #666; font-size: 12px;">
                            Minimum: <?php echo $area_data['terisi']; ?> slot (sesuai kendaraan parkir)
                        </small>
                    </div>
                </div>
                
                <!-- Suggestions -->
                <?php if (!empty($existing_areas)): ?>
                <div class="suggestions" id="suggestions">
                    <h4>Nama area lain yang sudah ada:</h4>
                    <div class="suggestions-list">
                        <?php foreach ($existing_areas as $area): ?>
                            <span class="suggestion-tag" onclick="selectSuggestion('<?php echo htmlspecialchars($area); ?>')">
                                <?php echo htmlspecialchars($area); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Current Status -->
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 20px;">
                    <h4 style="color: #495057; margin-bottom: 10px;">Status Saat Ini:</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">
                        <div style="text-align: center;">
                            <div style="font-size: 12px; color: #666;">Kapasitas</div>
                            <div style="font-size: 18px; font-weight: bold; color: #2c3e50;">
                                <?php echo number_format($area_data['kapasitas'], 0, ',', '.'); ?> slot
                            </div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 12px; color: #666;">Terisi</div>
                            <div style="font-size: 18px; font-weight: bold; color: #e74c3c;">
                                <?php echo number_format($area_data['terisi'], 0, ',', '.'); ?> slot
                            </div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 12px; color: #666;">Tersedia</div>
                            <div style="font-size: 18px; font-weight: bold; color: #2ecc71;">
                                <?php echo number_format($area_data['tersedia'], 0, ',', '.'); ?> slot
                            </div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 12px; color: #666;">Persentase</div>
                            <div style="font-size: 18px; font-weight: bold; color: #f39c12;">
                                <?php echo $area_data['persentase']; ?>%
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Preview -->
                <div class="preview-box" id="previewBox">
                    <h3><i class="fas fa-eye"></i> Preview Area Baru</h3>
                    <div class="preview-item">
                        <span class="preview-label">Nama Area:</span>
                        <span class="preview-value" id="previewNama"><?php echo htmlspecialchars($area_data['nama_area']); ?></span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Kapasitas Baru:</span>
                        <span class="preview-value" id="previewKapasitas"><?php echo number_format($area_data['kapasitas'], 0, ',', '.'); ?> slot</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Perubahan Kapasitas:</span>
                        <span class="preview-value" id="previewPerubahan">0 slot</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Slot Tersedia Baru:</span>
                        <span class="preview-value" id="previewTersedia"><?php echo number_format($area_data['tersedia'], 0, ',', '.'); ?> slot</span>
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
        // Show suggestions based on input
        function showSuggestions() {
            const input = document.getElementById('nama_area');
            const suggestions = document.getElementById('suggestions');
            
            if (suggestions && input.value.length > 0) {
                suggestions.classList.add('show');
            } else if (suggestions) {
                suggestions.classList.remove('show');
            }
            
            updatePreview();
        }
        
        // Select suggestion
        function selectSuggestion(area) {
            document.getElementById('nama_area').value = area;
            document.getElementById('suggestions').classList.remove('show');
            updatePreview();
        }
        
        // Update preview
        function updatePreview() {
            const nama = document.getElementById('nama_area').value;
            const kapasitasBaru = parseInt(document.getElementById('kapasitas').value) || 0;
            const kapasitasLama = <?php echo $area_data['kapasitas']; ?>;
            const terisi = <?php echo $area_data['terisi']; ?>;
            
            const perubahan = kapasitasBaru - kapasitasLama;
            const tersediaBaru = kapasitasBaru - terisi;
            
            document.getElementById('previewNama').textContent = nama;
            document.getElementById('previewKapasitas').textContent = kapasitasBaru.toLocaleString('id-ID') + ' slot';
            
            // Perubahan kapasitas
            const perubahanElement = document.getElementById('previewPerubahan');
            if (perubahan > 0) {
                perubahanElement.innerHTML = `
                    <span style="color: #2ecc71;">+${perubahan.toLocaleString('id-ID')} slot</span>
                    <span class="status-badge status-available">TAMBAH</span>
                `;
            } else if (perubahan < 0) {
                perubahanElement.innerHTML = `
                    <span style="color: #e74c3c;">${perubahan.toLocaleString('id-ID')} slot</span>
                    <span class="status-badge status-full">KURANG</span>
                `;
            } else {
                perubahanElement.innerHTML = `
                    <span style="color: #666;">Tidak ada perubahan</span>
                `;
            }
            
            // Tersedia baru
            const tersediaElement = document.getElementById('previewTersedia');
            tersediaElement.textContent = tersediaBaru.toLocaleString('id-ID') + ' slot';
            
            if (tersediaBaru <= 0) {
                tersediaElement.innerHTML += ' <span class="status-badge status-full">PENUH</span>';
            } else if (tersediaBaru <= (kapasitasBaru * 0.2)) {
                tersediaElement.innerHTML += ' <span class="status-badge status-warning">HAMPIR PENUH</span>';
            } else {
                tersediaElement.innerHTML += ' <span class="status-badge status-available">TERSEDIA</span>';
            }
        }
        
        // Form validation
        document.getElementById('editAreaForm').addEventListener('submit', function(e) {
            let valid = true;
            const errors = {};
            
            // Clear previous errors
            document.querySelectorAll('.error-message').forEach(el => {
                el.textContent = '';
                el.style.display = 'none';
            });
            document.querySelectorAll('.form-control.error').forEach(el => {
                el.classList.remove('error');
            });
            
            // Validate nama area
            const nama = document.getElementById('nama_area').value.trim();
            if (!nama) {
                errors.nama_area = 'Nama area harus diisi';
                valid = false;
            }
            
            // Validate kapasitas
            const kapasitas = document.getElementById('kapasitas').value;
            const minKapasitas = <?php echo $area_data['terisi']; ?>;
            
            if (!kapasitas) {
                errors.kapasitas = 'Kapasitas harus diisi';
                valid = false;
            } else if (isNaN(kapasitas) || parseInt(kapasitas) <= 0) {
                errors.kapasitas = 'Kapasitas harus berupa angka dan lebih dari 0';
                valid = false;
            } else if (parseInt(kapasitas) > 1000) {
                errors.kapasitas = 'Kapasitas maksimal 1000 slot';
                valid = false;
            } else if (parseInt(kapasitas) < minKapasitas) {
                errors.kapasitas = 'Kapasitas tidak boleh kurang dari ' + minKapasitas + ' slot (kendaraan sedang parkir)';
                valid = false;
            }
            
            // Display errors
            Object.keys(errors).forEach(key => {
                const errorElement = document.getElementById(key + '_error');
                const inputElement = document.getElementById(key);
                
                if (errorElement && inputElement) {
                    errorElement.textContent = errors[key];
                    errorElement.style.display = 'block';
                    inputElement.classList.add('error');
                }
            });
            
            if (!valid) {
                e.preventDefault();
            }
        });
        
        // Auto focus first field
        document.getElementById('nama_area').focus();
        
        // Initialize preview
        updatePreview();
    </script>
</body>
</html>