<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Generate proper password hashes
$admin_password = 'admin123';
$citizen_password = 'citizen123';

$admin_hash = password_hash($admin_password, PASSWORD_DEFAULT);
$citizen_hash = password_hash($citizen_password, PASSWORD_DEFAULT);

echo "Admin hash: " . $admin_hash . "<br>";
echo "Citizen hash: " . $citizen_hash . "<br>";

// Insert users with proper hashes
try {
    // Delete existing test users
    $delete_stmt = $db->prepare("DELETE FROM users WHERE email IN ('admin@municipal.gov.ph', 'citizen@example.com')");
    $delete_stmt->execute();
    
    // Insert admin
    $admin_stmt = $db->prepare("INSERT INTO users (email, password_hash, full_name, user_type, is_active) 
                               VALUES (:email, :password, :name, 'admin', 1)");
    $admin_stmt->bindParam(':email', 'admin@municipal.gov.ph');
    $admin_stmt->bindParam(':password', $admin_hash);
    $admin_stmt->bindParam(':name', 'System Administrator');
    $admin_stmt->execute();
    
    // Insert citizen
    $citizen_stmt = $db->prepare("INSERT INTO users (email, password_hash, full_name, user_type, is_active) 
                                 VALUES (:email, :password, :name, 'citizen', 1)");
    $citizen_stmt->bindParam(':email', 'citizen@example.com');
    $citizen_stmt->bindParam(':password', $citizen_hash);
    $citizen_stmt->bindParam(':name', 'Juan Dela Cruz');
    $citizen_stmt->execute();
    
    echo "Users created successfully!<br>";
    echo "Admin: admin@municipal.gov.ph / admin123<br>";
    echo "Citizen: citizen@example.com / citizen123<br>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>