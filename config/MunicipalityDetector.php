<?php

class MunicipalityDetector {
    private $municipalities = [
        'naval' => [
            'name' => 'Naval',
            'bounds' => [
                'north' => 11.7500,
                'south' => 11.6500,
                'east' => 124.5000,
                'west' => 124.4000
            ]
        ],
        'biliran' => [
            'name' => 'Biliran',
            'bounds' => [
                'north' => 11.8000,
                'south' => 11.7000,
                'east' => 124.6000,
                'west' => 124.5000
            ]
        ],
        'cabucgayan' => [
            'name' => 'Cabucgayan',
            'bounds' => [
                'north' => 11.7500,
                'south' => 11.6000,
                'east' => 124.7000,
                'west' => 124.5500
            ]
        ],
        'caibiran' => [
            'name' => 'Caibiran',
            'bounds' => [
                'north' => 11.8000,
                'south' => 11.7000,
                'east' => 124.5500,
                'west' => 124.4500
            ]
        ],
        'culaba' => [
            'name' => 'Culaba',
            'bounds' => [
                'north' => 11.6500,
                'south' => 11.5500,
                'east' => 124.5000,
                'west' => 124.4000
            ]
        ],
        'kawayan' => [
            'name' => 'Kawayan',
            'bounds' => [
                'north' => 11.6000,
                'south' => 11.5000,
                'east' => 124.4500,
                'west' => 124.3500
            ]
        ],
        'almeria' => [
            'name' => 'Almeria',
            'bounds' => [
                'north' => 11.7000,
                'south' => 11.6000,
                'east' => 124.5000,
                'west' => 124.4000
            ]
        ],
        'maripipi' => [
            'name' => 'Maripipi',
            'bounds' => [
                'north' => 11.5000,
                'south' => 11.3500,
                'east' => 124.3500,
                'west' => 124.2500
            ]
        ]
    ];

    public function detectMunicipality($latitude, $longitude) {
        foreach ($this->municipalities as $key => $municipality) {
            $bounds = $municipality['bounds'];
            
            if ($latitude >= $bounds['south'] && 
                $latitude <= $bounds['north'] && 
                $longitude >= $bounds['west'] && 
                $longitude <= $bounds['east']) {
                return $key;
            }
        }
        
        // Default to naval if not found (shouldn't happen for Biliran Province)
        return 'naval';
    }

    public function getMunicipalityName($key) {
        return isset($this->municipalities[$key]) ? $this->municipalities[$key]['name'] : 'Unknown';
    }

    public function getAllMunicipalities() {
        return $this->municipalities;
    }

    public function isWithinBiliran($latitude, $longitude) {
        // Biliran Province overall boundaries
        $provinceBounds = [
            'north' => 11.8000,
            'south' => 11.3500,
            'east' => 124.6500,
            'west' => 124.2500
        ];
        
        return $latitude >= $provinceBounds['south'] && 
               $latitude <= $provinceBounds['north'] && 
               $longitude >= $provinceBounds['west'] && 
               $longitude <= $provinceBounds['east'];
    }
}
?>
