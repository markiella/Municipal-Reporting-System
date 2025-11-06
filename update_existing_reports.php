<?php
// Script to update existing reports with municipality data
require_once 'config/database.php';
require_once 'config/MunicipalityDetector.php';

$database = new Database();
$db = $database->getConnection();
$municipalityDetector = new MunicipalityDetector();

echo "Starting update of existing reports with municipality data...\n";

try {
    // Get all reports without municipality
    $query = "SELECT id, latitude, longitude FROM reports WHERE municipality IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($reports) . " reports to update.\n";
    
    $updated = 0;
    $errors = 0;
    
    foreach ($reports as $report) {
        try {
            // Detect municipality
            $municipality = $municipalityDetector->detectMunicipality(
                $report['latitude'], 
                $report['longitude']
            );
            
            // Update the report
            $updateQuery = "UPDATE reports SET municipality = :municipality WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':municipality', $municipality);
            $updateStmt->bindParam(':id', $report['id']);
            
            if ($updateStmt->execute()) {
                $updated++;
                echo "Updated report ID {$report['id']} with municipality: $municipality\n";
            } else {
                $errors++;
                echo "Error updating report ID {$report['id']}\n";
            }
        } catch (Exception $e) {
            $errors++;
            echo "Error processing report ID {$report['id']}: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\nUpdate completed!\n";
    echo "Successfully updated: $updated reports\n";
    echo "Errors: $errors reports\n";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
?>
