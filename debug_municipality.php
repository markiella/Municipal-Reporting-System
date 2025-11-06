<?php
// Debug script to check municipality detection and reports
require_once 'config/database.php';
require_once 'config/GeoJSONMunicipalityDetector.php';

$database = new Database();
$db = $database->getConnection();
$municipalityDetector = new GeoJSONMunicipalityDetector();

echo "<h2>Municipality Detection Debug</h2>";

// Test coordinates for all municipalities (using actual GeoJSON centers)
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

echo "<h3>Testing All Municipalities:</h3>";
foreach ($testCoordinates as $name => $coords) {
    $municipality = $municipalityDetector->detectMunicipality($coords[0], $coords[1]);
    $expected = strtolower($name);
    $isCorrect = $municipality === $expected;
    echo "<p><strong>$name</strong> (Lat: {$coords[0]}, Lng: {$coords[1]}) → <span style='color: " . ($isCorrect ? 'green' : 'red') . "'>$municipality</span> " . ($isCorrect ? '✅' : '❌') . "</p>";
}

echo "<h3>All Reports in Database:</h3>";
try {
    $query = "SELECT id, latitude, longitude, municipality, category, description, created_at FROM reports ORDER BY created_at DESC LIMIT 20";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($reports)) {
        echo "<p style='color: red;'>No reports found in database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Lat</th><th>Lng</th><th>Municipality</th><th>Category</th><th>Description</th><th>Created</th></tr>";
        
        foreach ($reports as $report) {
            $municipality = $report['municipality'] ?: 'NULL';
            $color = $municipality === 'cabucgayan' ? 'green' : ($municipality ? 'blue' : 'red');
            echo "<tr>";
            echo "<td>{$report['id']}</td>";
            echo "<td>{$report['latitude']}</td>";
            echo "<td>{$report['longitude']}</td>";
            echo "<td style='color: $color; font-weight: bold;'>$municipality</td>";
            echo "<td>{$report['category']}</td>";
            echo "<td>" . substr($report['description'], 0, 50) . "...</td>";
            echo "<td>{$report['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<h3>Municipality Bounds:</h3>";
$municipalities = $municipalityDetector->getAllMunicipalities();
foreach ($municipalities as $key => $municipality) {
    echo "<p><strong>{$municipality['name']}</strong>: North: {$municipality['bounds']['north']}, South: {$municipality['bounds']['south']}, East: {$municipality['bounds']['east']}, West: {$municipality['bounds']['west']}</p>";
}
?>
