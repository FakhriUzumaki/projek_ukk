<?php
// admin/tarif/create.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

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
    } else {
        // Cek jenis kendaraan sudah ada atau belum
        $check_query = "SELECT id_tarif FROM tb_tarif WHERE jenis_kendaraan = '" . mysqli_real_escape_string($conn, $jenis_kendaraan) . "'";
        $result_check = mysqli_query($conn, $check_query);
        if (mysqli_num_rows($result_check) > 0) {
            $errors[] = "Jenis kendaraan " . $jenis_kendaraan . " sudah ada";
        }
    }
    
    if (empty($tarif_per_jam)) {
        $errors[] = "Tarif per jam harus diisi";
    } elseif (!is_numeric($tarif_per_jam)) {
        $errors[] = "Tarif harus berupa angka";
    } elseif ($tarif_per_jam <= 0) {
        $errors[] = "Tarif harus lebih dari 0";
    }
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        // Escape data
        $jenis_kendaraan = mysqli_real_escape_string($conn, $jenis_kendaraan);
        $tarif_per_jam = mysqli_real_escape_string($conn, $tarif_per_jam);
        
        $query = "INSERT INTO tb_tarif (jenis_kendaraan, tarif_per_jam) 
                 VALUES ('$jenis_kendaraan', '$tarif_per_jam')";
        
        if (mysqli_query($conn, $query)) {
            $new_tarif_id = mysqli_insert_id($conn);
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=Tarif untuk " . urlencode($jenis_kendaraan) . " berhasil ditambahkan!");
            exit();
        } else {
            $error = "Gagal menyimpan tarif: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Tarif Parkir - Admin</title>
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
        
        @media (max-width: 768px) {
            .type-selector {
                flex-direction: column;
            }
            
            .container {
                padding: 10px;
            }
        }
        
        .info-icon {
            color: #3498db;
            margin-right: 5px;
        }
        
        .tarif-note {
            background: #f0f7ff;
            padding: 12px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 13px;
            color: #2c3e50;
            border-left: 3px solid #3498db;
        }
        
        .info-card {
            background: #e8f4fc;
            border-left: 4px solid #3498db;
        }
        
        .info-card h3 {
            color: #2980b9;
            margin-bottom: 10px;
        }
        
        .info-card ul {
            color: #666;
            padding-left: 20px;
        }
        
        .warning-card {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
        }
        
        .warning-card h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .warning-card ul {
            color: #856404;
            padding-left: 20px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-money-bill-wave"></i> Tambah Tarif Parkir Baru</h1>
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
            <form method="POST" action="" id="createTarifForm">
                <div class="form-group">
                    <label class="required">Jenis Kendaraan</label>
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
                               step="500"
                               value="<?php echo isset($_POST['tarif_per_jam']) ? htmlspecialchars($_POST['tarif_per_jam']) : ''; ?>"
                               required
                               oninput="updatePreview()"
                               style="padding-left: 40px;">
                    </div>
                    <div class="error-message" id="tarif_per_jam_error"></div>
                    <div class="format-example" style="font-size: 12px; color: #666; margin-top: 5px;">
                        <i class="fas fa-info-circle info-icon"></i> Masukkan dalam Rupiah (Rp), contoh: 2000, 5000, 10000
                    </div>
                </div>
                
                <!-- Preview -->
                <div class="preview-box" id="previewBox">
                    <h3><i class="fas fa-eye"></i> Preview Tarif</h3>
                    <div class="preview-item">
                        <span class="preview-label"><i class="fas fa-tag"></i> Jenis Kendaraan:</span>
                        <span class="preview-value" id="previewJenis">-</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label"><i class="fas fa-clock"></i> Tarif per Jam:</span>
                        <span class="preview-value" id="previewTarifJam">Rp 0</span>
                    </div>
                    <div class="preview-item">
                        <span class="preview-label"><i class="fas fa-calendar-day"></i> Tarif per Hari (24 Jam):</span>
                        <span class="preview-value" id="previewTarifHari">Rp 0</span>
                    </div>
                    <div class="tarif-note">
                        <i class="fas fa-calculator"></i> <strong>Cara Perhitungan:</strong><br>
                        Biaya parkir = <span id="contohJam">1</span> jam × <span id="contohTarif">0</span> = <strong id="contohTotal">Rp 0</strong>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Tarif
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Info Box -->
        <div class="card info-card">
            <h3>
                <i class="fas fa-info-circle"></i> Informasi Penting
            </h3>
            <ul>
                <li>Jenis kendaraan hanya ada 2: <strong>Roda Dua</strong> dan <strong>Roda Empat</strong></li>
                <li>Tarif per jam akan digunakan untuk menghitung biaya parkir</li>
                <li>Sistem menggunakan pembulatan ke atas per jam</li>
                <li>Contoh: Durasi 1 jam 30 menit = 2 jam × tarif per jam</li>
                <li>Pastikan tarif sesuai dengan kebijakan parkir setempat</li>
            </ul>
        </div>
        
        <!-- Contoh Tarif -->
        <div class="card warning-card">
            <h3>
                <i class="fas fa-lightbulb"></i> Rekomendasi Tarif Standar
            </h3>
            <ul>
                <li><strong>Roda Dua (Motor)</strong> : Rp 2.000 - Rp 3.000 per jam</li>
                <li><strong>Roda Empat (Mobil)</strong> : Rp 5.000 - Rp 7.000 per jam</li>
            </ul>
            <p style="margin-top: 10px;"><small><i class="fas fa-info-circle"></i> Sesuaikan dengan kebijakan parkir setempat</small></p>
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
            
            document.getElementById('previewJenis').textContent = jenis || '-';
            document.getElementById('previewTarifJam').textContent = formatRupiah(tarifPerJam);
            document.getElementById('previewTarifHari').textContent = formatRupiah(tarifPerHari);
            
            // Update contoh perhitungan
            document.getElementById('contohTarif').textContent = formatRupiah(tarifPerJam);
            document.getElementById('contohTotal').innerHTML = formatRupiah(tarifPerJam);
        }
        
        function formatRupiah(amount) {
            if (amount === 0) return 'Rp 0';
            return 'Rp ' + amount.toLocaleString('id-ID');
        }
        
        document.getElementById('createTarifForm').addEventListener('submit', function(e) {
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
                errors.jenis_kendaraan = 'Jenis kendaraan harus dipilih (Roda Dua atau Roda Empat)';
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
            } else if (parseFloat(tarif) < 1000) {
                if (!confirm('Tarif Rp ' + formatRupiah(parseFloat(tarif)) + ' per jam sangat rendah. Apakah Anda yakin?')) {
                    valid = false;
                }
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