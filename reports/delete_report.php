<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    echo json_encode(["success" => false, "message" => "Not authenticated"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$reportId = $input['id'];

try {
    $query = "DELETE FROM reports WHERE id = :id AND email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $reportId);
    $stmt->bindParam(':email', $_SESSION['email']);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Report deleted"]);
    } else {
        echo json_encode(["success" => false, "message" => "Delete failed"]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error"]);
}
?>