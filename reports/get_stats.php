<?php
// reports/get_stats.php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/Auth.php';

session_start();
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

try {
    $whereClause = '';
    $params = [];
    $municipalityFilter = isset($_GET['municipality']) ? trim($_GET['municipality']) : 'all';

    // Municipal admin filter - only show stats from their municipality
    if ($auth->isMunicipalAdmin()) {
        $municipality = $auth->getMunicipality();
        $whereClause = 'WHERE municipality = :municipality';
        $params[':municipality'] = $municipality;
    } elseif ($municipalityFilter !== 'all' && $municipalityFilter !== '') {
        $whereClause = 'WHERE municipality = :municipality';
        $params[':municipality'] = $municipalityFilter;
    }

    $query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Reported' THEN 1 ELSE 0 END) as reported,
        SUM(CASE WHEN status = 'Acknowledged' THEN 1 ELSE 0 END) as acknowledged,
        SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
        COUNT(DISTINCT email) as unique_users
        FROM reports $whereClause";
        
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode($stats);
} catch (PDOException $e) {
    echo json_encode(['total' => 0, 'reported' => 0, 'acknowledged' => 0, 'in_progress' => 0, 'resolved' => 0, 'unique_users' => 0]);
}
?>