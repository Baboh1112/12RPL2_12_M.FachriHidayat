<?php
require_once 'includes/config_simple.php';

$error_message = '';
$success_message = '';

// Handle error messages from URL parameters
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'session_expired':
            $error_message = 'Sesi Anda telah berakhir. Silakan login kembali.';
            break;
        case 'access_denied':
            $error_message = 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman tersebut.';
            break;
        case 'logout':
            $success_message = 'Anda telah berhasil logout.';
            break;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Token keamanan tidak valid. Silakan coba lagi.';
    } elseif (empty($username) || empty($password)) {
        $error_message = 'Username dan password harus diisi.';
    } else {
        $conn = getDatabaseConnection();
        
        // Get user with prepared statement
        $user_query = "SELECT id, username, password, role, status, full_name FROM users WHERE username = ? AND status = 'active'";
        $user_result = executeQuery($conn, $user_query, [$username]);
        $user = mysqli_fetch_assoc($user_result);
        
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['last_activity'] = time();
            
            // Update last login
            $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
            executeQuery($conn, $update_query, [$user['id']]);
            
            // Log successful login
            logActivity('login_success', 'users', $user['id'], null, ['username' => $username]);
            
            $success_message = 'Login berhasil! Mengarahkan...';
            
            // Redirect based on role
            $role = strtolower($user['role']);
            $redirect_url = match($role) {
                'admin' => 'admin_dashboard.php',
                'manajer' => 'manajer_dashboard.php',
                'manager' => 'manajer_dashboard.php',
                'staf' => 'staf_dashboard.php',
                default => 'login.php'
            };
            
            header("Refresh:1; url=$redirect_url");
            exit;
        } else {
            $error_message = 'Username atau password salah!';
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            logActivity('login_failed', null, null, null, ['ip' => $ip_address, 'username' => $username]);
        }
        
        closeDatabaseConnection($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Jurnal</title>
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
                Aplikasi 
            </h1>
            <p style="color: var(--text-secondary); font-size: 16px;">Pengajuan dan Persetujuan Proyek</p>
        </div>
        
        <?php if ($error_message): ?>
            <div class="status-message error-msg"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="status-message success-msg"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <form method="POST" class="fade-in-up">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" name="username" id="username" class="form-input" placeholder="Masukkan username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" name="password" id="password" class="form-input" placeholder="Masukkan password" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">
                <span>Masuk ke Sistem</span>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border-color);">
            <p style="color: var(--text-muted); margin-bottom: 16px; font-size: 14px;">Belum memiliki akun?</p>
            <a href="register.php" class="btn btn-secondary" style="display: inline-block; padding: 12px 24px; font-size: 14px;">
                Buat Akun Baru
            </a>
        </div>
        
        <div style="text-align: center; margin-top: 24px;">
            <p style="color: var(--text-muted); font-size: 12px;">© 2025 Aplikasi. Pengajuan dan Persetujuan Proyek.</p>
        </div>
    </div>
</body>
</html>