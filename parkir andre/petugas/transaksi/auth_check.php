<?php
// includes/auth_check.php
session_start();

function getUserData() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    global $conn;
    $user_id = $_SESSION['user_id'];
    $query = mysqli_query($conn, "SELECT * FROM tb_user WHERE id_user = '$user_id'");
    $user = mysqli_fetch_assoc($query);
    
    return $user;
}
?>