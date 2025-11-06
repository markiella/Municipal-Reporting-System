<?php
session_start();
require_once 'config/database.php';
require_once 'config/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Require admin authentication
$auth->requireAuth('admin');

// Get user info for display
$email = $_SESSION['email'];
$full_name = $_SESSION['full_name'];
$user_type = $_SESSION['user_type'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard - Municipal Issue Reporting System</title>
    <link rel="icon" href="assets/images/BPR.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="assets/css/admin-mobile.css"> 
</head>
<body>
    <!-- Government Header -->
    <header class="gov-header">
        <div class="header-content">
            <div class="gov-brand">
                <div class="gov-logo">
                    <svg viewBox="0 0 24 24">
                        <path d="M12,2L2,7L12,12L22,7L12,2M2,17L12,22L22,17V12L12,17L2,12V17Z" />
                    </svg>
                </div>
                <div class="gov-titles">
                    <h1>Municipal Issue Reporting System</h1>
                    <p class="tagline">Republic of the Philippines • Provincial Administrator Dashboard</p>
                </div>
            </div>
            <div class="dashboard-controls">
                <span class="admin-welcome">Welcome, <?php echo htmlspecialchars($full_name); ?> (<?php echo $user_type; ?>)</span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Dashboard Content -->
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Provincial Report Management Dashboard</h1>
            <p class="dashboard-subtitle">View and manage all reports across Biliran Province</p>
        </div>

        <!-- Statistics Cards -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-number" id="totalReports">0</div>
                <div class="stat-label">Total Reports</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="reportedCount">0</div>
                <div class="stat-label">Reported</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="acknowledgedCount">0</div>
                <div class="stat-label">Acknowledged</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="inProgressCount">0</div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" id="resolvedCount">0</div>
                <div class="stat-label">Resolved</div>
            </div>
        </div>

        <!-- Unified Filters Bar (applies to both Map and Reports) -->
        <div class="filter-controls" style="margin-top: 1rem;">
            <div class="filter-group">
                <label for="municipalityFilter">Municipality:</label>
                <select class="filter-select" id="municipalityFilter" onchange="applyFilters()">
                    <option value="all">All Municipalities</option>
                    <option value="naval">Naval</option>
                    <option value="biliran">Biliran</option>
                    <option value="cabucgayan">Cabucgayan</option>
                    <option value="caibiran">Caibiran</option>
                    <option value="culaba">Culaba</option>
                    <option value="kawayan">Kawayan</option>
                    <option value="almeria">Almeria</option>
                    <option value="maripipi">Maripipi</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="statusFilter">Status:</label>
                <select class="filter-select" id="statusFilter" onchange="applyFilters()">
                    <option value="all">All Statuses</option>
                    <option value="Reported">Reported</option>
                    <option value="Acknowledged">Acknowledged</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="categoryFilter">Category:</label>
                <select class="filter-select" id="categoryFilter" onchange="applyFilters()">
                    <option value="all">All Categories</option>
                    <option value="Pothole">Pothole</option>
                    <option value="Graffiti">Graffiti</option>
                    <option value="Broken Streetlight">Broken Streetlight</option>
                    <option value="Trash">Trash</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="searchInput">Search:</label>
                <input type="text" class="filter-select" id="searchInput" 
                       placeholder="Search by category, description, email..." onkeyup="handleSearch()">
            </div>
            <div class="filter-actions">
                <button class="refresh-btn" onclick="refreshAll()">Refresh</button>
            </div>
        </div>

        <!-- Dashboard Layout with Map and Reports -->
        <div class="dashboard-layout">
            <!-- Map Section -->
            <div class="map-section">
                <h2>Reports Map</h2>
                <p>View all reported issues within Biliran Province</p>
                
                <div class="map-controls">
                    <div class="filter-chips" id="mapFilterChips">
                        <!-- Chips reflecting filters from Reports Management will render here -->
                    </div>
                </div>
                
                <div id="adminMap">
                    <!-- Map Legend -->
                    <div class="map-legend">
                        <h4>Status Legend</h4>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #c62828;"></span>
                            <span>Reported</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #f57c00;"></span>
                            <span>Acknowledged</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #0277bd;"></span>
                            <span>In Progress</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background-color: #2e7d32;"></span>
                            <span>Resolved</span>
                        </div>
                    </div>
                </div>
                
                
            </div>

            <!-- Reports Section -->
            <div class="reports-section">
                <h2>Reports Management</h2>

                <!-- Reports Table -->
                <div class="reports-container">
                    <div class="table-responsive">
                        <div id="reportsTable">
                            <div class="loading-state">
                                <div class="loading-spinner"></div>
                                <p>Loading reports...</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <div id="pagination" class="pagination-container"></div>
            </div>
        </div>
    </div>

    <!-- Government Footer -->
    <footer class="gov-footer">
        <div class="footer-content">
            <p>Municipal Government Administration System</p>
            <div class="footer-bottom">
                <p>© 2024 Municipal Government. Authorized access only.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/@mapbox/leaflet-pip@latest/leaflet-pip.min.js"></script>
    <script src="assets/js/admin-dashboard.js?v=20250918-1"></script>
</body>
</html>