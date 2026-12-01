# Moodle Custom Registration & Administration Portal

A light-themed, responsive custom PHP registration platform and administration system running alongside **Moodle 4.x (MariaDB/MySQL)**. It provides independent account registration directly into Moodle's `mdl_user` table, an administrator approval workflow, a protected credentials directory, dynamic institution/department code mapping, and cross-platform server portability (Linux & Windows).

---

## 🚀 Key Features


 


---

## 🌐 Routes & Portal URLs

| Page / Function | URL Path | Description |
| :--- | :--- | :--- |
| **Main Portal Landing Page** | [`/`](http://localhost:8080/) | Hardened public landing page with **only** `Access Moodle` (`/moodle/`) and `Register` (`/register/`) links |

| **Moodle Portal Login** | [`/moodle/login/index.php`](http://localhost:8080/moodle/login/index.php) | Enhanced Moodle portal login with Matric ID tip, password toggle & direct `Register` button |


| **Modified Files & Backups** | [`/register/DOCUMENTATION_AND_BACKUPS.md`](DOCUMENTATION_AND_BACKUPS.md) | Complete log of all touched files and original file backup locations (`.bak` & `backups/original_files/`) |



## 📄 License
Internal integration module for Moodle LMS. Distributed under standard university / organizational licensing.
