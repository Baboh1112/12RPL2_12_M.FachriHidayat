<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if (isset($_GET['username'])) {
    $username = mysqli_real_escape_string($conn, $_GET['username']);
    
    // Cek apakah user yang akan dihapus adalah admin
    $check_query = "SELECT role FROM users WHERE username = '$username'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $user_data = mysqli_fetch_assoc($check_result);
        
        if ($user_data['role'] == 'admin') {
            header("Location: manajemen_klien.php?msg=cannot_delete_admin");
            exit;
        }
        
        // Hapus user
        $delete_query = "DELETE FROM users WHERE username = '$username'";
        
        if (mysqli_query($conn, $delete_query)) {
            header("Location: manajemen_klien.php?msg=delete_success");
            exit;
        } else {
            header("Location: manajemen_klien.php?msg=error");
            exit;
        }
    } else {
        header("Location: manajemen_klien.php?msg=user_not_found");
        exit;
    }
} else {
    header("Location: manajemen_klien.php");
    exit;
}
?>





















