<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has staff role
requireRole('staf');

$error_message = '';
$success_message = '';
$project_id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);

if (!$project_id) {
    header("Location: revisi_proyek_new.php");
    exit;
}

// Get project data with dual-schema support
$conn = getDatabaseConnection();
$use_new_schema = false;
$query_legacy = "SELECT p.*, u.username, u.full_name 
                 FROM proyek p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE p.id = ? AND p.user_id = ? AND p.status = 'revisi'";
$result = executeQuery($conn, $query_legacy, [$project_id, $_SESSION['user_id']]);
$project = $result ? mysqli_fetch_assoc($result) : null;

if (!$project) {
    $query_new = "SELECT p.*, u.username, u.full_name 
                  FROM projects p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.id = ? AND p.user_id = ? AND p.status = 'needs_revision'";
    $result_new = executeQuery($conn, $query_new, [$project_id, $_SESSION['user_id']]);
    $project = $result_new ? mysqli_fetch_assoc($result_new) : null;
    if ($project) {
        $use_new_schema = true;
    } else {
        closeDatabaseConnection($conn);
        header("Location: revisi_proyek_new.php");
        exit;
    }
}

// Get clients for dropdown (optional, if table exists)
$clients_query = "SELECT id, client_name FROM clients WHERE status = 'active' ORDER BY client_name";
$clients_result = executeQuery($conn, $clients_query);
closeDatabaseConnection($conn);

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
        $client_id = filter_var($_POST['client_id'] ?? 0, FILTER_VALIDATE_INT);
        $revision_notes = sanitizeInput($_POST['revision_notes'] ?? '');
        
        // Validate required fields
        if (empty($project_name)) {
            $error_message = 'Nama proyek harus diisi.';
        } elseif (empty($description)) {
            $error_message = 'Deskripsi proyek harus diisi.';
        } elseif (empty($start_date)) {
            $error_message = 'Tanggal mulai proyek harus diisi.';
        } else {
            $conn = getDatabaseConnection();
            
            // Handle file upload
            $document_path = '';
            if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
                $file_validation = validateFileUpload($_FILES['document']);
                
                if (!$file_validation['success']) {
                    $error_message = $file_validation['message'];
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/projects/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    // Generate unique filename
                    $file_extension = $file_validation['extension'];
                    $unique_filename = 'revision_' . uniqid() . '_' . time() . '.' . $file_extension;
                    $document_path = $upload_dir . $unique_filename;
                    
                    if (!move_uploaded_file($_FILES['document']['tmp_name'], $document_path)) {
                        $error_message = 'Gagal mengupload dokumen.';
                    }
                }
            }
            
            if (empty($error_message)) {
                // Decide schema by checking project existence with expected revision status
                $updated_schema = null;
                $result = false;

                $exists_legacy = executeQuery($conn, "SELECT id FROM proyek WHERE id = ? AND user_id = ? AND status = 'revisi'", [$project_id, $_SESSION['user_id']]);
                if ($exists_legacy && mysqli_num_rows($exists_legacy) > 0) {
                    // Legacy update with dynamic document column
                    $doc_column = '';
                    $col_chk = executeQuery($conn, "SHOW COLUMNS FROM proyek LIKE 'dokumen'");
                    if ($col_chk && mysqli_num_rows($col_chk) > 0) {
                        $doc_column = 'dokumen';
                    } else {
                        $col_chk2 = executeQuery($conn, "SHOW COLUMNS FROM proyek LIKE 'dokumen_path'");
                        if ($col_chk2 && mysqli_num_rows($col_chk2) > 0) {
                            $doc_column = 'dokumen_path';
                        }
                    }

                    $set_sql = "nama_proyek = ?, deskripsi = ?, lokasi = ?, estimasi_biaya = ?, waktu_pelaksanaan = ?, status = 'menunggu_verifikasi', catatan = ?";
                    $params = [
                        $project_name,
                        $description,
                        $location,
                        $estimated_budget,
                        $start_date,
                        $revision_notes
                    ];
                    if (!empty($document_path) && $doc_column !== '') {
                        $set_sql .= ", $doc_column = ?";
                        $params[] = $document_path;
                    }
                    $params[] = $project_id;
                    $legacy_query = "UPDATE proyek SET $set_sql WHERE id = ?";
                    $result = executeQuery($conn, $legacy_query, $params);
                    if ($result !== false) { $updated_schema = 'legacy'; }
                } else {
                    // Check new schema existence
                    $exists_new = executeQuery($conn, "SELECT id FROM projects WHERE id = ? AND user_id = ? AND status = 'needs_revision'", [$project_id, $_SESSION['user_id']]);
                    if ($exists_new && mysqli_num_rows($exists_new) > 0) {
                        $result = executeQuery($conn, "UPDATE projects SET 
                            project_name = ?, 
                            description = ?, 
                            location = ?, 
                            client_id = ?, 
                            estimated_budget = ?, 
                            start_date = ?, 
                            status = 'pending_approval',
                            notes = ?
                            WHERE id = ?", [
                                $project_name,
                                $description,
                                $location,
                                $client_id ?: null,
                                $estimated_budget,
                                $start_date,
                                $revision_notes,
                                $project_id
                            ]);
                        if ($result !== false) { $updated_schema = 'new'; }
                    }
                }
                
                if ($result) {
                    // Log activity
                    logActivity('project_revised', $updated_schema === 'new' ? 'projects' : 'proyek', $project_id, null, [
                        'project_name' => $project_name,
                        'revision_notes' => $revision_notes
                    ]);
                    
                    // Create notification for admin
                    $admin_query = "SELECT id FROM users WHERE role = 'admin' AND status = 'active'";
                    $admin_result = executeQuery($conn, $admin_query);
                    while ($admin = mysqli_fetch_assoc($admin_result)) {
                        createNotification(
                            $admin['id'],
                            'Proyek Direvisi',
                            "Proyek '$project_name' telah direvisi oleh " . $_SESSION['full_name'],
                            'info',
                            $updated_schema === 'new' ? 'projects' : 'proyek',
                            $project_id
                        );
                    }
                    
                    // Redirect to clear POST data and return to revision list with success message (PRG pattern)
                    header('Location: revisi_proyek_new.php?revised=1');
                    exit;
                } else {
                    $error_message = 'Gagal menyimpan revisi proyek. Silakan coba lagi.';
                }
            }
            
            closeDatabaseConnection($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Revisi Proyek - Aplikasi Jurnal</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <style>
        .revision-info {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
        }
        
        .revision-info h4 {
            color: var(--danger-color);
            margin: 0 0 8px 0;
            font-size: 14px;
            font-weight: 600;
        }
        
        .revision-info p {
            color: var(--text-secondary);
            margin: 0;
            font-size: 14px;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <nav class="nav-header">
        <div class="nav-container">
            <a href="revisi_proyek_new.php" class="logo">
                <div class="logo-icon">
                    <span class="letter-j">J</span>
                    <span class="letter-n">N</span>
                    <span class="letter-a">A</span>
                </div>
                <span class="logo-text">Aplikasi Jurnal</span>
            </a>
            <div class="nav-user">
                <span style="color: var(--text-secondary);">Staf Panel</span>
                <a href="revisi_proyek_new.php" class="btn btn-secondary">Kembali</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="glass-container fade-in-up">
        <div style="text-align: center; margin-bottom: 32px;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 16px;">
                <div style="width: 60px; height: 60px; background: linear-gradient(135deg, var(--warning-color), #f59e0b); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-md);">
                    <span style="font-size: 24px; color: white; font-weight: bold;">✏️</span>
                </div>
                <div style="text-align: left;">
                    <h1 style="font-size: 28px; font-weight: 700; color: var(--text-primary); margin: 0;">
                        Form Revisi Proyek
                    </h1>
                    <p style="color: var(--text-secondary); font-size: 14px; margin: 0;">Perbaiki data proyek sesuai komentar admin</p>
                </div>
            </div>
            <p style="color: var(--text-muted); font-size: 16px;">Silakan perbaiki data proyek berdasarkan komentar admin</p>
        </div>

        <?php 
            $display_notes = $use_new_schema ? ($project['notes'] ?? '') : ($project['catatan'] ?? '');
        ?>
        <?php if (!empty($display_notes)): ?>
            <div class="revision-info">
                <h4>📝 Komentar Admin:</h4>
                <p><?= htmlspecialchars($display_notes) ?></p>
            </div>
        <?php endif; ?>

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
                <?php $display_name = $use_new_schema ? ($project['project_name'] ?? '') : ($project['nama_proyek'] ?? ''); ?>
                <input type="text" name="project_name" id="project_name" class="form-input" placeholder="Masukkan nama proyek" required value="<?= htmlspecialchars($display_name) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="client_id">Klien</label>
                <select name="client_id" id="client_id" class="form-input">
                    <option value="">Pilih Klien (Opsional)</option>
                    <?php 
                    // Reset clients result pointer
                    mysqli_data_seek($clients_result, 0);
                    while ($client = mysqli_fetch_assoc($clients_result)): 
                    ?>
                        <option value="<?= $client['id'] ?>" <?= $project['client_id'] == $client['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($client['client_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="location">Lokasi</label>
                <?php $display_location = $use_new_schema ? ($project['location'] ?? '') : ($project['lokasi'] ?? ''); ?>
                <input type="text" name="location" id="location" class="form-input" placeholder="Lokasi pelaksanaan proyek" value="<?= htmlspecialchars($display_location) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="description">Deskripsi Proyek *</label>
                <?php $display_description = $use_new_schema ? ($project['description'] ?? '') : ($project['deskripsi'] ?? ''); ?>
                <textarea name="description" id="description" class="form-textarea" placeholder="Jelaskan detail proyek secara lengkap" rows="4" required><?= htmlspecialchars($display_description) ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="estimated_budget">Estimasi Biaya (Rp)</label>
                <?php $display_budget = $use_new_schema ? ($project['estimated_budget'] ?? '') : ($project['estimasi_biaya'] ?? ''); ?>
                <input type="number" name="estimated_budget" id="estimated_budget" class="form-input" placeholder="0" min="0" step="1000" value="<?= htmlspecialchars($display_budget) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="start_date">Tanggal Mulai Proyek *</label>
                <?php $display_start = $use_new_schema ? ($project['start_date'] ?? '') : ($project['waktu_pelaksanaan'] ?? ''); ?>
                <input type="date" name="start_date" id="start_date" class="form-input" required value="<?= htmlspecialchars($display_start) ?>">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="revision_notes">Catatan Revisi</label>
                <textarea name="revision_notes" id="revision_notes" class="form-textarea" placeholder="Jelaskan perubahan yang telah dilakukan..." rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="document">Upload Dokumen Baru (Opsional)</label>
                <input type="file" name="document" id="document" class="form-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif">
                <small style="color: var(--text-muted); font-size: 12px;">Format yang diperbolehkan: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF (Max: 10MB)</small>
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">
                <span>Kirim Revisi</span>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 24px;">
            <a href="revisi_proyek_new.php" class="btn btn-secondary">
                Kembali ke Daftar Revisi
            </a>
        </div>
    </div>
</body>
</html>
