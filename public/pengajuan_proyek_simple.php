<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has staff role
requireRole('staf');

$error_message = '';
$success_message = '';

// Show success message after redirect (PRG pattern)
if (isset($_GET['submitted']) && $_GET['submitted'] === '1') {
    $success_message = 'Pengajuan proyek berhasil! Proyek Anda sedang menunggu persetujuan admin.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error_message = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        // Sanitize and validate input
        $project_name = sanitizeInput($_POST['project_name'] ?? '');
        $location = sanitizeInput($_POST['location'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $estimated_budget = filter_var($_POST['estimated_budget'] ?? 0, FILTER_VALIDATE_FLOAT);
        $start_date = $_POST['start_date'] ?? '';
        $user_id = $_SESSION['user_id'];
        
        // Validate required fields
        if (empty($project_name)) {
            $error_message = 'Nama proyek harus diisi.';
        } elseif (empty($description)) {
            $error_message = 'Deskripsi proyek harus diisi.';
        } elseif (empty($start_date)) {
            $error_message = 'Tanggal mulai proyek harus diisi.';
        } else {
            $conn = getDatabaseConnection();
            
            // Check if projects table exists, if not use proyek table
            $check_table = "SHOW TABLES LIKE 'projects'";
            $table_result = executeQuery($conn, $check_table);
            $use_new_table = mysqli_num_rows($table_result) > 0;
            
            if ($use_new_table) {
                // Use new projects table
                $query = "INSERT INTO projects (project_name, description, location, user_id, estimated_budget, start_date, status) VALUES (?, ?, ?, ?, ?, ?, 'pending_approval')";
                $params = [$project_name, $description, $location, $user_id, $estimated_budget, $start_date];
            } else {
                // Use old proyek table
                $query = "INSERT INTO proyek (nama_proyek, deskripsi, lokasi, user_id, estimasi_biaya, waktu_pelaksanaan, status) VALUES (?, ?, ?, ?, ?, ?, 'menunggu_verifikasi')";
                $params = [$project_name, $description, $location, $user_id, $estimated_budget, $start_date];
            }
            
            $result = executeQuery($conn, $query, $params);
            
            if ($result) {
                $project_id = mysqli_insert_id($conn);
                
                // Handle file upload
                if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
                    $upload_dir = 'uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
                    $allowed_types = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif'];
                    
                    if (in_array($file_extension, $allowed_types) && $_FILES['document']['size'] <= 10 * 1024 * 1024) {
                        $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
                        $document_path = $upload_dir . $unique_filename;
                        
                        if (move_uploaded_file($_FILES['document']['tmp_name'], $document_path)) {
                            // Update project with document path
                            if ($use_new_table) {
                                $update_query = "UPDATE projects SET notes = ? WHERE id = ?";
                                executeQuery($conn, $update_query, ["Dokumen: " . $_FILES['document']['name'], $project_id]);
                            } else {
                                $update_query = "UPDATE proyek SET dokumen = ? WHERE id = ?";
                                executeQuery($conn, $update_query, [$document_path, $project_id]);
                            }
                        }
                    }
                }
                
                // Log activity
                logActivity('project_created', $use_new_table ? 'projects' : 'proyek', $project_id, null, [
                    'project_name' => $project_name,
                    'estimated_budget' => $estimated_budget
                ]);
                
                // Redirect to clear POST data and prevent resubmission (PRG pattern)
                header('Location: pengajuan_proyek_simple.php?submitted=1');
                exit;
            } else {
                $error_message = 'Gagal menyimpan pengajuan proyek. Error: ' . mysqli_error($conn);
            }
            
            closeDatabaseConnection($conn);
        }
    }
}

// Get clients for dropdown (if table exists)
$conn = getDatabaseConnection();
$clients_result = null;

$check_clients = "SHOW TABLES LIKE 'clients'";
$clients_table_result = executeQuery($conn, $check_clients);

if (mysqli_num_rows($clients_table_result) > 0) {
    $clients_query = "SELECT id, client_name FROM clients WHERE status = 'active' ORDER BY client_name";
    $clients_result = executeQuery($conn, $clients_query);
}
closeDatabaseConnection($conn);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Proyek - Aplikasi Jurnal</title>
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
                <span class="logo-text">Aplikasi Pengajuan dan Persetujuan Proyek</span>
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
                    <span style="font-size: 24px; color: white; font-weight: bold;">+</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Ajukan Proyek Baru
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Form Pengajuan</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Buat pengajuan proyek untuk ditinjau oleh admin</p>
        </div>

        <?php if ($error_message): ?>
            <div class="status-message error-msg" style="margin-bottom: 24px;">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="status-message success-msg" style="margin-bottom: 24px;">
                <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="fade-in-up">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="form-group">
                <label class="form-label" for="project_name">Nama Proyek *</label>
                <input type="text" name="project_name" id="project_name" class="form-input" placeholder="Masukkan nama proyek" required value="<?= htmlspecialchars($_POST['project_name'] ?? '') ?>">
            </div>
            
            <?php if ($clients_result): ?>
            <div class="form-group">
                <label class="form-label" for="client_id">Klien</label>
                <select name="client_id" id="client_id" class="form-input">
                    <option value="">Pilih Klien (Opsional)</option>
                    <?php while ($client = mysqli_fetch_assoc($clients_result)): ?>
                        <option value="<?= $client['id'] ?>" <?= ($_POST['client_id'] ?? '') == $client['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($client['client_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label class="form-label" for="location">Lokasi</label>
                <input type="text" name="location" id="location" class="form-input" placeholder="Lokasi pelaksanaan proyek" value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="description">Deskripsi Proyek *</label>
                <textarea name="description" id="description" class="form-textarea" placeholder="Jelaskan detail proyek secara lengkap" rows="4" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="estimated_budget">Estimasi Biaya (Rp)</label>
                <input type="number" name="estimated_budget" id="estimated_budget" class="form-input" placeholder="0" min="0" step="1000" value="<?= htmlspecialchars($_POST['estimated_budget'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="start_date">Tanggal Mulai Proyek *</label>
                <input type="date" name="start_date" id="start_date" class="form-input" required value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="document">Upload Proposal</label>
                <input type="file" name="document" id="document" class="form-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif">
                <small style="color: var(--text-muted); font-size: 12px;">Format yang diperbolehkan: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF (Max: 10MB)</small>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">
                <span>Ajukan Proyek</span>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 24px;">
            <a href="staf_dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>
