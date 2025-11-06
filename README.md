# Municipal Issue Reporting System

A comprehensive web-based platform for citizens to report and track community issues in Biliran Province, Philippines. The system enables residents to submit reports about infrastructure problems, public space concerns, and other municipal matters through an interactive map interface.

## 🌟 Features

### For Citizens
- **Interactive Map Interface**: Click on the Biliran Province map to pinpoint exact issue locations
- **Report Submission**: Submit detailed reports with photos, descriptions, and categorization
- **Real-time Tracking**: Monitor the status of submitted reports (Reported → Acknowledged → In Progress → Resolved)
- **Personal Dashboard**: View all personal reports and statistics
- **Mobile Responsive**: Optimized for both desktop and mobile devices
- **Progressive Web App**: Installable on mobile devices with offline capabilities

### For Administrators
- **Comprehensive Dashboard**: Overview of all reports with statistics and filtering options
- **Report Management**: Update report statuses, view details, and manage submissions
- **Interactive Map View**: Visual representation of all reports across Biliran Province
- **Advanced Filtering**: Filter reports by status, category, and search terms
- **Pagination Support**: Efficient handling of large numbers of reports

## 🏗️ System Architecture

### Technology Stack
- **Backend**: PHP 7.4+ with PDO for database operations
- **Database**: MySQL with `community_issues` database
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Maps**: Leaflet.js for interactive mapping
- **Icons**: Font Awesome 6.4.0
- **PWA**: Service Worker for offline functionality

### Database Schema
The system uses two main tables:

#### `users` Table
- `id` (Primary Key)
- `email` (Unique)
- `password_hash`
- `full_name`
- `user_type` (citizen/admin)
- `is_active`
- `last_login`

