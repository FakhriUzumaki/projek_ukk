<?php
// petugas/transaksi/keluar.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

if ($user['role'] !== 'petugas') {
    header('Location: ../dashboard.php?error=Akses ditolak');
    exit();
}

$error = '';
$success = '';
$transaksi = null;

// Cek apakah ada ID transaksi yang dikirim
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id_transaksi = (int)$_GET['id'];
    
    // Ambil data transaksi yang akan diproses keluar
    $query = "SELECT t.*, k.plat_nomor, k.jenis_kendaraan, k.warna, a.nama_area, tr.tarif_per_jam
              FROM tb_transaksi t
              LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
              LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
              LEFT JOIN tb_tarif tr ON k.id_tarif = tr.id_tarif
              WHERE t.id = $id_transaksi AND t.status = 'masuk'";
    
    $result = mysqli_query($conn, $query);
    $transaksi = mysqli_fetch_assoc($result);
    
    if (!$transaksi) {
        $error = "Transaksi tidak ditemukan atau sudah diproses keluar";
    }
}

// Proses pembayaran dan cetak struk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_keluar'])) {
    $id_transaksi = (int)$_POST['id_transaksi'];
    $uang_bayar = (float)$_POST['uang_bayar'];
    
    // Ambil data transaksi dengan perhitungan durasi yang AKURAT
    $query = "SELECT t.*, 
                     k.plat_nomor, 
                     k.jenis_kendaraan, 
                     k.warna, 
                     a.nama_area, 
                     tr.tarif_per_jam,
                     TIMESTAMPDIFF(MINUTE, t.waktu_masuk, NOW()) as durasi_menit
              FROM tb_transaksi t
              LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
              LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
              LEFT JOIN tb_tarif tr ON k.id_tarif = tr.id_tarif
              WHERE t.id = $id_transaksi AND t.status = 'masuk'";
    
    $result = mysqli_query($conn, $query);
    $transaksi = mysqli_fetch_assoc($result);
    
    if ($transaksi) {
        // Ambil tarif dari database
        $tarif_per_jam = (int)$transaksi['tarif_per_jam'];
        
        // Hitung durasi dalam menit
        $durasi_menit = (int)$transaksi['durasi_menit'];
        
        // Hitung jam dengan pembulatan ke atas
        $durasi_jam = ceil($durasi_menit / 60);
        
        // Minimal 1 jam
        if ($durasi_jam < 1 && $durasi_menit > 0) {
            $durasi_jam = 1;
        }
        
        // Hitung total biaya
        $total_biaya = $durasi_jam * $tarif_per_jam;
        
        // Cek apakah uang bayar cukup
        if ($uang_bayar < $total_biaya) {
            $error = "Uang bayar kurang. Total biaya: Rp " . number_format($total_biaya, 0, ',', '.');
        } else {
            $kembalian = $uang_bayar - $total_biaya;
            
            // Update transaksi
            $update_query = "UPDATE tb_transaksi 
                            SET waktu_keluar = NOW(), 
                                status = 'keluar',
                                total_biaya = $total_biaya,
                                uang_bayar = $uang_bayar,
                                kembalian = $kembalian
                            WHERE id = $id_transaksi";
            
            if (mysqli_query($conn, $update_query)) {
                // Set transaksi untuk ditampilkan di struk
                $transaksi['waktu_keluar'] = date('Y-m-d H:i:s');
                $transaksi['total_biaya'] = $total_biaya;
                $transaksi['uang_bayar'] = $uang_bayar;
                $transaksi['kembalian'] = $kembalian;
                $transaksi['durasi_menit'] = $durasi_menit;
                $transaksi['durasi_jam'] = $durasi_jam;
                $success = "Pembayaran berhasil!";
                
                // Tampilkan struk (jangan redirect)
                $show_struk = true;
            } else {
                $error = "Gagal memproses pembayaran: " . mysqli_error($conn);
            }
        }
    } else {
        $error = "Data transaksi tidak valid";
    }
}

