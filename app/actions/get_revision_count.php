<?php
require_once 'includes/config_simple.php';

// Check if user is logged in and has staff role
if (!isLoggedIn() || !hasRole('staf')) {
    echo json_encode(['count' => 0]);
    exit;
}

$conn = getDatabaseConnection();

// Count both schemas safely
$total = 0;

// Legacy schema: proyek.status = 'revisi'
$legacy_check = executeQuery($conn, "SHOW TABLES LIKE 'proyek'");
if ($legacy_check && mysqli_num_rows($legacy_check) > 0) {
    $legacy_count_res = executeQuery($conn, "SELECT COUNT(*) AS c FROM proyek WHERE status = 'revisi' AND user_id = ?", [$_SESSION['user_id']]);
    if ($legacy_count_res) {
        $row = mysqli_fetch_assoc($legacy_count_res);
        $total += (int)($row['c'] ?? 0);
    }
}

// New schema: projects.status = 'needs_revision'
$new_check = executeQuery($conn, "SHOW TABLES LIKE 'projects'");
if ($new_check && mysqli_num_rows($new_check) > 0) {
    $new_count_res = executeQuery($conn, "SELECT COUNT(*) AS c FROM projects WHERE status = 'needs_revision' AND user_id = ?", [$_SESSION['user_id']]);
    if ($new_count_res) {
        $row2 = mysqli_fetch_assoc($new_count_res);
        $total += (int)($row2['c'] ?? 0);
    }
}

closeDatabaseConnection($conn);

echo json_encode(['count' => $total]);
?>
