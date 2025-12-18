<?php
require_once 'includes/config_simple.php';

// Debug script untuk cek database
echo "<h2>Debug Database Connection</h2>";

$conn = getDatabaseConnection();

// Check if projects table exists
$check_table = "SHOW TABLES LIKE 'projects'";
$result = executeQuery($conn, $check_table);

if (mysqli_num_rows($result) > 0) {
    echo "✅ Tabel 'projects' sudah ada<br>";
    
    // Check table structure
    $desc_query = "DESCRIBE projects";
    $desc_result = executeQuery($conn, $desc_query);
    
    echo "<h3>Struktur Tabel Projects:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = mysqli_fetch_assoc($desc_result)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} else {
    echo "❌ Tabel 'projects' belum ada<br>";
    echo "Membuat tabel projects...<br>";
    
    $create_table = "CREATE TABLE `projects` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `project_name` varchar(200) NOT NULL,
        `description` text DEFAULT NULL,
        `location` varchar(200) DEFAULT NULL,
        `client_id` int(11) DEFAULT NULL,
        `user_id` int(11) NOT NULL,
        `estimated_budget` decimal(15,2) DEFAULT NULL,
        `actual_budget` decimal(15,2) DEFAULT NULL,
        `start_date` date DEFAULT NULL,
        `end_date` date DEFAULT NULL,
        `estimated_duration` int(11) DEFAULT NULL,
        `actual_duration` int(11) DEFAULT NULL,
        `status` enum('draft','pending_approval','approved','in_progress','completed','cancelled','rejected') NOT NULL DEFAULT 'draft',
        `priority` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
        `progress` int(3) NOT NULL DEFAULT 0,
        `notes` text DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (executeQuery($conn, $create_table)) {
        echo "✅ Tabel 'projects' berhasil dibuat<br>";
    } else {
        echo "❌ Gagal membuat tabel 'projects': " . mysqli_error($conn) . "<br>";
    }
}

// Check if project_documents table exists
$check_docs = "SHOW TABLES LIKE 'project_documents'";
$result_docs = executeQuery($conn, $check_docs);

if (mysqli_num_rows($result_docs) > 0) {
    echo "✅ Tabel 'project_documents' sudah ada<br>";
} else {
    echo "❌ Tabel 'project_documents' belum ada<br>";
    echo "Membuat tabel project_documents...<br>";
    
    $create_docs = "CREATE TABLE `project_documents` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `project_id` int(11) NOT NULL,
        `document_name` varchar(255) NOT NULL,
        `file_path` varchar(500) NOT NULL,
        `file_size` int(11) DEFAULT NULL,
        `file_type` varchar(50) DEFAULT NULL,
        `uploaded_by` int(11) NOT NULL,
        `upload_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `description` text DEFAULT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (executeQuery($conn, $create_docs)) {
        echo "✅ Tabel 'project_documents' berhasil dibuat<br>";
    } else {
        echo "❌ Gagal membuat tabel 'project_documents': " . mysqli_error($conn) . "<br>";
    }
}

// Check if clients table exists
$check_clients = "SHOW TABLES LIKE 'clients'";
$result_clients = executeQuery($conn, $check_clients);

if (mysqli_num_rows($result_clients) > 0) {
    echo "✅ Tabel 'clients' sudah ada<br>";
} else {
    echo "❌ Tabel 'clients' belum ada<br>";
    echo "Membuat tabel clients...<br>";
    
    $create_clients = "CREATE TABLE `clients` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `client_name` varchar(100) NOT NULL,
        `contact_person` varchar(100) DEFAULT NULL,
        `email` varchar(100) DEFAULT NULL,
        `phone` varchar(20) DEFAULT NULL,
        `address` text DEFAULT NULL,
        `company` varchar(100) DEFAULT NULL,
        `status` enum('active','inactive') NOT NULL DEFAULT 'active',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if (executeQuery($conn, $create_clients)) {
        echo "✅ Tabel 'clients' berhasil dibuat<br>";
        
        // Insert sample clients
        $insert_clients = "INSERT INTO `clients` (`client_name`, `contact_person`, `email`, `phone`, `company`) VALUES
        ('PT. Contoh Klien', 'John Doe', 'john@contohklien.com', '08123456789', 'PT. Contoh Klien'),
        ('CV. Sample Company', 'Jane Smith', 'jane@samplecompany.com', '08123456790', 'CV. Sample Company')";
        
        if (executeQuery($conn, $insert_clients)) {
            echo "✅ Sample clients berhasil ditambahkan<br>";
        }
    } else {
        echo "❌ Gagal membuat tabel 'clients': " . mysqli_error($conn) . "<br>";
    }
}

closeDatabaseConnection($conn);

echo "<br><a href='pengajuan_proyek.php'>Kembali ke Pengajuan Proyek</a>";
?>
