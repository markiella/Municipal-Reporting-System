<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/GeoJSONMunicipalityDetector.php';

$database = new Database();
$db = $database->getConnection();
$municipalityDetector = new GeoJSONMunicipalityDetector();

// Get data from POST
$lat = floatval($_POST['lat']);
$lng = floatval($_POST['lng']);
$category = $_POST['category'];
$description = $_POST['description'];
$email = $_POST['email'] ?? null;
$imageFilename = null;

// Validate location is within Biliran Province and detect municipality
if (!$municipalityDetector->isWithinBiliran($lat, $lng)) {
    echo json_encode(["success" => false, "message" => "Reports can only be submitted from within Biliran Province. This includes all municipalities: Naval, Biliran, Cabucgayan, Caibiran, Culaba, Kawayan, Almeria, and Maripipi Island."]);
    exit;
}

// Detect municipality based on coordinates
$municipality = $municipalityDetector->detectMunicipality($lat, $lng);

// If municipality detection failed, use 'naval' as fallback
if ($municipality === null) {
    $municipality = 'naval';
}

// Handle file upload (existing code remains the same)
if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Check if the file is a real image
    $check = getimagesize($_FILES['image']['tmp_name']);
    if ($check === false) {
        echo json_encode(["success" => false, "message" => "File is not a valid image."]);
        exit;
    }
    
    // Generate a unique filename with a safe extension
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    $mime = $check['mime'];
    $extension = $allowedTypes[$mime] ?? 'dat';
    
    $imageFilename = uniqid() . '.' . $extension;
    $uploadFile = $uploadDir . $imageFilename;

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
        echo json_encode(["success" => false, "message" => "Failed to upload image."]);
        exit;
    }
}

try {
    // Updated query to include email and municipality
    $query = "INSERT INTO reports (latitude, longitude, category, description, email, image_filename, municipality) 
          VALUES (:lat, :lng, :category, :description, :email, :image_filename, :municipality)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':lat', $lat);
    $stmt->bindParam(':lng', $lng);
    $stmt->bindParam(':category', $category);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':image_filename', $imageFilename);
    $stmt->bindParam(':municipality', $municipality);

    // Execute the statement
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Report saved.", "category" => $category]);
    } else {
        echo json_encode(["success" => false, "message" => "Error saving report."]);
    }
} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
}
?>