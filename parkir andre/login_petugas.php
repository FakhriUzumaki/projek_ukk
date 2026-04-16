<?php
// login_petugas.php - Login khusus untuk Petugas
session_start();

// Debug mode
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Redirect jika sudah login sebagai petugas
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] === 'petugas') {
        header("Location: petugas/dashboard.php");
        exit();
    } elseif ($_SESSION['role'] === 'admin') {
        // Jika yang login admin, redirect ke admin dashboard
        header("Location: admin/dashboard.php");
        exit();
    }
}

$error = '';
$success = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    // Validasi input
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        // Include koneksi database
        require_once 'koneksi.php';
        
        if (!isset($conn) || !$conn) {
            $error = "Koneksi database gagal!";
        } else {
            // Escape input untuk keamanan
            $username = mysqli_real_escape_string($conn, $username);
            
            // Query khusus untuk petugas
            $query = "SELECT * FROM tb_user 
                     WHERE username = '$username' 
                     AND role = 'petugas' 
                     AND status_aktif = 1 
                     LIMIT 1";
            
            $result = mysqli_query($conn, $query);
            
            if (!$result) {
                $error = "Error query database: " . mysqli_error($conn);
            } elseif (mysqli_num_rows($result) === 1) {
                $user = mysqli_fetch_assoc($result);
                
                // Verifikasi password
                if ($password === $user['password']) {
                    // Login berhasil
                    session_regenerate_id(true);
                    
                    // Set session variables
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    // PERBAIKAN: Log aktivitas dengan fungsi yang benar
                    logActivity($conn, $user['id_user'], 'Login sebagai Petugas');
                    
                    // Redirect ke petugas dashboard
                    header("Location: petugas/dashboard.php");
                    exit();
                } else {
                    $error = "Password salah!";
                }
            } else {
                $error = "Username tidak ditemukan atau bukan petugas!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas - Sistem Parkir</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            width: 100%;
            max-width: 450px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }
        
        .login-header {
            background: #2c3e50;
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .login-header p {
            opacity: 0.8;
            font-size: 14px;
        }
        
        .back-link {
            position: absolute;
            top: 20px;
            left: 20px;
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .login-body {
            padding: 40px;
        }
        
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
            font-size: 14px;
        }
        
        .alert-error {
            background: #fdeaea;
            color: #c33;
            border: 1px solid #f9c6c6;
        }
        
        .alert-success {
            background: #eafde9;
            color: #2d7a2d;
            border: 1px solid #c6f9c6;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            background: #2980b9;
        }
        
        .btn-login:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .demo-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 25px;
            font-size: 13px;
        }
        
        .demo-info h4 {
            color: #333;
            margin-bottom: 10px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .demo-info ul {
            list-style: none;
            padding-left: 0;
        }
        
        .demo-info li {
            margin-bottom: 8px;
            padding: 8px;
            background: white;
            border-radius: 5px;
            border-left: 3px solid #3498db;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 25px;
            color: #666;
            font-size: 12px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .role-indicator {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-top: 10px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-secondary {
            flex: 1;
            padding: 14px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .shift-info {
            background: #e8f4fc;
            border: 1px solid #3498db;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
        }
        
        .shift-info h4 {
            color: #2980b9;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>
    <a href="login.php" class="back-link">
        ← Kembali ke Pilihan Role
    </a>
    
    <div class="login-container">
        <div class="login-header">
            <h1>👮‍♂️ Login Petugas</h1>
            <p>Hanya untuk user dengan role Petugas Parkir</p>
            <div class="role-indicator">ROLE: PETUGAS PARKIR</div>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="username">Username Petugas</label>
                    <input type="text" id="username" name="username" 
                           placeholder="Masukkan username petugas" required
                           autocomplete="username"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Password Petugas</label>
                    <input type="password" id="password" name="password" 
                           placeholder="Masukkan password petugas" required
                           autocomplete="current-password">
                </div>
                
                <button type="submit" class="btn-login" id="loginBtn">
                    Login sebagai Petugas
                </button>
            </form>
            
            <div class="demo-info">
                <h4>🔐 Kredensial Petugas Default:</h4>
                <ul>
                    <li><strong>Username:</strong> petugas | <strong>Password:</strong> petugas123</li>
                    <li><strong>Username:</strong> budi | <strong>Password:</strong> budi123</li>
                </ul>
                <p style="margin-top: 10px; font-size: 12px; color: #666;">
                    <strong>Catatan:</strong> Hanya user dengan role "petugas" yang dapat login di halaman ini.
                </p>
            </div>
            
            <div class="shift-info">
                <h4>🕐 Informasi Shift:</h4>
                <p>Shift 1: 06:00 - 14:00</p>
                <p>Shift 2: 14:00 - 22:00</p>
                <p>Shift 3: 22:00 - 06:00</p>
            </div>
            
            <div class="form-actions">
                <a href="login.php" class="btn-secondary">← Kembali</a>
                <a href="login_admin.php" class="btn-secondary">Login sebagai Admin →</a>
            </div>
            
            <div class="login-footer">
                <p>© 2024 Sistem Parkir - Petugas Parkir Access Only</p>
                <p style="margin-top: 5px;">
                    <?php 
                    echo "PHP: " . phpversion() . " | ";
                    echo "Session: " . (session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive');
                    ?>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();
            const btn = document.getElementById('loginBtn');
            
            if (!username || !password) {
                e.preventDefault();
                alert('Username dan password harus diisi!');
                return false;
            }
            
            // Disable button saat submit
            btn.disabled = true;
            btn.innerHTML = 'Memproses Login...';
            return true;
        });
        
        // Auto-focus username field
        document.getElementById('username').focus();
    </script>
</body>
</html>