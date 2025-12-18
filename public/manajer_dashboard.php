<?php
session_start();
$role = strtolower($_SESSION['role'] ?? '');
if ($role !== 'manajer' && $role !== 'manager') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajer Dashboard - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body data-theme="<?php echo isset($_SESSION['theme']) ? htmlspecialchars($_SESSION['theme']) : 'dark'; ?>">
    <?php include 'includes/theme_toggle.php'; ?>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="manajer_dashboard.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Manajer Panel</span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--accent-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">M</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Manajer Dashboard
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Manajemen</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Kelola dan pantau proyek perusahaan</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card fade-in-up">
                <h3>Lihat Proyek</h3>
                <p>Pantau proyek yang sedang berjalan</p>
                <a href="daftar_proyek.php" class="btn btn-primary">Lihat</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Laporan Proyek</h3>
                <p>Lihat laporan dan analisis proyek</p>
                <a href="laporan_admin.php" class="btn btn-secondary">Lihat</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Pengajuan Proyek</h3>
                <p>Tinjau pengajuan proyek baru</p>
                <a href="verifikasi_pengajuan.php" class="btn btn-accent">Tinjau</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Profil</h3>
                <p>Kelola informasi profil Anda</p>
                <a href="profil.php" class="btn btn-primary">Kelola</a>
            </div>
        </div>
    </div>
</body>
</html>