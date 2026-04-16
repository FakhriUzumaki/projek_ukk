<?php
// petugas/transaksi/keluar.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

if ($user['role'] !== 'petugas') {
    header('Location: ../dashboard.php?error=Akses ditolak');
    exit();
}

$id_transaksi = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Proses pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bayar'])) {
    $id_transaksi = (int)$_POST['id_transaksi'];
    $total_biaya = (int)$_POST['total_biaya'];
    $uang_bayar = (int)$_POST['uang_bayar'];
    
    if ($uang_bayar < $total_biaya) {
        $error = "Uang bayar kurang dari total biaya!";
    } else {
        $kembalian = $uang_bayar - $total_biaya;
        
        // Update transaksi
        $update = "UPDATE tb_transaksi 
                   SET status = 'keluar', 
                       waktu_keluar = NOW(),
                       total_biaya = '$total_biaya',
                       uang_bayar = '$uang_bayar',
                       kembalian = '$kembalian'
                   WHERE id_transaksi = '$id_transaksi'";
        
        if (mysqli_query($conn, $update)) {
            $success = "Pembayaran berhasil!";
            // Redirect ke struk
            header("Location: struk.php?id=$id_transaksi");
            exit();
        } else {
            $error = "Gagal memproses pembayaran: " . mysqli_error($conn);
        }
    }
}

// Ambil data transaksi
$query = "SELECT t.*, 
          k.plat_nomor, 
          k.jenis_kendaraan, 
          k.warna,
          tr.tarif_per_jam,
          a.nama_area,
          u.nama_petugas
          FROM tb_transaksi t
          JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan
          JOIN tb_tarif tr ON k.id_tarif = tr.id_tarif
          JOIN tb_area_parkir a ON t.id_area = a.id_area
          JOIN tb_user u ON t.id_user = u.id
          WHERE t.id_transaksi = '$id_transaksi' AND t.status = 'masuk'";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header('Location: ../dashboard.php?error=Transaksi tidak ditemukan atau sudah selesai');
    exit();
}

$data = mysqli_fetch_assoc($result);

// Hitung durasi parkir
$waktu_masuk = new DateTime($data['waktu_masuk']);
$waktu_keluar = new DateTime(); // Waktu sekarang
$selisih = $waktu_masuk->diff($waktu_keluar);

// Hitung total jam (pembulatan ke atas)
$total_jam = ($selisih->days * 24) + $selisih->h;
if ($selisih->i > 0 || $selisih->s > 0) {
    $total_jam++; // Jika ada menit/detik, dibulatkan ke atas
}

// Minimal 1 jam
if ($total_jam < 1) {
    $total_jam = 1;
}

// Hitung total biaya
$tarif_per_jam = $data['tarif_per_jam'];
$total_biaya = $total_jam * $tarif_per_jam;

// Format waktu
$waktu_masuk_formatted = $waktu_masuk->format('d/m/Y H:i:s');
$waktu_keluar_formatted = $waktu_keluar->format('d/m/Y H:i:s');

// Format durasi
$durasi_text = "";
if ($selisih->days > 0) {
    $durasi_text .= $selisih->days . " hari ";
}
$durasi_text .= $selisih->h . " jam " . $selisih->i . " menit";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Parkir - Petugas</title>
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
            max-width: 800px;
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
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-success {
            background: #2ecc71;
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
        
        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            width: 150px;
            font-weight: 600;
            color: #555;
        }
        
        .info-value {
            flex: 1;
            color: #333;
        }
        
        .info-value.big {
            font-size: 24px;
            font-weight: bold;
            color: #e74c3c;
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
            font-size: 16px;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .total-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }
        
        .total-box h3 {
            color: #555;
            margin-bottom: 10px;
        }
        
        .total-box .amount {
            font-size: 36px;
            font-weight: bold;
            color: #e74c3c;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            body {
                background: white;
                padding: 0;
            }
            .container {
                max-width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="header no-print">
            <h1><i class="fas fa-calculator"></i> Pembayaran Parkir</h1>
            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Dashboard
            </a>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error no-print">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success no-print">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-receipt"></i> Detail Transaksi</h2>
            </div>
            <div class="card-body">
                <div class="info-row">
                    <div class="info-label">Plat Nomor</div>
                    <div class="info-value">
                        <strong><?php echo htmlspecialchars($data['plat_nomor']); ?></strong>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Jenis Kendaraan</div>
                    <div class="info-value">
                        <?php echo htmlspecialchars($data['jenis_kendaraan']); ?>
                        <?php if (!empty($data['warna'])): ?>
                            <span class="badge badge-success"><?php echo htmlspecialchars($data['warna']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Area Parkir</div>
                    <div class="info-value"><?php echo htmlspecialchars($data['nama_area']); ?></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Waktu Masuk</div>
                    <div class="info-value"><?php echo $waktu_masuk_formatted; ?></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Waktu Keluar</div>
                    <div class="info-value"><?php echo $waktu_keluar_formatted; ?></div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Durasi Parkir</div>
                    <div class="info-value">
                        <strong><?php echo $durasi_text; ?></strong>
                        <br>
                        <small>(Dibulatkan menjadi <?php echo $total_jam; ?> jam)</small>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Tarif per Jam</div>
                    <div class="info-value">
                        Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?>
                    </div>
                </div>
                
                <div class="total-box">
                    <h3>Total yang Harus Dibayar</h3>
                    <div class="amount">
                        Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?>
                    </div>
                    <div style="margin-top: 10px; font-size: 14px; color: #666;">
                        <?php echo $total_jam; ?> jam × Rp <?php echo number_format($tarif_per_jam, 0, ',', '.'); ?> = Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?>
                    </div>
                </div>
                
                <form method="POST" action="" class="no-print">
                    <input type="hidden" name="id_transaksi" value="<?php echo $id_transaksi; ?>">
                    <input type="hidden" name="total_biaya" value="<?php echo $total_biaya; ?>">
                    
                    <div class="form-group">
                        <label for="uang_bayar">Uang Bayar</label>
                        <input type="number" id="uang_bayar" name="uang_bayar" 
                               class="form-control" 
                               placeholder="Masukkan jumlah uang"
                               required>
                    </div>
                    
                    <div class="form-group" id="kembalianGroup" style="display: none;">
                        <label>Kembalian</label>
                        <div style="font-size: 24px; font-weight: bold; color: #27ae60;">
                            Rp <span id="kembalian">0</span>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <a href="masuk.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" name="bayar" class="btn btn-success">
                            <i class="fas fa-money-bill-wave"></i> Proses Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tombol Cetak -->
        <div class="card no-print">
            <div class="card-body" style="text-align: center;">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Cetak Struk
                </button>
            </div>
        </div>
    </div>
    
    <script>
        // Hitung kembalian secara realtime
        const uangBayarInput = document.getElementById('uang_bayar');
        const kembalianSpan = document.getElementById('kembalian');
        const kembalianGroup = document.getElementById('kembalianGroup');
        const totalBiaya = <?php echo $total_biaya; ?>;
        
        uangBayarInput.addEventListener('input', function() {
            const uangBayar = parseInt(this.value) || 0;
            const kembalian = uangBayar - totalBiaya;
            
            if (uangBayar >= totalBiaya) {
                kembalianSpan.textContent = kembalian.toLocaleString('id-ID');
                kembalianGroup.style.display = 'block';
            } else {
                kembalianGroup.style.display = 'none';
            }
        });
        
        // Auto focus ke input uang bayar
        uangBayarInput.focus();
    </script>
</body>
</html>