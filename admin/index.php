<?php
require_once __DIR__ . '/../config.php';

$db = get_db();
$error = '';
$success = '';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin_user_id'], $_SESSION['admin_username'], $_SESSION['admin_fullname']);
    header("Location: index.php");
    exit;
}

// Current logged in admin
$current_admin = get_logged_in_admin();

// Handle approval / rejection and deletion actions (only when logged in)
if ($current_admin && isset($_GET['action']) && isset($_GET['id'])) {
    $action_id = (int)$_GET['id'];
    $csrf = $_GET['token'] ?? '';

    if (verify_csrf_token($csrf)) {
        if ($_GET['action'] === 'approve') {
            approve_admin($action_id, $current_admin['id']);
            $success = "Admin account has been approved and is now active.";
        } elseif ($_GET['action'] === 'reject') {
            reject_admin($action_id);
            $success = "Admin account has been rejected.";
        } elseif ($_GET['action'] === 'del_inst') {
            delete_institution($action_id);
            $success = "Institution has been removed successfully.";
        } elseif ($_GET['action'] === 'del_dept') {
            delete_department($action_id);
            $success = "Department has been removed successfully.";
        }
    } else {
        $error = "Security token mismatch. Please try again.";
    }
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf)) {
        $error = "Session expired. Please try again.";
    } elseif (!$current_admin) {
        // Check if resetting/updating an admin password from the login page using the Default Password
        if (isset($_POST['login_reset_admin_password'])) {
            $target_identifier = clean_input($_POST['target_identifier'] ?? '');
            $default_auth_pass = $_POST['default_auth_password'] ?? '';
            $reset_mode        = $_POST['reset_mode'] ?? 'custom';
            $new_pass          = $_POST['new_admin_password'] ?? '';
            $confirm_pass      = $_POST['confirm_admin_password'] ?? '';

            if (empty($target_identifier) || empty($default_auth_pass)) {
                $error = "Please enter the target admin Username/Email and the Default Administrator Password.";
            } else {
                if ($reset_mode === 'default') {
                    $final_pass = DEFAULT_ADMIN_PASS;
                } else {
                    if (empty($new_pass) || strlen($new_pass) < 8) {
                        $error = "New password must be at least 8 characters long.";
                    } elseif ($new_pass !== $confirm_pass) {
                        $error = "New password and confirmation do not match.";
                    }
                    $final_pass = $new_pass;
                }

                if (empty($error)) {
                    $res = reset_or_update_admin_password($target_identifier, $default_auth_pass, $final_pass, false);
                    if ($res['success']) {
                        $updated_user = $res['admin']['username'];
                        $success = ($reset_mode === 'default')
                            ? "Password for admin '@{$updated_user}' has been reset to the default password."
                            : "Password for admin '@{$updated_user}' has been updated successfully. You may now sign in.";
                    } else {
                        $error = $res['error'];
                    }
                }
            }
        } else {
            // Admin login POST
            $username_or_email = clean_input($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username_or_email) || empty($password)) {
                $error = "Please enter both username and password.";
            } else {
                $auth_res = admin_authenticate($username_or_email, $password);
                if ($auth_res['success']) {
                    $redirect = $_SESSION['admin_redirect'] ?? 'index.php';
                    unset($_SESSION['admin_redirect']);
                    header("Location: " . $redirect);
                    exit;
                } else {
                    $error = $auth_res['error'];
                }
            }
        }
    } else {
        // 1. Toggle Default Login Credentials Callout Display Setting
        if (isset($_POST['toggle_default_login_display'])) {
            $new_state = ($_POST['show_default_admin_login'] ?? '0') === '1' ? '1' : '0';
            set_portal_setting('show_default_admin_login', $new_state);
            if ($new_state === '0') {
                $success = "Default administrator username & password display on the login page has been turned OFF (hidden).";
            } else {
                $success = "Default administrator username & password display on the login page has been turned ON (visible).";
            }
        }
        // 1B. Toggle "Porting to a new Moodle server? (isetting.php)" Login Message Display Setting
        elseif (isset($_POST['toggle_isetting_login_display'])) {
            $new_state = ($_POST['show_isetting_login_link'] ?? '0') === '1' ? '1' : '0';
            set_portal_setting('show_isetting_login_link', $new_state);
            if ($new_state === '0') {
                $success = "The 'Porting to a new Moodle server? (isetting.php)' message on the login page has been turned OFF (hidden).";
            } else {
                $success = "The 'Porting to a new Moodle server? (isetting.php)' message on the login page has been turned ON (visible).";
            }
        }
        // 2. Logged-in Admin: Change Own Password
        elseif (isset($_POST['change_own_password'])) {
            $current_pass = $_POST['current_password'] ?? '';
            $new_pass     = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';

            if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
                $error = "All password fields are required to change your password.";
            } elseif (strlen($new_pass) < 8) {
                $error = "Your new password must be at least 8 characters long.";
            } elseif ($new_pass !== $confirm_pass) {
                $error = "New password and confirmation do not match.";
            } else {
                $res = change_admin_own_password($current_admin['id'], $current_pass, $new_pass);
                if ($res['success']) {
                    $success = "Your administrator password has been changed successfully.";
                } else {
                    $error = $res['error'];
                }
            }
        }
        // 3. Reset or Update Other Admin Password using Default Password
        elseif (isset($_POST['reset_other_admin_password'])) {
            $target_admin_id   = (int)($_POST['target_admin_id'] ?? 0);
            $default_auth_pass = $_POST['default_auth_password'] ?? '';
            $reset_mode        = $_POST['reset_mode'] ?? 'custom';
            $new_pass          = $_POST['new_admin_password'] ?? '';
            $confirm_pass      = $_POST['confirm_admin_password'] ?? '';

            if ($target_admin_id <= 0) {
                $error = "Please select an administrator account to update.";
            } elseif (empty($default_auth_pass)) {
                $error = "Please enter the Default Administrator Password to authorize resetting/updating another admin's password.";
            } else {
                if ($reset_mode === 'default') {
                    $final_pass = DEFAULT_ADMIN_PASS;
                } else {
                    if (empty($new_pass) || strlen($new_pass) < 8) {
                        $error = "The new password for the selected admin must be at least 8 characters long.";
                    } elseif ($new_pass !== $confirm_pass) {
                        $error = "New password and confirm password do not match.";
                    }
                    $final_pass = $new_pass;
                }

                if (empty($error)) {
                    $res = reset_or_update_admin_password($target_admin_id, $default_auth_pass, $final_pass, true);
                    if ($res['success']) {
                        $t_admin = $res['admin'];
                        $success = ($reset_mode === 'default')
                            ? "Password for '" . $t_admin['fullname'] . "' (@" . $t_admin['username'] . ") has been reset to the default password."
                            : "Password for '" . $t_admin['fullname'] . "' (@" . $t_admin['username'] . ") has been updated successfully.";
                    } else {
                        $error = $res['error'];
                    }
                }
            }
        }
        // 4. Admin management POST: Add or Edit institution / department
        elseif (isset($_POST['add_institution'])) {
            $inst_name = clean_input($_POST['inst_name'] ?? '');
            $inst_code = clean_input($_POST['inst_code'] ?? '');
            $edit_id   = (int)($_POST['edit_inst_id'] ?? 0);

            if (empty($inst_name) || empty($inst_code)) {
                $error = "Both Institution Name and Institution Code are required.";
            } elseif ($edit_id > 0) {
                $res = update_institution($edit_id, $inst_name, $inst_code);
                if ($res['success']) {
                    $success = "Institution updated to '" . $inst_name . "' (" . strtoupper($inst_code) . ") successfully.";
                } else {
                    $error = $res['error'];
                }
            } else {
                $res = add_institution($inst_name, $inst_code);
                if ($res['success']) {
                    $success = "Institution '" . $inst_name . "' (" . strtoupper($inst_code) . ") added successfully.";
                } else {
                    $error = $res['error'];
                }
            }
        } elseif (isset($_POST['add_department'])) {
            $dept_name = clean_input($_POST['dept_name'] ?? '');
            $dept_code = clean_input($_POST['dept_code'] ?? '');
            $edit_id   = (int)($_POST['edit_dept_id'] ?? 0);

            if (empty($dept_name) || empty($dept_code)) {
                $error = "Both Department Name and Department Code are required.";
            } elseif ($edit_id > 0) {
                $res = update_department($edit_id, $dept_name, $dept_code);
                if ($res['success']) {
                    $success = "Department updated to '" . $dept_name . "' (" . strtoupper($dept_code) . ") successfully.";
                } else {
                    $error = $res['error'];
                }
            } else {
                $res = add_department($dept_name, $dept_code);
                if ($res['success']) {
                    $success = "Department '" . $dept_name . "' (" . strtoupper($dept_code) . ") added successfully.";
                } else {
                    $error = $res['error'];
                }
            }
        }
    }
}

