# Moodle Custom Registration & Administration Portal

A light-themed, responsive custom PHP registration platform and administration system running alongside **Moodle 4.x (MariaDB/MySQL)**. It provides independent account registration directly into Moodle's `mdl_user` table, an administrator approval workflow, a protected credentials directory, dynamic institution/department code mapping, and cross-platform server portability (Linux & Windows).

---

## 🚀 Key Features

* **Direct Moodle Account Provisioning**: Inserts verified accounts directly into `mdl_user` with standard Bcrypt password hashing (`mnethostid = 1`, `confirmed = 1`, `auth = 'manual'`) for immediate Moodle login.
* **Optimized Registration Form**:
  * **Last Name / Surname** comes first, followed by **First Name, Middle Name**.
  * **Matric / ID Number** with real-time confirmation matching.
  * **Automatic Moodle Username**: Generated from the lowercase Matric / ID Number.
* **Dynamic Institution & Department Mapping**:
  * Users select full descriptive names (e.g., *Faculty of Law*, *Department of Commercial Law*).
  * System stores **only the code** (e.g., `LAW`, `CML`) in Moodle's `mdl_user.institution` and `mdl_user.department`.
  * Administrators can add, view, and delete institutions/departments with custom codes.
* **Protected Member Directory**:
  * Restricted to authenticated administrators.
  * Displays user profile details, institution/department codes, and plain-text passwords (with toggle mask/unmask).
  * Smooth horizontal scroll wrapper (`min-width: 1400px`) ensuring all 9 columns are visible on any screen size.
  * Real-time client-side search filter across names, matric numbers, departments, and emails.
* **Admin Member Details Editor**:
  * Admins can click **Edit** on any member row in the Directory to open an interactive modal pre-filled with the user's data.
  * Allows correcting names, matric numbers, emails, institution, department, plain-text passwords, and account status.
  * Automatically re-hashes passwords in Moodle and keeps the plain-text credential store in sync.
  * Dedicated standalone editor available at `edit-member.php?id=...`.
* **Administrative Control Panel & Approval Queue**:
  * Initial super-admin account pre-seeded (`admin` / `AdminPassword2026!`).
  * Admin sign-up route (`/register/admin/sign-up/`) places new administrator registrations into a `pending` queue.
  * Existing active admins can review, approve, or reject pending admin applications.
* **Cross-Platform Portability (Linux & Windows)**:
  * Dynamic multi-path discovery automatically locates Moodle configuration across Linux and Windows paths.
  * Optional `config.local.php` file allows instant override of DB credentials on any server or Docker container.
* **Intelligent Error Help Mechanism & System Doctor**:
  * If the database connection fails, displays an interactive assistant with copy-paste shell commands for Linux and Windows.
  * Built-in **System Doctor** (`diagnostics.php`) checks PHP version, extensions, directory permissions, database connection, table integrity, and includes an auto-repair routine.
* **Data Export & Backups**:
  * One-click download of `schema.sql`.
  * One-click CSV export of all member records (compatible with Microsoft Excel and Google Sheets).

---

## 🌐 Routes & Portal URLs

