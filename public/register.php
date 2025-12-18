<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = 'staf'; // Default role

    if ($password !== $confirm_password) {
        echo "<div class='status-message error-msg'>Password tidak cocok!</div>";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', '$role')";
        
        if (mysqli_query($conn, $sql)) {
            echo "<div class='status-message success-msg'>Registrasi berhasil! Silakan login.</div>";
            header("Refresh:2; url=login.php");
        } else {
            echo "<div class='status-message error-msg'>Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="width: 80px; height: 80px; background: var(--primary-color); border-radius: 8px; margin: 0 auto 24px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-lg); position: relative; overflow: hidden; border: 2px solid #1e40af;">
                <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: #ffffff; clip-path: polygon(50% 0%, 0% 100%, 100% 100%);"></div>
                <div style="position: absolute; top: 8px; left: 8px; color: var(--secondary-color); font-weight: bold; font-size: 16px; z-index: 2;">J</div>
                <div style="position: absolute; top: 8px; right: 8px; color: var(--secondary-color); font-weight: bold; font-size: 16px; z-index: 2;">N</div>
                <div style="position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); color: var(--secondary-color); font-weight: bold; font-size: 20px; z-index: 2;">A</div>
            </div>
            <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                Daftar Akun Baru
            </h1>
            <p style="color: var(--text-secondary); font-size: 16px;">Buat akun untuk mengakses sistem perusahaan</p>
        </div>
        
        <form method="POST" class="fade-in-up">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-input" placeholder="Pilih username unik" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" placeholder="Buat password kuat" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="confirm_password" class="form-input" placeholder="Ulangi password" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">
                <span>Daftar Akun</span>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border-color);">
            <p style="color: var(--text-muted); margin-bottom: 16px; font-size: 14px;">Sudah memiliki akun?</p>
            <a href="login.php" class="btn btn-secondary" style="display: inline-block; padding: 12px 24px; font-size: 14px;">
                Masuk ke Sistem
            </a>
        </div>
        
        <div style="text-align: center; margin-top: 24px;">
            <p style="color: var(--text-muted); font-size: 12px;">© 2024 Aplikasi Jurnal. Sistem Manajemen Proyek.</p>
        </div>
    </div>
</body>
</html>