<?php
// admin/area/create.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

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
        // Cek nama area sudah ada atau belum
        $check_query = "SELECT id_area FROM tb_area_parkir WHERE nama_area = '" . mysqli_real_escape_string($conn, $nama_area) . "'";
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
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        // Escape data
        $nama_area = mysqli_real_escape_string($conn, $nama_area);
        $kapasitas = mysqli_real_escape_string($conn, $kapasitas);
        
        $query = "INSERT INTO tb_area_parkir (nama_area, kapasitas, terisi) 
                 VALUES ('$nama_area', '$kapasitas', 0)";
        
        if (mysqli_query($conn, $query)) {
            $new_area_id = mysqli_insert_id($conn);
            
            // Log aktivitas
            $aktivitas = "Menambah area parkir baru: $nama_area (Kapasitas: $kapasitas slot)";
            $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                        VALUES ('{$user['id']}', '$aktivitas', NOW())";
            mysqli_query($conn, $logQuery);
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=Area parkir berhasil ditambahkan!");
            exit();
        } else {
            $error = "Gagal menyimpan area parkir: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get existing areas for suggestions
$query_existing = "SELECT DISTINCT nama_area FROM tb_area_parkir ORDER BY nama_area";
$result_existing = mysqli_query($conn, $query_existing);
$existing_areas = [];
while ($row = mysqli_fetch_assoc($result_existing)) {
    $existing_areas[] = $row['nama_area'];
}

// Get statistics for suggestions
$query_stats = "SELECT 
                AVG(kapasitas) as avg_kapasitas,
                MIN(kapasitas) as min_kapasitas,
                MAX(kapasitas) as max_kapasitas
                FROM tb_area_parkir";
$result_stats = mysqli_query($conn, $query_stats);
$kapasitas_stats = mysqli_fetch_assoc($result_stats);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Area Parkir - Admin</title>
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
        
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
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
        
        .capacity-recommendations {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .capacity-recommendations h4 {
            color: #856404;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .recommendation-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .capacity-preset {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .preset-btn {
            padding: 8px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .preset-btn:hover {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 10px;
            }
        }
        
        .format-example {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .stat-badge {
            display: inline-block;
            padding: 3px 8px;
            background: #e8f4fc;
            color: #2980b9;
            border-radius: 3px;
            font-size: 11px;
            margin-left: 5px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-parking"></i> Tambah Area Parkir Baru</h1>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <div class="card">
            <form method="POST" action="" id="createAreaForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_area" class="required">Nama Area Parkir</label>
                        <div class="input-with-icon">
                            <i class="fas fa-parking icon"></i>
                            <input type="text" id="nama_area" name="nama_area" 
                                   class="form-control" 
                                   placeholder="Contoh: Area A, Lantai 1, Outdoor, dll."
                                   value="<?php echo isset($_POST['nama_area']) ? htmlspecialchars($_POST['nama_area']) : ''; ?>"
                                   required
                                   oninput="showSuggestions()">
                        </div>
                        <div class="error-message" id="nama_area_error"></div>
                        <div class="format-example">
                            Contoh: Area A - Motor, Lantai 1 - Mobil, Area Truk, Parkir VIP
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="kapasitas" class="required">Kapasitas (slot)</label>
                        <div class="input-with-icon">
                            <i class="fas fa-car icon"></i>
                            <input type="number" id="kapasitas" name="kapasitas" 
                                   class="form-control" 
                                   placeholder="Jumlah slot parkir"
                                   min="1"
                                   max="1000"
                                   step="1"
                                   value="<?php echo isset($_POST['kapasitas']) ? htmlspecialchars($_POST['kapasitas']) : ''; ?>"
                                   required
                                   oninput="updatePreview()">
                        </div>
                        <div class="error-message" id="kapasitas_error"></div>
                    </div>
                </div>
                
                <!-- Suggestions -->
                <?php if (!empty($existing_areas)): ?>
                <div class="suggestions" id="suggestions">
                    <h4>Nama area yang sudah ada:</h4>
                    <div class="suggestions-list">
                        <?php foreach ($existing_areas as $area): ?>
                            <span class="suggestion-tag" onclick="selectSuggestion('<?php echo htmlspecialchars($area); ?>')">
                                <?php echo htmlspecialchars($area); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Capacity Recommendations -->
                <div class="capacity-recommendations">
                    <h4><i class="fas fa-lightbulb"></i> Rekomendasi Kapasitas</h4>
                    <div class="recommendation-item">
                        <span>Kapasitas Minimum:</span>
                        <span><?php echo number_format($kapasitas_stats['min_kapasitas'] ?? 10, 0, ',', '.'); ?> slot</span>
                    </div>
                    <div class="recommendation-item">
                        <span>Kapasitas Rata-rata:</span>
                        <span><?php echo number_format($kapasitas_stats['avg_kapasitas'] ?? 50, 0, ',', '.'); ?> slot</span>
                    </div>
                    <div class="recommendation-item">
                        <span>Kapasitas Maksimum:</span>
                        <span><?php echo number_format($kapasitas_stats['max_kapasitas'] ?? 100, 0, ',', '.'); ?> slot</span>
                    </div>
                    
                    <div class="capacity-preset">
                        <div class="preset-btn" onclick="setCapacity(10)">10 slot</div>
                        <div class="preset-btn" onclick="setCapacity(20)">20 slot</div>
                        <div class="preset-btn" onclick="setCapacity(50)">50 slot</div>
                        <div class="preset-btn" onclick="setCapacity(100)">100 slot</div>
                        <div class="preset-btn" onclick="setCapacity(200)">200 slot</div>
                    </div>
                </div>
                
                <!-- Preview -->
                <div class="preview-box" id="previewBox">
                    <h3><i class="fas fa-eye"></i> Preview Area Parkir</h3>
                    <div class="preview-item">
                        <span class="preview-label">Nama Area:</span>
                        <span class="preview-value" id="previewNama">-</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Kapasitas:</span>
                        <span class="preview-value" id="previewKapasitas">0 slot</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Status Awal:</span>
                        <span class="preview-value">
                            <span class="badge-available" style="padding: 3px 8px; border-radius: 3px; font-size: 12px;">
                                Kosong (0 slot terisi)
                            </span>
                        </span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label">Slot Tersedia:</span>
                        <span class="preview-value" id="previewTersedia">0 slot</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Area
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Info Box -->
        <div class="card" style="background: #e8f4fc; border-left: 4px solid #3498db;">
            <h3 style="color: #2980b9; margin-bottom: 10px;">
                <i class="fas fa-info-circle"></i> Informasi Penting
            </h3>
            <ul style="color: #666; padding-left: 20px;">
                <li>Nama area harus unik dan tidak boleh duplikat</li>
                <li>Kapasitas maksimal 1000 slot per area</li>
                <li>Area baru akan dimulai dengan status "Kosong" (0 slot terisi)</li>
                <li>Sistem akan otomatis mengurangi slot tersedia saat ada kendaraan masuk</li>
                <li>Pastikan kapasitas sesuai dengan ukuran fisik area parkir</li>
                <li>Gunakan nama yang deskriptif untuk memudahkan identifikasi</li>
            </ul>
        </div>
        
        <!-- Contoh Area -->
        <div class="card" style="background: #fff3cd; border-left: 4px solid #f39c12;">
            <h3 style="color: #856404; margin-bottom: 10px;">
                <i class="fas fa-lightbulb"></i> Contoh Penamaan Area
            </h3>
            <div style="color: #856404;">
                <p><strong>Pola penamaan yang baik:</strong></p>
                <ul style="padding-left: 20px;">
                    <li>Berdasarkan lokasi: <span class="stat-badge">Area A</span>, <span class="stat-badge">Lantai 1</span>, <span class="stat-badge">Parkir Utara</span></li>
                    <li>Berdasarkan jenis kendaraan: <span class="stat-badge">Area Motor</span>, <span class="stat-badge">Area Mobil</span>, <span class="stat-badge">Area Truk</span></li>
                    <li>Berdasarkan tipe parkir: <span class="stat-badge">Parkir Indoor</span>, <span class="stat-badge">Parkir Outdoor</span>, <span class="stat-badge">Parkir VIP</span></li>
                    <li>Kombinasi: <span class="stat-badge">Lantai 1 - Mobil</span>, <span class="stat-badge">Area A - Motor</span></li>
                </ul>
            </div>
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
        
        // Set capacity from preset
        function setCapacity(capacity) {
            document.getElementById('kapasitas').value = capacity;
            updatePreview();
        }
        
        // Update preview
        function updatePreview() {
            const nama = document.getElementById('nama_area').value;
            const kapasitas = parseInt(document.getElementById('kapasitas').value) || 0;
            
            document.getElementById('previewNama').textContent = nama || '-';
            document.getElementById('previewKapasitas').textContent = kapasitas.toLocaleString('id-ID') + ' slot';
            document.getElementById('previewTersedia').textContent = kapasitas.toLocaleString('id-ID') + ' slot';
        }
        
        // Form validation
        document.getElementById('createAreaForm').addEventListener('submit', function(e) {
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
            if (!kapasitas) {
                errors.kapasitas = 'Kapasitas harus diisi';
                valid = false;
            } else if (isNaN(kapasitas) || parseInt(kapasitas) <= 0) {
                errors.kapasitas = 'Kapasitas harus berupa angka dan lebih dari 0';
                valid = false;
            } else if (parseInt(kapasitas) > 1000) {
                errors.kapasitas = 'Kapasitas maksimal 1000 slot';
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