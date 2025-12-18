<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    
</head>
<body data-theme="<?php echo isset($_SESSION['theme']) ? htmlspecialchars($_SESSION['theme']) : 'dark'; ?>">
    <?php include 'includes/theme_toggle.php'; ?>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="admin_dashboard.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Admin Panel</span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>
    <div class="app-shell">
        <aside class="sidebar">
            <h4>Navigasi</h4>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <div class="nav-section"></div>
            <a href="verifikasi_pengajuan.php">Verifikasi & Persetujuan</a>
            <a href="daftar_proyek.php">Manajemen Proyek</a>
            <a href="manajemen_user.php">Manajemen User</a>
            <a href="manajemen_klien.php">Data Klien</a>
            <a href="laporan_admin.php">Laporan</a>
        </aside>
        <main class="content-area">
            <div class="topbar">
                <div class="left">
                    <span class="title">Admin Dashboard</span>
                </div>
                <div class="controls"></div>
            </div>
            <div class="dashboard-grid">
                <div class="dashboard-card fade-in-up">
                    <h3>Verifikasi & Persetujuan</h3>
                    <p>Kelola pengajuan proyek dan berikan persetujuan</p>
                    <a href="verifikasi_pengajuan.php" class="btn btn-primary">Akses</a>
                </div>
                <div class="dashboard-card fade-in-up">
                    <h3>Manajemen Proyek</h3>
                    <p>Pantau dan kelola proyek yang sedang berjalan</p>
                    <a href="daftar_proyek.php" class="btn btn-secondary">Akses</a>
                </div>
                <div class="dashboard-card fade-in-up">
                    <h3>Manajemen User</h3>
                    <p>Kelola akun pengguna dan hak akses</p>
                    <a href="manajemen_user.php" class="btn btn-accent">Akses</a>
                </div>
                <div class="dashboard-card fade-in-up">
                    <h3>Data Klien</h3>
                    <p>Kelola informasi dan data klien</p>
                    <a href="manajemen_klien.php" class="btn btn-primary">Akses</a>
                </div>
                <div class="dashboard-card fade-in-up">
                    <h3>Laporan</h3>
                    <p>Lihat laporan dan analisis proyek</p>
                    <a href="laporan_admin.php" class="btn btn-secondary">Akses</a>
                </div>
                <div class="dashboard-card fade-in-up">
                    <h3>Pengajuan Proyek</h3>
                    <p>Lihat daftar pengajuan proyek baru</p>
                    <a href="daftar_pengajuan.php" class="btn btn-accent">Akses</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>