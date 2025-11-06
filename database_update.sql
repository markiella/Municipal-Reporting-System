-- Database updates for Municipal Admin System
-- Run this SQL to update your existing database

-- Add municipality column to reports table
ALTER TABLE reports ADD COLUMN municipality VARCHAR(50) DEFAULT NULL;

-- Update user_type enum to include municipal admin types
ALTER TABLE users MODIFY COLUMN user_type ENUM('citizen', 'admin', 'naval_admin', 'biliran_admin', 'cabucgayan_admin', 'caibiran_admin', 'culaba_admin', 'kawayan_admin', 'almeria_admin', 'maripipi_admin') DEFAULT 'citizen';

-- Add index for better performance
CREATE INDEX idx_reports_municipality ON reports(municipality);
CREATE INDEX idx_reports_location ON reports(latitude, longitude);

-- Update existing admin to provincial admin
UPDATE users SET user_type = 'admin' WHERE user_type = 'admin';

-- Sample municipal admin users (replace with actual credentials)
INSERT INTO users (email, password_hash, full_name, user_type) VALUES
('naval@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Naval Municipal Admin', 'naval_admin'),
('biliran@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Biliran Municipal Admin', 'biliran_admin'),
('cabucgayan@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Cabucgayan Municipal Admin', 'cabucgayan_admin'),
('caibiran@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Caibiran Municipal Admin', 'caibiran_admin'),
('culaba@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Culaba Municipal Admin', 'culaba_admin'),
('kawayan@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kawayan Municipal Admin', 'kawayan_admin'),
('almeria@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Almeria Municipal Admin', 'almeria_admin'),
('maripipi@municipal.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maripipi Municipal Admin', 'maripipi_admin');