| Page / Function | URL Path | Description |
| :--- | :--- | :--- |
| **Main Portal Landing Page** | [`/`](http://localhost:8080/) | Hardened public landing page with **only** `Access Moodle` (`/moodle/`) and `Register` (`/register/`) links |
| **Public Registration** | [`/register/`](http://localhost:8080/register/) | Public member registration form |
| **Admin Control Panel** | [`/register/admin/`](http://localhost:8080/register/admin/) | Admin login, pending approvals, code manager, and protected server tools (`phpMyAdmin`, docs, etc.) |
| **Table & Connection Setup (`isetting`)** | [`/register/admin/isetting.php`](http://localhost:8080/register/admin/isetting.php) | Live database connection status, required table detection (`mdl_user`, `reg_admins`, `reg_institutions`, `reg_departments`, `mdl_user_credentials`), and one-click table creation & seeding when porting to a new Moodle server |
| **Admin Sign-Up** | [`/register/admin/sign-up/`](http://localhost:8080/register/admin/sign-up/) | Sign-up route for new admin requests (status: `pending`) |
| **Protected Member Directory** | [`/register/directory.php`](http://localhost:8080/register/directory.php) | Admin-only member directory with passwords & edit modal |
| **System Doctor / Diagnostics** | [`/register/diagnostics.php`](http://localhost:8080/register/diagnostics.php) | System health self-check and table auto-repair tool |
| **Data & Schema Exports** | [`/register/export.php`](http://localhost:8080/register/export.php) | Download `schema.sql` and member CSV exports |
| **Moodle Portal Login** | [`/moodle/login/index.php`](http://localhost:8080/moodle/login/index.php) | Enhanced Moodle portal login with Matric ID tip, password toggle & direct `Register` button |
| **Modified Files & Backups** | [`/register/DOCUMENTATION_AND_BACKUPS.md`](DOCUMENTATION_AND_BACKUPS.md) | Complete log of all touched files and original file backup locations (`.bak` & `backups/original_files/`) |

---

## 🔑 Default Administrator Credentials

* **Login URL**: [http://localhost:8080/register/admin/](http://localhost:8080/register/admin/)
* **Username**: `admin`
* **Password**: `AdminPassword2026!`
* **Role**: `Super Administrator (Active)`

---

## 🗄️ Database Architecture

The system interacts with Moodle's primary database (e.g. `bitnami_moodle`):

```
+--------------------------------------------------------------------------+
|                            Moodle Database                               |
+--------------------------------------------------------------------------+
|                                                                          |
|  +--------------------+        1:1        +---------------------------+  |
|  |     mdl_user       |<------------------|   mdl_user_credentials    |  |
|  |  (Core Moodle)     | (ON DELETE CASCADE| (Plain text passwords     |  |
|  |  - id              |                   |  for admin directory)     |  |
|  |  - username        |                   |  - id                     |  |
|  |  - password (hash) |                   |  - user_id (FK)           |  |
|  |  - idnumber        |                   |  - idnumber               |  |
|  |  - institution     |                   |  - plain_password         |  |
|  |  - department      |                   +---------------------------+  |
|  +--------------------+                                                  |
|                                                                          |
|  +--------------------+                   +---------------------------+  |
|  |  reg_institutions  |                   |      reg_departments      |  |
|  |  - id              |                   |  - id                     |  |
|  |  - name (Display)  |                   |  - name (Display)         |  |
|  |  - code (DB Value) |                   |  - code (DB Value)        |  |
|  +--------------------+                   +---------------------------+  |
|                                                                          |
|  +--------------------+                                                  |
|  |     reg_admins     |                                                  |
|  |  - id              |                                                  |
|  |  - username        |                                                  |
|  |  - password (hash) |                                                  |
|  |  - status          |                                                  |
|  |  - is_super        |                                                  |
|  |  - approved_by     |                                                  |
|  +--------------------+                                                  |
+--------------------------------------------------------------------------+
```

### 1. `reg_admins`
Manages administrative accounts and the approval queue:
```sql
CREATE TABLE IF NOT EXISTS `reg_admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `fullname` VARCHAR(150) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `status` ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'pending',
    `is_super` TINYINT(1) NOT NULL DEFAULT 0,
    `approved_by` INT NULL,
    `timecreated` BIGINT NOT NULL,
    `timemodified` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. `reg_institutions`
Stores institutions/colleges and their database codes (`instition_code`):
```sql
CREATE TABLE IF NOT EXISTS `reg_institutions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `timecreated` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3. `reg_departments`
Stores departments/units and their database codes (`dept_code`):
```sql
CREATE TABLE IF NOT EXISTS `reg_departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `timecreated` BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4. `mdl_user_credentials`
Stores plain-text member passwords for authorized administrative audit:
```sql
CREATE TABLE IF NOT EXISTS `mdl_user_credentials` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT NOT NULL,
    `idnumber` VARCHAR(255) NOT NULL,
    `username` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `plain_password` VARCHAR(255) NOT NULL,
    `timecreated` BIGINT NOT NULL,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_idnumber` (`idnumber`),
    INDEX `idx_username` (`username`),
    CONSTRAINT `fk_cred_mdl_user` FOREIGN KEY (`user_id`) REFERENCES `mdl_user` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 📦 Directory Structure

```
register/
├── README.md                  # System overview and technical documentation
├── DEPLOYMENT.md              # Dedicated Linux & Windows migration guide
├── schema.sql                 # Complete standalone SQL creation and seed script
├── default-super-admin.sql    # Quick SQL reference with default admin credentials
├── config.php                 # Dynamic DB connector & multi-platform auto-discovery
├── config.local.php.example   # Sample override template for custom Linux / Docker environments
├── index.php                  # Public registration form (Last Name first, code dropdowns)
├── success.php                # Post-registration confirmation receipt
├── directory.php              # Protected Member Directory with plain passwords & edit modal
├── edit-member.php            # Standalone member details correction page
├── diagnostics.php            # System Doctor & Health diagnostic tool
├── export.php                 # Schema download and CSV data export handler
├── assets/
│   ├── css/
│   │   └── style.css          # Light-themed responsive CSS, modals & custom scrollbars
│   └── js/
│       └── main.js            # Live search filter, matric match validation, password meters
└── admin/
    ├── index.php              # Admin Dashboard, approval queue & code management
    ├── sign-up.php            # Admin registration form (creates pending status)
    └── sign-up/
        └── index.php          # Route alias helper
```

---

## 🛠️ Deploying to Another Server (Linux / Windows)

### 1. Copy Files
Copy the `register/` folder into your web server document root (e.g., `/var/www/html/moodle/register` or `apps/moodle/htdocs/register`).

### 2. Set Linux Permissions
```bash
sudo chown -R www-data:www-data /var/www/html/moodle/register/
sudo chmod -R 755 /var/www/html/moodle/register/
```

### 3. Database Migration
* **Automatic**: Load `http://your-server/register/` in a browser. `config.php` will automatically detect Moodle's `config.php`, create any missing tables, and seed initial institutions, departments, and the default administrator account.
* **Manual**: Execute `schema.sql` into your database:
  ```bash
  mysql -u moodleuser -p moodledb < schema.sql
  ```

### 4. Custom Configuration Override (Optional)
If using an external database host or non-standard paths, copy `config.local.php.example` to `config.local.php` and set your credentials:
```php
<?php
return [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'moodle',
    'user'    => 'moodleuser',
    'pass'    => 'your_password',
    'prefix'  => 'mdl_'
];
```

---

## 🩺 System Self-Check (System Doctor)

Visit `/register/diagnostics.php` at any time to:
1. Verify PHP version and required modules (`pdo_mysql`, `mbstring`, `session`, `json`).
2. Test database connectivity and latency.
3. Validate table structures and row counts.
4. Execute the one-click **"Run Auto-Repair Routine"** if any table or seed is missing.

---

## 📄 License
Internal integration module for Moodle LMS. Distributed under standard university / organizational licensing.
