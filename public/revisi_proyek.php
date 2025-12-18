<?php
session_start();
if ($_SESSION['role'] !== 'staf') {
    header("Location: login.php");
    exit;
}
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");
$user_id = $_SESSION['user_id'];

// Ambil proyek yang perlu direvisi
$result = mysqli_query($conn, "SELECT p.*, u.username FROM proyek p JOIN users u ON p.user_id = u.id WHERE p.user_id = '$user_id' AND p.status = 'revisi'");
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revisi Proyek - Aplikasi Jurnal</title>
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
                <a href="staf_dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--warning-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">🔄</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Revisi Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Staf</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Proyek yang perlu direvisi berdasarkan feedback admin</p>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="status-message <?= $_GET['msg'] == 'error' ? 'error' : 'success' ?>" style="margin-bottom: 24px;">
                <?php
                switch($_GET['msg']) {
                    case 'revisi_berhasil':
                        echo '✅ Revisi proyek berhasil dikirim!';
                        break;
                    case 'error':
                        echo '❌ Terjadi kesalahan saat mengirim revisi!';
                        break;
                    default:
                        echo '✅ Proyek berhasil diperbarui!';
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="data-table">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Nama Proyek</th>
                            <th>Lokasi</th>
                            <th>Estimasi Biaya</th>
                            <th>Waktu Pelaksanaan</th>
                            <th>Catatan Revisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nama_proyek']) ?></td>
                            <td><?= htmlspecialchars($row['lokasi']) ?></td>
                            <td>Rp <?= number_format($row['estimasi_biaya'], 0, ',', '.') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['waktu_pelaksanaan'])) ?></td>
                            <td>
                                <div style="max-width: 200px; word-wrap: break-word;">
                                    <?= htmlspecialchars($row['catatan'] ?? 'Tidak ada catatan') ?>
                                </div>
                            </td>
                            <td>
                                <button onclick="showRevisionModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama_proyek']) ?>', '<?= htmlspecialchars($row['lokasi']) ?>', '<?= $row['estimasi_biaya'] ?>', '<?= $row['waktu_pelaksanaan'] ?>', '<?= htmlspecialchars($row['catatan'] ?? '') ?>')" class="btn btn-warning">
                                    Revisi
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
                <div style="font-size: 48px; margin-bottom: 16px;">✅</div>
                <p>Tidak ada proyek yang perlu direvisi</p>
                <a href="staf_dashboard.php" class="btn btn-primary" style="margin-top: 16px;">Kembali ke Dashboard</a>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 24px;">
            <a href="staf_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Modal Revisi -->
    <div id="revisionModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; backdrop-filter: blur(10px);">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 16px; padding: 32px; width: min(640px, 92vw); max-height: 90vh; overflow-y: auto; box-shadow: var(--shadow-xl); box-sizing: border-box;">
            <h3 style="margin-bottom: 24px; color: var(--text-primary);">Revisi Proyek</h3>
            <form method="POST" action="app/actions/proses_revisi.php" id="revisionForm">
                <input type="hidden" name="proyek_id" id="revisionProyekId">
                
                <div class="form-group">
                    <label class="form-label">Nama Proyek</label>
                    <input type="text" name="nama_proyek" id="revisionNamaProyek" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Lokasi</label>
                    <input type="text" name="lokasi" id="revisionLokasi" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Estimasi Biaya (Rp)</label>
                    <input type="number" name="estimasi_biaya" id="revisionEstimasiBiaya" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Waktu Pelaksanaan</label>
                    <input type="date" name="waktu_pelaksanaan" id="revisionWaktuPelaksanaan" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Dokumen Pendukung</label>
                    <input type="file" name="dokumen" class="form-input" accept=".pdf,.doc,.docx">
                    <small style="color: var(--text-muted); font-size: 12px;">Format: PDF, DOC, DOCX (Maksimal 5MB)</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Catatan Revisi dari Admin</label>
                    <textarea class="form-textarea" id="revisionCatatan" readonly style="background: var(--surface-bg); color: var(--text-muted);"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Catatan Tambahan (Opsional)</label>
                    <textarea name="catatan_tambahan" class="form-textarea" placeholder="Tambahkan catatan atau penjelasan revisi"></textarea>
                </div>
                
                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeRevisionModal()" class="btn btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-warning">
                        Kirim Revisi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showRevisionModal(id, nama, lokasi, biaya, waktu, catatan) {
            document.getElementById('revisionProyekId').value = id;
            document.getElementById('revisionNamaProyek').value = nama;
            document.getElementById('revisionLokasi').value = lokasi;
            document.getElementById('revisionEstimasiBiaya').value = biaya;
            document.getElementById('revisionWaktuPelaksanaan').value = waktu;
            document.getElementById('revisionCatatan').value = catatan;
            document.getElementById('revisionModal').style.display = 'block';
        }

        function closeRevisionModal() {
            document.getElementById('revisionModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('revisionModal');
            if (event.target === modal) {
                closeRevisionModal();
            }
        }
    </script>
</body>
</html>
