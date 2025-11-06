<?php
header('Content-Type: application/json');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$reportId = $input['id'] ?? null;
$newStatus = $input['status'] ?? null;

if (!$reportId || !$newStatus) {
    echo json_encode(["success" => false, "message" => "Missing report ID or status."]);
    exit;
}

try {
    // Update the status in the database
    $query = "UPDATE reports SET status = :status WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $newStatus);
    $stmt->bindParam(':id', $reportId);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Status updated successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update status."]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>