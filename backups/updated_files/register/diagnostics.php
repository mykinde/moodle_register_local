<?php
/**
 * System Diagnostics & Health Checker (System Doctor)
 * Runs environment, database, table integrity, and permission checks.
 * Works seamlessly on Linux, Windows, Docker, and macOS.
 */

require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$flash = '';

// Handle Auto-Repair action
if ($action === 'repair') {
    try {
        $db = get_db();
        ensure_tables_and_seed_admin($db);
        $flash = '<div class="alert-box success">✓ Database tables verified and repair routine completed successfully.</div>';
    } catch (Exception $e) {
        $flash = '<div class="alert-box danger">✗ Repair failed: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// 1. PHP & Environment Checks
$php_version = PHP_VERSION;
$php_ok = version_compare($php_version, '7.4.0', '>=');
$os = PHP_OS_FAMILY;

$required_extensions = [
    'pdo'       => 'PHP Data Objects (PDO)',
    'pdo_mysql' => 'MySQL / MariaDB Driver for PDO',
    'mbstring'  => 'Multibyte String Support',
    'json'      => 'JSON Serialization',
    'session'   => 'PHP Session Management'
];

$ext_results = [];
foreach ($required_extensions as $ext => $desc) {
    $ext_results[$ext] = [
        'name'   => $desc,
        'loaded' => extension_loaded($ext)
    ];
}

// 2. Moodle Root Detection Check
$moodle_found = !empty($detected_moodle_dir) && file_exists($detected_moodle_dir . '/config.php');

// 3. Database Connection Check
$db_connected = false;
$db_server_info = '';
$db_error = '';
$table_stats = [];

try {
    $db = get_db();
    $db_connected = true;
    $db_server_info = $db->getAttribute(PDO::ATTR_SERVER_VERSION);

    // Check tables
    $tables_to_check = [
        'mdl_user'              => 'Moodle Core Users Table',
        'reg_admins'            => 'Administrator Accounts & Approval Queue',
        'reg_institutions'      => 'Configured Institutions & Database Codes',
        'reg_departments'       => 'Configured Departments & Database Codes',
        'mdl_user_credentials'  => 'Plain Text Password Store (Member Directory)'
    ];

    foreach ($tables_to_check as $tbl => $label) {
        try {
            $stmt = $db->query("SELECT COUNT(*) FROM `{$tbl}`");
            $count = (int)$stmt->fetchColumn();
            $table_stats[$tbl] = [
                'label'  => $label,
                'exists' => true,
                'count'  => $count
            ];
        } catch (Exception $ex) {
            $table_stats[$tbl] = [
                'label'  => $label,
                'exists' => false,
                'count'  => 0,
                'error'  => $ex->getMessage()
            ];
        }
    }
} catch (Exception $e) {
    $db_error = $e->getMessage();
}

// 4. File Permissions Check
$is_writable = is_writable(__DIR__);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Diagnostics & Health Check &bull; Moodle Registration</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .diag-card {
            background: #fff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            padding: 1.75rem;
            margin-bottom: 1.75rem;
            box-shadow: var(--shadow-subtle);
        }
        .diag-card-title {
            font-size: 1.15rem;
            font-weight: 800;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .check-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        .check-table td, .check-table th {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .check-table tr:last-child td {
            border-bottom: none;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .status-ok { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .status-fail { background: #fee2e2; color: #991b1b; border: 1px solid #fecdd3; }
        .status-warn { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .alert-box.success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-box.danger { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
    </style>
</head>
<body>

    <header class="navbar">
        <a href="index.php" class="brand">
            <div class="brand-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="brand-title">Moodle<span>Portal</span> <small style="font-size: 0.75rem; color: var(--primary); font-weight: 700; text-transform: uppercase; margin-left: 5px;">Doctor</small></div>
        </a>

        <div class="nav-links">
            <a href="index.php" class="nav-link">Registration</a>
            <a href="directory.php" class="nav-link">Directory</a>
            <a href="admin/" class="nav-btn primary">Admin Dashboard</a>
        </div>
    </header>

    <main class="container" style="max-width: 1000px; padding: 2rem 1.5rem;">
        
        <div class="hero-header" style="text-align: left; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
            <div>
                <div class="badge">Cross-Platform Self-Check</div>
                <h1 class="hero-title" style="margin-bottom: 0.25rem;">System Diagnostics & Health</h1>
                <p class="hero-subtitle" style="margin: 0;">Automated environment verification for Linux, Windows, and Docker deployments.</p>
            </div>

            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="admin/isetting.php" class="submit-btn" style="width: auto; margin: 0; padding: 0.65rem 1.25rem; font-size: 0.9rem; background: #8BC34A; color: #1a2e05; border: 1px solid #689F38;">
                    <span>Table Setup &amp; Init (isetting.php)</span>
                </a>
                <a href="diagnostics.php?action=repair" class="submit-btn" style="width: auto; margin: 0; padding: 0.65rem 1.25rem; font-size: 0.9rem;" onclick="return confirm('Run table auto-repair and verify all required schema?');">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                    </svg>
                    <span>Run Auto-Repair Routine</span>
                </a>
                <a href="export.php?action=schema" class="nav-btn" style="padding: 0.65rem 1.25rem; font-size: 0.9rem;">
                    <span>Download schema.sql</span>
                </a>
            </div>
        </div>

        <?= $flash ?>

        <!-- 1. Server Environment -->
        <div class="diag-card">
            <div class="diag-card-title">
                <span>1. Operating System & PHP Environment</span>
                <span class="status-pill status-ok"><?= htmlspecialchars($os) ?></span>
            </div>
            <table class="check-table">
                <tr>
                    <td><strong>Operating System</strong></td>
                    <td><?= htmlspecialchars($os) ?> (<?= htmlspecialchars(php_uname('s') . ' ' . php_uname('r')) ?>)</td>
                    <td style="text-align: right;"><span class="status-pill status-ok">Supported</span></td>
                </tr>
                <tr>
                    <td><strong>PHP Version</strong></td>
                    <td><?= htmlspecialchars($php_version) ?> (Minimum required: 7.4.0)</td>
                    <td style="text-align: right;">
                        <span class="status-pill <?= $php_ok ? 'status-ok' : 'status-fail' ?>"><?= $php_ok ? 'Pass' : 'Upgrade Required' ?></span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Directory Write Permissions</strong></td>
                    <td><?= htmlspecialchars(__DIR__) ?></td>
                    <td style="text-align: right;">
                        <span class="status-pill <?= $is_writable ? 'status-ok' : 'status-warn' ?>"><?= $is_writable ? 'Writable ✓' : 'Read-Only (OK for production)' ?></span>
                    </td>
                </tr>
                <?php foreach ($ext_results as $k => $e): ?>
                    <tr>
                        <td><strong>Extension: <?= htmlspecialchars($k) ?></strong></td>
                        <td><?= htmlspecialchars($e['name']) ?></td>
                        <td style="text-align: right;">
                            <span class="status-pill <?= $e['loaded'] ? 'status-ok' : 'status-fail' ?>"><?= $e['loaded'] ? 'Loaded ✓' : 'Missing ✗' ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- 2. Moodle Root Discovery -->
        <div class="diag-card">
            <div class="diag-card-title">
                <span>2. Moodle Core Detection</span>
                <span class="status-pill <?= $moodle_found ? 'status-ok' : 'status-warn' ?>"><?= $moodle_found ? 'Auto-Detected' : 'Using Fallback' ?></span>
            </div>
            <table class="check-table">
                <tr>
                    <td><strong>Active Moodle Path</strong></td>
                    <td><code><?= htmlspecialchars(MOODLE_DIR) ?></code></td>
                    <td style="text-align: right;">
                        <span class="status-pill <?= file_exists(MOODLE_DIR . '/config.php') ? 'status-ok' : 'status-fail' ?>">
                            <?= file_exists(MOODLE_DIR . '/config.php') ? 'config.php Found' : 'config.php Missing' ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Local Override (config.local.php)</strong></td>
                    <td><?= file_exists(__DIR__ . '/config.local.php') ? 'Active (using custom credentials)' : 'None (using auto-detection)' ?></td>
                    <td style="text-align: right;">
                        <span class="status-pill <?= file_exists(__DIR__ . '/config.local.php') ? 'status-ok' : 'status-ok' ?>">OK</span>
                    </td>
                </tr>
            </table>
        </div>

        <!-- 3. Database Connection & Schema Tables -->
        <div class="diag-card">
            <div class="diag-card-title">
                <span>3. Database Connection & Table Verification</span>
                <span class="status-pill <?= $db_connected ? 'status-ok' : 'status-fail' ?>"><?= $db_connected ? 'Connected ✓' : 'Connection Failed' ?></span>
            </div>

            <?php if ($db_connected): ?>
                <table class="check-table">
                    <tr>
                        <td><strong>Database Server Version</strong></td>
                        <td><?= htmlspecialchars($db_server_info) ?></td>
                        <td style="text-align: right;"><span class="status-pill status-ok">Online</span></td>
                    </tr>
                    <tr>
                        <td><strong>Connected Host / Port</strong></td>
                        <td><code><?= htmlspecialchars($db_config['host']) ?>:<?= htmlspecialchars($db_config['port']) ?></code> (DB: <code><?= htmlspecialchars($db_config['dbname']) ?></code>)</td>
                        <td style="text-align: right;"><span class="status-pill status-ok">OK</span></td>
                    </tr>
                    <?php foreach ($table_stats as $tbl => $info): ?>
                        <tr>
                            <td>
                                <strong>Table: <code><?= htmlspecialchars($tbl) ?></code></strong><br>
                                <span style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($info['label']) ?></span>
                            </td>
                            <td><?= $info['exists'] ? "{$info['count']} records found" : "<span style='color: #dc2626;'>" . htmlspecialchars($info['error'] ?? 'Missing') . "</span>" ?></td>
                            <td style="text-align: right;">
                                <span class="status-pill <?= $info['exists'] ? 'status-ok' : 'status-fail' ?>">
                                    <?= $info['exists'] ? 'Ready ✓' : 'Missing ✗' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <div class="alert-box danger">
                    <strong>Connection Error:</strong><br>
                    <?= htmlspecialchars($db_error) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div style="text-align: center; margin-top: 2rem;">
            <a href="index.php" class="nav-btn primary" style="padding: 0.75rem 1.75rem; font-size: 1rem;">
                &larr; Return to Registration Portal
            </a>
            <a href="admin/" class="nav-btn" style="padding: 0.75rem 1.75rem; font-size: 1rem; margin-left: 0.75rem;">
                Admin Control Panel
            </a>
        </div>

    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; System Health & Diagnostics</p>
    </footer>

</body>
</html>
