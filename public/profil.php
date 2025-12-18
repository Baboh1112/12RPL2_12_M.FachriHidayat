<?php   
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");
$user_id = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);"><?= ucfirst($user['role']) ?> Panel</span>
                <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">👤</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Profil Pengguna
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Informasi Akun</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Kelola informasi profil Anda</p>
        </div>

        <div class="data-table">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td style="font-weight: 600; width: 30%;">Username</td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600;">Role</td>
                        <td>
                            <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; 
                                background: <?= $user['role'] == 'admin' ? 'rgba(37, 99, 235, 0.1)' : ($user['role'] == 'manajer' ? 'rgba(249, 115, 22, 0.1)' : 'rgba(16, 185, 129, 0.1)'); ?>; 
                                color: <?= $user['role'] == 'admin' ? 'var(--primary-color)' : ($user['role'] == 'manajer' ? 'var(--secondary-color)' : 'var(--success-color)'); ?>;">
                                <?= htmlspecialchars($user['role']) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td style="font-weight: 600;">Status</td>
                        <td>
                            <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; 
                                background: rgba(16, 185, 129, 0.1); color: var(--success-color);">
                                Aktif
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="<?= $user['role'] == 'admin' ? 'admin_dashboard.php' : ($user['role'] == 'manajer' ? 'manajer_dashboard.php' : 'staf_dashboard.php') ?>" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>