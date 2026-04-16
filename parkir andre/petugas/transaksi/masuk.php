<?php
// petugas/transaksi/masuk.php
session_start();
require_once '../../koneksi.php';

// Cek login sederhana
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$id_user = $_SESSION['user_id'];
$nama_petugas = $_SESSION['nama_lengkap'] ?? 'Petugas';

$error = '';

// Proses simpan data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plat_nomor = strtoupper(trim($_POST['plat_nomor']));
    $jenis_kendaraan = $_POST['jenis_kendaraan'];
    $id_area = $_POST['id_area'];
    
    if (empty($plat_nomor) || empty($jenis_kendaraan) || empty($id_area)) {
        $error = "Semua field wajib diisi!";
    } else {
        // Simpan ke database
        $waktu_masuk = date('Y-m-d H:i:s');
        
        // Cek kendaraan
        $check = mysqli_query($conn, "SELECT id_kendaraan FROM tb_kendaraan WHERE plat_nomor = '$plat_nomor'");
        
        if (mysqli_num_rows($check) > 0) {
            $kendaraan = mysqli_fetch_assoc($check);
            $id_kendaraan = $kendaraan['id_kendaraan'];
            
            // Update kendaraan
            mysqli_query($conn, "UPDATE tb_kendaraan SET 
                jenis_kendaraan = '$jenis_kendaraan',
                updated_at = '$waktu_masuk'
                WHERE id_kendaraan = '$id_kendaraan'");
        } else {
            // Insert kendaraan baru
            mysqli_query($conn, "INSERT INTO tb_kendaraan 
                (plat_nomor, jenis_kendaraan, id_user, created_at) 
                VALUES ('$plat_nomor', '$jenis_kendaraan', '$id_user', '$waktu_masuk')");
            $id_kendaraan = mysqli_insert_id($conn);
        }
        
        // Ambil id_tarif
        $tarif = mysqli_fetch_assoc(mysqli_query($conn, 
            "SELECT id_tarif, tarif_per_jam FROM tb_tarif WHERE jenis_kendaraan = '$jenis_kendaraan'"));
        $id_tarif = $tarif['id_tarif'];
        $tarif_per_jam = $tarif['tarif_per_jam'];
        
        // Insert transaksi
        mysqli_query($conn, "INSERT INTO tb_transaksi 
            (id_kendaraan, waktu_masuk, id_tarif, status, id_user, id_area, created_at) 
            VALUES ('$id_kendaraan', '$waktu_masuk', '$id_tarif', 'masuk', '$id_user', '$id_area', '$waktu_masuk')");
        
        $id_parkir = mysqli_insert_id($conn);
        
        // Update area parkir
        mysqli_query($conn, "UPDATE tb_area_parkir SET terisi = terisi + 1 WHERE id_area = '$id_area'");
        
        // Ambil nama area
        $area = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_area FROM tb_area_parkir WHERE id_area = '$id_area'"));
        $nama_area = $area['nama_area'];
        
        // Simpan data ke session untuk struk
        $_SESSION['struk_data'] = [
            'id_parkir' => $id_parkir,
            'plat_nomor' => $plat_nomor,
            'jenis_kendaraan' => $jenis_kendaraan,
            'nama_area' => $nama_area,
            'waktu_masuk' => $waktu_masuk,
            'tarif_per_jam' => $tarif_per_jam,
            'nama_petugas' => $nama_petugas
        ];
        
        // Redirect ke halaman struk
        header('Location: struk.php');
        exit();
    }
}

// Ambil data area parkir
$areaResult = mysqli_query($conn, "SELECT * FROM tb_area_parkir ORDER BY nama_area");

// Ambil data tarif
$tarifResult = mysqli_query($conn, "SELECT * FROM tb_tarif ORDER BY jenis_kendaraan");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkir Masuk | Sistem Parkir</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Poppins', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            position: relative;
        }

        /* Efek background pattern */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="10" cy="10" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="30" cy="40" r="3" fill="rgba(255,255,255,0.1)"/><circle cx="70" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="85" cy="70" r="4" fill="rgba(255,255,255,0.1)"/><circle cx="45" cy="85" r="3" fill="rgba(255,255,255,0.1)"/></svg>');
            background-repeat: repeat;
            opacity: 0.3;
            pointer-events: none;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        /* Card Style */
        .card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1), 0 5px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        /* Header */
        .card-header {
            background: linear-gradient(135deg, #5a67d8 0%, #6b46c0 100%);
            padding: 28px 24px;
            text-align: center;
            position: relative;
        }

        .card-header h2 {
            color: white;
            font-size: 28px;
            font-weight: 600;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .card-header h2 i {
            font-size: 32px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }

        /* Info Petugas */
        .petugas-info {
            background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
            padding: 16px 24px;
            border-bottom: 1px solid rgba(102, 126, 234, 0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .petugas-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .petugas-badge i {
            color: #667eea;
            font-size: 18px;
        }

        .petugas-badge span {
            color: #4a5568;
            font-weight: 500;
        }

        .date-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #5a67d8;
            font-size: 14px;
            background: white;
            padding: 8px 16px;
            border-radius: 50px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        /* Form */
        .card-body {
            padding: 28px 24px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3748;
            font-size: 14px;
            letter-spacing: 0.3px;
        }

        label i {
            color: #667eea;
            margin-right: 8px;
            width: 20px;
        }

        .input-wrapper {
            position: relative;
        }

        input, select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            font-family: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        input:hover, select:hover {
            border-color: #cbd5e0;
        }

        /* Error Message */
        .error-message {
            background: linear-gradient(135deg, #fee2e2 0%, #ffebee 100%);
            border-left: 4px solid #e53e3e;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #c53030;
            font-size: 14px;
        }

        .error-message i {
            font-size: 18px;
        }

        /* Buttons */
        .button-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 28px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(72, 187, 120, 0.3);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: #f7fafc;
            color: #4a5568;
            border: 2px solid #e2e8f0;
            padding: 12px 20px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-secondary:hover {
            background: #edf2f7;
            border-color: #cbd5e0;
            transform: translateY(-1px);
        }

        /* Select Option Styling */
        select option[disabled] {
            color: #cbd5e0;
        }

        /* Responsive */
        @media (max-width: 560px) {
            body {
                padding: 20px 16px;
            }
            
            .card-header h2 {
                font-size: 22px;
            }
            
            .card-header h2 i {
                font-size: 26px;
            }
            
            .card-body {
                padding: 20px;
            }
            
            .petugas-info {
                flex-direction: column;
                align-items: stretch;
            }
            
            .petugas-badge, .date-badge {
                justify-content: center;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Helper */
        .required::after {
            content: '*';
            color: #e53e3e;
            margin-left: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-car"></i>
                    Parkir Masuk
                </h2>
            </div>
            
            <div class="petugas-info">
                <div class="petugas-badge">
                    <i class="fas fa-user-circle"></i>
                    <span>Petugas: <?= htmlspecialchars($nama_petugas) ?></span>
                </div>
                <div class="date-badge">
                    <i class="far fa-calendar-alt"></i>
                    <span><?= date('d F Y, H:i') ?></span>
                </div>
            </div>
            
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label class="required">
                            <i class="fas fa-id-card"></i>
                            Plat Nomor
                        </label>
                        <div class="input-wrapper">
                            <input type="text" 
                                   name="plat_nomor" 
                                   required 
                                   placeholder="Contoh: B 1234 ABC" 
                                   style="text-transform: uppercase;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="required">
                            <i class="fas fa-motorcycle"></i>
                            Jenis Kendaraan
                        </label>
                        <div class="input-wrapper">
                            <select name="jenis_kendaraan" required>
                                <option value="">Pilih Jenis Kendaraan</option>
                                <?php 
                                mysqli_data_seek($tarifResult, 0);
                                while($row = mysqli_fetch_assoc($tarifResult)): ?>
                                    <option value="<?= htmlspecialchars($row['jenis_kendaraan']) ?>">
                                        <?= htmlspecialchars($row['jenis_kendaraan']) ?> 
                                        - Rp <?= number_format($row['tarif_per_jam'], 0, ',', '.') ?>/jam
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="required">
                            <i class="fas fa-map-marker-alt"></i>
                            Area Parkir
                        </label>
                        <div class="input-wrapper">
                            <select name="id_area" required>
                                <option value="">Pilih Area Parkir</option>
                                <?php 
                                mysqli_data_seek($areaResult, 0);
                                while($row = mysqli_fetch_assoc($areaResult)): 
                                    $tersisa = $row['kapasitas'] - $row['terisi'];
                                    $status = $tersisa > 0 ? 'Tersedia' : 'Penuh';
                                    $isFull = $tersisa <= 0;
                                ?>
                                    <option value="<?= $row['id_area'] ?>" <?= $isFull ? 'disabled' : '' ?>>
                                        <?= htmlspecialchars($row['nama_area']) ?> 
                                        - <?= $row['terisi'] ?>/<?= $row['kapasitas'] ?> 
                                        <?= $isFull ? '(Penuh) 🔴' : '(Tersedia 🟢)' ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="button-group">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i>
                            Simpan & Cetak Struk
                        </button>
                        <a href="../dashboard.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i>
                            Kembali ke Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Auto uppercase untuk plat nomor
        const platInput = document.querySelector('input[name="plat_nomor"]');
        if (platInput) {
            platInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        }
        
        // Live update area parkir info (opsional)
        const areaSelect = document.querySelector('select[name="id_area"]');
        if (areaSelect) {
            areaSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                if (selectedOption && selectedOption.disabled) {
                    alert('Area parkir ini sudah penuh! Silakan pilih area lain.');
                    this.value = '';
                }
            });
        }
    </script>
</body>
</html>