// Ambil daftar kendaraan yang sedang parkir (masuk)
$query_kendaraan = "SELECT t.id, k.plat_nomor, k.jenis_kendaraan, t.waktu_masuk, a.nama_area
                    FROM tb_transaksi t
                    LEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
                    LEFT JOIN tb_area_parkir a ON t.id_area = a.id_area
                    WHERE t.status = 'masuk'
                    ORDER BY t.waktu_masuk ASC";
$result_kendaraan = mysqli_query($conn, $query_kendaraan);
$kendaraan_parkir = [];
while ($row = mysqli_fetch_assoc($result_kendaraan)) {
    $kendaraan_parkir[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Keluar Parkir - Petugas</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #2c3e50;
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
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-success:hover {
            background: #27ae60;
        }
        
        .btn-print {
            background: #f39c12;
            color: white;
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
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .card-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        
        .card-header h2 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #495057;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }
        
        .table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .info-box {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            margin-bottom: 20px;
        }
        
        .total-biaya {
            font-size: 24px;
            font-weight: bold;
            color: #e74c3c;
            margin: 10px 0;
        }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        /* Style Struk */
        .struk-container {
            max-width: 400px;
            margin: 20px auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .struk-content {
            padding: 20px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
        }
        
        .struk-header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .parkir-name {
            font-size: 18px;
            font-weight: bold;
        }
        
        .plate-number {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            background: #000;
            color: white;
            padding: 8px;
            margin: 10px 0;
            border-radius: 5px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
        }
        
        .separator {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        
        .total-amount {
            font-size: 24px;
            font-weight: bold;
            color: #e74c3c;
            text-align: center;
            margin: 10px 0;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #000;
        }
        
        .btn-close {
            background: #3498db;
            color: white;
            width: 100%;
            border: none;
            padding: 12px;
            font-size: 16px;
            cursor: pointer;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            .struk-container {
                margin: 0;
                box-shadow: none;
            }
        }
        
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-sign-out-alt"></i> Proses Keluar Parkir</h1>
            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </div>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Success Message & Struk -->
        <?php if (isset($show_struk) && $show_struk && isset($transaksi)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
            
            <!-- Struk Pembayaran -->
            <div class="struk-container" id="strukContainer">
                <div class="struk-content">
                    <div class="struk-header">
                        <div class="parkir-name">PARKIR SYSTEM</div>
                        <div>Jl. Contoh No. 123, Kota</div>
                        <div>Telp: (021) 123-4567</div>
                    </div>
                    
                    <div class="separator"></div>
                    
                    <div class="plate-number">
                        <?php echo htmlspecialchars($transaksi['plat_nomor']); ?>
                    </div>
                    
                    <div class="info-row">
                        <span>ID Transaksi:</span>
                        <span><?php echo str_pad($transaksi['id'], 8, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Jenis Kendaraan:</span>
                        <span><?php echo htmlspecialchars($transaksi['jenis_kendaraan']); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Lokasi Parkir:</span>
                        <span><?php echo htmlspecialchars($transaksi['nama_area']); ?></span>
                    </div>
                    
                    <div class="separator"></div>
                    
                    <div class="info-row">
                        <span>Waktu Masuk:</span>
                        <span><?php echo date('d/m/Y H:i', strtotime($transaksi['waktu_masuk'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Waktu Keluar:</span>
                        <span><?php echo date('d/m/Y H:i', strtotime($transaksi['waktu_keluar'])); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Durasi:</span>
                        <span>
                            <?php 
                            $jam = floor($transaksi['durasi_menit'] / 60);
                            $menit = $transaksi['durasi_menit'] % 60;
                            echo "{$jam} jam {$menit} menit";
                            ?>
                            (dibulatkan <?php echo $transaksi['durasi_jam']; ?> jam)
                        </span>
                    </div>
                    
                    <div class="separator"></div>
                    
                    <div class="info-row">
                        <span>Tarif per Jam:</span>
                        <span>Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Total Biaya:</span>
                        <span>Rp <?php echo number_format($transaksi['total_biaya'], 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Bayar:</span>
                        <span>Rp <?php echo number_format($transaksi['uang_bayar'], 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span>Kembali:</span>
                        <span>Rp <?php echo number_format($transaksi['kembalian'], 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="total-amount">
                        TERIMA KASIH
                    </div>
                    
                    <div class="footer">
                        <div>Petugas: <?php echo htmlspecialchars($user['nama_lengkap']); ?></div>
                        <div><?php echo date('d/m/Y H:i:s'); ?></div>
                        <div style="font-size: 10px; margin-top: 5px;">Simpan struk ini sebagai bukti pembayaran</div>
                    </div>
                </div>
                <button onclick="window.print()" class="btn btn-print no-print" style="width: 100%; border-radius: 0;">
                    <i class="fas fa-print"></i> Cetak Struk
                </button>
                <a href="keluar.php" class="btn btn-success no-print" style="width: 100%; border-radius: 0; text-align: center;">
                    <i class="fas fa-check"></i> Selesai
                </a>
            </div>
        <?php endif; ?>
        
        <?php if (!isset($show_struk) || !$show_struk): ?>
        <div class="grid-2">
            <!-- Daftar Kendaraan Parkir -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-car"></i> Kendaraan Sedang Parkir</h2>
                </div>
                <div class="card-body">
                    <?php if (count($kendaraan_parkir) > 0): ?>
                        <table class="table">
                            <thead>
                                32<th>ID</th>
                                <th>Plat Nomor</th>
                                <th>Jenis</th>
                                <th>Waktu Masuk</th>
                                <th>Aksi</th>
                            </thead>
                            <tbody>
                                <?php foreach ($kendaraan_parkir as $k): ?>
                                <tr>
                                    <td><?php echo $k['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($k['plat_nomor']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($k['jenis_kendaraan']); ?></td>
                                    <td><?php echo date('H:i:s', strtotime($k['waktu_masuk'])); ?></td>
                                    <td>
                                        <a href="?id=<?php echo $k['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-calculator"></i> Hitung
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; padding: 40px; color: #666;">
                            <i class="fas fa-info-circle"></i> Tidak ada kendaraan yang sedang parkir
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Form Pembayaran -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-calculator"></i> Hitung & Bayar</h2>
                </div>
                <div class="card-body">
                    <?php if ($transaksi && !isset($show_struk)): 
                        // Hitung ulang durasi untuk tampilan
                        $waktu_masuk = new DateTime($transaksi['waktu_masuk']);
                        $waktu_sekarang = new DateTime();
                        $diff = $waktu_masuk->diff($waktu_sekarang);
                        $total_menit = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
                        $durasi_jam = ceil($total_menit / 60);
                        if ($durasi_jam < 1 && $total_menit > 0) $durasi_jam = 1;
                        $total_biaya = $durasi_jam * $transaksi['tarif_per_jam'];
                    ?>
                        <form method="POST" action="">
                            <input type="hidden" name="id_transaksi" value="<?php echo $transaksi['id']; ?>">
                            
                            <div class="info-box">
                                <h4><i class="fas fa-receipt"></i> Detail Kendaraan</h4>
                                <p><strong>Plat Nomor:</strong> <?php echo htmlspecialchars($transaksi['plat_nomor']); ?></p>
                                <p><strong>Jenis:</strong> <?php echo htmlspecialchars($transaksi['jenis_kendaraan']); ?></p>
                                <p><strong>Warna:</strong> <?php echo htmlspecialchars($transaksi['warna'] ?: '-'); ?></p>
                                <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($transaksi['nama_area']); ?></p>
                                <p><strong>Waktu Masuk:</strong> <?php echo date('d/m/Y H:i:s', strtotime($transaksi['waktu_masuk'])); ?></p>
                            </div>
                            
                            <div class="info-box" style="background: #fff3cd; border-left-color: #f39c12;">
                                <h4><i class="fas fa-clock"></i> Perhitungan Biaya</h4>
                                <p><strong>Durasi Parkir:</strong> <?php echo $diff->format('%d hari %h jam %i menit'); ?></p>
                                <p><strong>Tarif per Jam:</strong> Rp <?php echo number_format($transaksi['tarif_per_jam'], 0, ',', '.'); ?></p>
                                <p><strong>Dibulatkan:</strong> <?php echo $durasi_jam; ?> jam</p>
                                <div class="total-biaya">
                                    Total Biaya: Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?>
                                </div>
                                <small>Perhitungan: <?php echo $durasi_jam; ?> jam × Rp <?php echo number_format($transaksi['tarif_per_jam'], 0, ',', '.'); ?></small>
                            </div>
                            
                            <div class="form-group">
                                <label for="uang_bayar">Uang Bayar (Rp)</label>
                                <input type="number" id="uang_bayar" name="uang_bayar" 
                                       class="form-control" 
                                       placeholder="Masukkan nominal uang"
                                       min="<?php echo $total_biaya; ?>"
                                       required>
                                <small>Minimal: Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></small>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="proses_keluar" class="btn btn-success">
                                    <i class="fas fa-money-bill-wave"></i> Proses Pembayaran
                                </button>
                                <a href="keluar.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i> 
                            Pilih kendaraan dari daftar di sebelah kiri untuk memproses pembayaran.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Info -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-info-circle"></i> Informasi</h2>
            </div>
            <div class="card-body">
                <ul style="padding-left: 20px; color: #666;">
                    <li>Tarif parkir dihitung per jam dengan pembulatan ke atas</li>
                    <li>Durasi kurang dari 1 jam tetap dihitung 1 jam</li>
                    <li>Contoh: Durasi 1-60 menit = 1 jam, 61-120 menit = 2 jam, dst</li>
                    <li>Tarif diambil dari database: Motor = Rp 5.000, Mobil = Rp 10.000, Truk = Rp 20.000</li>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Auto hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Calculate change dynamically
        const uangBayarInput = document.getElementById('uang_bayar');
        if (uangBayarInput) {
            uangBayarInput.addEventListener('input', function() {
                const totalBiaya = <?php echo isset($total_biaya) ? $total_biaya : 0; ?>;
                const uangBayar = parseFloat(this.value);
                const kembalian = uangBayar - totalBiaya;
                
                let existingKembalian = document.getElementById('kembalian_info');
                if (kembalian >= 0 && !isNaN(kembalian)) {
                    if (!existingKembalian) {
                        const kembalianDiv = document.createElement('div');
                        kembalianDiv.id = 'kembalian_info';
                        kembalianDiv.style.marginTop = '10px';
                        kembalianDiv.style.padding = '10px';
                        kembalianDiv.style.background = '#d4edda';
                        kembalianDiv.style.borderRadius = '5px';
                        kembalianDiv.style.color = '#155724';
                        const formGroup = document.querySelector('.form-group:last-of-type');
                        formGroup.parentNode.insertBefore(kembalianDiv, formGroup);
                    }
                    const kembalianDiv = document.getElementById('kembalian_info');
                    kembalianDiv.innerHTML = `<strong>Kembalian:</strong> Rp ${kembalian.toLocaleString('id-ID')}`;
                } else if (existingKembalian) {
                    existingKembalian.remove();
                }
            });
        }
        
        // Auto print after payment
        <?php if (isset($show_struk) && $show_struk): ?>
        setTimeout(function() {
            window.print();
        }, 500);
        <?php endif; ?>
    </script>
</body>
</html>