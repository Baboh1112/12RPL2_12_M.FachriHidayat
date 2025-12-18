<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_old = mysqli_real_escape_string($conn, $_POST['username_old']);
    $username_new = mysqli_real_escape_string($conn, $_POST['username']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $password = $_POST['password'];
    
    // Cek apakah username baru sudah ada (kecuali username lama)
    $check_query = "SELECT * FROM users WHERE username = '$username_new' AND username != '$username_old'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        header("Location: manajemen_klien.php?msg=username_exists");
        exit;
    }
    
    // Update user
    if (!empty($password)) {
        // Update dengan password baru
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET username = '$username_new', role = '$role', password = '$hashed_password' WHERE username = '$username_old'";
    } else {
        // Update tanpa mengubah password
        $update_query = "UPDATE users SET username = '$username_new', role = '$role' WHERE username = '$username_old'";
    }
    
    if (mysqli_query($conn, $update_query)) {
        header("Location: manajemen_klien.php?msg=edit_success");
        exit;
    } else {
        header("Location: manajemen_klien.php?msg=error");
        exit;
    }
} else {
    header("Location: manajemen_klien.php");
    exit;
}
?>





















