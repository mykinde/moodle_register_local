# Modified Files & Original File Backups Documentation

This document records every file modified for the **Moodle Landing Page Security Hardening**, **Admin-Protected Server Management Section**, and **Moodle Login Page Enhancements**, along with the exact locations of all original file backups and restoration commands.

---

## 1. Summary of All Touched Files & Their Backups

Every modified file has:
1. **In-place `.bak` file** located in the same directory as the original file.
2. **Original Archive Copy** stored inside `C:\moodle-4.1.0-0\register\backups\original_files\`.
3. **Updated Archive Copy** stored inside `C:\moodle-4.1.0-0\register\backups\updated_files\`.

| # | Touched File Path | In-Place Backup (`.bak`) | Original Copy (`original_files/`) | Updated Copy (`updated_files/`) |
| :- | :--- | :--- | :--- | :--- |
| **1** | `C:\moodle-4.1.0-0\apache2\htdocs\index.html` | `...\apache2\htdocs\index.html.bak` | `...\backups\original_files\apache2_htdocs\index.html` | `...\backups\updated_files\apache2_htdocs\index.html` |
| **2** | `C:\moodle-4.1.0-0\apps\bitnami\banner\htdocs\index.html` | `...\banner\htdocs\index.html.bak` | `...\backups\original_files\bitnami_banner_htdocs\index.html` | `...\backups\updated_files\bitnami_banner_htdocs\index.html` |
| **3** | `C:\moodle-4.1.0-0\register\admin\index.php` | `...\register\admin\index.php.bak` | `...\backups\original_files\register_admin\index.php` | `...\backups\updated_files\register_admin\index.php` |
| **4** | `C:\moodle-4.1.0-0\apps\moodle\htdocs\login\index.php` | `...\moodle\htdocs\login\index.php.bak` | `...\backups\original_files\moodle_login\index.php` | `...\backups\updated_files\moodle_login\index.php` |
| **5** | `C:\moodle-4.1.0-0\register\assets\css\style.css` | `...\register\assets\css\style.css.bak` | `...\backups\original_files\register_assets_css\style.css` | `...\backups\updated_files\register_assets_css\style.css` |
| **6** | `C:\moodle-4.1.0-0\register\README.md` | `...\register\README.md.bak` | `...\backups\original_files\register\README.md` | `...\backups\updated_files\register\README.md` |
| **7** | `C:\moodle-4.1.0-0\register\diagnostics.php` | `...\register\diagnostics.php.bak` | `...\backups\original_files\register\diagnostics.php` | `...\backups\updated_files\register\diagnostics.php` |
| **8** | `C:\moodle-4.1.0-0\register\admin\isetting.php` | *(New Migration & Table Init Page)* | *(New File — Not in original)* | `...\backups\updated_files\register_admin\isetting.php` |
| **9** | `C:\moodle-4.1.0-0\apps\moodle\htdocs\theme\portal\*` | *(New Custom Theme Plugin)* | *(New Plugin — Not in original)* | `...\backups\updated_files\theme_portal\*` & `theme_portal.zip` |

---

## 2. Detailed Breakdown of Changes per File

### File 1: `C:\moodle-4.1.0-0\apache2\htdocs\index.html`
* **Route**: `http://localhost:8080/` (Main Landing Page)
* **Original Backup**:
  * `C:\moodle-4.1.0-0\apache2\htdocs\index.html.bak`
  * `C:\moodle-4.1.0-0\register\backups\original_files\apache2_htdocs\index.html`
* **Why It Was Touched**:
  * The original Bitnami landing page exposed sensitive administrative links publicly, including `phpmyadmin/`, Bitnami installer documentation, and external forum links.
* **Changes Made**:
  * Removed all sensitive and administrative links (`phpmyadmin/`, Bitnami documentation, and GitHub forum links).
  * Replaced the page with a clean, responsive Moodle Portal Landing Page containing **only two links**:
    1. **Access Moodle**: `/moodle/` (`http://localhost:8080/moodle/`)
    2. **Register Account**: `/register/` (`http://localhost:8080/register/`)

---

### File 2: `C:\moodle-4.1.0-0\apps\bitnami\banner\htdocs\index.html`
* **Route**: `http://localhost:8080/bitnami/index.html` (Bitnami Banner Info Page)
* **Original Backup**:
  * `C:\moodle-4.1.0-0\apps\bitnami\banner\htdocs\index.html.bak`
  * `C:\moodle-4.1.0-0\register\backups\original_files\bitnami_banner_htdocs\index.html`
