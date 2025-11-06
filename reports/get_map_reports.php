<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/Auth.php';

session_start();
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Get single category and status from GET parameters
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$municipalityFilter = isset($_GET['municipality']) ? trim($_GET['municipality']) : 'all';

try {
    // Build base query
    $whereConditions = [];
    $params = [];

    // Municipal admin filter - only show reports from their municipality (cannot override)
    if ($auth->isMunicipalAdmin()) {
        $municipality = $auth->getMunicipality();
        $whereConditions[] = "municipality = :municipality";
        $params[':municipality'] = $municipality;
    } elseif ($municipalityFilter !== 'all' && $municipalityFilter !== '') {
        // Provincial admin may optionally filter by municipality
        $whereConditions[] = "municipality = :municipality";
        $params[':municipality'] = $municipalityFilter;
    }

    // Handle category - only if not "all"
    if ($category !== 'all') {
        $whereConditions[] = "category = :category";
        $params[':category'] = $category;
    }

    // Handle status - only if not "all"
    if ($status !== 'all') {
        $whereConditions[] = "status = :status";
        $params[':status'] = $status;
    }

    // Build WHERE clause
    $whereClause = '';
    if (!empty($whereConditions)) {
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    }

    // Get all reports for the map
    $sql = "SELECT id, latitude, longitude, category, description, email, status, created_at, image_filename 
        FROM reports 
        $whereClause 
        ORDER BY created_at DESC";

    
    $stmt = $db->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($reports);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
?>