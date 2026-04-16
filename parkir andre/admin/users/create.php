<?php
// admin/users/create.php
require_once '../includes/auth_check.php';
require_once '../../koneksi.php';

$user = getUserData();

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
        // Cek username sudah ada atau belum
        $check_username = "SELECT id_user FROM tb_user WHERE username = '" . mysqli_real_escape_string($conn, $username) . "'";
        $result_check = mysqli_query($conn, $check_username);
        
        if (!$result_check) {
            $errors[] = "Error checking username: " . mysqli_error($conn);
        } elseif (mysqli_num_rows($result_check) > 0) {
            $errors[] = "Username sudah digunakan";
        }
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Password dan konfirmasi password tidak cocok";
    }
    
    if (!in_array($role, ['admin', 'petugas'])) {
        $errors[] = "Role tidak valid";
    }
    
    // Jika tidak ada error, simpan ke database
    if (empty($errors)) {
        // Escape data
        $nama_lengkap = mysqli_real_escape_string($conn, $nama_lengkap);
        $username = mysqli_real_escape_string($conn, $username);
        // Gunakan password_hash untuk keamanan (disarankan)
        $password_hashed = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO tb_user (nama_lengkap, username, password, role, status_aktif, created_at) 
                 VALUES ('$nama_lengkap', '$username', '$password_hashed', '$role', '$status_aktif', NOW())";
        
        if (mysqli_query($conn, $query)) {
            $new_user_id = mysqli_insert_id($conn);
            
            // Log aktivitas (jika tabel tb_log_aktivitas ada)
            $aktivitas = "Menambah user baru: $username (Role: $role)";
            $logQuery = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, created_at) 
                        VALUES ('{$user['id']}', '$aktivitas', NOW())";
            $logResult = mysqli_query($conn, $logQuery);
            
            if (!$logResult) {
                // Log error tapi tidak mengganggu proses utama
                error_log("Failed to log activity: " . mysqli_error($conn));
            }
            
            // Redirect dengan pesan sukses
            header("Location: index.php?success=User berhasil ditambahkan!");
            exit();
        } else {
            $error = "Gagal menyimpan user: " . mysqli_error($conn);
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
    <title>Tambah User Baru - Admin</title>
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
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }
        
        .strength-weak { color: #e74c3c; }
        .strength-medium { color: #f39c12; }
        .strength-strong { color: #2ecc71; }
        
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
            padding: 0;
            font-size: 16px;
        }
        
        small {
            color: #666;
            font-size: 12px;
            display: block;
            margin-top: 5px;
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
            <h1><i class="fas fa-user-plus"></i> Tambah User Baru</h1>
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
        
        <!-- Success Message -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <!-- Form -->
        <div class="card">
            <form method="POST" action="" id="createUserForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_lengkap" class="required">Nama Lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" 
                               class="form-control" 
                               value="<?php echo isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : ''; ?>"
                               required>
                        <div class="error-message" id="nama_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="required">Username</label>
                        <input type="text" id="username" name="username" 
                               class="form-control" 
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               required>
                        <div class="error-message" id="username_error"></div>
                        <small>Huruf, angka, dan underscore saja</small>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password" class="required">Password</label>
                        <div class="password-input">
                            <input type="password" id="password" name="password" 
                                   class="form-control" required>
                            <button type="button" class="toggle-password" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="password_error"></div>
                        <div class="password-strength" id="password_strength"></div>
                        <small>Minimal 6 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="required">Konfirmasi Password</label>
                        <div class="password-input">
                            <input type="password" id="confirm_password" name="confirm_password" 
                                   class="form-control" required>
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
                            <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>Administrator</option>
                            <option value="petugas" <?php echo (isset($_POST['role']) && $_POST['role'] === 'petugas') ? 'selected' : ''; ?>>Petugas Parkir</option>
                        </select>
                        <div class="error-message" id="role_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Status Akun</label>
                        <div class="checkbox-group">
                            <input type="checkbox" id="status_aktif" name="status_aktif" value="1" 
                                   <?php echo (!isset($_POST['status_aktif']) || $_POST['status_aktif'] == 1) ? 'checked' : ''; ?>>
                            <label for="status_aktif" style="margin-bottom: 0;">Aktif</label>
                        </div>
                        <small>Jika tidak dicentang, user tidak bisa login</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan User
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Info Box -->
        <div class="card" style="background: #e8f4fc; border-left: 4px solid #3498db;">
            <h3 style="color: #2980b9; margin-bottom: 10px;">
                <i class="fas fa-info-circle"></i> Informasi
            </h3>
            <ul style="color: #666; padding-left: 20px; margin: 0;">
                <li>Username harus unik dan tidak boleh ada yang sama</li>
                <li>Password minimal 6 karakter</li>
                <li>User dengan role "Administrator" memiliki akses penuh ke sistem</li>
                <li>User dengan role "Petugas Parkir" hanya bisa mengelola transaksi parkir</li>
                <li>User nonaktif tidak dapat login ke sistem</li>
            </ul>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }
        
        // Check password strength
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                const strengthText = document.getElementById('password_strength');
                
                if (password.length === 0) {
                    strengthText.textContent = '';
                    strengthText.className = 'password-strength';
                    return;
                }
                
                let strength = 0;
                if (password.length >= 6) strength++;
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
                if (password.match(/\d/)) strength++;
                if (password.match(/[^a-zA-Z\d]/)) strength++;
                
                if (strength < 2) {
                    strengthText.textContent = 'Lemah';
                    strengthText.className = 'password-strength strength-weak';
                } else if (strength < 4) {
                    strengthText.textContent = 'Sedang';
                    strengthText.className = 'password-strength strength-medium';
                } else {
                    strengthText.textContent = 'Kuat';
                    strengthText.className = 'password-strength strength-strong';
                }
            });
        }
        
        // Form validation
        const form = document.getElementById('createUserForm');
        if (form) {
            form.addEventListener('submit', function(e) {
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
                
                // Validate password
                const password = document.getElementById('password').value;
                if (!password) {
                    errors.password = 'Password harus diisi';
                    valid = false;
                } else if (password.length < 6) {
                    errors.password = 'Password minimal 6 karakter';
                    valid = false;
                }
                
                // Validate confirm password
                const confirmPassword = document.getElementById('confirm_password').value;
                if (!confirmPassword) {
                    errors.confirm_password = 'Konfirmasi password harus diisi';
                    valid = false;
                } else if (password !== confirmPassword) {
                    errors.confirm_password = 'Password tidak cocok';
                    valid = false;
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
        }
        
        // Auto focus first field
        const namaField = document.getElementById('nama_lengkap');
        if (namaField) {
            namaField.focus();
        }
    </script>
</body>
</html>