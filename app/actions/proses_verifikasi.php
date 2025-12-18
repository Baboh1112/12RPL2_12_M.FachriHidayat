<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $proyek_id = $_POST['proyek_id'];
    $aksi = $_POST['aksi'];

    if ($aksi == 'approve') {
        // Setujui proyek
        mysqli_query($conn, "UPDATE proyek SET status='disetujui', catatan=NULL WHERE id='$proyek_id'");
        header("Location: verifikasi_pengajuan.php?msg=disetujui");
        exit;
    } elseif ($aksi == 'reject' || $aksi == 'revise') {
        // Tampilkan form alasan
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Verifikasi Proyek - Aplikasi Jurnal</title>
            <link rel="stylesheet" href="styles.css">
            <link rel="icon" type="image/x-icon" href="favicon.ico">
        </head>
        <body>
            <div class="glass-container fade-in-up">
                <div style="text-align: center; margin-bottom: 32px;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px;">
                        <?= $aksi == 'reject' ? 'Tolak' : 'Revisi' ?> Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 16px;">Berikan alasan untuk <?= $aksi == 'reject' ? 'penolakan' : 'revisi' ?> proyek</p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="proyek_id" value="<?= htmlspecialchars($proyek_id) ?>">
                    <input type="hidden" name="aksi" value="<?= htmlspecialchars($aksi) ?>">
                    
                    <div class="form-group">
                        <label class="form-label">Catatan/Alasan</label>
                        <textarea name="catatan" class="form-textarea" placeholder="Masukkan alasan <?= $aksi == 'reject' ? 'penolakan' : 'revisi' ?> proyek" required></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 12px; justify-content: center;">
                        <a href="verifikasi_pengajuan.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" name="submit_catatan" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </body>
        </html>
        <?php
        exit;
    } elseif (isset($_POST['submit_catatan'])) {
        // Proses alasan penolakan/revisi
        $catatan = $_POST['catatan'];
        $aksi = $_POST['aksi'];
        $status = $aksi == 'reject' ? 'ditolak' : 'revisi';
        mysqli_query($conn, "UPDATE proyek SET status='$status', catatan='" . mysqli_real_escape_string($conn, $catatan) . "' WHERE id='$proyek_id'");
        header("Location: verifikasi_pengajuan.php?msg=$status");
        exit;
    }
} else {
    header("Location: verifikasi_pengajuan.php");
    exit;
}