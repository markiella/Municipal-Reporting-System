// Version marker for cache/debugging
console.log('[AdminDashboardJS] v2025-09-18-02 loaded');

// Global variables
let allReports = [];
let currentPage = 1;
let perPage = 10;
let totalPages = 1;
let totalRecords = 0;
let searchTerm = '';
let currentStatusFilter = 'all';
let currentCategoryFilter = 'all';

// Map variables
let adminMap;
let mapMarkers = [];
let biliranLayer;

// Marker icons
const statusIcons = {
    'Reported': L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    }),
    'Acknowledged': L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-orange.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    }),
    'In Progress': L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    }),
    'Resolved': L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    })
};

// (removed) escapeHTML utility no longer needed after rollback

// Initialize the map
function initMap() {
    // If a map already exists, remove it to avoid Leaflet re-init error
    if (typeof adminMap !== 'undefined' && adminMap && typeof adminMap.remove === 'function') {
        try { adminMap.remove(); } catch (e) { /* ignore */ }
    }
    const mapContainerOnce = document.getElementById('adminMap');
    if (mapContainerOnce && mapContainerOnce._leaflet_id) {
        // Clear Leaflet's internal reference so a new map can be created
        mapContainerOnce._leaflet_id = null;
    }
    adminMap = L.map('adminMap').setView([11.576842, 124.40981], 11);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(adminMap);

    // Load Biliran boundary from GeoJSON
    fetch('data/BILIRAN.json')
        .then(response => response.json())
        .then(data => {
            biliranLayer = L.geoJSON(data, {
                style: {
                    color: "#ff7800",
                    weight: 3,
                    fillOpacity: 0.1,
                    fillColor: "#00cc00",
                    className: 'biliran-boundary'
                }
            }).addTo(adminMap);
            
            // Add tooltip
            biliranLayer.bindTooltip("Biliran Province Boundary", { 
                permanent: false, 
                direction: 'center',
                className: 'boundary-tooltip'
            });
            
            adminMap.fitBounds(biliranLayer.getBounds());
            loadMapReports(); // Load reports on the map
        })
        .catch(error => {
            console.error('Error loading GeoJSON:', error);
            // If GeoJSON fails, still load reports
            loadMapReports();
        });
}

// Render filter chips above the map to reflect current unified filters
function renderMapFilterChips(filters) {
    const container = document.getElementById('mapFilterChips');
    if (!container) return;

    const toTitle = (val) => {
        if (!val || val === 'all') return 'All';
        // Municipality values are lowercase keys; make them Title Case
        return val.split('_').join(' ').replace(/\b\w/g, c => c.toUpperCase());
    };

    const chip = (label, value, color = '#0d47a1') => `
        <span class="chip" style="display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border-radius:16px; background:#f1f5f9; color:#0f172a; font-size:12px; border:1px solid #e2e8f0;">
            <strong style="color:${color}; font-weight:600;">${label}:</strong>
            <span>${toTitle(value)}</span>
        </span>
    `;

    container.innerHTML = [
        chip('Municipality', filters.municipality, '#0d47a1'),
        chip('Status', filters.status, getStatusColor(filters.status || 'Reported')),
        chip('Category', filters.category, '#475569')
    ].join('');
}

