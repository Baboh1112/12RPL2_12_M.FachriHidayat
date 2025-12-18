
<?php
/**
 * Database Configuration
 * Centralized database connection settings with security enhancements
 */

// Start session if not already started with secure cookie params
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'Db_jurnal');

// Security configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// File upload configuration
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif']);

/**
 * Create secure database connection
 * @return mysqli|false Database connection object or false on failure
 */
function getDatabaseConnection() {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if (!$conn) {
        error_log("Database connection failed: " . mysqli_connect_error());
        die("Database connection failed. Please try again later.");
    }
    
    // Set charset to UTF-8
    mysqli_set_charset($conn, "utf8mb4");
    
    return $conn;
}

/**
 * Close database connection
 * @param mysqli $conn Database connection object
 */
function closeDatabaseConnection($conn) {
    if ($conn) {
        mysqli_close($conn);
    }
}

/**
 * Execute prepared statement safely
 * @param mysqli $conn Database connection
 * @param string $query SQL query with placeholders
 * @param array $params Parameters for the query
 * @return mysqli_result|false Query result or false on failure
 */
function executeQuery($conn, $query, $params = []) {
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        error_log("Prepare failed: " . mysqli_error($conn));
        return false;
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params)); // Default to string type
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        error_log("Execute failed: " . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return false;
    }
    
    // SELECT queries return a result set
    if (mysqli_stmt_field_count($stmt) > 0) {
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
        return $result;
    }
    
    // Non-SELECT return true on success
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected !== -1;
}

/**
 * Sanitize input data
 * @param string $data Input data to sanitize
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate file upload
 * @param array $file $_FILES array element
 * @return array Result with success status and message
 */
function validateFileUpload($file) {
    $result = ['success' => false, 'message' => ''];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['message'] = 'File upload error occurred.';
        return $result;
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        $result['message'] = 'File size exceeds maximum allowed size.';
        return $result;
    }
    
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, ALLOWED_FILE_TYPES)) {
        $result['message'] = 'File type not allowed.';
        return $result;
    }
    
    $result['success'] = true;
    $result['extension'] = $fileExtension;
    return $result;
}

/**
 * Check if user is logged in and session is valid
 * @return bool True if user is logged in, false otherwise
 */
function isLoggedIn() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return false;
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        session_destroy();
        return false;
    }
    
    $_SESSION['last_activity'] = time();
    return true;
}

/**
 * Check if user has specific role
 * @param string $role Required role
 * @return bool True if user has the role, false otherwise
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php?error=session_expired");
        exit;
    }
}

/**
 * Redirect to login if user doesn't have required role
 * @param string $role Required role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header("Location: login.php?error=access_denied");
        exit;
    }
}

/**
 * Log user activity for audit trail
 * @param string $action Action performed
 * @param string $table_name Table affected
 * @param int $record_id Record ID affected
 * @param array $old_values Old values (optional)
 * @param array $new_values New values (optional)
 */
function logActivity($action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
    $conn = getDatabaseConnection();
    
    $user_id = $_SESSION['user_id'] ?? null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    $query = "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $old_json = $old_values ? json_encode($old_values) : null;
    $new_json = $new_values ? json_encode($new_values) : null;
    
    executeQuery($conn, $query, [$user_id, $action, $table_name, $record_id, $old_json, $new_json, $ip_address, $user_agent]);
    
    closeDatabaseConnection($conn);
}

/**
 * Create notification for user
 * @param int $user_id User ID
 * @param string $title Notification title
 * @param string $message Notification message
 * @param string $type Notification type (info, success, warning, error)
 * @param string $related_table Related table name (optional)
 * @param int $related_id Related record ID (optional)
 */
function createNotification($user_id, $title, $message, $type = 'info', $related_table = null, $related_id = null) {
    $conn = getDatabaseConnection();
    
    $query = "INSERT INTO notifications (user_id, title, message, type, related_table, related_id) VALUES (?, ?, ?, ?, ?, ?)";
    executeQuery($conn, $query, [$user_id, $title, $message, $type, $related_table, $related_id]);
    
    closeDatabaseConnection($conn);
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid, false otherwise
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Display error message
 * @param string $message Error message
 */
function displayError($message) {
    echo "<div class='status-message error-msg'>" . htmlspecialchars($message) . "</div>";
}

/**
 * Display success message
 * @param string $message Success message
 */
function displaySuccess($message) {
    echo "<div class='status-message success-msg'>" . htmlspecialchars($message) . "</div>";
}
?>
