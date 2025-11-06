<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/Auth.php';

session_start();
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Get parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$offset = ($page - 1) * $perPage;

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';
$municipalityFilter = isset($_GET['municipality']) ? trim($_GET['municipality']) : 'all';

try {
    // Build base query with filters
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

    // Search filter
    if (!empty($search)) {
        $whereConditions[] = "(category LIKE :search OR description LIKE :search OR email LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    // Status filter
    if ($statusFilter !== 'all') {
        $whereConditions[] = "status = :status";
        $params[':status'] = $statusFilter;
    }

    // Category filter
    if ($categoryFilter !== 'all') {
        $whereConditions[] = "category = :category";
        $params[':category'] = $categoryFilter;
    }

    // Build WHERE clause
    $whereClause = '';
    if (!empty($whereConditions)) {
        $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
    }

    // Count total records with filters
    $countSql = "SELECT COUNT(*) as total FROM reports $whereClause";
    $countStmt = $db->prepare($countSql);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalRecords / $perPage);

    // Get paginated records
    $sql = "SELECT id, latitude, longitude, category, description, email, status, created_at, image_filename 
        FROM reports 
        $whereClause 
        ORDER BY created_at DESC 
        LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($sql);
    
    // Bind filter parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    // Bind pagination parameters
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'reports' => $reports,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}
?>