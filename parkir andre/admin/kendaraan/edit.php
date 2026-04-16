<?php
// admin/kendaraan/edit.php - VERSI FINAL
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Ambil id_user dari session dengan aman
$id_user = $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? 0;

if ($id_user == 0) {
    // Jika tidak ada, coba ambil dari $user
    $id_user = $user['id_user'] ?? 0;
}

if ($id_user == 0) {
    die("Error: User ID tidak ditemukan. Silakan <a href='../login.php'>login ulang</a>.");
}

// Check if id is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?error=ID kendaraan tidak valid');
    exit();
}

$id_kendaraan = (int)$_GET['id'];

// Get existing kendaraan data
$query = "SELECT * FROM tb_kendaraan WHERE id_kendaraan = $id_kendaraan";
$result = mysqli_query($conn, $query);
$kendaraan = mysqli_fetch_assoc($result);

if (!$kendaraan) {
    header('Location: index.php?error=Kendaraan tidak ditemukan');
    exit();
}

// Handle form submission
$error = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = strtoupper(trim(mysqli_real_escape_string($conn, $_POST['plat_nomor'])));
    $jenis_kendaraan = mysqli_real_escape_string($conn, $_POST['jenis_kendaraan']);
    $warna = mysqli_real_escape_string($conn, $_POST['warna']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Validasi
    if (empty($plat_nomor)) {
        $errors[] = "Plat nomor harus diisi";
    }
    
    if (empty($jenis_kendaraan)) {
        $errors[] = "Jenis kendaraan harus diisi";
    }
    
    // Check if plat nomor already exists
    if (empty($errors)) {
        $check_query = "SELECT id_kendaraan FROM tb_kendaraan 
                        WHERE plat_nomor = '$plat_nomor' AND id_kendaraan != $id_kendaraan";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $errors[] = "Plat nomor sudah terdaftar untuk kendaraan lain";
        }
    }
    
    // If no errors, proceed with update
    if (empty($errors)) {
        $update_query = "UPDATE tb_kendaraan SET 
                        plat_nomor = '$plat_nomor',
                        jenis_kendaraan = '$jenis_kendaraan',
                        warna = '$warna',
                        keterangan = '$keterangan',
                        updated_at = NOW(),
                        id_user = $id_user
                        WHERE id_kendaraan = $id_kendaraan";
        
        if (mysqli_query($conn, $update_query)) {
            header('Location: index.php?success=Data kendaraan berhasil diperbarui');
            exit();
        } else {
            $error = "Gagal memperbarui data: " . mysqli_error($conn);
        }
    }
}

// Get list of jenis kendaraan
$query_jenis = "SELECT DISTINCT jenis_kendaraan FROM tb_kendaraan ORDER BY jenis_kendaraan";
$result_jenis = mysqli_query($conn, $query_jenis);
$jenis_suggestions = [];
if ($result_jenis) {
    while ($row = mysqli_fetch_assoc($result_jenis)) {
        $jenis_suggestions[] = $row['jenis_kendaraan'];
    }
}

// Get list of warna
$query_warna = "SELECT DISTINCT warna FROM tb_kendaraan WHERE warna IS NOT NULL AND warna != '' ORDER BY warna";
$result_warna = mysqli_query($conn, $query_warna);
$warna_suggestions = [];
if ($result_warna) {
    while ($row = mysqli_fetch_assoc($result_warna)) {
        $warna_suggestions[] = $row['warna'];
    }
}

// Get transaksi history count
$query_history = "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_kendaraan = $id_kendaraan";
$result_history = mysqli_query($conn, $query_history);
$history = $result_history ? mysqli_fetch_assoc($result_history) : ['total' => 0];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kendaraan - Admin</title>
    <style>
        /* (Sisipkan CSS dari sebelumnya di sini) */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }
        
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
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
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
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
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            flex: 1;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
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
        }
        
        .info-box {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 80px;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
            margin-right: 5px;
            margin-bottom: 5px;
            cursor: pointer;
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 5px;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1><i class="fas fa-edit"></i> Edit Data Kendaraan</h1>
                <a href="index.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
            
            <div class="form-container">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <ul style="margin-left: 20px;">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if ($history['total'] > 0): ?>
                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Perhatian!</strong> Kendaraan ini memiliki <?php echo $history['total']; ?> riwayat transaksi.
                </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <p><i class="fas fa-info-circle"></i> <strong>ID Kendaraan:</strong> <?php echo $kendaraan['id_kendaraan']; ?></p>
                    <p><i class="fas fa-calendar"></i> <strong>Dibuat:</strong> <?php echo date('d/m/Y H:i:s', strtotime($kendaraan['created_at'])); ?></p>
                </div>
                
                <form method="POST" action="">
                    <div class="plate-preview" id="platePreview">
                        <?php echo htmlspecialchars($kendaraan['plat_nomor']); ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="plat_nomor" class="required">Plat Nomor</label>
                        <input type="text" id="plat_nomor" name="plat_nomor" 
                               class="form-control" required 
                               value="<?php echo htmlspecialchars($kendaraan['plat_nomor']); ?>"
                               oninput="updatePlatePreview()">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="jenis_kendaraan" class="required">Jenis Kendaraan</label>
                            <input type="text" id="jenis_kendaraan" name="jenis_kendaraan" 
                                   class="form-control" required 
                                   value="<?php echo htmlspecialchars($kendaraan['jenis_kendaraan']); ?>"
                                   list="jenis_suggestions"
                                   placeholder="Motor, Mobil, Truk">
                            <datalist id="jenis_suggestions">
                                <?php foreach ($jenis_suggestions as $jenis): ?>
                                    <option value="<?php echo htmlspecialchars($jenis); ?>">
                                <?php endforeach; ?>
                            </datalist>
                            <div class="suggestions">
                                <small>Pilih cepat:</small>
                                <?php foreach ($jenis_suggestions as $jenis): ?>
                                    <span class="badge" onclick="setJenis('<?php echo htmlspecialchars($jenis); ?>')">
                                        <?php echo htmlspecialchars($jenis); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="warna">Warna</label>
                            <input type="text" id="warna" name="warna" 
                                   class="form-control" 
                                   value="<?php echo htmlspecialchars($kendaraan['warna']); ?>"
                                   list="warna_suggestions"
                                   placeholder="Hitam, Putih, Merah">
                            <datalist id="warna_suggestions">
                                <?php foreach ($warna_suggestions as $warna): ?>
                                    <option value="<?php echo htmlspecialchars($warna); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="keterangan">Keterangan</label>
                        <textarea id="keterangan" name="keterangan" 
                                  class="form-control"
                                  placeholder="Catatan tambahan"><?php echo htmlspecialchars($kendaraan['keterangan'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="btn-group">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function updatePlatePreview() {
            const platInput = document.getElementById('plat_nomor');
            const preview = document.getElementById('platePreview');
            preview.textContent = platInput.value.toUpperCase() || '[Plat Nomor]';
        }
        
        function setJenis(jenis) {
            document.getElementById('jenis_kendaraan').value = jenis;
        }
        
        document.getElementById('plat_nomor').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
        
        updatePlatePreview();
    </script>
</body>
</html>