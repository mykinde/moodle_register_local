<?php
/**
 * Standalone Member Details Editor
 * Allows administrators to review and correct student/member details.
 */

require_once __DIR__ . '/config.php';

if (!is_admin_logged_in()) {
    header("Location: admin/?restricted=1");
    exit;
}

$current_admin = get_logged_in_admin();
$db = get_db();

$user_id = (int)($_GET['id'] ?? ($_POST['user_id'] ?? 0));
if ($user_id <= 0) {
    header("Location: directory.php");
    exit;
}

$institutions = get_all_institutions();
$departments = get_all_departments();
$csrf_token = generate_csrf_token();

$error = '';
$success = '';

// Handle POST correction submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Security session expired. Please try again.';
    } else {
        $edit_lastname  = clean_input($_POST['lastname'] ?? '');
        $edit_firstname = clean_input($_POST['firstname'] ?? '');
        $edit_idnumber  = clean_input($_POST['idnumber'] ?? '');
        $edit_email     = strtolower(clean_input($_POST['email'] ?? ''));
        $edit_inst      = clean_input($_POST['institution'] ?? '');
        $edit_dept      = clean_input($_POST['department'] ?? '');
        $edit_password  = clean_input($_POST['plain_password'] ?? '');
        $edit_confirmed = isset($_POST['confirmed']) && (int)$_POST['confirmed'] === 1 ? 1 : 0;

        if (empty($edit_lastname) || empty($edit_firstname) || empty($edit_idnumber) || empty($edit_email)) {
            $error = 'All required fields (Last Name, First Name, Matric/ID, Email) must be filled.';
        } elseif (!filter_var($edit_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check duplicates
            $chk_email = $db->prepare("SELECT id FROM mdl_user WHERE email = :email AND id != :id AND deleted = 0 LIMIT 1");
            $chk_email->execute([':email' => $edit_email, ':id' => $user_id]);
            if ($chk_email->fetch()) {
                $error = "Email '{$edit_email}' is already in use by another member.";
            } else {
                $chk_id = $db->prepare("SELECT id FROM mdl_user WHERE idnumber = :idnumber AND id != :id AND deleted = 0 LIMIT 1");
                $chk_id->execute([':idnumber' => $edit_idnumber, ':id' => $user_id]);
                if ($chk_id->fetch()) {
                    $error = "Matric / ID Number '{$edit_idnumber}' is already registered for another member.";
                } else {
                    $new_username = strtolower($edit_idnumber);
                    $chk_user = $db->prepare("SELECT id FROM mdl_user WHERE username = :username AND id != :id AND deleted = 0 LIMIT 1");
                    $chk_user->execute([':username' => $new_username, ':id' => $user_id]);
                    if ($chk_user->fetch()) {
                        $new_username = $edit_email;
                    }

                    $now = time();

                    // Update mdl_user
                    if (!empty($edit_password)) {
                        $hashed_pwd = password_hash($edit_password, PASSWORD_BCRYPT);
                        $upd = $db->prepare("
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
                        $upd->execute([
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
                            ':id'           => $user_id
                        ]);
                    } else {
                        $upd = $db->prepare("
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
                        $upd->execute([
                            ':lastname'     => $edit_lastname,
                            ':firstname'    => $edit_firstname,
                            ':idnumber'     => $edit_idnumber,
                            ':username'     => $new_username,
                            ':email'        => $edit_email,
                            ':institution'  => $edit_inst,
                            ':department'   => $edit_dept,
                            ':confirmed'    => $edit_confirmed,
                            ':timemodified' => $now,
                            ':id'           => $user_id
                        ]);
                    }

                    // Update mdl_user_credentials
                    $chk_cred = $db->prepare("SELECT id FROM mdl_user_credentials WHERE user_id = :user_id LIMIT 1");
                    $chk_cred->execute([':user_id' => $user_id]);
                    if ($chk_cred->fetch()) {
                        if (!empty($edit_password)) {
                            $upd_c = $db->prepare("
                                UPDATE mdl_user_credentials SET
                                    idnumber = :idnumber,
                                    username = :username,
                                    email = :email,
                                    plain_password = :plain_password
                                WHERE user_id = :user_id
                            ");
                            $upd_c->execute([
                                ':idnumber'       => $edit_idnumber,
                                ':username'       => $new_username,
                                ':email'          => $edit_email,
                                ':plain_password' => $edit_password,
                                ':user_id'        => $user_id
                            ]);
                        } else {
                            $upd_c = $db->prepare("
                                UPDATE mdl_user_credentials SET
                                    idnumber = :idnumber,
                                    username = :username,
                                    email = :email
                                WHERE user_id = :user_id
                            ");
                            $upd_c->execute([
                                ':idnumber' => $edit_idnumber,
                                ':username' => $new_username,
                                ':email'    => $edit_email,
                                ':user_id'  => $user_id
                            ]);
                        }
                    } else {
                        $ins_c = $db->prepare("
                            INSERT INTO mdl_user_credentials 
                                (user_id, idnumber, username, email, plain_password, timecreated)
                            VALUES 
                                (:user_id, :idnumber, :username, :email, :plain_password, :timecreated)
                        ");
                        $ins_c->execute([
                            ':user_id'        => $user_id,
                            ':idnumber'       => $edit_idnumber,
                            ':username'       => $new_username,
                            ':email'          => $edit_email,
                            ':plain_password' => $edit_password ?: 'N/A',
                            ':timecreated'    => $now
                        ]);
                    }

                    $_SESSION['flash_msg'] = [
                        'type' => 'success',
                        'text' => "Details for {$edit_lastname}, {$edit_firstname} (Matric: {$edit_idnumber}) were corrected successfully."
                    ];
                    header("Location: directory.php");
                    exit;
                }
            }
        }
    }
}

// Fetch member details
$stmt = $db->prepare("
    SELECT u.*, c.plain_password
    FROM mdl_user u
    LEFT JOIN mdl_user_credentials c ON u.id = c.user_id
    WHERE u.id = :id AND u.deleted = 0
    LIMIT 1
");
$stmt->execute([':id' => $user_id]);
$member = $stmt->fetch();

if (!$member) {
    header("Location: directory.php?error=Member+not+found");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member Details #<?= $member['id'] ?> &bull; Moodle Directory</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
            <a href="directory.php" class="nav-link">&larr; Return to Member Directory</a>
            <a href="admin/" class="nav-btn primary">Admin Dashboard</a>
        </div>
    </header>

    <main class="container" style="max-width: 800px; padding: 2.5rem 1.5rem;">
        
        <div class="hero-header" style="text-align: left; margin-bottom: 2rem;">
            <div class="badge">Member Detail Correction</div>
            <h1 class="hero-title">Correct Member Record</h1>
            <p class="hero-subtitle">Editing User ID #<strong><?= $member['id'] ?></strong> &bull; Current Moodle Login: <code><?= htmlspecialchars($member['username']) ?></code></p>
        </div>

        <?php if ($error): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: var(--radius-md); padding: 1rem 1.5rem; color: #991b1b; margin-bottom: 1.5rem;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="form-card" style="padding: 2.25rem;">
            <form action="edit-member.php?id=<?= $member['id'] ?>" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="user_id" value="<?= $member['id'] ?>">

                <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    
                    <!-- Last Name -->
                    <div class="form-group">
                        <label for="lastname">Last Name / Surname <span class="required-badge">*</span></label>
                        <input type="text" id="lastname" name="lastname" class="no-icon" value="<?= htmlspecialchars($member['lastname']) ?>" required>
                    </div>

                    <!-- First Name -->
                    <div class="form-group">
                        <label for="firstname">First Name, Middle Name <span class="required-badge">*</span></label>
                        <input type="text" id="firstname" name="firstname" class="no-icon" value="<?= htmlspecialchars($member['firstname']) ?>" required>
                    </div>

                    <!-- Matric / ID Number -->
                    <div class="form-group">
                        <label for="idnumber">Matric / ID Number <span class="required-badge">*</span></label>
                        <input type="text" id="idnumber" name="idnumber" class="no-icon" value="<?= htmlspecialchars($member['idnumber']) ?>" required>
                        <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: block;">Moodle login ID will automatically sync to this number.</span>
                    </div>

                    <!-- Email Address -->
                    <div class="form-group">
                        <label for="email">Email Address <span class="required-badge">*</span></label>
                        <input type="email" id="email" name="email" class="no-icon" value="<?= htmlspecialchars($member['email']) ?>" required>
                    </div>

                    <!-- Institution -->
                    <div class="form-group">
                        <label for="institution">Institution / College <span class="required-badge">*</span></label>
                        <select id="institution" name="institution" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                            <option value="">-- Select Institution --</option>
                            <?php foreach ($institutions as $inst): ?>
                                <option value="<?= htmlspecialchars($inst['code']) ?>" <?= $member['institution'] === $inst['code'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($inst['name']) ?> (<?= htmlspecialchars($inst['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Department -->
                    <div class="form-group">
                        <label for="department">Department / Unit <span class="required-badge">*</span></label>
                        <select id="department" name="department" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                            <option value="">-- Select Department --</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= htmlspecialchars($dept['code']) ?>" <?= $member['department'] === $dept['code'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dept['name']) ?> (<?= htmlspecialchars($dept['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Plain Text Password with Toggle -->
                    <div class="form-group">
                        <label for="plain_password">Plain Text Password</label>
                        <div style="position: relative;">
                            <input type="text" id="plain_password" name="plain_password" class="no-icon" value="<?= htmlspecialchars($member['plain_password'] ?: '') ?>" placeholder="Leave blank to keep current password" style="padding-right: 2.75rem;">
                            <button type="button" onclick="togglePasswordInput()" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted); font-size: 1.05rem;" title="Mask/Unmask">
                                👁
                            </button>
                        </div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); margin-top: 4px; display: block;">Modifying updates both the plain-text directory record & Moodle's password hash.</span>
                    </div>

                    <!-- Status -->
                    <div class="form-group">
                        <label for="confirmed">Account Status <span class="required-badge">*</span></label>
                        <select id="confirmed" name="confirmed" class="no-icon" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; background: #fff;">
                            <option value="1" <?= $member['confirmed'] == 1 ? 'selected' : '' ?>>Active (Confirmed)</option>
                            <option value="0" <?= $member['confirmed'] == 0 ? 'selected' : '' ?>>Pending (Unconfirmed)</option>
                        </select>
                    </div>

                </div>

                <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                    <a href="directory.php" class="nav-btn" style="padding: 0.75rem 1.5rem;">Cancel & Return</a>
                    <button type="submit" class="submit-btn" style="width: auto; margin: 0; padding: 0.75rem 1.75rem;">Save Changes</button>
                </div>
            </form>
        </div>

    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Protected Administrator Directory</p>
    </footer>

    <script>
        function togglePasswordInput() {
            const el = document.getElementById('plain_password');
            el.type = el.type === 'text' ? 'password' : 'text';
        }
    </script>
</body>
</html>
