# Portal Theme (`theme_portal`) — Moodle 4.1+ through Moodle 5.0+

A modern, forward-compatible Moodle child theme (based on `theme_boost`) engineered for **Moodle 4.1, 4.2, 4.3, 4.4, 4.5 LTS, 5.0, and 5.1+**.

## 🎨 Brand Color Set
* **Primary Brand Color (Purple)**: `#6C006D` (Dark hover: `#4F0050`, Soft tint: `#faf2fa`)
* **Accent / Secondary Color (Lemon Green)**: `#8BC34A` (Dark hover: `#689F38`, Soft tint: `#f1f8e9`)

---

## 🚀 Key Features
1. **Multi-Version Compatibility (`Moodle 4.1` → `5.0+`)**:
   * Uses `theme_boost` as parent (`$THEME->parents = ['boost']`).
   * Includes both Bootstrap 4 (`sr-only`, `border-left`, `btn-block`) and Bootstrap 5 (`visually-hidden`, `border-start`, `w-100`) classes so templates render identically in Moodle 4.x and Moodle 5.x.
2. **Custom Login Form Template (`templates/core/loginform.mustache`)**:
   * Displays the **Matric / ID Number Login Tip** banner directly above the login inputs.
   * Includes the **"New Student / Member? Register New Account"** call-to-action button (`/register/`) styled in **Lemon Green (`#8BC34A`)** and **Purple (`#6C006D`)**.
   * Includes a quick link back to the **Portal Landing Page** (`/`).
3. **Configurable Theme Settings**:
   * Navigate to **Site administration → Appearance → Themes → Portal (Purple & Lemon Green)** to customize:
     * Primary Brand Color (`#6C006D`)
     * Secondary Accent Color (`#8BC34A`)
     * Registration Portal URL (`/register/`)
     * Login Background Image
     * Custom Pre/Post SCSS

---

## 📦 How to Install on Any Moodle 4.x or 5.0+ Server

### Method 1: Upload via Moodle Admin UI (Recommended)
1. Log in to Moodle as an Administrator.
2. Go to **Site administration → Plugins → Install plugins**.
3. Upload **`theme_portal.zip`** and click **Install plugin from the ZIP file**.
4. Follow the on-screen upgrade prompt.
5. Go to **Site administration → Appearance → Themes → Theme selector** and select **Portal (Purple & Lemon Green)**.

### Method 2: Manual / CLI Deployment
1. Extract the `portal/` folder into `<moodle-dirroot>/theme/portal/`.
2. Run the Moodle CLI upgrade and activate the theme:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   php admin/cli/cfg.php --name=theme --set=portal
   php admin/cli/purge_caches.php
   ```
