# Moodle Custom Registration & Admin System - Deployment & Migration Guide

This guide explains how to copy and deploy the `register` directory onto another server (including **Linux**, **Docker**, and **Windows**) and how the built-in diagnostic and error-help mechanisms operate.

---

## 1. Directory Structure

```
register/
├── config.php                 # Dynamic DB connector & multi-platform Moodle auto-detection
├── config.local.php.example   # Quick override template for custom Linux / Docker environments
├── schema.sql                 # Complete standalone table creation and seed script
├── diagnostics.php            # Interactive System Health & Diagnostics (System Doctor)
├── export.php                 # Downloads schema.sql and exports member inventory to CSV
├── index.php                  # Public registration form (Last Name first, code dropdowns)
├── directory.php              # Admin password-protected Member Directory with plain passwords
├── success.php                # Post-registration confirmation receipt
├── assets/
│   ├── css/style.css          # Modern light theme responsive styles & custom scrollbars
│   └── js/main.js             # Live validation, matric match check, and password toggles
└── admin/
    ├── index.php              # Admin Control Panel, approvals, & institution/dept manager
    ├── sign-up.php            # Admin sign-up route (subsequent admin requests)
    └── sign-up/index.php      # Directory routing helper
```

---

## 2. Deploying to a Linux Server (Ubuntu, Debian, AlmaLinux, CentOS)

### Step 1: Copy the `register` folder
Copy the entire `register` directory into your Moodle webroot or alias directory:
```bash
# Example if Moodle is at /var/www/html/moodle:
cp -r register /var/www/html/moodle/

# Or if Moodle is at /var/www/html:
cp -r register /var/www/html/
```

### Step 2: Set Correct Linux Permissions
Ensure your web server user (`www-data` on Ubuntu/Debian, `apache` or `nginx` on CentOS/RHEL) can read the files:
```bash
# Ubuntu / Debian:
sudo chown -R www-data:www-data /var/www/html/moodle/register
sudo chmod -R 755 /var/www/html/moodle/register

# CentOS / RHEL / AlmaLinux:
sudo chown -R apache:apache /var/www/html/moodle/register
sudo chmod -R 755 /var/www/html/moodle/register
```

### Step 3: Database Setup
You have two easy choices:

#### Choice A: Automatic Setup (Zero SQL effort)
`config.php` will automatically detect Moodle's `config.php` and create all missing tables (`reg_admins`, `reg_institutions`, `reg_departments`, `mdl_user_credentials`) and seed the default administrator (`admin` / `AdminPassword2026!`) on the first web request.

#### Choice B: Manual SQL Setup (Via MySQL CLI or phpMyAdmin)
Run `schema.sql` directly into your Moodle database:
```bash
mysql -u moodleuser -p moodledb < /var/www/html/moodle/register/schema.sql
```

### Step 4 (Optional): Custom Database Credentials (`config.local.php`)
If Moodle is installed in a non-standard path, or if you are using an external database host (e.g. AWS RDS, separate DB container), copy the sample override file:
```bash
cp /var/www/html/moodle/register/config.local.php.example /var/www/html/moodle/register/config.local.php
```
Edit `config.local.php`:
```php
<?php
return [
    'host'    => '127.0.0.1',
    'port'    => 3306,             // Standard MySQL port on Linux
    'dbname'  => 'moodle',         // Your Moodle database
    'user'    => 'moodleuser',     // Your database user
    'pass'    => 'your_password',  // Your database password
    'prefix'  => 'mdl_'
];
```

---

## 3. Deploying to Windows (Bitnami or XAMPP)

1. Copy the `register/` directory to your webroot:
   - Bitnami: `C:\moodle-4.1.0-0\apps\moodle\htdocs\register`
   - XAMPP: `C:\xampp\htdocs\register`
2. Open in your browser:
   `http://localhost/register/` (or port specified, e.g. `http://localhost:8080/register/`).
3. If using Bitnami MariaDB on port 3307, the system automatically checks port 3307 on Windows.

---

## 4. Built-in Error Help & Diagnostics Mechanism

If any configuration or database issue occurs:
1. **Interactive Error Screen**: The application will not crash or output raw errors. Instead, it displays a diagnostic card listing:
   - Host OS (`Linux` / `Windows`)
   - Scanned Moodle paths
   - Connection parameters used
   - Tailored Linux / Windows shell commands to fix permissions or services.
2. **System Doctor (`diagnostics.php`)**:
   - Access `http://your-server/register/diagnostics.php`
   - Tests PHP version, required PDO extensions, database latency, and checks all tables.
   - Click **"Run Auto-Repair Routine"** at any time to verify and restore missing tables.

---

## 5. Exporting Data & Backups

From the Admin Dashboard (`/register/admin/`):
* **Download schema.sql**: One-click download of all table definitions and seed data.
* **Export Members to CSV**: Exports member records (including matric numbers, institution codes, plain-text passwords, and timestamps) formatted for Microsoft Excel and Google Sheets.
* **Institutions & Departments**: Exportable to CSV for migration to another environment.