// Load reports on the map
function loadMapReports() {
    // Read unified filters from Reports section controls
    const statusFilterEl = document.getElementById('statusFilter');
    const categoryFilterEl = document.getElementById('categoryFilter');
    const municipalityFilterEl = document.getElementById('municipalityFilter');
    const statusFilter = statusFilterEl ? statusFilterEl.value : 'all';
    const categoryFilter = categoryFilterEl ? categoryFilterEl.value : 'all';
    const municipalityFilter = municipalityFilterEl ? municipalityFilterEl.value : 'all';
    
    let url = 'reports/get_map_reports.php';
    let sep = '?';
    
    if (statusFilter !== 'all') {
        url += sep + 'status=' + encodeURIComponent(statusFilter);
        sep = '&';
    }
    
    if (categoryFilter !== 'all') {
        url += sep + 'category=' + encodeURIComponent(categoryFilter);
        sep = '&';
    }

    if (municipalityFilter !== 'all') {
        url += sep + 'municipality=' + encodeURIComponent(municipalityFilter);
        sep = '&';
    }

    try { console.log('[Admin Map] Fetch URL:', url); } catch (e) {}

    // Update filter chips above the map
    renderMapFilterChips({ municipality: municipalityFilter, status: statusFilter, category: categoryFilter });

    fetch(url)
        .then(response => response.json())
        .then(reports => {
            // Clear existing markers
            mapMarkers.forEach(marker => adminMap.removeLayer(marker));
            mapMarkers = [];
            
            // Diagnostics: show a sample of description data
    try {
        if (reports && reports.length) {
            const sample = (reports[0].description || '').toString();
            console.log('[Admin Reports] First description length:', sample.length, 'value sample:', sample.slice(0, 60));
        } else {
            console.log('[Admin Reports] No reports to render.');
        }
    } catch (e) { console.warn('[Admin Reports] diag error:', e); }

    reports.forEach(report => {
                const icon = statusIcons[report.status] || statusIcons['Reported'];
                let marker = L.marker([report.latitude, report.longitude], { icon }).addTo(adminMap);
                
                let popupContent = `
                    <div style="min-width: 200px;">
                        <h3 style="margin: 0 0 10px 0; color: #0d47a1; border-bottom: 2px solid #f0f0f0; padding-bottom: 5px;">
                            ${report.category}
                        </h3>
                        <p style="margin: 5px 0;"><strong>Status:</strong> <span style="color: ${getStatusColor(report.status)}; font-weight: bold;">${report.status}</span></p>
                        <p style="margin: 5px 0;"><strong>Reported by:</strong> ${report.email || 'Anonymous'}</p>
                        <p style="margin: 5px 0;"><strong>Reported:</strong> ${new Date(report.created_at).toLocaleDateString()}</p>
                `;
                
                if (report.description) {
                    popupContent += `<p style="margin: 10px 0 0 0; padding-top: 10px; border-top: 1px solid #f0f0f0;"><em>${report.description}</em></p>`;
                }
                
                popupContent += `</div>`;
                marker.bindPopup(popupContent);
                mapMarkers.push(marker);
            });

            // Fit map to show all markers if there are any
            if (mapMarkers.length > 0) {
                const group = new L.featureGroup(mapMarkers);
                adminMap.fitBounds(group.getBounds().pad(0.1));
            }
        })
        .catch(error => console.error('Error loading map reports:', error));
}

function getStatusColor(status) {
    const colors = {
        'Reported': '#c62828',
        'Acknowledged': '#f57c00',
        'In Progress': '#0277bd',
        'Resolved': '#2e7d32'
    };
    return colors[status] || '#212529';
}

function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function updateStatistics(reports) {
    document.getElementById('totalReports').textContent = totalRecords;
    document.getElementById('reportedCount').textContent = reports.filter(r => r.status === 'Reported').length;
    document.getElementById('acknowledgedCount').textContent = reports.filter(r => r.status === 'Acknowledged').length;
    document.getElementById('inProgressCount').textContent = reports.filter(r => r.status === 'In Progress').length;
    document.getElementById('resolvedCount').textContent = reports.filter(r => r.status === 'Resolved').length;
}

function loadReports(page = 1) {
    currentPage = page;
    document.getElementById('reportsTable').innerHTML = `
        <div class="loading-state">
            <div class="loading-spinner"></div>
            <p>Loading reports...</p>
        </div>
    `;

    // Get current filter values
    currentStatusFilter = document.getElementById('statusFilter').value;
    currentCategoryFilter = document.getElementById('categoryFilter').value;
    searchTerm = document.getElementById('searchInput').value.trim();
    const municipalityFilterEl = document.getElementById('municipalityFilter');
    const currentMunicipalityFilter = municipalityFilterEl ? municipalityFilterEl.value : 'all';

    // Build URL with all parameters
    let url = `reports/get_reports.php?page=${currentPage}&per_page=${perPage}`;
    
    if (searchTerm) {
        url += `&search=${encodeURIComponent(searchTerm)}`;
    }
    if (currentStatusFilter !== 'all') {
        url += `&status=${encodeURIComponent(currentStatusFilter)}`;
    }
    if (currentCategoryFilter !== 'all') {
        url += `&category=${encodeURIComponent(currentCategoryFilter)}`;
    }
    if (currentMunicipalityFilter !== 'all') {
        url += `&municipality=${encodeURIComponent(currentMunicipalityFilter)}`;
    }

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            
            allReports = data.reports;
            totalRecords = data.pagination.total_records;
            totalPages = data.pagination.total_pages;
            
            updateStatistics(data.reports);
            renderReportsTable(data.reports);
            renderPagination();
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('reportsTable').innerHTML = `
                <div class="error-state">
                    <p>Error loading reports. Please try again.</p>
                    <button class="refresh-btn" onclick="loadReports()">Retry</button>
                </div>
            `;
        });
}