#### `reports` Table
- `id` (Primary Key)
- `latitude` & `longitude` (GPS coordinates)
- `category` (Pothole, Graffiti, Broken Streetlight, Trash, Other)
- `description` (Issue details)
- `email` (Reporter's email for updates)
- `status` (Reported, Acknowledged, In Progress, Resolved)
- `image_filename` (Uploaded photo)
- `created_at` (Timestamp)

## 📁 Project Structure

```
town_issues/
├── 📄 Core Files
│   ├── index.html              # Public landing page with map
│   ├── login.php              # User authentication
│   ├── register.php           # User registration
│   ├── logout.php             # Session termination
│   ├── user_dashboard.php     # Citizen dashboard
│   ├── admin_dashboard.php    # Administrator dashboard
│   ├── map_reports.php        # User's personal reports map
│   ├── report_history.php     # Report history page
│   ├── profile.php            # User profile management
│   ├── help.php               # Help and support page
│   └── change_password.php    # Password change functionality
│
├── 📁 config/
│   ├── database.php           # Database connection configuration
│   └── Auth.php              # Authentication and authorization logic
│
├── 📁 reports/ (API Endpoints)
│   ├── submit_report.php      # Handle new report submissions
│   ├── get_reports.php        # Retrieve reports with filtering/pagination
│   ├── get_map_reports.php    # Get reports for map display
│   ├── get_user_reports.php   # Get user-specific reports
│   ├── get_stats.php          # Get dashboard statistics
│   ├── update_status.php      # Update report status (admin)
│   ├── update_report.php      # Update report details
│   ├── delete_report.php      # Delete reports
│   ├── send_notification.php  # Send notifications
│   └── 📁 uploads/            # Image uploads directory
│
├── 📁 assets/
│   ├── 📁 css/
│   │   ├── style.css          # Main stylesheet
│   │   ├── auth.css           # Authentication pages styling
│   │   ├── user-dashboard.css # User dashboard styling
│   │   ├── admin-dashboard.css# Admin dashboard styling
│   │   ├── mobile.css         # Mobile responsive styles
│   │   └── profile.css        # Profile page styling
│   │
│   ├── 📁 js/
│   │   ├── map-common.js      # Common map functionality
│   │   ├── public-map.js      # Public map interactions
│   │   ├── map-reports.js     # User reports map
│   │   ├── user-dashboard.js  # User dashboard logic
│   │   ├── admin-dashboard.js # Admin dashboard logic
│   │   ├── sidebar.js         # Sidebar navigation
│   │   └── profile.js         # Profile management
│   │
│   └── 📁 images/
│       ├── BPR.png            # Government logo
│       ├── icon-192x192.png   # PWA icon (192x192)
│       ├── icon-512x512.png   # PWA icon (512x512)
│       └── [other images]     # Various UI images
│
├── 📁 data/
│   └── BILIRAN.json           # Biliran Province geographical data
│
├── 📄 PWA Files
│   ├── manifest.json          # Progressive Web App manifest
│   └── sw.js                  # Service Worker for offline functionality
│
└── 📄 Utility Files
    ├── create_users.php       # User creation utility
    └── test_login.php         # Login testing utility
```

## 🚀 Installation & Setup

### Prerequisites
- **Web Server**: Apache/Nginx with PHP 7.4+ support
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **PHP Extensions**: PDO, PDO_MySQL, GD (for image processing)

### Installation Steps

1. **Clone/Download** the project to your web server directory
   ```bash
   # If using XAMPP (Windows)
   C:\xampp\htdocs\town_issues\
   
   # If using Apache (Linux)
   /var/www/html/town_issues/
   ```

2. **Database Setup**
   ```sql
   CREATE DATABASE community_issues;
   
   USE community_issues;
   
   -- Create users table
   CREATE TABLE users (
       id INT AUTO_INCREMENT PRIMARY KEY,
       email VARCHAR(255) UNIQUE NOT NULL,
       password_hash VARCHAR(255) NOT NULL,
       full_name VARCHAR(255) NOT NULL,
       user_type ENUM('citizen', 'admin') DEFAULT 'citizen',
       is_active BOOLEAN DEFAULT TRUE,
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       last_login TIMESTAMP NULL
   );
   
   -- Create reports table
   CREATE TABLE reports (
       id INT AUTO_INCREMENT PRIMARY KEY,
       latitude DECIMAL(10, 8) NOT NULL,
       longitude DECIMAL(11, 8) NOT NULL,
       category VARCHAR(100) NOT NULL,
       description TEXT NOT NULL,
       email VARCHAR(255),
       status ENUM('Reported', 'Acknowledged', 'In Progress', 'Resolved') DEFAULT 'Reported',
       image_filename VARCHAR(255),
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
   );
   ```

3. **Configure Database Connection**
   Edit `config/database.php`:
   ```php
   private $host = "localhost";
   private $db_name = "community_issues";
   private $username = "your_username";
   private $password = "your_password";
   ```

4. **Set Permissions**
   ```bash
   chmod 755 reports/uploads/
   chmod 644 reports/uploads/*
   ```

5. **Create Admin User**
   Run `create_users.php` or manually insert an admin user:
   ```sql
   INSERT INTO users (email, password_hash, full_name, user_type) 
   VALUES ('admin@municipal.gov.ph', '$2y$10$...', 'Administrator', 'admin');
   ```

## 🎯 Usage Guide

### For Citizens

1. **Registration**: Visit the site and click "Sign Up Now" to create an account
2. **Login**: Use your credentials to access the citizen portal
3. **Submit Reports**: 
   - Click on the map where you've noticed an issue
   - Select the appropriate category
   - Provide a detailed description
   - Upload a photo (optional)
   - Submit the report
4. **Track Progress**: Monitor your reports through the dashboard and map views

### For Administrators

1. **Login**: Use admin credentials to access the administrator dashboard
2. **View Reports**: See all submitted reports with filtering options
3. **Update Status**: Change report status as issues are addressed
4. **Monitor Statistics**: Track system usage and resolution rates

## 🗺️ Geographic Coverage

The system is specifically designed for **Biliran Province, Philippines**, including:
- Naval (Capital)
- Biliran
- Cabucgayan
- Caibiran
- Culaba
- Kawayan
- Almeria
- Maripipi Island

Reports are validated to ensure they fall within the province boundaries.

## 🔧 Configuration

### Map Configuration
- **Default Center**: Biliran Province center coordinates
- **Zoom Level**: Optimized for province-wide view
- **Boundary Validation**: Server-side validation ensures reports are within province limits

### Report Categories
- Pothole
- Graffiti
- Broken Streetlight
- Trash Debris
- Other

### Report Statuses
- **Reported**: Newly submitted issue
- **Acknowledged**: Issue seen by municipal staff
- **In Progress**: Issue being addressed
- **Resolved**: Issue has been fixed

## 📱 Progressive Web App Features

- **Installable**: Can be installed on mobile devices
- **Offline Support**: Basic functionality works offline
- **App-like Experience**: Full-screen mode and native feel
- **Push Notifications**: Ready for notification implementation

## 🔒 Security Features

- **Password Hashing**: Secure password storage using PHP's `password_hash()`
- **SQL Injection Prevention**: PDO prepared statements
- **Session Management**: Secure session handling
- **Input Validation**: Server-side validation for all inputs
- **File Upload Security**: Image type validation and secure file handling
- **Role-based Access**: Separate access levels for citizens and administrators

## 🚀 Performance Optimizations

- **Database Indexing**: Optimized queries with proper indexing
- **Image Optimization**: Efficient image handling and storage
- **Caching**: Service Worker caching for improved performance
- **Responsive Design**: Mobile-first approach for better performance
- **Lazy Loading**: Efficient loading of map markers and data

## 🛠️ Development & Maintenance

### Adding New Features
1. **New Report Categories**: Update category options in forms and database
2. **Additional User Types**: Extend the `user_type` enum and authentication logic
3. **Enhanced Mapping**: Modify map configuration in JavaScript files
4. **Notification System**: Implement email/SMS notifications using the existing structure

### Troubleshooting
- **Database Connection Issues**: Check credentials in `config/database.php`
- **Map Not Loading**: Verify Leaflet.js CDN links and internet connectivity
- **Upload Issues**: Check directory permissions for `reports/uploads/`
- **Session Problems**: Ensure PHP sessions are properly configured

## 📞 Support

For technical support or feature requests, contact the Municipal IT Department:
- **Email**: naval@municipal.gov.ph
- **Phone**: (063) 123-4567
- **Office Hours**: Monday-Friday, 8:00 AM - 5:00 PM

## 📄 License

© 2024 Municipal Government of Naval Biliran. All rights reserved.

This system is developed for the exclusive use of the Municipal Government of Naval, Biliran Province, Philippines.

---

**Version**: 1.0  
**Last Updated**: December 2024  
**Compatibility**: PHP 7.4+, MySQL 5.7+, Modern Browsers
#   M u n i c i p a l - R e p o r t i n g - S y s t e m  
 #   M u n i c i p a l - R e p o r t i n g - S y s t e m  
 