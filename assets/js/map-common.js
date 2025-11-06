function getStatusColor(status) {
    const colors = {
        'Reported': '#c62828',
        'Acknowledged': '#f57c00',
        'In Progress': '#0277bd',
        'Resolved': '#2e7d32'
    };
    return colors[status] || '#212529';
}

// Check if point is inside Biliran polygon
function isWithinBiliran(lat, lng, biliranLayer) {
    if (!biliranLayer) return true; // If GeoJSON fails to load, allow all locations temporarily
    const point = L.latLng(lat, lng);
    const results = leafletPip.pointInLayer(point, biliranLayer, true);
    return results.length > 0;
}

// Load Biliran boundary from GeoJSON
function loadBiliranBoundary(map) {
    return fetch('data/BILIRAN.json')
        .then(response => response.json())
        .then(data => {
            const biliranLayer = L.geoJSON(data, {
                style: {
                    color: "#ff7800",
                    weight: 3,
                    fillOpacity: 0.1,
                    fillColor: "#00cc00",
                    className: 'biliran-boundary'
                }
            }).addTo(map);
            
            // Add tooltip
            biliranLayer.bindTooltip("Biliran Province Boundary", { 
                permanent: false, 
                direction: 'center',
                className: 'boundary-tooltip'
            });
            
            map.fitBounds(biliranLayer.getBounds());
            return biliranLayer;
        })
        .catch(error => {
            console.error('Error loading GeoJSON:', error);
            alert('Warning: Could not load Biliran boundary data. Location validation may not work properly.');
            return null;
        });
}