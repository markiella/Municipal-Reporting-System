<?php
// Script to update all existing reports with correct municipality using GeoJSON boundaries
require_once 'config/database.php';
require_once 'config/GeoJSONMunicipalityDetector.php';

$database = new Database();
$db = $database->getConnection();
$municipalityDetector = new GeoJSONMunicipalityDetector();

echo "<h2>Updating Reports with GeoJSON-based Municipality Detection</h2>";

try {
    // Get all reports
    $query = "SELECT id, latitude, longitude, municipality FROM reports ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($reports) . " reports to update.</p>";
    
    $updated = 0;
    $errors = 0;
    $municipalityCounts = [];
    
    foreach ($reports as $report) {
        try {
            // Detect municipality using GeoJSON boundaries
            $correctMunicipality = $municipalityDetector->detectMunicipality(
                $report['latitude'], 
                $report['longitude']
            );
            
            // Count municipalities
            if (!isset($municipalityCounts[$correctMunicipality])) {
                $municipalityCounts[$correctMunicipality] = 0;
            }
            $municipalityCounts[$correctMunicipality]++;
            
            // Update the report if municipality is different
            if ($report['municipality'] !== $correctMunicipality) {
                $updateQuery = "UPDATE reports SET municipality = :municipality WHERE id = :id";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->bindParam(':municipality', $correctMunicipality);
                $updateStmt->bindParam(':id', $report['id']);
                
                if ($updateStmt->execute()) {
                    $updated++;
                    echo "<p>✅ Updated report ID {$report['id']}: {$report['municipality']} → $correctMunicipality</p>";
                } else {
                    $errors++;
                    echo "<p>❌ Error updating report ID {$report['id']}</p>";
                }
            } else {
                echo "<p>✓ Report ID {$report['id']} already correct: $correctMunicipality</p>";
            }
        } catch (Exception $e) {
            $errors++;
            echo "<p>❌ Error processing report ID {$report['id']}: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>Update Summary:</h3>";
    echo "<p><strong>Successfully updated:</strong> $updated reports</p>";
    echo "<p><strong>Errors:</strong> $errors reports</p>";
    
    echo "<h3>Municipality Distribution:</h3>";
    foreach ($municipalityCounts as $municipality => $count) {
        $municipalityName = $municipalityDetector->getMunicipalityName($municipality);
        echo "<p><strong>$municipalityName:</strong> $count reports</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<h3>Testing Municipality Detection:</h3>";
$testCoordinates = [
    'Almeria' => [11.65, 124.45],
    'Biliran' => [11.75, 124.55],
    'Cabucgayan' => [11.65, 124.6],
    'Caibiran' => [11.75, 124.5],
    'Culaba' => [11.6, 124.45],
    'Kawayan' => [11.55, 124.4],
    'Maripipi' => [11.45, 124.3],
    'Naval' => [11.576, 124.443]  // Corrected Naval coordinates
];

foreach ($testCoordinates as $name => $coords) {
    $detected = $municipalityDetector->detectMunicipality($coords[0], $coords[1]);
    $status = $detected === strtolower($name) ? '✅' : '❌';
    echo "<p>$status <strong>$name</strong> (Lat: {$coords[0]}, Lng: {$coords[1]}) → <strong>$detected</strong></p>";
}
?>
