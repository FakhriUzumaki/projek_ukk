<?php
// petugas/transaksi/cetak_struk_word.php

// Ambil data dari URL
$plat_nomor = isset($_GET['plat']) ? $_GET['plat'] : '';
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$warna = isset($_GET['warna']) ? $_GET['warna'] : '-';
$area = isset($_GET['area']) ? $_GET['area'] : '';
$id_parkir = isset($_GET['id']) ? $_GET['id'] : '';
$tgl = isset($_GET['tgl']) ? $_GET['tgl'] : date('Y-m-d H:i:s');
$petugas = isset($_GET['petugas']) ? $_GET['petugas'] : '';
$tarif = isset($_GET['tarif']) ? $_GET['tarif'] : '5000';

// Format tanggal
$tanggal = date('d/m/Y', strtotime($tgl));
$jam = date('H:i:s', strtotime($tgl));

// Buat konten struk dalam format HTML untuk Word
$content = '
<html>
<head>
<meta charset="UTF-8">
<title>Struk Parkir Masuk</title>
<style>
    body {
        font-family: "Courier New", Courier, monospace;
        width: 80mm;
        margin: 0 auto;
        padding: 10px;
    }
    .header {
        text-align: center;
        margin-bottom: 15px;
    }
    .parkir-name {
        font-size: 20px;
        font-weight: bold;
        text-transform: uppercase;
    }
    .address {
        font-size: 11px;
    }
    .title {
        text-align: center;
        font-weight: bold;
        font-size: 16px;
        margin: 15px 0;
        text-transform: uppercase;
        border-bottom: 2px dashed #000;
        padding-bottom: 5px;
    }
    .plat {
        background: black;
        color: white;
        font-size: 24px;
        font-weight: bold;
        text-align: center;
        padding: 10px;
        margin: 15px 0;
        letter-spacing: 2px;
    }
    .status {
        background: black;
        color: white;
        text-align: center;
        padding: 5px;
        font-weight: bold;
        margin: 10px 0;
    }
    .row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
        font-size: 12px;
    }
    .label {
        font-weight: bold;
    }
    .divider {
        border-bottom: 1px dashed #000;
        margin: 10px 0;
    }
    .total {
        text-align: center;
        margin: 15px 0;
    }
    .total .amount {
        font-size: 20px;
        font-weight: bold;
    }
    .footer {
        text-align: center;
        margin-top: 20px;
        padding-top: 10px;
        border-top: 1px dashed #000;
        font-size: 11px;
    }
    .thankyou {
        font-size: 14px;
        font-weight: bold;
        margin: 10px 0;
    }
    .warning {
        font-size: 9px;
        color: #666;
        margin-top: 5px;
    }
    .barcode {
        text-align: center;
        font-family: "Courier New", monospace;
        font-size: 30px;
        margin: 15px 0;
        letter-spacing: 5px;
    }
</style>
</head>
<body>
    <div class="header">
        <div class="parkir-name">PARKIR SYSTEM</div>
        <div class="address">Jl. Sudirman No. 123, Jakarta</div>
        <div class="address">Telp: (021) 555-1212</div>
    </div>
    
    <div class="title">TIKET PARKIR MASUK</div>
    
    <div class="plat">' . $plat_nomor . '</div>
    
    <div class="status">STATUS: KENDARAAN MASUK</div>
    
    <div class="row">
        <span class="label">ID Parkir:</span>
        <span>' . str_pad($id_parkir, 6, '0', STR_PAD_LEFT) . '</span>
    </div>
    
    <div class="row">
        <span class="label">Tanggal:</span>
        <span>' . $tanggal . '</span>
    </div>
    
    <div class="row">
        <span class="label">Jam Masuk:</span>
        <span>' . $jam . '</span>
    </div>
    
    <div class="divider"></div>
    
    <div class="row">
        <span class="label">Jenis:</span>
        <span>' . $jenis . '</span>
    </div>
    
    <div class="row">
        <span class="label">Warna:</span>
        <span>' . $warna . '</span>
    </div>
    
    <div class="row">
        <span class="label">Area Parkir:</span>
        <span>' . $area . '</span>
    </div>
    
    <div class="divider"></div>
    
    <div class="total">
        <div>TARIF PER JAM</div>
        <div class="amount">Rp ' . number_format($tarif, 0, ',', '.') . '</div>
        <div style="font-size: 10px;">*Pembulatan per jam</div>
    </div>
    
    <div class="barcode">
        *' . str_pad($id_parkir, 8, '0', STR_PAD_LEFT) . '*
    </div>
    
    <div style="border: 1px dashed #000; padding: 8px; font-size: 10px; margin: 10px 0;">
        <strong>PERHATIAN:</strong><br>
        • Simpan tiket ini dengan baik<br>
        • Tiket wajib dibawa saat keluar<br>
        • Kehilangan tiket dikenakan denda
    </div>
    
    <div class="footer">
        <div class="thankyou">TERIMA KASIH</div>
        <div>Petugas: ' . $petugas . '</div>
        <div>' . date('d/m/Y H:i:s') . '</div>
        <div class="warning">Tiket ini adalah bukti parkir yang sah</div>
    </div>
</body>
</html>
';

// Set header untuk download file Word
header('Content-Type: application/msword');
header('Content-Disposition: attachment; filename="Struk_Parkir_' . $id_parkir . '_' . date('Ymd_His') . '.doc"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Output konten
echo $content;
exit;
?>