# Municipal Admin System Setup Guide

This guide will help you implement the municipal admin system for your Biliran Province Issue Reporting System.

## 🏗️ System Overview

The municipal admin system adds hierarchical administration with:

- **Provincial Admin**: Can see ALL reports across Biliran Province
- **Municipal Admins**: Can only see reports from their specific municipality
  - Naval Municipal Admin
  - Biliran Municipal Admin  
  - Cabucgayan Municipal Admin
  - Caibiran Municipal Admin
  - Culaba Municipal Admin
  - Kawayan Municipal Admin
  - Almeria Municipal Admin
  - Maripipi Municipal Admin

## 📋 Installation Steps

### Step 1: Database Updates

Run the SQL script to update your database:

```bash
mysql -u your_username -p community_issues < database_update.sql
```

This will:
- Add `municipality` column to the `reports` table
- Update `user_type` enum to include municipal admin types
- Create sample municipal admin users
- Add necessary indexes

### Step 2: Update Existing Reports

Run the script to update existing reports with municipality data:

```bash
php update_existing_reports.php
```

This will detect and assign municipalities to all existing reports based on their coordinates.

### Step 3: Verify Installation

1. **Test Provincial Admin Login**:
   - Login with existing admin credentials
   - Should redirect to `admin_dashboard.php`
   - Should see "Provincial Administrator Dashboard"

2. **Test Municipal Admin Login**:
   - Login with any municipal admin credentials (e.g., `naval@municipal.gov.ph`)
   - Should redirect to `municipal_admin_dashboard.php`
   - Should only see reports from their municipality

3. **Test Report Submission**:
   - Submit a new report from any location
   - Verify it gets assigned the correct municipality
   - Check that municipal admins only see their reports

## 🔧 Configuration

### Municipal Boundary Coordinates

The system uses approximate coordinates for municipal boundaries. You can adjust these in `config/MunicipalityDetector.php`:

```php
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
    // ... other municipalities
];
```

### Default Municipal Admin Credentials

The system creates sample municipal admin users with these credentials:

| Municipality | Email | Password | User Type |
|-------------|-------|----------|-----------|
| Naval | naval@municipal.gov.ph | password | naval_admin |
| Biliran | biliran@municipal.gov.ph | password | biliran_admin |
| Cabucgayan | cabucgayan@municipal.gov.ph | password | cabucgayan_admin |
| Caibiran | caibiran@municipal.gov.ph | password | caibiran_admin |
| Culaba | culaba@municipal.gov.ph | password | culaba_admin |
| Kawayan | kawayan@municipal.gov.ph | password | kawayan_admin |
| Almeria | almeria@municipal.gov.ph | password | almeria_admin |
| Maripipi | maripipi@municipal.gov.ph | password | maripipi_admin |

**⚠️ IMPORTANT**: Change these default passwords immediately after installation!

## 🎯 How It Works

### Report Submission Flow

1. **User submits report** → System detects coordinates
2. **Municipality detection** → `MunicipalityDetector` determines which municipality
3. **Database storage** → Report saved with municipality field
4. **Admin visibility** → Only relevant admins can see the report

### Admin Access Levels

#### Provincial Admin (`admin`)
- Can see ALL reports across Biliran Province
- Full administrative control
- Redirected to `admin_dashboard.php`

#### Municipal Admin (`*_admin`)
- Can only see reports from their municipality
- Limited to their municipal jurisdiction
- Redirected to `municipal_admin_dashboard.php`

### Example Scenario

1. **User in Kawayan** submits a report about a pothole they saw in Naval
2. **System detects** the report coordinates are in Naval municipality
3. **Report is stored** with `municipality = 'naval'`
4. **Naval Municipal Admin** can see and manage this report
5. **Kawayan Municipal Admin** cannot see this report (not in their jurisdiction)

## 🔒 Security Features

- **Role-based access control**: Municipal admins can only access their municipality's data
- **Database-level filtering**: All queries automatically filter by municipality for municipal admins
- **Session management**: Proper authentication and authorization checks
- **Input validation**: All coordinates and data are validated

## 📱 User Interface

### Provincial Admin Dashboard
- Shows all reports across the province
- Full administrative controls
- Province-wide statistics

### Municipal Admin Dashboard
- Shows only reports from their municipality
- Municipal-specific statistics
- Same functionality as provincial admin but scoped to their area

## 🛠️ Troubleshooting

### Common Issues

1. **Municipal admins see all reports**:
   - Check that `municipality` column exists in `reports` table
   - Verify `MunicipalityDetector.php` is working correctly
   - Run `update_existing_reports.php` to update old reports

2. **Reports not getting municipality assigned**:
   - Check coordinates are within Biliran Province bounds
   - Verify `MunicipalityDetector` bounds are correct
   - Check for JavaScript errors in browser console

3. **Login redirects not working**:
   - Verify `user_type` values in database
   - Check `Auth.php` methods are working
   - Clear browser cache and cookies

### Debug Mode

Add this to any PHP file to debug municipality detection:

```php
require_once 'config/MunicipalityDetector.php';
$detector = new MunicipalityDetector();
$municipality = $detector->detectMunicipality($lat, $lng);
echo "Detected municipality: " . $municipality;
```

## 📊 Database Schema Changes

### New Column in `reports` table:
```sql
ALTER TABLE reports ADD COLUMN municipality VARCHAR(50) DEFAULT NULL;
```

### Updated `user_type` enum:
```sql
ALTER TABLE users MODIFY COLUMN user_type ENUM(
    'citizen', 
    'admin', 
    'naval_admin', 
    'biliran_admin', 
    'cabucgayan_admin', 
    'caibiran_admin', 
    'culaba_admin', 
    'kawayan_admin', 
    'almeria_admin', 
    'maripipi_admin'
) DEFAULT 'citizen';
```

## 🚀 Next Steps

1. **Test thoroughly** with different user types and locations
2. **Update municipal boundaries** if needed based on actual geographical data
3. **Change default passwords** for all municipal admin accounts
4. **Train municipal administrators** on the new system
5. **Monitor system performance** and adjust as needed

## 📞 Support

For technical support or questions about the municipal admin system:

- **Email**: support@municipal.gov.ph
- **Phone**: (063) 123-4567
- **Documentation**: Check the main README.md for general system information

---

**Version**: 1.0  
**Last Updated**: December 2024  
**Compatibility**: PHP 7.4+, MySQL 5.7+
