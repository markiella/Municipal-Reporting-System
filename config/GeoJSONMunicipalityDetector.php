<?php

class GeoJSONMunicipalityDetector {
    private $municipalities = [];
    private $geoJsonData = null;

    public function __construct() {
        $this->loadGeoJSONData();
        $this->setupMunicipalities();
    }

    private function loadGeoJSONData() {
        $geoJsonPath = __DIR__ . '/../data/BILIRAN.json';
        if (file_exists($geoJsonPath)) {
            $this->geoJsonData = json_decode(file_get_contents($geoJsonPath), true);
        }
    }

    private function setupMunicipalities() {
        // Based on the order of features in the GeoJSON file
        // We need to map each feature to a municipality
        $municipalityNames = [
            'almeria',     // Feature 0 - Almeria
            'biliran',     // Feature 1 - Biliran
            'cabucgayan',  // Feature 2 - Cabucgayan
            'caibiran',    // Feature 3 - Caibiran
            'culaba',      // Feature 4 - Culaba
            'kawayan',     // Feature 5 - Kawayan
            'maripipi',    // Feature 6 - Maripipi Island
            'naval'        // Feature 7 - Naval
        ];

        if ($this->geoJsonData && isset($this->geoJsonData['features'])) {
            foreach ($this->geoJsonData['features'] as $index => $feature) {
                if (isset($municipalityNames[$index])) {
                    $this->municipalities[$municipalityNames[$index]] = [
                        'name' => ucfirst($municipalityNames[$index]),
                        'geometry' => $feature['geometry']
                    ];
                }
            }
        }
    }

    public function detectMunicipality($latitude, $longitude) {
        if (!$this->geoJsonData) {
            return null; // No data available
        }

        foreach ($this->municipalities as $key => $municipality) {
            if ($this->pointInPolygon($latitude, $longitude, $municipality['geometry'])) {
                return $key;
            }
        }

        return null; // Not within any municipality
    }

    private function pointInPolygon($lat, $lng, $geometry) {
        if ($geometry['type'] === 'Polygon') {
            return $this->pointInPolygonCoordinates($lat, $lng, $geometry['coordinates'][0]);
        } elseif ($geometry['type'] === 'MultiPolygon') {
            foreach ($geometry['coordinates'] as $polygon) {
                if ($this->pointInPolygonCoordinates($lat, $lng, $polygon[0])) {
                    return true;
                }
            }
        }
        return false;
    }

    private function pointInPolygonCoordinates($lat, $lng, $coordinates) {
        $x = $lng;
        $y = $lat;
        $inside = false;
        
        for ($i = 0, $j = count($coordinates) - 1; $i < count($coordinates); $j = $i++) {
            $xi = $coordinates[$i][0];
            $yi = $coordinates[$i][1];
            $xj = $coordinates[$j][0];
            $yj = $coordinates[$j][1];
            
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        
        return $inside;
    }

    public function getMunicipalityName($key) {
        return isset($this->municipalities[$key]) ? $this->municipalities[$key]['name'] : 'Unknown';
    }

    public function getAllMunicipalities() {
        return $this->municipalities;
    }

    public function isWithinBiliran($latitude, $longitude) {
        // Check if point is within any municipality
        $detectedMunicipality = $this->detectMunicipality($latitude, $longitude);
        
        // If we detected any municipality, we're within Biliran
        if ($detectedMunicipality !== null) {
            return true;
        }
        
        return false;
    }
}
?>
