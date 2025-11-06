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

$reportId = $_POST['id'];
$category = $_POST['category'];
$description = $_POST['description'];
$lat = $_POST['lat'];
$lng = $_POST['lng'];
$imageFilename = null;

// Handle file upload
if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    $check = getimagesize($_FILES['image']['tmp_name']);
    if ($check !== false) {
        $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageFilename = uniqid() . '.' . $extension;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageFilename);
    }
}

try {
    if ($imageFilename) {
        $query = "UPDATE reports SET category = :category, description = :description, 
                  latitude = :lat, longitude = :lng, image_filename = :image 
                  WHERE id = :id AND email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':image', $imageFilename);
    } else {
        $query = "UPDATE reports SET category = :category, description = :description, 
                  latitude = :lat, longitude = :lng 
                  WHERE id = :id AND email = :email";
        $stmt = $db->prepare($query);
    }
    
    $stmt->bindParam(':category', $category);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':lat', $lat);
    $stmt->bindParam(':lng', $lng);
    $stmt->bindParam(':id', $reportId);
    $stmt->bindParam(':email', $_SESSION['email']);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Report updated"]);
    } else {
        echo json_encode(["success" => false, "message" => "Update failed"]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error"]);
}
?>