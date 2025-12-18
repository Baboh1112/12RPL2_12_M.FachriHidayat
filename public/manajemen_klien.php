<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
$conn = mysqli_connect("localhost", "root", "", "Db_jurnal");
// Menggunakan tabel users sebagai data klien untuk sementara
$result = mysqli_query($conn, "SELECT username, role FROM users WHERE role = 'staf'");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Klien - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
</head>
<body>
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
                <a href="admin_dashboard.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">🏢</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Manajemen Data Klien
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Panel Administrasi</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Kelola data klien dan pengguna</p>
        </div>

        <div class="topbar">
            <div class="left">
                <span class="title">Data Klien</span>
            </div>
            <div class="controls">
                <input type="search" id="searchInput" placeholder="Cari username..." />
                <select id="roleFilter">
                    <option value="">Semua Role</option>
                    <option value="staf">Staf</option>
                    <option value="manajer">Manajer</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="status-message <?= $_GET['msg'] == 'error' || $_GET['msg'] == 'username_exists' || $_GET['msg'] == 'user_not_found' || $_GET['msg'] == 'cannot_delete_admin' ? 'error' : 'success' ?>" style="margin-bottom: 24px;">
                <?php
                switch($_GET['msg']) {
                    case 'edit_success':
                        echo '✅ User berhasil diperbarui!';
                        break;
                    case 'delete_success':
                        echo '✅ User berhasil dihapus!';
                        break;
                    case 'username_exists':
                        echo '❌ Username sudah digunakan!';
                        break;
                    case 'user_not_found':
                        echo '❌ User tidak ditemukan!';
                        break;
                    case 'cannot_delete_admin':
                        echo '❌ Tidak dapat menghapus user admin!';
                        break;
                    case 'error':
                        echo '❌ Terjadi kesalahan saat memproses data!';
                        break;
                    default:
                        echo '✅ Data berhasil diperbarui!';
                }
                ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper data-table" style="max-height: 70vh; overflow: auto;">
            <table class="table-sticky table-nowrap" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td>
                            <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; 
                                background: rgba(16, 185, 129, 0.1); color: var(--success-color);">
                                <?= htmlspecialchars($row['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span style="padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; 
                                background: rgba(16, 185, 129, 0.1); color: var(--success-color);">
                                Aktif
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 8px;">
                                <button onclick="editUser('<?= htmlspecialchars($row['username']) ?>', '<?= htmlspecialchars($row['role']) ?>')" class="btn btn-sm btn-primary">Edit</button>
                                <button onclick="deleteUser('<?= htmlspecialchars($row['username']) ?>')" class="btn btn-sm btn-danger">Hapus</button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="admin_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 24px; color: var(--text-primary);">Edit User</h3>
            <form method="POST" action="proses_edit_user.php" id="editUserForm">
                <input type="hidden" name="username_old" id="editUsernameOld">
                
                <div style="max-height: 60vh; overflow-y: auto; padding-right: 8px;">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" id="editUsername" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" id="editRole" class="form-input" required>
                        <option value="admin">Admin</option>
                        <option value="manajer">Manajer</option>
                        <option value="staf">Staf</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" class="form-input" placeholder="Masukkan password baru">
                </div>
                </div>

                <div style="display: flex; gap: 12px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditUserModal()" class="btn btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(username, role) {
            document.getElementById('editUsernameOld').value = username;
            document.getElementById('editUsername').value = username;
            document.getElementById('editRole').value = role;
            document.getElementById('editUserModal').style.display = 'block';
        }

        function deleteUser(username) {
            if (confirm('Apakah Anda yakin ingin menghapus user "' + username + '"?')) {
                window.location.href = 'proses_hapus_user.php?username=' + encodeURIComponent(username);
            }
        }

        function closeEditUserModal() {
            document.getElementById('editUserModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editUserModal');
            if (event.target === modal) {
                closeEditUserModal();
            }
        }

        // Client-side filter for table
        const searchInput = document.getElementById('searchInput');
        const roleFilter = document.getElementById('roleFilter');
        const tableBody = document.querySelector('.data-table tbody');

        function applyFilters() {
            const q = (searchInput?.value || '').toLowerCase();
            const role = (roleFilter?.value || '').toLowerCase();
            if (!tableBody) return;
            const rows = tableBody.querySelectorAll('tr');
            rows.forEach(tr => {
                const tds = tr.querySelectorAll('td');
                const username = (tds[0]?.innerText || '').toLowerCase();
                const roleText = (tds[1]?.innerText || '').toLowerCase();
                const matchQ = !q || username.includes(q);
                const matchRole = !role || roleText.includes(role);
                tr.style.display = (matchQ && matchRole) ? '' : 'none';
            });
        }

        searchInput?.addEventListener('input', applyFilters);
        roleFilter?.addEventListener('change', applyFilters);
    </script>
</body>
</html>