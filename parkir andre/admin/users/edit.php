<?php
// admin/users/edit.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

// Cek parameter id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php?error=ID user tidak valid");
    exit();
}

$id_user = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data user yang akan diedit
$query = "SELECT * FROM tb_user WHERE id_user = '$id_user' LIMIT 1";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    header("Location: index.php?error=User tidak ditemukan");
    exit();
}

$user_data = mysqli_fetch_assoc($result);

// Cek jika user mencoba mengedit dirinya sendiri
$is_editing_self = ($user_data['id_user'] == $user['id']);

$error = '';
$success = '';

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = $_POST['role'];
    $status_aktif = isset($_POST['status_aktif']) ? 1 : 0;
    
    // Validasi
    $errors = [];
    
    if (empty($nama_lengkap)) {
        $errors[] = "Nama lengkap harus diisi";
    }
    
    if (empty($username)) {
        $errors[] = "Username harus diisi";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username hanya boleh mengandung huruf, angka, dan underscore";
    } else {
        // Cek username sudah ada atau belum (kecuali untuk user ini)
        $check_username = "SELECT id_user FROM tb_user WHERE username = '" . mysqli_real_escape_string($conn, $username) . "' AND id_user != '$id_user'";
        $result_check = mysqli_query($conn, $check_username);
        if (mysqli_num_rows($result_check) > 0) {
            $errors[] = "Username sudah digunakan";
        }
    }
    
    // Jika password diisi, validasi
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = "Password minimal 6 karakter";
        }
        
        if ($password !== $confirm_password) {
            $errors[] = "Password dan konfirmasi password tidak cocok";
        }
    }
    
    if (!in_array($role, ['admin', 'petugas'])) {
        $errors[] = "Role tidak valid";
    }
    
    // Jika tidak ada error, update ke database
    if (empty($errors)) {
        // Escape data
        $nama_lengkap = mysqli_real_escape_string($conn, $nama_lengkap);
        $username = mysqli_real_escape_string($conn, $username);
        
        // Build update query
        $update_fields = "nama_lengkap = '$nama_lengkap', 
                          username = '$username', 
                          role = '$role', 
                          status_aktif = '$status_aktif'";
        
        // Jika password diisi, update password juga
        if (!empty($password)) {
            $password_escaped = mysqli_real_escape_string($conn, $password);
            $update_fields .= ", password = '$password_escaped'";
        }
        
        $query = "UPDATE tb_user SET $update_fields WHERE id_user = '$id_user'";
        
        if (mysqli_query($conn, $query)) {
            // Log aktivitas
            $aktivitas = "Mengedit user: $username (Role: $role)";
            $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, waktu_aktivitas) 
                        VALUES ('{$user['id']}', '$aktivitas', NOW())";
            mysqli_query($conn, $logQuery);
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=User berhasil diperbarui!");
            exit();
        } else {
            $error = "Gagal memperbarui user: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
    
    // Update data yang ditampilkan dengan input baru
    $user_data['nama_lengkap'] = $_POST['nama_lengkap'];
    $user_data['username'] = $_POST['username'];
    $user_data['role'] = $_POST['role'];
    $user_data['status_aktif'] = $status_aktif;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin</title>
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
        
        .btn-warning {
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
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .user-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .user-info h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-details {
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
            margin-bottom: 20px;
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
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .radio-option input[type="radio"] {
            width: 18px;
            height: 18px;
        }
        
        .password-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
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
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .password-input {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #f39c12;
            padding: 15px;
            border-radius: 0 6px 6px 0;
            margin-bottom: 20px;
            color: #856404;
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
            <h1><i class="fas fa-user-edit"></i> Edit User</h1>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
        
        <!-- User Info -->
        <div class="user-info">
            <h3><i class="fas fa-info-circle"></i> Informasi User</h3>
            <div class="user-details">
                <div class="detail-item">
                    <span class="detail-label">ID User</span>
                    <span class="detail-value">#<?php echo $user_data['id_user']; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Tanggal Dibuat</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($user_data['created_at'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Terakhir Login</span>
                    <span class="detail-value">
                        <?php 
                        // Query untuk mendapatkan log login terakhir
                        $log_query = "SELECT waktu_aktivitas FROM tb_log_aktivitas 
                                     WHERE id_user = '{$user_data['id_user']}' 
                                     AND aktivitas LIKE '%Login%' 
                                     ORDER BY waktu_aktivitas DESC LIMIT 1";
                        $log_result = mysqli_query($conn, $log_query);
                        if (mysqli_num_rows($log_result) > 0) {
                            $log = mysqli_fetch_assoc($log_result);
                            echo date('d/m/Y H:i', strtotime($log['waktu_aktivitas']));
                        } else {
                            echo 'Belum pernah login';
                        }
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <?php if ($is_editing_self): ?>
            <div class="warning-box">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>PERHATIAN:</strong> Anda sedang mengedit data akun Anda sendiri.
                Perubahan yang dibuat akan langsung berlaku untuk akun Anda.
            </div>
        <?php endif; ?>
        
        <!-- Error Message -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <div class="card">
            <form method="POST" action="" id="editUserForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_lengkap" class="required">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($user_data['nama_lengkap']); ?>"
                               required>
                        <div class="error-message" id="nama_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="required">Username</label>
                        <input type="text" id="username" name="username" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($user_data['username']); ?>"
                               required>
                        <div class="error-message" id="username_error"></div>
                        <small style="color: #666; font-size: 12px;">Huruf, angka, dan underscore saja</small>
                    </div>
                </div>
                
                <div class="password-info">
                    <i class="fas fa-key"></i>
                    <strong>Password:</strong> Kosongkan field password jika tidak ingin mengubah password.
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password Baru</label>
                        <div class="password-input">
                            <input type="password" id="password" name="password" 
                                   class="form-control">
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="password_error"></div>
                        <small style="color: #666; font-size: 12px;">Minimal 6 karakter (isi hanya jika ingin mengganti password)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password Baru</label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   class="form-control">
                            <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="confirm_password_error"></div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="role" class="required">Role</label>
                        <select id="role" name="role" class="form-control" required>
                            <option value="">Pilih Role</option>
                            <option value="admin" <?php echo ($user_data['role'] === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            <option value="petugas" <?php echo ($user_data['role'] === 'petugas') ? 'selected' : ''; ?>>Petugas Parkir</option>
                        </select>
                        <div class="error-message" id="role_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Status Akun</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="status_aktif" name="status_aktif" value="1" 
                                   <?php echo $user_data['status_aktif'] ? 'checked' : ''; ?>>
                            <label for="status_aktif">Aktif</label>
                        </div>
                        <small style="color: #666; font-size: 12px;">Jika tidak dicentang, user tidak bisa login</small>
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
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = field.nextElementSibling.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                toggle.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                toggle.className = 'fas fa-eye';
            }
        }
        
        // Form validation
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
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
            
            // Validate nama lengkap
            const nama = document.getElementById('nama_lengkap').value.trim();
            if (!nama) {
                errors.nama = 'Nama lengkap harus diisi';
                valid = false;
            }
            
            // Validate username
            const username = document.getElementById('username').value.trim();
            if (!username) {
                errors.username = 'Username harus diisi';
                valid = false;
            } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                errors.username = 'Username hanya boleh huruf, angka, dan underscore';
                valid = false;
            }
            
            // Validate password (only if filled)
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password || confirmPassword) {
                if (password.length < 6) {
                    errors.password = 'Password minimal 6 karakter';
                    valid = false;
                }
                
                if (password !== confirmPassword) {
                    errors.confirm_password = 'Password tidak cocok';
                    valid = false;
                }
            }
            
            // Validate role
            const role = document.getElementById('role').value;
            if (!role) {
                errors.role = 'Role harus dipilih';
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
        document.getElementById('nama_lengkap').focus();
    </script>
</body>
</html>