* **Why It Was Touched**:
  * The default Bitnami banner page also contained a direct link to `/phpmyadmin`.
* **Changes Made**:
  * Removed the `/phpmyadmin` link and restricted the page to redirect to `/` with only the **Access Moodle** (`/moodle/`) and **Register** (`/register/`) links.

---

### File 3: `C:\moodle-4.1.0-0\register\admin\index.php`
* **Route**: `http://localhost:8080/register/admin/` (Protected Administrator Control Panel)
* **Original Backup**:
  * `C:\moodle-4.1.0-0\register\admin\index.php.bak`
  * `C:\moodle-4.1.0-0\register\backups\original_files\register_admin\index.php`
* **Why It Was Touched**:
  * All sensitive management links removed from the public landing page (`http://localhost:8080/`) needed to be relocated inside the authenticated administrator dashboard (`http://localhost:8080/register/admin`).
* **Changes Made**:
  * Added a quick **phpMyAdmin** launch button in the authenticated Admin Dashboard header toolbar.
  * Added **Section 5: Protected Server & Database Management** (visible **only** when logged in as an active administrator), containing:
    * **phpMyAdmin Database Tool** (`/phpmyadmin/`)
    * **Moodle LMS Portal & Login** (`/moodle/` and `/moodle/login/index.php`)
    * **Bitnami Stack Documentation & Support Forum** (`https://docs.bitnami.com/installer/apps/moodle/` and `https://github.com/bitnami/vms`)

---

### File 4: `C:\moodle-4.1.0-0\apps\moodle\htdocs\login\index.php`
* **Route**: `http://localhost:8080/moodle/login/index.php` (Moodle LMS Login Page)
* **Original Backup**:
  * `C:\moodle-4.1.0-0\apps\moodle\htdocs\login\index.php.bak`
  * `C:\moodle-4.1.0-0\register\backups\original_files\moodle_login\index.php`
* **Why It Was Touched**:
  * To improve the Moodle login experience and add a direct link to the custom registration portal (`/register/`).
* **Changes Made**:
  * **Added Registration Call-to-Action Card**: Added a prominent **"New Student / Member? Register New Account"** button linking directly to `/register/` (`http://localhost:8080/register/`) and a **"Back to Portal Landing Page"** link (`/`).
  * **Added Matric / ID Number Login Tip**: Added an informational callout reminding students/members that their **Matric / ID Number** serves as their Moodle login username.
  * **Added Show / Hide Password Toggle**: Added an interactive `Show` / `Hide` button inside the password field and updated the username placeholder to `"Username or Matric / ID Number"`.
  * **Modernized Login Card Styling & Hid Bitnami Banner**: Upgraded the login card shadow, border radius, focus rings, and primary button styling to match the registration portal, and hid `#bitnami-banner` on the login screen.

---

### File 5: `C:\moodle-4.1.0-0\register\README.md`
* **Original Backup**:
  * `C:\moodle-4.1.0-0\register\README.md.bak`
  * `C:\moodle-4.1.0-0\register\backups\original_files\register\README.md`
* **Changes Made**:
  * Updated route table and documentation to reference the hardened landing page (`http://localhost:8080/`), enhanced Moodle login page (`http://localhost:8080/moodle/login/index.php`), admin-protected tools, and backup locations.

---

## 3. How to Restore Original Files (If Needed)

To restore any or all files back to their original state on Windows PowerShell, run:

```powershell
# Restore Landing Page (http://localhost:8080/)
Copy-Item "C:\moodle-4.1.0-0\apache2\htdocs\index.html.bak" "C:\moodle-4.1.0-0\apache2\htdocs\index.html" -Force

# Restore Bitnami Banner Page
Copy-Item "C:\moodle-4.1.0-0\apps\bitnami\banner\htdocs\index.html.bak" "C:\moodle-4.1.0-0\apps\bitnami\banner\htdocs\index.html" -Force

# Restore Moodle Login Page (http://localhost:8080/moodle/login/index.php)
Copy-Item "C:\moodle-4.1.0-0\apps\moodle\htdocs\login\index.php.bak" "C:\moodle-4.1.0-0\apps\moodle\htdocs\login\index.php" -Force

# Restore Register Admin Dashboard (http://localhost:8080/register/admin/)
Copy-Item "C:\moodle-4.1.0-0\register\admin\index.php.bak" "C:\moodle-4.1.0-0\register\admin\index.php" -Force

# Restore README.md
Copy-Item "C:\moodle-4.1.0-0\register\README.md.bak" "C:\moodle-4.1.0-0\register\README.md" -Force
```

