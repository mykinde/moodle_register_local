<?php
require_once __DIR__ . '/config.php';

$user = $_SESSION['registration_success'] ?? null;

if (!$user) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful &bull; Moodle Account Created</title>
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
            <a href="index.php" class="nav-link">Register</a>
            <a href="directory.php" class="nav-link">Member Directory</a>
            <a href="<?= MOODLE_LOGIN_URL ?>" target="_blank" class="nav-btn primary">
                <span>Go to Moodle</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
            </a>
        </div>
    </header>

    <!-- Main Success Container -->
    <main class="container">
        <div class="form-card success-card">
            <div class="success-icon-wrapper">
                <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <div class="badge" style="background: #ecfdf5; color: #059669; border-color: #a7f3d0;">
                Moodle Account Ready
            </div>

            <h1 class="hero-title" style="margin-bottom: 0.5rem;">Registration Complete!</h1>
            <p class="hero-subtitle">Your member profile has been registered directly into Moodle's database. You can now log into your Moodle portal using your Matric / ID Number.</p>

            <div class="profile-summary-box">
                <div class="summary-row">
                    <span class="summary-label">Full Name</span>
                    <span class="summary-value"><?= htmlspecialchars($user['lastname'] . ', ' . $user['firstname']) ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Matric / ID Number</span>
                    <span class="summary-value"><span class="id-badge"><?= htmlspecialchars($user['idnumber']) ?></span></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Institution / College</span>
                    <span class="summary-value">
                        <?= htmlspecialchars(get_institution_name_by_code($user['institution'])) ?> 
                        <span class="id-badge" style="font-size: 0.75rem; margin-left: 4px;"><?= htmlspecialchars($user['institution']) ?></span>
                    </span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Department / Unit</span>
                    <span class="summary-value">
                        <?= htmlspecialchars(get_department_name_by_code($user['department'])) ?> 
                        <span class="id-badge" style="font-size: 0.75rem; margin-left: 4px;"><?= htmlspecialchars($user['department']) ?></span>
                    </span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Email Address</span>
                    <span class="summary-value"><?= htmlspecialchars($user['email']) ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Moodle Login Username</span>
                    <span class="summary-value" style="color: var(--primary); font-family: monospace; font-size: 1rem;"><?= htmlspecialchars($user['username']) ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Account Status</span>
                    <span class="summary-value">
                        <span class="status-badge">
                            <span class="status-dot"></span>
                            Active & Confirmed
                        </span>
                    </span>
                </div>
            </div>

            <div class="actions-group">
                <a href="<?= MOODLE_LOGIN_URL ?>" target="_blank" class="nav-btn primary" style="padding: 0.85rem 1.8rem; font-size: 1rem;">
                    <span>Sign in to Moodle</span>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                </a>
                <a href="index.php" class="nav-btn" style="padding: 0.85rem 1.5rem; font-size: 1rem;">
                    <span>Register Another Member</span>
                </a>
                <a href="directory.php" class="nav-link" style="align-self: center;">
                    <span>View Member Directory &rarr;</span>
                </a>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Direct Database Sync Active</p>
    </footer>

</body>
</html>
