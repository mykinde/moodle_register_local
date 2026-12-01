<?php
require_once __DIR__ . '/config.php';

// Password Protect Member Directory: Admin Login Required
if (!is_admin_logged_in()) {
    header("Location: admin/?restricted=1");
    exit;
}

$current_admin = get_logged_in_admin();
$db = get_db();

$institutions = get_all_institutions();
$departments = get_all_departments();
$csrf_token = generate_csrf_token();

$flash_success = '';
$flash_error = '';

if (isset($_SESSION['flash_msg'])) {
    if ($_SESSION['flash_msg']['type'] === 'success') {
        $flash_success = $_SESSION['flash_msg']['text'];
    } else {
        $flash_error = $_SESSION['flash_msg']['text'];
    }
    unset($_SESSION['flash_msg']);
}

// Handle Member Details Correction/Update from Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_member') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $_SESSION['flash_msg'] = ['type' => 'error', 'text' => 'Security token expired. Please try again.'];
        header("Location: directory.php");
        exit;
    }

    $edit_user_id   = (int)($_POST['user_id'] ?? 0);
    $edit_lastname  = clean_input($_POST['lastname'] ?? '');
    $edit_firstname = clean_input($_POST['firstname'] ?? '');
    $edit_idnumber  = clean_input($_POST['idnumber'] ?? '');
    $edit_email     = strtolower(clean_input($_POST['email'] ?? ''));
    $edit_inst      = clean_input($_POST['institution'] ?? '');
    $edit_dept      = clean_input($_POST['department'] ?? '');
    $edit_password  = clean_input($_POST['plain_password'] ?? '');
    $edit_confirmed = isset($_POST['confirmed']) && (int)$_POST['confirmed'] === 1 ? 1 : 0;

    if ($edit_user_id <= 0 || empty($edit_lastname) || empty($edit_firstname) || empty($edit_idnumber) || empty($edit_email)) {
        $_SESSION['flash_msg'] = ['type' => 'error', 'text' => 'All required fields (Last Name, First Name, Matric/ID, Email) must be provided.'];
        header("Location: directory.php");
        exit;
    }

    if (!filter_var($edit_email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash_msg'] = ['type' => 'error', 'text' => 'Please provide a valid email address.'];
        header("Location: directory.php");
        exit;
    }

    // Check duplicate email
    $chk_email = $db->prepare("SELECT id FROM mdl_user WHERE email = :email AND id != :id AND deleted = 0 LIMIT 1");
    $chk_email->execute([':email' => $edit_email, ':id' => $edit_user_id]);
    if ($chk_email->fetch()) {
        $_SESSION['flash_msg'] = ['type' => 'error', 'text' => "Email '{$edit_email}' is already in use by another member."];
        header("Location: directory.php");
        exit;
    }

    // Check duplicate ID number
    $chk_id = $db->prepare("SELECT id FROM mdl_user WHERE idnumber = :idnumber AND id != :id AND deleted = 0 LIMIT 1");
    $chk_id->execute([':idnumber' => $edit_idnumber, ':id' => $edit_user_id]);
    if ($chk_id->fetch()) {
        $_SESSION['flash_msg'] = ['type' => 'error', 'text' => "Matric / ID Number '{$edit_idnumber}' is already registered for another member."];
        header("Location: directory.php");
        exit;
    }

    // New Moodle login username follows lowercase idnumber
    $new_username = strtolower($edit_idnumber);
    $chk_user = $db->prepare("SELECT id FROM mdl_user WHERE username = :username AND id != :id AND deleted = 0 LIMIT 1");
    $chk_user->execute([':username' => $new_username, ':id' => $edit_user_id]);
    if ($chk_user->fetch()) {
        $new_username = $edit_email;
    }

    $now = time();

    // 1. Update mdl_user
    if (!empty($edit_password)) {
        $hashed_pwd = password_hash($edit_password, PASSWORD_BCRYPT);
        $upd_user = $db->prepare("
            UPDATE mdl_user SET 
                lastname = :lastname,
                firstname = :firstname,
                idnumber = :idnumber,
                username = :username,
                email = :email,
                institution = :institution,
                department = :department,
                password = :password,
                confirmed = :confirmed,
                timemodified = :timemodified
            WHERE id = :id
        ");
        $upd_user->execute([
            ':lastname'     => $edit_lastname,
            ':firstname'    => $edit_firstname,
            ':idnumber'     => $edit_idnumber,
            ':username'     => $new_username,
            ':email'        => $edit_email,
            ':institution'  => $edit_inst,
            ':department'   => $edit_dept,
            ':password'     => $hashed_pwd,
            ':confirmed'    => $edit_confirmed,
            ':timemodified' => $now,
            ':id'           => $edit_user_id
        ]);
    } else {
        $upd_user = $db->prepare("
            UPDATE mdl_user SET 
                lastname = :lastname,
                firstname = :firstname,
                idnumber = :idnumber,
                username = :username,
                email = :email,
                institution = :institution,
                department = :department,
                confirmed = :confirmed,
                timemodified = :timemodified
            WHERE id = :id
        ");
        $upd_user->execute([
            ':lastname'     => $edit_lastname,
            ':firstname'    => $edit_firstname,
            ':idnumber'     => $edit_idnumber,
            ':username'     => $new_username,
            ':email'        => $edit_email,
            ':institution'  => $edit_inst,
            ':department'   => $edit_dept,
            ':confirmed'    => $edit_confirmed,
            ':timemodified' => $now,
            ':id'           => $edit_user_id
        ]);
    }

    // 2. Synchronize mdl_user_credentials plain password store
    $chk_cred = $db->prepare("SELECT id FROM mdl_user_credentials WHERE user_id = :user_id LIMIT 1");
    $chk_cred->execute([':user_id' => $edit_user_id]);
    $cred_row = $chk_cred->fetch();

    if ($cred_row) {
        if (!empty($edit_password)) {
            $upd_cred = $db->prepare("
                UPDATE mdl_user_credentials SET
                    idnumber = :idnumber,
                    username = :username,
                    email = :email,
                    plain_password = :plain_password
                WHERE user_id = :user_id
            ");
            $upd_cred->execute([
                ':idnumber'       => $edit_idnumber,
                ':username'       => $new_username,
                ':email'          => $edit_email,
                ':plain_password' => $edit_password,
                ':user_id'        => $edit_user_id
            ]);
        } else {
            $upd_cred = $db->prepare("
                UPDATE mdl_user_credentials SET
                    idnumber = :idnumber,
                    username = :username,
                    email = :email
                WHERE user_id = :user_id
            ");
            $upd_cred->execute([
                ':idnumber' => $edit_idnumber,
                ':username' => $new_username,
                ':email'    => $edit_email,
                ':user_id'  => $edit_user_id
            ]);
        }
    } else {
        $ins_cred = $db->prepare("
            INSERT INTO mdl_user_credentials 
                (user_id, idnumber, username, email, plain_password, timecreated)
            VALUES 
                (:user_id, :idnumber, :username, :email, :plain_password, :timecreated)
        ");
        $ins_cred->execute([
            ':user_id'        => $edit_user_id,
            ':idnumber'       => $edit_idnumber,
            ':username'       => $new_username,
            ':email'          => $edit_email,
            ':plain_password' => $edit_password ?: 'N/A',
            ':timecreated'    => $now
        ]);
    }

    $_SESSION['flash_msg'] = [
        'type' => 'success',
        'text' => "Details for {$edit_lastname}, {$edit_firstname} (Matric: {$edit_idnumber}) were corrected and saved successfully."
    ];
    header("Location: directory.php");
    exit;
}

// Fetch registered users with plain text passwords from mdl_user_credentials
$stmt = $db->query("
    SELECT u.id, u.firstname, u.lastname, u.idnumber, u.institution, u.department, u.email, u.username, u.confirmed, u.timecreated,
           c.plain_password
    FROM mdl_user u
    LEFT JOIN mdl_user_credentials c ON u.id = c.user_id
    WHERE u.deleted = 0 AND u.username != 'guest'
    ORDER BY u.id DESC
");
$users = $stmt->fetchAll();
$total_users = count($users);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Directory (Admin Protected) &bull; Moodle Users</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .password-display-cell {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pwd-masked {
            font-family: monospace;
            font-weight: 700;
            background: #f1f5f9;
            padding: 3px 8px;
            border-radius: 4px;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
        }
        .pwd-toggle-btn {
            background: none;
            border: 1px solid #cbd5e1;
            padding: 3px 6px;
            border-radius: 4px;
            cursor: pointer;
            color: var(--text-muted);
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            transition: var(--transition);
        }
        .pwd-toggle-btn:hover {
            color: var(--primary);
            border-color: var(--primary);
            background: #eef2ff;
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <header class="navbar">
        <a href="index.php" class="brand">
            <div class="brand-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="brand-title">Moodle<span>Portal</span></div>
        </a>

        <div class="nav-links">
            <a href="index.php" class="nav-link">Member Registration</a>
            <a href="directory.php" class="nav-link active">Member Directory</a>
            <a href="admin/" class="nav-btn primary">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                <span>Admin Dashboard</span>
            </a>
            <a href="admin/index.php?action=logout" class="nav-btn" style="color: #dc2626; border-color: #fecaca;">
                <span>Sign Out</span>
            </a>
        </div>
    </header>

    <!-- Admin Status Banner -->
    <div style="background: #eef2ff; border-bottom: 1px solid #c7d2fe; padding: 0.6rem 2.5rem; font-size: 0.85rem; color: #3730a3; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <span><strong>Admin Password Protected Area:</strong> Logged in as <strong><?= htmlspecialchars($current_admin['fullname']) ?></strong> (<?= htmlspecialchars($current_admin['username']) ?>)</span>
        </div>
        <div>
            <a href="admin/" style="color: var(--primary); font-weight: 700; text-decoration: none;">&larr; Return to Admin Control Panel</a>
        </div>
    </div>

    <!-- Main Directory Container -->
    <main class="container" style="max-width: 1480px; width: 96%;">
        <div class="hero-header" style="text-align: left; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="badge">
                    Protected Directory &bull; <?= $total_users ?> Member<?= $total_users === 1 ? '' : 's' ?> Registered
                </div>
                <h1 class="hero-title" style="margin-bottom: 0.25rem;">Member Directory & Credentials</h1>
                <p class="hero-subtitle" style="margin: 0;">Authorized administrator view of registered students, faculty, and their plain text passwords.</p>
            </div>

            <div style="display: flex; gap: 0.75rem;">
                <a href="index.php" class="submit-btn" style="width: auto; margin: 0; padding: 0.7rem 1.3rem; font-size: 0.95rem;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>Register New Member</span>
                </a>
            </div>
        </div>

        <?php if ($flash_success): ?>
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: var(--radius-md); padding: 1rem 1.5rem; color: #065f46; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 500;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?= htmlspecialchars($flash_success) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($flash_error): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: var(--radius-md); padding: 1rem 1.5rem; color: #991b1b; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 500;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?= htmlspecialchars($flash_error) ?></span>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <div class="table-toolbar">
                <div class="search-input-wrapper">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="table_search" placeholder="Filter by Name, Matric / ID, Dept...">
                </div>

                <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
                    <span class="badge" style="margin: 0; font-size: 0.75rem; background: #e0f2fe; color: #0369a1; border-color: #bae6fd; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                        <span>Scroll horizontally to view all columns</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </span>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">
                        Showing <strong style="color: var(--text-primary);"><?= $total_users ?></strong> member record<?= $total_users === 1 ? '' : 's' ?>
                    </div>
                </div>
            </div>

            <div class="table-scroll-wrapper">
                <table id="user_table">
                <thead>
                    <tr>
                        <th>Last Name/ Surname, Firstname</th>
                        <th>Matric /ID Number</th>
                        <th>Institution / College</th>
                        <th>Department / Unit</th>
                        <th>Email & Moodle Login</th>
                        <th style="min-width: 170px;">Plain Text Password</th>
                        <th>Status</th>
                        <th>Registered Date</th>
                        <th style="text-align: right; min-width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                No registered users found. <a href="index.php" style="color: var(--primary);">Click here to register the first member.</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="user-name-cell">
                                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                                        <div style="width: 34px; height: 34px; border-radius: 50%; background: #eef2ff; color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; border: 1px solid #c7d2fe;">
                                            <?= strtoupper(substr($u['lastname'] ?: $u['firstname'], 0, 1) . substr($u['firstname'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <strong><?= htmlspecialchars($u['lastname']) ?></strong><?= $u['lastname'] ? ', ' : '' ?><?= htmlspecialchars($u['firstname']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($u['idnumber'])): ?>
                                        <span class="id-badge"><?= htmlspecialchars($u['idnumber']) ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($u['institution'])): ?>
                                        <div style="font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars(get_institution_name_by_code($u['institution'])) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">Code: <?= htmlspecialchars($u['institution']) ?></div>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($u['department'])): ?>
                                        <div style="font-weight: 600; color: var(--text-primary);"><?= htmlspecialchars(get_department_name_by_code($u['department'])) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace;">Code: <?= htmlspecialchars($u['department']) ?></div>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted); font-size: 0.8rem;">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="color: var(--text-primary); font-weight: 500;"><?= htmlspecialchars($u['email']) ?></div>
                                    <div style="font-size: 0.775rem; color: var(--text-muted); font-family: monospace;">Login ID: <?= htmlspecialchars($u['username']) ?></div>
                                </td>
                                <td>
                                    <!-- Plain Text Password with Toggle Button -->
                                    <div class="password-display-cell">
                                        <span class="pwd-masked" id="pwd_val_<?= $u['id'] ?>" data-real="<?= htmlspecialchars($u['plain_password'] ?: 'N/A') ?>" data-state="hidden">••••••••</span>
                                        <button type="button" class="pwd-toggle-btn" onclick="togglePasswordVisibility('pwd_val_<?= $u['id'] ?>', this)" title="Show/Hide Plain Text Password">
                                            👁
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($u['confirmed'] == 1): ?>
                                        <span class="status-badge">
                                             <span class="status-dot"></span>
                                            Active
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge" style="background: var(--warning-bg); color: var(--warning); border-color: #fde68a;">
                                            Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 0.825rem; color: var(--text-muted);">
                                    <?= $u['timecreated'] ? date('M d, Y H:i', $u['timecreated']) : '—' ?>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="nav-btn primary" style="padding: 0.4rem 0.85rem; font-size: 0.825rem; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;"
                                        data-id="<?= (int)$u['id'] ?>"
                                        data-lastname="<?= htmlspecialchars($u['lastname'], ENT_QUOTES) ?>"
                                        data-firstname="<?= htmlspecialchars($u['firstname'], ENT_QUOTES) ?>"
                                        data-idnumber="<?= htmlspecialchars($u['idnumber'], ENT_QUOTES) ?>"
                                        data-username="<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>"
                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>"
                                        data-institution="<?= htmlspecialchars($u['institution'], ENT_QUOTES) ?>"
                                        data-department="<?= htmlspecialchars($u['department'], ENT_QUOTES) ?>"
                                        data-password="<?= htmlspecialchars($u['plain_password'] ?: '', ENT_QUOTES) ?>"
                                        data-confirmed="<?= (int)$u['confirmed'] ?>"
                                        onclick="openEditUserModal(this)">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- EDIT MEMBER DETAILS MODAL -->
        <!-- ============================================== -->
        <div id="editUserModal" class="modal-overlay" onclick="closeEditModalOnBackdrop(event)">
            <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
                <div class="modal-header">
                    <div>
                        <h2 id="modalTitle" class="modal-title">Correct Member Details</h2>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                            Editing Member ID #<strong id="modal_user_id_display" style="color: var(--primary);"></strong> &bull; Current Login: <code id="modal_username_display"></code>
                        </p>
                    </div>
                    <button type="button" class="modal-close-btn" onclick="closeEditModal()" title="Close dialog">&times;</button>
                </div>

                <form action="directory.php" method="POST" id="editUserForm" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="action" value="update_member">
                    <input type="hidden" name="user_id" id="edit_user_id" value="">

                    <div class="modal-body">
                        <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                            
                            <!-- Last Name -->
                            <div class="form-group">
                                <label for="edit_lastname">Last Name / Surname <span class="required-badge">*</span></label>
                                <input type="text" id="edit_lastname" name="lastname" class="no-icon" required>
                            </div>

                            <!-- First Name -->
                            <div class="form-group">
                                <label for="edit_firstname">First Name, Middle Name <span class="required-badge">*</span></label>
                                <input type="text" id="edit_firstname" name="firstname" class="no-icon" required>
                            </div>

                            <!-- Matric / ID Number -->
                            <div class="form-group">
                                <label for="edit_idnumber">Matric / ID Number <span class="required-badge">*</span></label>
                                <input type="text" id="edit_idnumber" name="idnumber" class="no-icon" required>
                                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: block;">Moodle login ID will automatically sync to this number.</span>
                            </div>

                            <!-- Email Address -->
                            <div class="form-group">
                                <label for="edit_email">Email Address <span class="required-badge">*</span></label>
                                <input type="email" id="edit_email" name="email" class="no-icon" required>
                            </div>

                            <!-- Institution -->
                            <div class="form-group">
                                <label for="edit_institution">Institution / College <span class="required-badge">*</span></label>
                                <select id="edit_institution" name="institution" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                                    <option value="">-- Select Institution --</option>
                                    <?php foreach ($institutions as $inst): ?>
                                        <option value="<?= htmlspecialchars($inst['code']) ?>"><?= htmlspecialchars($inst['name']) ?> (<?= htmlspecialchars($inst['code']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Department -->
                            <div class="form-group">
                                <label for="edit_department">Department / Unit <span class="required-badge">*</span></label>
                                <select id="edit_department" name="department" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                                    <option value="">-- Select Department --</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= htmlspecialchars($dept['code']) ?>"><?= htmlspecialchars($dept['name']) ?> (<?= htmlspecialchars($dept['code']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Plain Text Password with Toggle -->
                            <div class="form-group">
                                <label for="edit_password">Plain Text Password</label>
                                <div style="position: relative;">
                                    <input type="text" id="edit_password" name="plain_password" class="no-icon" placeholder="Current plain password" style="padding-right: 2.75rem;">
                                    <button type="button" onclick="toggleEditPasswordMask()" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted); font-size: 1.05rem;" title="Mask / Unmask">
                                        👁
                                    </button>
                                </div>
                                <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: block;">Modifying updates both plain-text store and Moodle password hash.</span>
                            </div>

                            <!-- Status -->
                            <div class="form-group">
                                <label for="edit_confirmed">Account Status <span class="required-badge">*</span></label>
                                <select id="edit_confirmed" name="confirmed" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                                    <option value="1">Active (Confirmed)</option>
                                    <option value="0">Pending (Unconfirmed)</option>
                                </select>
                            </div>

                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="nav-btn" onclick="closeEditModal()" style="padding: 0.65rem 1.25rem;">Cancel</button>
                        <button type="submit" class="submit-btn" style="width: auto; margin: 0; padding: 0.65rem 1.5rem;">Save Corrections</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Protected Administrator Directory</p>
    </footer>

    <script src="assets/js/main.js"></script>
    <script>
        function togglePasswordVisibility(spanId, btn) {
            const span = document.getElementById(spanId);
            if (!span) return;
            const isHidden = span.getAttribute('data-state') === 'hidden';
            if (isHidden) {
                span.textContent = span.getAttribute('data-real');
                span.setAttribute('data-state', 'visible');
                span.style.background = '#fef08a';
                span.style.color = '#713f12';
                btn.textContent = '🔒';
            } else {
                span.textContent = '••••••••';
                span.setAttribute('data-state', 'hidden');
                span.style.background = '#f1f5f9';
                span.style.color = '#0f172a';
                btn.textContent = '👁';
            }
        }

        // Modal Handlers
        const modal = document.getElementById('editUserModal');

        function openEditUserModal(btn) {
            const id = btn.dataset.id;
            const lastname = btn.dataset.lastname;
            const firstname = btn.dataset.firstname;
            const idnumber = btn.dataset.idnumber;
            const username = btn.dataset.username;
            const email = btn.dataset.email;
            const institution = btn.dataset.institution;
            const department = btn.dataset.department;
            const password = btn.dataset.password;
            const confirmed = btn.dataset.confirmed;

            document.getElementById('edit_user_id').value = id;
            document.getElementById('modal_user_id_display').textContent = id;
            document.getElementById('modal_username_display').textContent = username;

            document.getElementById('edit_lastname').value = lastname;
            document.getElementById('edit_firstname').value = firstname;
            document.getElementById('edit_idnumber').value = idnumber;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_institution').value = institution;
            document.getElementById('edit_department').value = department;
            document.getElementById('edit_password').value = password;
            document.getElementById('edit_confirmed').value = confirmed;

            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }

        function closeEditModalOnBackdrop(e) {
            if (e.target === modal) {
                closeEditModal();
            }
        }

        function toggleEditPasswordMask() {
            const pwdInput = document.getElementById('edit_password');
            if (pwdInput.type === 'text') {
                pwdInput.type = 'password';
            } else {
                pwdInput.type = 'text';
            }
        }

        // Close on Escape key
        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.classList.contains('active')) {
                closeEditModal();
            }
        });
    </script>
</body>
</html>