function renderReportsTable(reports) {
    if (reports.length === 0) {
        document.getElementById('reportsTable').innerHTML = `
            <div class="empty-state">
                <p>No reports found.</p>
            </div>
        `;
        return;
    }

    let html = `
        <table class="reports-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category</th>
                    <th class="col-description">Description</th>
                    <th>Reported By</th>
                    <th>Image</th>
                    <th>Status</th>
                    <th>Date Reported</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
    `;

    // Simple escape utility to prevent HTML from breaking the table
    const esc = (v) => (v == null ? '' : String(v)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;'));

    reports.forEach(report => {
        const statusClass = `status-${report.status.toLowerCase().replace(' ', '-')}`;
        const dateStr = new Date(report.created_at).toLocaleDateString();
        const cat = esc(report.category);
        const descRaw = (report.description || '').trim();
        const desc = esc(descRaw || 'No description');
        const email = esc(report.email || 'Anonymous');

        html += `
            <tr>
                <td>${report.id}</td>
                <td>${cat}</td>
                <td>${desc}</td>
                <td>${email}</td>
                <td>
                    ${report.image_filename ? 
                        `<img src="reports/uploads/${report.image_filename}" alt="Report Image" class="report-thumbnail" onclick="showImageModal('reports/uploads/${report.image_filename}')" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; cursor: pointer;">` : 
                        '<span class="no-image">No Image</span>'
                    }
                </td>
                <td><span class="status-badge ${statusClass}">${report.status}</span></td>
                <td>${dateStr}</td>
                <td>
                    <select class="status-select" onchange="updateStatus(${report.id}, this.value)">
                        <option value="Reported" ${report.status === 'Reported' ? 'selected' : ''}>Reported</option>
                        <option value="Acknowledged" ${report.status === 'Acknowledged' ? 'selected' : ''}>Acknowledged</option>
                        <option value="In Progress" ${report.status === 'In Progress' ? 'selected' : ''}>In Progress</option>
                        <option value="Resolved" ${report.status === 'Resolved' ? 'selected' : ''}>Resolved</option>
                    </select>
                </td>
            </tr>
        `;
    });

    html += `</tbody></table>`;
    const tblHost = document.getElementById('reportsTable');
    tblHost.innerHTML = html;
    // Diagnostics: confirm Description header exists
    const hasDescHeader = !!tblHost.querySelector('th.col-description');
    console.log('[Admin Reports] Description header present:', hasDescHeader);
}

function renderPagination() {
    const paginationContainer = document.getElementById('pagination');
    if (!paginationContainer) return;
    
    let html = `
        <div class="pagination-info">
            Showing ${((currentPage - 1) * perPage) + 1} to ${Math.min(currentPage * perPage, totalRecords)} 
            of ${totalRecords} reports
        </div>
        <div class="pagination-controls">
    `;
    
    // Previous button
    html += `<button class="pagination-btn" ${currentPage === 1 ? 'disabled' : ''} 
              onclick="loadReports(${currentPage - 1})">&laquo; Previous</button>`;
    
    // Page numbers
    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, startPage + 4);
    
    for (let i = startPage; i <= endPage; i++) {
        html += `<button class="pagination-btn ${i === currentPage ? 'active' : ''}" 
                  onclick="loadReports(${i})">${i}</button>`;
    }
    
    // Next button
    html += `<button class="pagination-btn" ${currentPage === totalPages ? 'disabled' : ''} 
              onclick="loadReports(${currentPage + 1})">Next &raquo;</button>`;
    
    html += `</div>`;
    paginationContainer.innerHTML = html;
}

function applyFilters() {
    loadReports(1);
    loadMapReports();
}

function handleSearch() {
    searchTerm = document.getElementById('searchInput').value.trim();
    loadReports(1);
}

// Combined Refresh for provincial admin
function refreshAll() {
    loadReports(1);
    loadMapReports();
}

function updateStatus(reportId, newStatus) {
    fetch('reports/update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: reportId,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Status updated successfully!');
            loadReports(currentPage);
            loadMapReports();
            
            // Send notification if email exists
            sendStatusNotification(reportId, newStatus);
        } else {
            showNotification('Error updating status: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating status. Please try again.', 'error');
    });
}

function sendStatusNotification(reportId, newStatus) {
    fetch('reports/send_notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: reportId,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Notification sent:', data.message);
        } else {
            console.log('Notification failed:', data.message);
        }
    })
    .catch(error => {
        console.error('Error sending notification:', error);
    });
}

// Initialize when the page loads
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    loadReports(1);
});

// Initialize the map with proper options
function initMap() {
    // If a map already exists, remove it to avoid Leaflet re-init error
    if (typeof adminMap !== 'undefined' && adminMap && typeof adminMap.remove === 'function') {
        try { adminMap.remove(); } catch (e) { /* ignore */ }
    }
    const mapContainerTwice = document.getElementById('adminMap');
    if (mapContainerTwice && mapContainerTwice._leaflet_id) {
        mapContainerTwice._leaflet_id = null;
    }
    adminMap = L.map('adminMap', {
        zoomControl: false, // We'll add it later in a better position
        attributionControl: false // We'll add it back custom positioned
    }).setView([11.576842, 124.40981], 11);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(adminMap);
    
    // Add zoom control to a better position
    L.control.zoom({
        position: 'topright'
    }).addTo(adminMap);
    
    // Add attribution to a better position
    L.control.attribution({
        position: 'bottomright'
    }).addTo(adminMap);
    
    // Fix map resize issues
    setTimeout(() => {
        adminMap.invalidateSize();
    }, 100);
    
    // Load Biliran boundary from GeoJSON
    fetch('data/BILIRAN.json')
        .then(response => response.json())
        .then(data => {
            biliranLayer = L.geoJSON(data, {
                style: {
                    color: "#ff7800",
                    weight: 3,
                    fillOpacity: 0.1,
                    fillColor: "#00cc00",
                    className: 'biliran-boundary'
                }
            }).addTo(adminMap);
            
            // Add tooltip
            biliranLayer.bindTooltip("Biliran Province Boundary", { 
                permanent: false, 
                direction: 'center',
                className: 'boundary-tooltip'
            });
            
            adminMap.fitBounds(biliranLayer.getBounds());
            loadMapReports(); // Load reports on the map
            
            // Fix map size after content is loaded
            setTimeout(() => {
                adminMap.invalidateSize(true);
            }, 300);
        })
        .catch(error => {
            console.error('Error loading GeoJSON:', error);
            // If GeoJSON fails, still load reports
            loadMapReports();
        });
        
    // Handle window resize
    window.addEventListener('resize', function() {
        setTimeout(() => {
            adminMap.invalidateSize(true);
        }, 150);
    });
}

// Add this function to handle map resize when tabs/content changes
function refreshMap() {
    if (adminMap) {
        setTimeout(() => {
            adminMap.invalidateSize(true);
        }, 100);
    }
}

// Update the DOMContentLoaded event listener
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    loadReports(1);
    
    // Refresh map when tab becomes visible or content changes
    const observer = new MutationObserver(function() {
        refreshMap();
    });
    
    // Observe changes to the map container
    const mapContainer = document.getElementById('adminMap');
    if (mapContainer) {
        observer.observe(mapContainer, { 
            attributes: true, 
            attributeFilter: ['style', 'class'] 
        });
    }
    
    // Also refresh map when the section becomes visible
    const mapSection = document.querySelector('.map-section');
    if (mapSection) {
        const sectionObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    refreshMap();
                }
            });
        }, { threshold: 0.1 });
        
        sectionObserver.observe(mapSection);
    }
});

// Image Modal Functions
function showImageModal(imageSrc) {
    // Create modal if it doesn't exist
    let modal = document.getElementById('imageModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'imageModal';
        modal.className = 'image-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <span class="close" onclick="closeImageModal()">&times;</span>
                <img id="modalImage" src="" alt="Report Image">
            </div>
        `;
        document.body.appendChild(modal);
    }
    
    // Set image source and show modal
    document.getElementById('modalImage').src = imageSrc;
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto'; // Restore scrolling
    }
}

// Close modal when clicking outside the image
document.addEventListener('click', function(event) {
    const modal = document.getElementById('imageModal');
    if (modal && event.target === modal) {
        closeImageModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeImageModal();
    }
});

// (removed) description modal after rollback