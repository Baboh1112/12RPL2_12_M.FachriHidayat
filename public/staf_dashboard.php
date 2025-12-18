<?php
session_start();
if ($_SESSION['role'] !== 'staf') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staf Dashboard - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="staf_dashboard.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Staf Panel</span>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--accent-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">S</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Staf Dashboard
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Staf</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Kelola proyek dan pengajuan Anda</p>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card fade-in-up">
                <h3>Ajukan Proyek</h3>
                <p>Buat pengajuan proyek baru untuk ditinjau</p>
                <a href="pengajuan_proyek.php" class="btn btn-primary">Ajukan</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Riwayat Proyek</h3>
                <p>Lihat proyek yang telah diajukan</p>
                <a href="riwayat_proyek.php" class="btn btn-secondary">Lihat</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Revisi Proyek</h3>
                <p>Proyek yang perlu direvisi</p>
                <a href="revisi_proyek_new.php" class="btn btn-warning" id="revisionBtn">
                    Revisi <span id="revisionBadge" style="display: none; background: var(--danger-color); color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; margin-left: 8px;">0</span>
                </a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Laporan</h3>
                <p>Lihat laporan proyek Anda</p>
                <a href="laporan.php" class="btn btn-accent">Lihat</a>
            </div>

            <div class="dashboard-card fade-in-up">
                <h3>Profil</h3>
                <p>Kelola informasi profil Anda</p>
                <a href="profil.php" class="btn btn-primary">Kelola</a>
            </div>
        </div>
    </div>

    <script>
        // Load revision count
        fetch('get_revision_count.php')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('revisionBadge');
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline';
                }
            })
            .catch(error => {
                console.log('Error loading revision count:', error);
            });
    </script>
</body>
</html>