// Check whether the Default Administrator Account box and the iSetting migration message should be shown on the login page
$show_default_login_callout = (get_portal_setting('show_default_admin_login', '1') === '1');
$show_isetting_login_link   = (get_portal_setting('show_isetting_login_link', '1') === '1');

// If logged in, fetch dashboard stats, admin lists, institutions, and departments
$pending_admins = [];
$active_admins = [];
$all_admins = [];
$total_members = 0;
$institutions = [];
$departments = [];

if ($current_admin) {
    // Pending admins
    $stmt = $db->query("SELECT * FROM reg_admins WHERE status = 'pending' ORDER BY id ASC");
    $pending_admins = $stmt->fetchAll();

    // Active admins
    $stmt = $db->query("SELECT a.*, (SELECT fullname FROM reg_admins WHERE id = a.approved_by) AS approver_name FROM reg_admins a WHERE a.status = 'active' ORDER BY a.id ASC");
    $active_admins = $stmt->fetchAll();

    // All admins (for password reset/update selector)
    $stmt = $db->query("SELECT id, username, fullname, email, status, is_super FROM reg_admins ORDER BY is_super DESC, id ASC");
    $all_admins = $stmt->fetchAll();

    // Total members from mdl_user
    $stmt = $db->query("SELECT COUNT(*) FROM mdl_user WHERE deleted = 0 AND username != 'guest'");
    $total_members = (int)$stmt->fetchColumn();

    // Institutions and Departments
    $institutions = get_all_institutions();
    $departments = get_all_departments();
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $current_admin ? 'Admin Dashboard' : 'Admin Login' ?> &bull; Moodle Registration Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <!-- Header Navigation -->
    <header class="navbar">
        <a href="../index.php" class="brand">
            <div class="brand-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="brand-title">Moodle<span>Portal</span> <small style="font-size: 0.75rem; color: var(--primary); font-weight: 700; text-transform: uppercase; margin-left: 5px;">Admin</small></div>
        </a>

        <div class="nav-links">
            <a href="../index.php" class="nav-link">Member Registration</a>
            <a href="../directory.php" class="nav-link">Member Directory</a>
            <?php if ($current_admin): ?>
                <a href="index.php?action=logout" class="nav-btn" style="color: #dc2626; border-color: #fecaca;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                    <span>Sign Out</span>
                </a>
            <?php else: ?>
                <a href="sign-up/" class="nav-btn primary">
                    <span>Admin Sign-Up</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <main class="container" style="max-width: <?= $current_admin ? '1140px' : '540px' ?>;">

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div><?= htmlspecialchars($error) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div><?= htmlspecialchars($success) ?></div>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['restricted'])): ?>
            <div class="alert alert-danger" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <div><strong>Access Restricted:</strong> Please log in with administrator credentials to view the Member Directory.</div>
            </div>
        <?php endif; ?>

        <?php if (!$current_admin): ?>
            <!-- ============================================== -->
            <!-- ADMIN LOGIN FORM -->
            <!-- ============================================== -->
            <div class="hero-header" style="margin-bottom: 1.75rem;">
                <div class="badge">Administrative Access</div>
                <h1 class="hero-title" style="font-size: 2rem;">Admin Sign In</h1>
                <p class="hero-subtitle">Log in to manage registrations, configure institutions, and approve pending administrators.</p>
            </div>

            <?php if ($show_default_login_callout): ?>
                <!-- Default First Admin Credentials Callout -->
                <div class="info-callout" style="background: #f0fdf4; border-color: #bbf7d0; color: #166534;">
                    <div class="info-callout-icon" style="color: #16a34a;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <div>
                        <strong>Default Administrator Account:</strong><br>
                        Username: <code style="background: #dcfce7; padding: 2px 6px; border-radius: 4px; font-weight: 700;"><?= DEFAULT_ADMIN_USER ?></code><br>
                        Password: <code style="background: #dcfce7; padding: 2px 6px; border-radius: 4px; font-weight: 700;"><?= DEFAULT_ADMIN_PASS ?></code>
                        <div style="font-size: 0.78rem; margin-top: 0.35rem; color: #15803d;">
                            <em>Tip: You can turn off this display in the Settings section after signing in.</em>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-card" style="padding: 2.25rem;">
                <form action="index.php" method="POST" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label for="username">Username or Email <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input type="text" id="username" name="username" placeholder="e.g. admin" required autofocus>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label for="password">Password <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <input type="password" id="password" name="password" placeholder="Enter admin password" required>
                            <button type="button" class="toggle-password-btn" data-target="password" aria-label="Toggle password view">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="submit-btn" style="margin-top: 1rem;">
                        <span>Sign In to Dashboard</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>
                </form>

                <!-- Collapsible Reset / Update Admin Password via Default Password on Login Page -->
                <details style="margin-top: 1.5rem; padding-top: 1.15rem; border-top: 1px dashed var(--border-color);" <?= isset($_POST['login_reset_admin_password']) ? 'open' : '' ?>>
                    <summary style="cursor: pointer; font-size: 0.88rem; font-weight: 700; color: var(--primary); list-style: none; display: flex; align-items: center; justify-content: center; gap: 0.4rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                        </svg>
                        <span>Reset or Update an Admin Password (using Default Password)</span>
                    </summary>

                    <form action="index.php" method="POST" autocomplete="off" style="margin-top: 1.1rem; background: #f8fafc; padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); text-align: left;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="login_reset_admin_password" value="1">
                        <input type="hidden" name="reset_mode" id="login_reset_mode" value="custom">

                        <p style="font-size: 0.82rem; color: var(--text-secondary); margin-bottom: 1rem;">
                            Use the <strong>Default Administrator Password</strong> to reset or update any administrator account's password.
                        </p>

                        <div class="form-group" style="margin-bottom: 0.9rem;">
                            <label for="target_identifier" style="font-size: 0.8rem;">Target Admin Username or Email <span class="required-badge">*</span></label>
                            <input type="text" id="target_identifier" name="target_identifier" class="no-icon" placeholder="e.g. admin or staff.username" style="padding: 0.6rem 0.8rem; font-size: 0.88rem;" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 0.9rem;">
                            <label for="login_default_auth_password" style="font-size: 0.8rem;">Default Administrator Password (Authorization) <span class="required-badge">*</span></label>
                            <div class="input-wrapper">
                                <input type="password" id="login_default_auth_password" name="default_auth_password" class="no-icon" placeholder="Enter default password" style="padding: 0.6rem 2.4rem 0.6rem 0.8rem; font-size: 0.88rem;" required>
                                <button type="button" class="toggle-password-btn" data-target="login_default_auth_password" aria-label="Toggle password view">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0.9rem;">
                            <label for="login_new_admin_password" style="font-size: 0.8rem;">New Password (min 8 characters)</label>
                            <div class="input-wrapper">
                                <input type="password" id="login_new_admin_password" name="new_admin_password" class="no-icon" placeholder="Enter new password" style="padding: 0.6rem 2.4rem 0.6rem 0.8rem; font-size: 0.88rem;">
                                <button type="button" class="toggle-password-btn" data-target="login_new_admin_password" aria-label="Toggle password view">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label for="login_confirm_admin_password" style="font-size: 0.8rem;">Confirm New Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="login_confirm_admin_password" name="confirm_admin_password" class="no-icon" placeholder="Confirm new password" style="padding: 0.6rem 2.4rem 0.6rem 0.8rem; font-size: 0.88rem;">
                                <button type="button" class="toggle-password-btn" data-target="login_confirm_admin_password" aria-label="Toggle password view">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <button type="submit" onclick="document.getElementById('login_reset_mode').value='custom';" class="submit-btn" style="margin: 0; flex: 1; padding: 0.65rem 0.9rem; font-size: 0.85rem;">
                                Update to New Password
                            </button>
                            <button type="submit" onclick="document.getElementById('login_reset_mode').value='default';" class="nav-btn" style="flex: 1; justify-content: center; padding: 0.65rem 0.9rem; font-size: 0.82rem; border-color: #bbf7d0; background: #f0fdf4; color: #166534; font-weight: 700;">
                                Reset to Default Password
                            </button>
                        </div>
                    </form>
                </details>

                <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-color); font-size: 0.9rem; color: var(--text-secondary);">
                    Need an admin account? <a href="sign-up/" style="color: var(--primary); font-weight: 700; text-decoration: none;">Register at Admin Sign-up &rarr;</a>
                    <?php if ($show_isetting_login_link): ?>
                        <div style="margin-top: 0.65rem; font-size: 0.82rem;">
                            Porting to a new Moodle server? <a href="isetting.php" style="color: #33691E; font-weight: 700; text-decoration: underline;">Open Table &amp; Connection Setup (`isetting.php`)</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <!-- ============================================== -->
            <!-- ADMIN DASHBOARD (LOGGED IN) -->
            <!-- ============================================== -->
            <div class="hero-header" style="text-align: left; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
                <div>
                    <div class="badge">
                        Logged in as: <strong><?= htmlspecialchars($current_admin['fullname']) ?></strong> (<?= htmlspecialchars($current_admin['username']) ?>)
                        <?php if ($current_admin['is_super']): ?>
                            &bull; <span style="color: #4f46e5;">Super Admin</span>
                        <?php endif; ?>
                    </div>
                    <h1 class="hero-title" style="margin-bottom: 0.25rem;">Administrator Control Panel</h1>
                    <p class="hero-subtitle" style="margin: 0;">Manage member registrations, configure institution/department codes, and approve administrator sign-ups.</p>
                </div>

                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="../directory.php" class="nav-btn primary" style="padding: 0.7rem 1.4rem; font-size: 0.95rem;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>Open Member Directory</span>
                    </a>
                    <a href="/phpmyadmin/" target="_blank" class="nav-btn" style="padding: 0.7rem 1.2rem; font-size: 0.95rem; border-color: #fde68a; background: #fffbeb; color: #b45309;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                        </svg>
                        <span>phpMyAdmin</span>
                    </a>
                    <a href="../diagnostics.php" class="nav-btn" style="padding: 0.7rem 1.2rem; font-size: 0.95rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        <span>System Doctor</span>
                    </a>
                    <a href="isetting.php" class="nav-btn" style="padding: 0.7rem 1.2rem; font-size: 0.95rem; border-color: #8BC34A; background: #f1f8e9; color: #33691E; font-weight: 700;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                        </svg>
                        <span>Table Setup (iSetting)</span>
                    </a>
                    <a href="sign-up/" class="nav-btn" style="padding: 0.7rem 1.2rem; font-size: 0.95rem;">
                        <span>New Admin Sign-Up</span>
                    </a>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 2.5rem;">
                <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Registered Members</div>
                    <div style="font-size: 2.25rem; font-weight: 800; color: var(--text-primary); margin: 0.35rem 0;"><?= $total_members ?></div>
                    <div style="font-size: 0.825rem; color: var(--text-secondary);"><a href="../directory.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">View in Directory &rarr;</a></div>
                </div>

                <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Pending Admin Approvals</div>
                    <div style="font-size: 2.25rem; font-weight: 800; color: <?= count($pending_admins) > 0 ? '#d97706' : 'var(--text-primary)' ?>; margin: 0.35rem 0;"><?= count($pending_admins) ?></div>
                    <div style="font-size: 0.825rem; color: var(--text-secondary);"><?= count($pending_admins) > 0 ? 'Requires review below' : 'All requests reviewed' ?></div>
                </div>

                <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Configured Institutions</div>
                    <div style="font-size: 2.25rem; font-weight: 800; color: var(--text-primary); margin: 0.35rem 0;"><?= count($institutions) ?></div>
                    <div style="font-size: 0.825rem; color: var(--text-secondary);">Available in registration</div>
                </div>

                <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Configured Departments</div>
                    <div style="font-size: 2.25rem; font-weight: 800; color: var(--text-primary); margin: 0.35rem 0;"><?= count($departments) ?></div>
                    <div style="font-size: 0.825rem; color: var(--text-secondary);">Available in registration</div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 0: Settings, Login Display & Password Security -->
            <!-- ============================================================== -->
            <div id="admin-settings-section" style="margin-bottom: 3.5rem;">
                <div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.45rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.35rem;">
                            Settings &amp; Password Management
                        </h2>
                        <p style="font-size: 0.925rem; color: var(--text-secondary); margin: 0;">
                            Control default login credential visibility, change your own administrator password, or use the default password to reset/update other administrator accounts.
                        </p>
                    </div>
                </div>

                <!-- 1. Login Page Default Credentials Visibility Toggle Card -->
                <div class="form-card" style="padding: 1.5rem 1.75rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem; border-left: 4px solid <?= $show_default_login_callout ? '#16a34a' : '#64748b' ?>;">
                    <div style="flex: 1; min-width: 260px;">
                        <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                                Default Login Credentials Display
                            </h3>
                            <?php if ($show_default_login_callout): ?>
                                <span class="status-badge" style="background: #f0fdf4; color: #166534; border-color: #bbf7d0; font-size: 0.75rem;">
                                    <span class="status-dot" style="background: #16a34a;"></span>
                                    Showing on Login Page (ON)
                                </span>
                            <?php else: ?>
                                <span class="status-badge" style="background: #f1f5f9; color: #475569; border-color: #cbd5e1; font-size: 0.75rem;">
                                    <span class="status-dot" style="background: #64748b;"></span>
                                    Hidden on Login Page (OFF)
                                </span>
                            <?php endif; ?>
                        </div>
                        <p style="font-size: 0.875rem; color: var(--text-secondary); margin: 0;">
                            Controls whether the green <strong>Default Administrator Account</strong> box (<code><?= DEFAULT_ADMIN_USER ?></code> / <code><?= DEFAULT_ADMIN_PASS ?></code>) is visible on the public Admin Sign-In screen. Turn it off once you have logged in to secure the portal.
                        </p>
                    </div>

                    <form action="index.php" method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="toggle_default_login_display" value="1">
                        <?php if ($show_default_login_callout): ?>
                            <input type="hidden" name="show_default_admin_login" value="0">
                            <button type="submit" class="nav-btn" style="padding: 0.7rem 1.35rem; font-size: 0.9rem; font-weight: 700; color: #dc2626; border-color: #fecaca; background: #fef2f2;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                                <span>Turn Off (Hide on Login Page)</span>
                            </button>
                        <?php else: ?>
                            <input type="hidden" name="show_default_admin_login" value="1">
                            <button type="submit" class="nav-btn" style="padding: 0.7rem 1.35rem; font-size: 0.9rem; font-weight: 700; color: #166534; border-color: #bbf7d0; background: #f0fdf4;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Turn On (Show on Login Page)</span>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- 1B. Login Page "Porting to a new Moodle server? (isetting.php)" Message Visibility Toggle Card -->
                <div class="form-card" style="padding: 1.5rem 1.75rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.25rem; border-left: 4px solid <?= $show_isetting_login_link ? '#16a34a' : '#64748b' ?>;">
                    <div style="flex: 1; min-width: 260px;">
                        <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-primary); margin: 0;">
                                Table &amp; Connection Setup (`isetting.php`) Login Link
                            </h3>
                            <?php if ($show_isetting_login_link): ?>
                                <span class="status-badge" style="background: #f0fdf4; color: #166534; border-color: #bbf7d0; font-size: 0.75rem;">
                                    <span class="status-dot" style="background: #16a34a;"></span>
                                    Showing on Login Page (ON)
                                </span>
                            <?php else: ?>
                                <span class="status-badge" style="background: #f1f5f9; color: #475569; border-color: #cbd5e1; font-size: 0.75rem;">
                                    <span class="status-dot" style="background: #64748b;"></span>
                                    Hidden on Login Page (OFF)
                                </span>
                            <?php endif; ?>
                        </div>
                        <p style="font-size: 0.875rem; color: var(--text-secondary); margin: 0;">
                            Controls whether the <strong>&ldquo;Porting to a new Moodle server? Open Table &amp; Connection Setup (`isetting.php`)&rdquo;</strong> link is displayed at the bottom of the Admin Sign-In card.
                        </p>
                    </div>

                    <form action="index.php" method="POST" style="margin: 0;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="toggle_isetting_login_display" value="1">
                        <?php if ($show_isetting_login_link): ?>
                            <input type="hidden" name="show_isetting_login_link" value="0">
                            <button type="submit" class="nav-btn" style="padding: 0.7rem 1.35rem; font-size: 0.9rem; font-weight: 700; color: #dc2626; border-color: #fecaca; background: #fef2f2;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                                <span>Turn Off (Hide on Login Page)</span>
                            </button>
                        <?php else: ?>
                            <input type="hidden" name="show_isetting_login_link" value="1">
                            <button type="submit" class="nav-btn" style="padding: 0.7rem 1.35rem; font-size: 0.9rem; font-weight: 700; color: #166534; border-color: #bbf7d0; background: #f0fdf4;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Turn On (Show on Login Page)</span>
                            </button>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- 2 & 3: Password Management Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(460px, 1fr)); gap: 1.5rem;">
                    
                    <!-- Card 2: Change My Admin Password -->
                    <div class="form-card" style="padding: 1.75rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem; display: flex; align-items: center; justify-content: space-between;">
                            <span>Change My Password</span>
                            <span class="badge" style="margin: 0;">@<?= htmlspecialchars($current_admin['username']) ?></span>
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                            Update the password for your currently logged-in administrator account (<strong><?= htmlspecialchars($current_admin['fullname']) ?></strong>).
                        </p>

                        <form action="index.php" method="POST" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="change_own_password" value="1">

                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="own_current_password" style="font-size: 0.82rem;">Current Password <span class="required-badge">*</span></label>
                                <div class="input-wrapper">
                                    <input type="password" id="own_current_password" name="current_password" class="no-icon" placeholder="Enter your current password" style="padding: 0.65rem 2.5rem 0.65rem 0.85rem; font-size: 0.9rem;" required>
                                    <button type="button" class="toggle-password-btn" data-target="own_current_password" aria-label="Toggle password view">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="own_new_password" style="font-size: 0.82rem;">New Password (min 8 characters) <span class="required-badge">*</span></label>
                                <div class="input-wrapper">
                                    <input type="password" id="own_new_password" name="new_password" class="no-icon" placeholder="Enter new password" style="padding: 0.65rem 2.5rem 0.65rem 0.85rem; font-size: 0.9rem;" required>
                                    <button type="button" class="toggle-password-btn" data-target="own_new_password" aria-label="Toggle password view">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 1.25rem;">
                                <label for="own_confirm_password" style="font-size: 0.82rem;">Confirm New Password <span class="required-badge">*</span></label>
                                <div class="input-wrapper">
                                    <input type="password" id="own_confirm_password" name="confirm_password" class="no-icon" placeholder="Re-enter new password" style="padding: 0.65rem 2.5rem 0.65rem 0.85rem; font-size: 0.9rem;" required>
                                    <button type="button" class="toggle-password-btn" data-target="own_confirm_password" aria-label="Toggle password view">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="submit-btn" style="margin: 0; padding: 0.7rem 1.25rem; font-size: 0.9rem;">
                                <span>Update My Password</span>
                            </button>
                        </form>
                    </div>

                    <!-- Card 3: Reset or Update Other Admin Password using Default Password -->
                    <div id="reset-other-admin-card" class="form-card" style="padding: 1.75rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem; display: flex; align-items: center; justify-content: space-between;">
                            <span>Reset / Update Admin Password</span>
                            <span class="badge" style="margin: 0; background: #f0fdf4; color: #166534; border-color: #bbf7d0;">Default Key Auth</span>
                        </h3>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                            Use the <strong>Default Administrator Password</strong> to reset or update the password of any administrator account.
                        </p>

                        <form action="index.php" method="POST" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="reset_other_admin_password" value="1">
                            <input type="hidden" name="reset_mode" id="dash_reset_mode" value="custom">

                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="target_admin_id" style="font-size: 0.82rem;">Select Administrator Account <span class="required-badge">*</span></label>
                                <select id="target_admin_id" name="target_admin_id" class="no-icon" style="padding: 0.65rem 0.85rem; font-size: 0.9rem; width: 100%;" required>
                                    <?php foreach ($all_admins as $adm): ?>
                                        <option value="<?= (int)$adm['id'] ?>">
                                            <?= htmlspecialchars($adm['fullname']) ?> (@<?= htmlspecialchars($adm['username']) ?>)
                                            <?= $adm['is_super'] ? ' - Super Admin' : '' ?>
                                            [<?= ucfirst(htmlspecialchars($adm['status'])) ?>]
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 1rem;">
                                <label for="dash_default_auth_password" style="font-size: 0.82rem;">Default Administrator Password (Authorization) <span class="required-badge">*</span></label>
                                <div class="input-wrapper">
                                    <input type="password" id="dash_default_auth_password" name="default_auth_password" class="no-icon" placeholder="Enter default password to authorize" style="padding: 0.65rem 2.5rem 0.65rem 0.85rem; font-size: 0.9rem;" required>
                                    <button type="button" class="toggle-password-btn" data-target="dash_default_auth_password" aria-label="Toggle password view">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1.25rem;">
                                <div class="form-group" style="margin: 0;">
                                    <label for="dash_new_admin_password" style="font-size: 0.82rem;">New Password (min 8 chars)</label>
                                    <div class="input-wrapper">
                                        <input type="password" id="dash_new_admin_password" name="new_admin_password" class="no-icon" placeholder="New password" style="padding: 0.65rem 2.3rem 0.65rem 0.75rem; font-size: 0.88rem;">
                                        <button type="button" class="toggle-password-btn" data-target="dash_new_admin_password" aria-label="Toggle password view">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="form-group" style="margin: 0;">
                                    <label for="dash_confirm_admin_password" style="font-size: 0.82rem;">Confirm New Password</label>
                                    <div class="input-wrapper">
                                        <input type="password" id="dash_confirm_admin_password" name="confirm_admin_password" class="no-icon" placeholder="Confirm password" style="padding: 0.65rem 2.3rem 0.65rem 0.75rem; font-size: 0.88rem;">
                                        <button type="button" class="toggle-password-btn" data-target="dash_confirm_admin_password" aria-label="Toggle password view">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                                <button type="submit" onclick="document.getElementById('dash_reset_mode').value='custom';" class="submit-btn" style="margin: 0; flex: 1; padding: 0.7rem 1rem; font-size: 0.88rem;">
                                    <span>Update Admin Password</span>
                                </button>
                                <button type="submit" onclick="document.getElementById('dash_reset_mode').value='default';" class="nav-btn" style="flex: 1; justify-content: center; padding: 0.7rem 1rem; font-size: 0.85rem; border-color: #bbf7d0; background: #f0fdf4; color: #166534; font-weight: 700;" title="Reset selected admin's password back to the default password">
                                    <span>Reset to Default Password</span>
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 1: Institutions & Departments Management -->
            <!-- ============================================================== -->
            <div style="margin-bottom: 3.5rem;">
                <div style="margin-bottom: 1.25rem;">
                    <h2 style="font-size: 1.45rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.35rem;">
                        Institutions & Departments Configuration
                    </h2>
                    <p style="font-size: 0.925rem; color: var(--text-secondary); margin: 0;">
                        Add new institutions and departments. When users register, they see the full descriptive name in the dropdown, but only the <strong>Code</strong> is stored in Moodle's database.
                    </p>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(480px, 1fr)); gap: 1.5rem;">
                    
                    <!-- 1A: Institutions / Colleges -->
                    <div class="form-card" id="inst-card" style="padding: 1.75rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
                            <span>Institutions / Colleges</span>
                            <span class="badge" style="margin: 0;"><?= count($institutions) ?> Items</span>
                        </h3>

                        <!-- Add / Edit Institution Form -->
                        <form action="index.php" method="POST" id="inst-form" style="margin-bottom: 1.5rem; background: #f8fafc; padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); transition: all 0.2s ease;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="add_institution" value="1">
                            <input type="hidden" name="edit_inst_id" id="edit_inst_id" value="0">

                            <div id="inst-edit-banner" style="display: none; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; padding: 0.4rem 0.65rem; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 6px; font-size: 0.78rem; color: #4338ca; font-weight: 700;">
                                <span id="inst-edit-label">Editing Institution</span>
                                <button type="button" onclick="cancelEditInstitution()" style="background: none; border: none; color: #dc2626; font-weight: 700; font-size: 0.78rem; cursor: pointer;">✕ Cancel Edit</button>
                            </div>

                            <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 0.65rem; align-items: flex-end;">
                                <div class="form-group">
                                    <label for="inst_name" style="font-size: 0.8rem;">Institution Name <span class="required-badge">*</span></label>
                                    <input type="text" id="inst_name" name="inst_name" class="no-icon" placeholder="e.g. College of Agriculture" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                                </div>
                                <div class="form-group">
                                    <label for="inst_code" style="font-size: 0.8rem;">Code (DB Entry) <span class="required-badge">*</span></label>
                                    <input type="text" id="inst_code" name="inst_code" class="no-icon" placeholder="e.g. COA" style="padding: 0.55rem 0.75rem; font-size: 0.85rem; text-transform: uppercase;" required>
                                </div>
                                <div style="display: flex; gap: 0.4rem;">
                                    <button type="submit" id="inst_submit_btn" class="submit-btn" style="margin: 0; padding: 0.55rem 1rem; font-size: 0.85rem; width: auto; height: 38px;">
                                        + Add
                                    </button>
                                    <button type="button" id="inst_cancel_btn" onclick="cancelEditInstitution()" class="nav-btn" style="display: none; margin: 0; padding: 0.55rem 0.75rem; font-size: 0.82rem; height: 38px;">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Institutions Table -->
                        <div style="max-height: 280px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Institution Name</th>
                                        <th>Code</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($institutions)): ?>
                                        <tr>
                                            <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No institutions configured. Add one above.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($institutions as $inst): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($inst['name']) ?></strong></td>
                                                <td><span class="id-badge"><?= htmlspecialchars($inst['code']) ?></span></td>
                                                <td style="text-align: right; white-space: nowrap;">
                                                    <button type="button"
                                                        onclick="startEditInstitution(<?= (int)$inst['id'] ?>, <?= htmlspecialchars(json_encode($inst['name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($inst['code']), ENT_QUOTES, 'UTF-8') ?>)"
                                                        style="background: none; border: none; color: var(--primary); font-size: 0.8rem; font-weight: 700; cursor: pointer; margin-right: 0.65rem; padding: 0;">
                                                        ✎ Edit
                                                    </button>
                                                    <a href="index.php?action=del_inst&id=<?= $inst['id'] ?>&token=<?= $csrf_token ?>" style="color: #dc2626; text-decoration: none; font-size: 0.8rem; font-weight: 600;" onclick="return confirm('Remove this institution?');">✕ Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 1B: Departments / Units -->
                    <div class="form-card" id="dept-card" style="padding: 1.75rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between;">
                            <span>Departments / Units</span>
                            <span class="badge" style="margin: 0;"><?= count($departments) ?> Items</span>
                        </h3>

                        <!-- Add / Edit Department Form -->
                        <form action="index.php" method="POST" id="dept-form" style="margin-bottom: 1.5rem; background: #f8fafc; padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color); transition: all 0.2s ease;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="add_department" value="1">
                            <input type="hidden" name="edit_dept_id" id="edit_dept_id" value="0">

                            <div id="dept-edit-banner" style="display: none; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; padding: 0.4rem 0.65rem; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 6px; font-size: 0.78rem; color: #4338ca; font-weight: 700;">
                                <span id="dept-edit-label">Editing Department</span>
                                <button type="button" onclick="cancelEditDepartment()" style="background: none; border: none; color: #dc2626; font-weight: 700; font-size: 0.78rem; cursor: pointer;">✕ Cancel Edit</button>
                            </div>

                            <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 0.65rem; align-items: flex-end;">
                                <div class="form-group">
                                    <label for="dept_name" style="font-size: 0.8rem;">Department Name <span class="required-badge">*</span></label>
                                    <input type="text" id="dept_name" name="dept_name" class="no-icon" placeholder="e.g. Department of Soil Science" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                                </div>
                                <div class="form-group">
                                    <label for="dept_code" style="font-size: 0.8rem;">Code (DB Entry) <span class="required-badge">*</span></label>
                                    <input type="text" id="dept_code" name="dept_code" class="no-icon" placeholder="e.g. SOS" style="padding: 0.55rem 0.75rem; font-size: 0.85rem; text-transform: uppercase;" required>
                                </div>
                                <div style="display: flex; gap: 0.4rem;">
                                    <button type="submit" id="dept_submit_btn" class="submit-btn" style="margin: 0; padding: 0.55rem 1rem; font-size: 0.85rem; width: auto; height: 38px;">
                                        + Add
                                    </button>
                                    <button type="button" id="dept_cancel_btn" onclick="cancelEditDepartment()" class="nav-btn" style="display: none; margin: 0; padding: 0.55rem 0.75rem; font-size: 0.82rem; height: 38px;">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- Departments Table -->
                        <div style="max-height: 280px; overflow-y: auto; border: 1px solid var(--border-color); border-radius: var(--radius-md);">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Department Name</th>
                                        <th>Code</th>
                                        <th style="text-align: right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($departments)): ?>
                                        <tr>
                                            <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">No departments configured. Add one above.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($departments as $dept): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($dept['name']) ?></strong></td>
                                                <td><span class="id-badge"><?= htmlspecialchars($dept['code']) ?></span></td>
                                                <td style="text-align: right; white-space: nowrap;">
                                                    <button type="button"
                                                        onclick="startEditDepartment(<?= (int)$dept['id'] ?>, <?= htmlspecialchars(json_encode($dept['name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($dept['code']), ENT_QUOTES, 'UTF-8') ?>)"
                                                        style="background: none; border: none; color: var(--primary); font-size: 0.8rem; font-weight: 700; cursor: pointer; margin-right: 0.65rem; padding: 0;">
                                                        ✎ Edit
                                                    </button>
                                                    <a href="index.php?action=del_dept&id=<?= $dept['id'] ?>&token=<?= $csrf_token ?>" style="color: #dc2626; text-decoration: none; font-size: 0.8rem; font-weight: 600;" onclick="return confirm('Remove this department?');">✕ Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 2: Pending Admin Approvals Queue -->
            <!-- ============================================================== -->
            <div style="margin-bottom: 3.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <span>Pending Admin Approvals</span>
                        <?php if (count($pending_admins) > 0): ?>
                            <span style="font-size: 0.8rem; background: #fef3c7; color: #b45309; padding: 2px 8px; border-radius: 9999px; border: 1px solid #fde68a; font-weight: 700;"><?= count($pending_admins) ?></span>
                        <?php endif; ?>
                    </h2>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Admin Name</th>
                                <th>Username</th>
                                <th>Email Address</th>
                                <th>Requested Date</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pending_admins)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                        ✓ No pending administrator requests. All signed-up admins are up to date.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pending_admins as $p): ?>
                                    <tr>
                                        <td class="user-name-cell">
                                            <strong><?= htmlspecialchars($p['fullname']) ?></strong>
                                        </td>
                                        <td>
                                            <span class="id-badge">@<?= htmlspecialchars($p['username']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($p['email']) ?></td>
                                        <td style="font-size: 0.85rem; color: var(--text-muted);">
                                            <?= date('M d, Y H:i', $p['timecreated']) ?>
                                        </td>
                                        <td>
                                            <span class="status-badge" style="background: #fffbeb; color: #b45309; border-color: #fde68a;">
                                                <span class="status-dot" style="background: #d97706;"></span>
                                                Pending Approval
                                            </span>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: inline-flex; gap: 0.5rem;">
                                                <a href="index.php?action=approve&id=<?= $p['id'] ?>&token=<?= $csrf_token ?>" class="nav-btn primary" style="padding: 0.35rem 0.85rem; font-size: 0.8rem; background: #059669;" onclick="return confirm('Approve this administrator account?');">
                                                    ✓ Approve
                                                </a>
                                                <a href="index.php?action=reject&id=<?= $p['id'] ?>&token=<?= $csrf_token ?>" class="nav-btn" style="padding: 0.35rem 0.85rem; font-size: 0.8rem; color: #dc2626; border-color: #fecaca;" onclick="return confirm('Reject this administrator account?');">
                                                    ✕ Reject
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 3: Active Administrator Team -->
            <!-- ============================================================== -->
            <div>
                <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); margin-bottom: 1rem;">
                    Active Administrators
                </h2>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Admin Name</th>
                                <th>Username</th>
                                <th>Email Address</th>
                                <th>Role</th>
                                <th>Approved By</th>
                                <th>Joined</th>
                                <th style="text-align: right;">Password Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($active_admins as $a): ?>
                                <tr>
                                    <td class="user-name-cell">
                                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                                            <div style="width: 32px; height: 32px; border-radius: 50%; background: #eef2ff; color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; border: 1px solid #c7d2fe;">
                                                <?= strtoupper(substr($a['fullname'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($a['fullname']) ?></strong>
                                                <?php if ($a['id'] == $current_admin['id']): ?>
                                                    <span style="font-size: 0.725rem; background: #e0f2fe; color: #0284c7; padding: 1px 6px; border-radius: 4px; font-weight: 700; margin-left: 4px;">You</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="id-badge">@<?= htmlspecialchars($a['username']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($a['email']) ?></td>
                                    <td>
                                        <?php if ($a['is_super']): ?>
                                            <span class="status-badge" style="background: #eef2ff; color: #4338ca; border-color: #c7d2fe;">Super Admin</span>
                                        <?php else: ?>
                                            <span class="status-badge">Administrator</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 0.85rem; color: var(--text-muted);">
                                        <?= $a['approver_name'] ? htmlspecialchars($a['approver_name']) : ($a['is_super'] ? 'Initial Default' : 'System') ?>
                                    </td>
                                    <td style="font-size: 0.85rem; color: var(--text-muted);">
                                        <?= date('M d, Y', $a['timecreated']) ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <button type="button" class="nav-btn" style="padding: 0.35rem 0.75rem; font-size: 0.78rem; font-weight: 700;" onclick="selectAdminForPasswordReset(<?= (int)$a['id'] ?>)">
                                            Reset / Update Password
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 4: Server Migration, Export & System Diagnostics -->
            <!-- ============================================================== -->
            <div style="margin-top: 3.5rem;">
                <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.35rem;">
                    Server Migration, Export & System Health
                </h2>
                <p style="font-size: 0.925rem; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Export records, download database tables for new servers (Linux & Windows), and verify system health.
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #eef2ff; color: var(--primary); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">Database Schema (.sql)</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Download standalone SQL creation queries and seeds to deploy directly to MySQL/MariaDB on another server.
                        </p>
                        <a href="../export.php?action=schema" class="nav-btn primary" style="width: 100%; justify-content: center; padding: 0.65rem 1rem;">
                            Download schema.sql
                        </a>
                    </div>

                    <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">Export Members Inventory (.csv)</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Export all members with matric numbers, emails, passwords, institution codes, and registration timestamps.
                        </p>
                        <a href="../export.php?action=members_csv" class="nav-btn" style="width: 100%; justify-content: center; padding: 0.65rem 1rem; border-color: #a7f3d0; color: #065f46;">
                            Export Members to CSV
                        </a>
                    </div>

                    <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #fef3c7; color: #b45309; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">System Doctor & Self-Check</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Verify server environment, test database latency, check Moodle discovery, and run table auto-repairs.
                        </p>
                        <a href="../diagnostics.php" class="nav-btn" style="width: 100%; justify-content: center; padding: 0.65rem 1rem;">
                            Launch System Doctor
                        </a>
                    </div>

                    <div style="background: var(--surface-card); border: 1px solid #e5c3e6; border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #faf2fa; color: #6C006D; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="13.5" cy="6.5" r=".5"></circle>
                                <circle cx="17.5" cy="10.5" r=".5"></circle>
                                <circle cx="8.5" cy="7.5" r=".5"></circle>
                                <circle cx="6.5" cy="12.5" r=".5"></circle>
                                <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">Moodle Theme (.zip) &bull; v4.1 to 5.0+</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Download the custom Purple (<code>#6C006D</code>) &amp; Lemon Green (<code>#8BC34A</code>) Moodle theme plugin for Moodle 4.x &amp; 5.0+.
                        </p>
                        <a href="../theme_portal.zip" download class="nav-btn primary" style="width: 100%; justify-content: center; padding: 0.65rem 1rem; background: #6C006D;">
                            Download theme_portal.zip
                        </a>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 5: Protected Server & Database Administration Links    -->
            <!-- (Moved from Public Landing Page http://localhost:8080/)        -->
            <!-- ============================================================== -->
            <div style="margin-top: 3.5rem;">
                <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.35rem;">
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); margin: 0;">
                        Protected Server &amp; Database Management
                    </h2>
                    <span class="status-badge" style="background: #fef2f2; color: #b91c1c; border-color: #fecaca; font-size: 0.75rem;">
                        Admin Protected
                    </span>
                </div>
                <p style="font-size: 0.925rem; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    Sensitive server tools and management links removed from the public landing page (<code>http://localhost:8080/</code>) and restricted exclusively to authenticated administrators.
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                    <!-- phpMyAdmin Card -->
                    <div style="background: var(--surface-card); border: 1px solid #fde68a; border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #fffbeb; color: #d97706; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">phpMyAdmin Database Tool</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Access the built-in MariaDB/MySQL management interface. Restricted to localhost (<code>127.0.0.1</code>) for security.
                        </p>
                        <a href="/phpmyadmin/" target="_blank" class="nav-btn primary" style="width: 100%; justify-content: center; padding: 0.65rem 1rem; background: #d97706;">
                            <span>Open phpMyAdmin</span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <line x1="10" y1="14" x2="21" y2="3"></line>
                            </svg>
                        </a>
                    </div>

                    <!-- Moodle Portal & Admin Card -->
                    <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #eef2ff; color: var(--primary); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">Moodle LMS Portal</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Launch the main Moodle Learning Management System or go directly to the Moodle login screen.
                        </p>
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="/moodle/" target="_blank" class="nav-btn primary" style="flex: 1; justify-content: center; padding: 0.65rem 0.75rem;">
                                Access Moodle
                            </a>
                            <a href="/moodle/login/index.php" target="_blank" class="nav-btn" style="flex: 1; justify-content: center; padding: 0.65rem 0.75rem;">
                                Login Page
                            </a>
                        </div>
                    </div>

                    <!-- Bitnami Documentation & Community Card -->
                    <div style="background: var(--surface-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-subtle);">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #f0f9ff; color: #0284c7; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem;">Stack Documentation &amp; Forum</h4>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; min-height: 40px;">
                            Official Bitnami Moodle stack administration guide, phpMyAdmin remote tunnel docs, and support forum.
                        </p>
                        <div style="display: flex; gap: 0.5rem;">
                            <a href="https://docs.bitnami.com/installer/apps/moodle/" target="_blank" rel="noopener" class="nav-btn" style="flex: 1; justify-content: center; padding: 0.65rem 0.75rem;">
                                Bitnami Docs
                            </a>
                            <a href="https://github.com/bitnami/vms" target="_blank" rel="noopener" class="nav-btn" style="flex: 1; justify-content: center; padding: 0.65rem 0.75rem;">
                                Support Forum
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Administrator Management</p>
    </footer>

    <script src="../assets/js/main.js"></script>
    <script>
        function selectAdminForPasswordReset(adminId) {
            var selectEl = document.getElementById('target_admin_id');
            var cardEl = document.getElementById('reset-other-admin-card');
            var authInput = document.getElementById('dash_default_auth_password');
            if (selectEl) {
                selectEl.value = String(adminId);
            }
            if (cardEl) {
                cardEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                cardEl.style.transition = 'box-shadow 0.3s ease, border-color 0.3s ease';
                cardEl.style.borderColor = '#4f46e5';
                cardEl.style.boxShadow = '0 0 0 3px rgba(79, 70, 229, 0.2)';
                setTimeout(function() {
                    cardEl.style.borderColor = '';
                    cardEl.style.boxShadow = '';
                }, 2200);
            }
            if (authInput) {
                setTimeout(function() { authInput.focus(); }, 350);
            }
        }

        function startEditInstitution(id, name, code) {
            document.getElementById('edit_inst_id').value = id;
            document.getElementById('inst_name').value = name;
            document.getElementById('inst_code').value = code;
            document.getElementById('inst_submit_btn').textContent = '✓ Save';
            document.getElementById('inst_cancel_btn').style.display = 'inline-flex';
            document.getElementById('inst-edit-label').textContent = 'Editing: ' + name + ' (' + code + ')';
            document.getElementById('inst-edit-banner').style.display = 'flex';
            var formEl = document.getElementById('inst-form');
            formEl.style.borderColor = '#6366f1';
            formEl.style.background = '#f5f3ff';
            formEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            document.getElementById('inst_name').focus();
        }

        function cancelEditInstitution() {
            document.getElementById('edit_inst_id').value = '0';
            document.getElementById('inst_name').value = '';
            document.getElementById('inst_code').value = '';
            document.getElementById('inst_submit_btn').textContent = '+ Add';
            document.getElementById('inst_cancel_btn').style.display = 'none';
            document.getElementById('inst-edit-banner').style.display = 'none';
            var formEl = document.getElementById('inst-form');
            formEl.style.borderColor = '';
            formEl.style.background = '#f8fafc';
        }

        function startEditDepartment(id, name, code) {
            document.getElementById('edit_dept_id').value = id;
            document.getElementById('dept_name').value = name;
            document.getElementById('dept_code').value = code;
            document.getElementById('dept_submit_btn').textContent = '✓ Save';
            document.getElementById('dept_cancel_btn').style.display = 'inline-flex';
            document.getElementById('dept-edit-label').textContent = 'Editing: ' + name + ' (' + code + ')';
            document.getElementById('dept-edit-banner').style.display = 'flex';
            var formEl = document.getElementById('dept-form');
            formEl.style.borderColor = '#6366f1';
            formEl.style.background = '#f5f3ff';
            formEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            document.getElementById('dept_name').focus();
        }

        function cancelEditDepartment() {
            document.getElementById('edit_dept_id').value = '0';
            document.getElementById('dept_name').value = '';
            document.getElementById('dept_code').value = '';
            document.getElementById('dept_submit_btn').textContent = '+ Add';
            document.getElementById('dept_cancel_btn').style.display = 'none';
            document.getElementById('dept-edit-banner').style.display = 'none';
            var formEl = document.getElementById('dept-form');
            formEl.style.borderColor = '';
            formEl.style.background = '#f8fafc';
        }
    </script>
</body>
</html>
