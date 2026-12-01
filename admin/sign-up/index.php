<?php
require_once __DIR__ . '/../../config.php';

$errors = [];
$success_msg = '';

$fullname = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $errors[] = "Security session expired. Please refresh and try again.";
    }

    $fullname         = clean_input($_POST['fullname'] ?? '');
    $username         = clean_input($_POST['username'] ?? '');
    $email            = clean_input($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($fullname)) {
        $errors[] = "Full Name is required.";
    }
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (!preg_match('/^[a-zA-Z0-9_\.\-]+$/', $username)) {
        $errors[] = "Username can only contain alphanumeric characters, underscores, dots, and hyphens.";
    }
    if (empty($email)) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please provide a valid email address.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }
    if ($password !== $password_confirm) {
        $errors[] = "Password confirmation does not match.";
    }

    if (empty($errors)) {
        $res = register_new_admin($fullname, $username, $email, $password);
        if ($res['success']) {
            $success_msg = "Admin registration submitted successfully! Your account is pending approval by an existing administrator before you can log in.";
            $fullname = '';
            $username = '';
            $email = '';
        } else {
            $errors[] = $res['error'];
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Sign-Up &bull; Moodle Portal</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

    <!-- Header Navigation -->
    <header class="navbar">
        <a href="../../index.php" class="brand">
            <div class="brand-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="brand-title">Moodle<span>Portal</span> <small style="font-size: 0.75rem; color: var(--primary); font-weight: 700; text-transform: uppercase; margin-left: 5px;">Admin</small></div>
        </a>

        <div class="nav-links">
            <a href="../../index.php" class="nav-link">Member Registration</a>
            <a href="../" class="nav-btn primary">
                <span>Admin Login</span>
            </a>
        </div>
    </header>

    <main class="container" style="max-width: 580px;">
        <div class="hero-header" style="margin-bottom: 1.75rem;">
            <div class="badge">Staff & Management Access</div>
            <h1 class="hero-title" style="font-size: 2.1rem;">Administrator Sign-Up</h1>
            <p class="hero-subtitle">Register a new administrator account. Once submitted, an existing administrator must approve your account.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div>
                    <strong>Please resolve the following issues:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success" role="alert">
                <div class="alert-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div>
                    <strong>Application Received:</strong><br>
                    <?= htmlspecialchars($success_msg) ?>
                    <div style="margin-top: 0.85rem;">
                        <a href="../" class="nav-btn primary" style="font-size: 0.85rem; padding: 0.4rem 1rem;">
                            <span>Return to Admin Login &rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Approval Policy Notice -->
        <div class="info-callout">
            <div class="info-callout-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            </div>
            <div>
                <strong>Approval Requirement:</strong> All new administrator registrations remain in <strong>Pending</strong> status until approved by an existing authorized administrator.
            </div>
        </div>

        <div class="form-card" style="padding: 2.25rem;">
            <form action="index.php" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="fullname">Full Name <span class="required-badge">*</span></label>
                    <div class="input-wrapper">
                        <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($fullname) ?>" placeholder="e.g. Dr. Samuel Okon" required autofocus>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="username">Desired Admin Username <span class="required-badge">*</span></label>
                    <div class="input-wrapper">
                        <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <polyline points="17 11 19 13 23 9"></polyline>
                        </svg>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="e.g. samuel.okon" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="email">Admin Email Address <span class="required-badge">*</span></label>
                    <div class="input-wrapper">
                        <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="samuel.okon@institution.edu" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="password">Password <span class="required-badge">*</span></label>
                    <div class="input-wrapper">
                        <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <input type="password" id="password" name="password" placeholder="At least 8 characters" required>
                        <button type="button" class="toggle-password-btn" data-target="password" aria-label="Toggle password view">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <div class="password-meter">
                        <div class="meter-bars">
                            <div class="meter-bar"></div>
                            <div class="meter-bar"></div>
                            <div class="meter-bar"></div>
                            <div class="meter-bar"></div>
                        </div>
                        <div class="meter-text">
                            <span id="meter_label">Minimum 8 characters</span>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label for="password_confirm">Confirm Password <span class="required-badge">*</span></label>
                    <div class="input-wrapper">
                        <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <input type="password" id="password_confirm" name="password_confirm" placeholder="Re-enter password" required>
                        <button type="button" class="toggle-password-btn" data-target="password_confirm" aria-label="Toggle password view">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <span class="match-indicator" id="match_hint"></span>
                </div>

                <button type="submit" class="submit-btn">
                    <span>Submit Admin Registration</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--border-color); font-size: 0.9rem; color: var(--text-secondary);">
                Already have an active admin account? <a href="../" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign In here &rarr;</a>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Administrator Registration</p>
    </footer>

    <script src="../../assets/js/main.js"></script>
</body>
</html>
