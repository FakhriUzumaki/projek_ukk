<?php
// debug.php - Untuk debugging
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug Information</h2>";

// Cek session
echo "<h3>Session Status:</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Status: " . session_status() . " (2 = PHP_SESSION_ACTIVE)<br>";
echo "Session Data: <pre>";
print_r($_SESSION);
echo "</pre>";

// Cek koneksi database
echo "<h3>Database Connection:</h3>";
$host = "localhost";
$username = "root";
$password = "";
$database = "db_parkir";

$conn = mysqli_connect($host, $username, $password, $database);

if ($conn) {
    echo "✓ Database connection successful<br>";
    
    // Cek tabel user
    $query = "SELECT * FROM tb_user";
    $result = mysqli_query($conn, $query);
    
    if ($result) {
        echo "✓ User table exists<br>";
        echo "Total users: " . mysqli_num_rows($result) . "<br><br>";
        
        echo "<h4>User Data:</h4>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Username</th><th>Password</th><th>Role</th><th>Status</th></tr>";
        
        while ($user = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $user['id_user'] . "</td>";
            echo "<td>" . $user['username'] . "</td>";
            echo "<td>" . $user['password'] . "</td>";
            echo "<td>" . $user['role'] . "</td>";
            echo "<td>" . ($user['status_aktif'] ? 'Aktif' : 'Nonaktif') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "✗ Error querying user table: " . mysqli_error($conn) . "<br>";
    }
    
    mysqli_close($conn);
} else {
    echo "✗ Database connection failed: " . mysqli_connect_error() . "<br>";
}

// Cek POST data dari form login
echo "<h3>POST Data Test:</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<form method='POST'>";
    echo "Username: <input type='text' name='test_username' value='admin'><br>";
    echo "Password: <input type='password' name='test_password' value='admin123'><br>";
    echo "<button type='submit'>Test Login</button>";
    echo "</form>";
    
    if (isset($_POST['test_username'])) {
        $test_user = $_POST['test_username'];
        $test_pass = $_POST['test_password'];
        
        echo "<h4>Testing login with:</h4>";
        echo "Username: $test_user<br>";
        echo "Password: $test_pass<br>";
        
        // Coba koneksi dan query
        $conn = mysqli_connect($host, $username, $password, $database);
        if ($conn) {
            $test_user_escaped = mysqli_real_escape_string($conn, $test_user);
            $query = "SELECT * FROM tb_user WHERE username = '$test_user_escaped'";
            $result = mysqli_query($conn, $query);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                echo "<p style='color:green'>✓ User found in database!</p>";
                echo "DB Password: " . $user['password'] . "<br>";
                echo "Input Password: $test_pass<br>";
                
                if ($test_pass === $user['password']) {
                    echo "<p style='color:green'>✓ Password MATCH!</p>";
                    
                    // Simulasi login
                    $_SESSION['user_id'] = $user['id_user'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['logged_in'] = true;
                    
                    echo "<p style='color:green'>✓ Session set successfully!</p>";
                    echo "<a href='login.php'>Go to Login Page</a>";
                } else {
                    echo "<p style='color:red'>✗ Password MISMATCH!</p>";
                }
            } else {
                echo "<p style='color:red'>✗ User not found!</p>";
            }
            mysqli_close($conn);
        }
    }
} else {
    echo "<form method='POST'>";
    echo "<h4>Test Login Form:</h4>";
    echo "Username: <input type='text' name='test_username' value='admin'><br>";
    echo "Password: <input type='password' name='test_password' value='admin123'><br>";
    echo "<button type='submit'>Test Login</button>";
    echo "</form>";
}

// PHP Info
echo "<h3>PHP Configuration:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Session Save Path: " . session_save_path() . "<br>";
echo "Session Cookie Parameters: <pre>";
print_r(session_get_cookie_params());
echo "</pre>";

// File permissions
echo "<h3>File Permissions:</h3>";
$files = ['login.php', 'koneksi.php', 'admin/dashboard.php', 'petugas/dashboard.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        echo $file . ": " . substr(sprintf('%o', $perms), -4) . "<br>";
    } else {
        echo $file . ": NOT FOUND<br>";
    }
}
?>