<?php
/**
 * Installation, Migration & Database Table Initialization Settings (isetting.php)
 * Route: http://localhost:8080/register/admin/isetting.php
 *
 * Purpose:
 * - When porting the `register/` folder into another Moodle installation, this page:
 *   1. Inspects the live Moodle config discovery and database connection status (with latency).
 *   2. Detects whether each required table (`mdl_user`, `reg_admins`, `reg_institutions`,
 *      `reg_departments`, `mdl_user_credentials`) and its columns exist on the target server
 *      WITHOUT silently auto-creating them on page load.
 *   3. Provides one-click buttons to initialize/create all required tables (or individual tables)
 *      and seed default administrator, institution, and department records.
 */

require_once __DIR__ . '/../config.php';

$csrf_token = generate_csrf_token();
$action_logs = [];
$error_msg = '';
$success_msg = '';

/**
 * Connect to the configured database WITHOUT auto-creating tables,
 * so we can accurately detect missing vs. existing tables on a new Moodle server.
 */
function connect_raw_db(array $cfg): array {
    $start = microtime(true);
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        (int)$cfg['port'],
        $cfg['dbname'],
        $cfg['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
        $latency_ms = round((microtime(true) - $start) * 1000, 2);
        $version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        return [
            'connected'  => true,
            'pdo'        => $pdo,
            'latency_ms' => $latency_ms,
            'version'    => $version,
            'error'      => null,
        ];
    } catch (PDOException $e) {
        return [
            'connected'  => false,
            'pdo'        => null,
            'latency_ms' => null,
            'version'    => null,
            'error'      => $e->getMessage(),
        ];
    }
}

/**
 * Create a specific required table by name.
 */
function create_specific_table(PDO $pdo, string $table_key): string {
    switch ($table_key) {
        case 'reg_admins':
            $pdo->exec("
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
            ");
            return "Table `reg_admins` created / verified successfully.";

        case 'reg_institutions':
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `reg_institutions` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(255) NOT NULL,
                    `code` VARCHAR(50) NOT NULL UNIQUE,
                    `timecreated` BIGINT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            return "Table `reg_institutions` created / verified successfully.";

        case 'reg_departments':
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `reg_departments` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(255) NOT NULL,
                    `code` VARCHAR(50) NOT NULL UNIQUE,
                    `timecreated` BIGINT NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            return "Table `reg_departments` created / verified successfully.";

        case 'mdl_user_credentials':
            $pdo->exec("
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
            ");
            return "Table `mdl_user_credentials` created / verified successfully.";

        default:
            throw new InvalidArgumentException("Unknown table key: {$table_key}");
    }
}

/**
 * Seed default records into a specific table if needed.
 */
function seed_specific_table(PDO $pdo, string $table_key): string {
    $now = time();

    if ($table_key === 'reg_admins') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `reg_admins` WHERE `username` = :u");
        $stmt->execute([':u' => DEFAULT_ADMIN_USER]);
        if ((int)$stmt->fetchColumn() === 0) {
            $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("
                INSERT INTO `reg_admins` (`username`, `fullname`, `email`, `password`, `status`, `is_super`, `timecreated`, `timemodified`)
                VALUES (:u, 'System Administrator', :e, :p, 'active', 1, :tc, :tm)
            ");
            $ins->execute([
                ':u'  => DEFAULT_ADMIN_USER,
                ':e'  => DEFAULT_ADMIN_EMAIL,
                ':p'  => $hash,
                ':tc' => $now,
                ':tm' => $now,
            ]);
            return "Seeded default Super Administrator (`" . DEFAULT_ADMIN_USER . "` / `" . DEFAULT_ADMIN_PASS . "`).";
        }
        return "Default Super Administrator (`" . DEFAULT_ADMIN_USER . "`) already exists in `reg_admins`.";
    }

    if ($table_key === 'reg_institutions') {
        $starter_insts = [
            ['College of Health Sciences', 'CHS'],
            ['College of Science & Technology', 'CST'],
            ['College of Humanities & Social Sciences', 'CHSS'],
            ['Faculty of Engineering', 'FENG'],
            ['School of Business & Economics', 'SBE'],
        ];
        $inserted = 0;
        $stmt = $pdo->prepare("INSERT IGNORE INTO `reg_institutions` (`name`, `code`, `timecreated`) VALUES (:n, :c, :t)");
        foreach ($starter_insts as $item) {
            $stmt->execute([':n' => $item[0], ':c' => $item[1], ':t' => $now]);
            $inserted += $stmt->rowCount();
        }
        return "Seeded {$inserted} starter institution(s) into `reg_institutions`.";
    }

    if ($table_key === 'reg_departments') {
        $starter_depts = [
            ['Department of Nursing', 'NUR'],
            ['Department of Computer Science', 'CSC'],
            ['Department of Biochemistry', 'BCH'],
            ['Department of Electrical Engineering', 'EEE'],
            ['Department of Business Administration', 'BUS'],
            ['Department of Mechanical Engineering', 'MEE'],
            ['Department of Accounting', 'ACC'],
        ];
        $inserted = 0;
        $stmt = $pdo->prepare("INSERT IGNORE INTO `reg_departments` (`name`, `code`, `timecreated`) VALUES (:n, :c, :t)");
        foreach ($starter_depts as $item) {
            $stmt->execute([':n' => $item[0], ':c' => $item[1], ':t' => $now]);
            $inserted += $stmt->rowCount();
        }
        return "Seeded {$inserted} starter department(s) into `reg_departments`.";
    }

    return "No seed data applicable for `{$table_key}`.";
}

// First, attempt raw DB connection
$conn_state = connect_raw_db($db_config);
$pdo = $conn_state['pdo'];

// Handle POST button actions (Initialize All, Create Single Table, Seed Table, or Save Custom DB Config)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($posted_csrf)) {
        $error_msg = "Security token expired. Please refresh the page and try again.";
    } else {
        $post_action = $_POST['action'] ?? '';

        // Action A: Save or Remove Custom DB Override (config.local.php)
        if ($post_action === 'save_db_override') {
            $new_cfg = [
                'host'    => clean_input($_POST['db_host'] ?? '127.0.0.1'),
                'port'    => (int)($_POST['db_port'] ?? 3306),
                'dbname'  => clean_input($_POST['db_name'] ?? 'bitnami_moodle'),
                'user'    => clean_input($_POST['db_user'] ?? 'bn_moodle'),
                'pass'    => $_POST['db_pass'] ?? '',
                'prefix'  => clean_input($_POST['db_prefix'] ?? 'mdl_'),
                'charset' => 'utf8mb4',
            ];
            $test = connect_raw_db($new_cfg);
            if (!$test['connected']) {
                $error_msg = "Connection test failed with provided credentials: " . $test['error'];
            } else {
                $export_code = "<?php\n// Generated by isetting.php on " . date('Y-m-d H:i:s') . "\nreturn " . var_export($new_cfg, true) . ";\n";
                if (@file_put_contents(__DIR__ . '/../config.local.php', $export_code) !== false) {
                    $db_config = $new_cfg;
                    $conn_state = $test;
                    $pdo = $test['pdo'];
                    $success_msg = "Custom database configuration verified (" . $test['latency_ms'] . " ms) and saved to config.local.php!";
                } else {
                    $error_msg = "Connection succeeded, but could not write config.local.php. Check folder write permissions.";
                }
            }
        } elseif ($post_action === 'remove_db_override') {
            $local_file = __DIR__ . '/../config.local.php';
            if (file_exists($local_file)) {
                @unlink($local_file);
            }
            header("Location: isetting.php?msg=override_removed");
            exit;
        } elseif (!$conn_state['connected'] || !$pdo) {
            $error_msg = "Cannot initialize tables because the database connection is currently offline.";
        } else {
            try {
                // Action B: Initialize / Create ALL Necessary Tables & Seed Defaults
                if ($post_action === 'init_all_tables') {
                    $target_tables = ['reg_admins', 'reg_institutions', 'reg_departments', 'mdl_user_credentials'];
                    foreach ($target_tables as $tkey) {
                        $action_logs[] = create_specific_table($pdo, $tkey);
                    }
                    $action_logs[] = seed_specific_table($pdo, 'reg_admins');
                    $action_logs[] = seed_specific_table($pdo, 'reg_institutions');
                    $action_logs[] = seed_specific_table($pdo, 'reg_departments');
                    $success_msg = "All necessary registration tables have been created, verified, and initialized with starter data!";
                }
                // Action C: Create / Verify a single table
                elseif ($post_action === 'create_single_table') {
                    $tkey = clean_input($_POST['table_name'] ?? '');
                    $action_logs[] = create_specific_table($pdo, $tkey);
                    if (in_array($tkey, ['reg_admins', 'reg_institutions', 'reg_departments'], true) && !empty($_POST['with_seed'])) {
                        $action_logs[] = seed_specific_table($pdo, $tkey);
                    }
                    $success_msg = "Table `{$tkey}` initialized successfully.";
                }
                // Action D: Seed default data into a single table
                elseif ($post_action === 'seed_single_table') {
                    $tkey = clean_input($_POST['table_name'] ?? '');
                    $action_logs[] = create_specific_table($pdo, $tkey);
                    $action_logs[] = seed_specific_table($pdo, $tkey);
                    $success_msg = "Default records seeded into `{$tkey}`.";
                }
            } catch (Exception $ex) {
                $error_msg = "Table initialization error: " . $ex->getMessage();
            }
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'override_removed') {
    $success_msg = "Removed config.local.php override. Reverted to automatic Moodle config.php discovery.";
}

// =========================================================================
// Inspect All Necessary Tables in Target Moodle Database
// =========================================================================
$required_tables_schema = [
    'mdl_user' => [
        'title'        => 'Moodle Core Users Table',
        'role'         => 'Core Moodle Table (Target for Direct Member Provisioning)',
        'is_core'      => true,
        'can_seed'     => false,
        'expected_cols'=> ['id', 'auth', 'confirmed', 'mnethostid', 'username', 'password', 'idnumber', 'firstname', 'lastname', 'email', 'institution', 'department'],
    ],
    'reg_admins' => [
        'title'        => 'Portal Administrators & Approval Queue',
        'role'         => 'Stores super-admin & pending/active administrator accounts',
        'is_core'      => false,
        'can_seed'     => true,
        'seed_label'   => 'Seed Default Admin',
        'expected_cols'=> ['id', 'username', 'fullname', 'email', 'password', 'status', 'is_super', 'approved_by', 'timecreated', 'timemodified'],
    ],
    'reg_institutions' => [
        'title'        => 'Institutions / Colleges Mapping Table',
        'role'         => 'Maps full Institution names to short codes stored in mdl_user.institution',
        'is_core'      => false,
        'can_seed'     => true,
        'seed_label'   => 'Seed Starter Institutions',
        'expected_cols'=> ['id', 'name', 'code', 'timecreated'],
    ],
    'reg_departments' => [
        'title'        => 'Departments / Units Mapping Table',
        'role'         => 'Maps full Department names to short codes stored in mdl_user.department',
        'is_core'      => false,
        'can_seed'     => true,
        'seed_label'   => 'Seed Starter Departments',
        'expected_cols'=> ['id', 'name', 'code', 'timecreated'],
    ],
    'mdl_user_credentials' => [
        'title'        => 'Member Credentials Audit Store',
        'role'         => '1:1 foreign-key table storing plain-text passwords for Admin Directory',
        'is_core'      => false,
        'can_seed'     => false,
        'expected_cols'=> ['id', 'user_id', 'idnumber', 'username', 'email', 'plain_password', 'timecreated'],
    ],
];

$table_statuses = [];
$total_custom_tables = 4;
$ready_custom_tables = 0;
$missing_custom_tables = 0;

if ($conn_state['connected'] && $pdo) {
    foreach ($required_tables_schema as $tbl_name => $meta) {
        $exists = false;
        $row_count = 0;
        $actual_cols = [];
        $missing_cols = [];
        $engine = '';
        $collation = '';

        try {
            // Check INFORMATION_SCHEMA.TABLES
            $stmt = $pdo->prepare("
                SELECT ENGINE, TABLE_COLLATION
                FROM INFORMATION_SCHEMA.TABLES
                WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :tbl
                LIMIT 1
            ");
            $stmt->execute([':db' => $db_config['dbname'], ':tbl' => $tbl_name]);
            $tbl_info = $stmt->fetch();

            if ($tbl_info) {
                $exists = true;
                $engine = $tbl_info['ENGINE'] ?? 'InnoDB';
                $collation = $tbl_info['TABLE_COLLATION'] ?? '';

                // Count rows
                $cnt_stmt = $pdo->query("SELECT COUNT(*) FROM `{$tbl_name}`");
                $row_count = (int)$cnt_stmt->fetchColumn();

                // Check columns
                $col_stmt = $pdo->prepare("
                    SELECT COLUMN_NAME
                    FROM INFORMATION_SCHEMA.COLUMNS
                    WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :tbl
                ");
                $col_stmt->execute([':db' => $db_config['dbname'], ':tbl' => $tbl_name]);
                $actual_cols = $col_stmt->fetchAll(PDO::FETCH_COLUMN);
                $missing_cols = array_values(array_diff($meta['expected_cols'], $actual_cols));
            }
        } catch (Exception $e) {
            $exists = false;
        }

        if (!$meta['is_core']) {
            if ($exists && empty($missing_cols)) {
                $ready_custom_tables++;
            } else {
                $missing_custom_tables++;
            }
        }

        $table_statuses[$tbl_name] = array_merge($meta, [
            'exists'       => $exists,
            'row_count'    => $row_count,
            'actual_cols'  => $actual_cols,
            'missing_cols' => $missing_cols,
            'engine'       => $engine,
            'collation'    => $collation,
        ]);
    }
}

$all_ready = ($conn_state['connected'] && $ready_custom_tables === $total_custom_tables && !empty($table_statuses['mdl_user']['exists']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table &amp; Connection Initialization (isetting) &bull; Moodle Registration Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .isetting-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 1.15rem;
            margin-bottom: 2rem;
        }
        .stat-box {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 1.35rem 1.5rem;
            box-shadow: var(--shadow-subtle);
        }
        .stat-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 0.35rem;
        }
        .stat-value {
            font-size: 1.65rem;
            font-weight: 800;
            color: var(--text-primary);
        }
        .stat-sub {
            font-size: 0.82rem;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }
        .panel-card {
            background: var(--surface-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-card);
        }
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }
        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.85rem;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .chip-ok {
            background: #f1f8e9;
            color: #33691E;
            border: 1px solid #8BC34A;
        }
        .chip-missing {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .chip-warn {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .action-btn-group {
            display: inline-flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .btn-init-all {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            background: #6C006D;
            color: #ffffff;
            border: 2px solid #4F0050;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(108, 0, 109, 0.25);
            transition: all 0.18s ease;
        }
        .btn-init-all:hover {
            background: #4F0050;
            transform: translateY(-1px);
        }
        .btn-accent-sm {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #8BC34A;
            color: #1a2e05;
            border: 1px solid #689F38;
            padding: 0.45rem 0.9rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-accent-sm:hover {
            background: #689F38;
            color: #ffffff;
        }
        .btn-purple-sm {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #6C006D;
            color: #ffffff;
            border: 1px solid #4F0050;
            padding: 0.45rem 0.9rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-purple-sm:hover {
            background: #4F0050;
        }
        .btn-outline-sm {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #ffffff;
            color: var(--text-primary);
            border: 1px solid var(--border-color);
            padding: 0.45rem 0.85rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-outline-sm:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        .col-pill {
            display: inline-block;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-family: Consolas, monospace;
            font-size: 0.72rem;
            padding: 1px 6px;
            border-radius: 4px;
            margin: 2px 2px 2px 0;
        }
        .col-pill.missing {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <header class="navbar">
        <a href="../index.php" class="brand">
            <div class="brand-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div class="brand-title">Moodle<span>Portal</span> <small style="font-size: 0.75rem; color: var(--primary); font-weight: 700; text-transform: uppercase; margin-left: 5px;">iSetting</small></div>
        </a>

        <div class="nav-links">
            <a href="../index.php" class="nav-link">Registration Form</a>
            <a href="../directory.php" class="nav-link">Member Directory</a>
            <a href="../diagnostics.php" class="nav-link">System Doctor</a>
            <a href="index.php" class="nav-btn primary">Admin Dashboard</a>
        </div>
    </header>

    <main class="container" style="max-width: 1180px;">

        <!-- Page Hero Header -->
        <div class="hero-header" style="text-align: left; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1.25rem; margin-bottom: 2rem;">
            <div>
                <div class="badge">Migration &amp; Table Initialization Utility</div>
                <h1 class="hero-title" style="margin-bottom: 0.35rem;">Database &amp; Table Setup (`isetting.php`)</h1>
                <p class="hero-subtitle" style="margin: 0;">
                    Ported this folder to a new Moodle server? Check live database connectivity, detect if all necessary tables exist, and initialize or repair them with a single click.
                </p>
            </div>

            <!-- One-Click Master Button to Initialize All Necessary Tables -->
            <?php if ($conn_state['connected']): ?>
                <form action="isetting.php" method="POST" style="margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                    <input type="hidden" name="action" value="init_all_tables">
                    <button type="submit" class="btn-init-all">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8BC34A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                        <span><?= $all_ready ? 'Re-Verify &amp; Sync All Necessary Tables' : 'Initialize / Create All Necessary Tables Now' ?></span>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Feedback Alerts -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <div><strong>Error:</strong> <?= htmlspecialchars($error_msg) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success" role="alert">
                <div class="alert-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div>
                    <strong><?= htmlspecialchars($success_msg) ?></strong>
                    <?php if (!empty($action_logs)): ?>
                        <ul style="margin-top: 0.5rem; padding-left: 1.25rem; font-size: 0.875rem;">
                            <?php foreach ($action_logs as $log): ?>
                                <li><?= htmlspecialchars($log) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Top Status Overview Cards -->
        <div class="isetting-grid">
            <div class="stat-box">
                <div class="stat-label">Database Connection</div>
                <div class="stat-value" style="color: <?= $conn_state['connected'] ? '#33691E' : '#dc2626' ?>;">
                    <?= $conn_state['connected'] ? 'Connected ✓' : 'Offline ✗' ?>
                </div>
                <div class="stat-sub">
                    <?= $conn_state['connected']
                        ? 'MariaDB/MySQL ' . htmlspecialchars($conn_state['version']) . ' (' . $conn_state['latency_ms'] . ' ms)'
                        : 'Check DB credentials below' ?>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-label">Target Moodle Database</div>
                <div class="stat-value" style="font-size: 1.35rem; font-family: Consolas, monospace; color: var(--primary);">
                    <?= htmlspecialchars($db_config['dbname']) ?>
                </div>
                <div class="stat-sub">
                    Host: <code><?= htmlspecialchars($db_config['host']) ?>:<?= (int)$db_config['port'] ?></code> &bull; Prefix: <code><?= htmlspecialchars($db_config['prefix']) ?></code>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-label">Custom Portal Tables</div>
                <div class="stat-value" style="color: <?= $ready_custom_tables === $total_custom_tables ? '#33691E' : '#d97706' ?>;">
                    <?= $ready_custom_tables ?> / <?= $total_custom_tables ?> Ready
                </div>
                <div class="stat-sub">
                    <?= $missing_custom_tables === 0
                        ? 'All 4 custom tables exist in DB'
                        : "{$missing_custom_tables} table(s) need creation" ?>
                </div>
            </div>

            <div class="stat-box">
                <div class="stat-label">Moodle Core (`mdl_user`)</div>
                <div class="stat-value" style="color: <?= !empty($table_statuses['mdl_user']['exists']) ? '#33691E' : '#dc2626' ?>;">
                    <?= !empty($table_statuses['mdl_user']['exists'])
                        ? number_format($table_statuses['mdl_user']['row_count']) . ' Users'
                        : 'Not Found ✗' ?>
                </div>
                <div class="stat-sub">
                    <?= !empty($detected_moodle_dir) ? 'Moodle config auto-detected' : 'Using fallback DB config' ?>
                </div>
            </div>
        </div>

        <!-- ================================================================== -->
        <!-- SECTION 1: Necessary Tables Detection & One-Click Initialization   -->
        <!-- ================================================================== -->
        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.25rem;">
                        1. Necessary Database Tables Status &amp; Initialization
                    </h2>
                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin: 0;">
                        Real-time inspection of `<?= htmlspecialchars($db_config['dbname']) ?>`. Click <strong>Create Table</strong> or <strong>Seed Default Data</strong> on any row, or use the master button to initialize all at once.
                    </p>
                </div>
                <div>
                    <?php if ($all_ready): ?>
                        <span class="status-chip chip-ok">
                            <span style="width:8px; height:8px; border-radius:50%; background:#689F38;"></span>
                            All 5 Necessary Tables Verified &amp; Active
                        </span>
                    <?php else: ?>
                        <span class="status-chip chip-warn">
                            Action Needed: Initialize Missing Tables
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$conn_state['connected']): ?>
                <div class="alert alert-danger" style="margin-bottom: 0;">
                    <div>
                        <strong>Database Connection Failed:</strong> <?= htmlspecialchars($conn_state['error']) ?><br>
                        Please use <strong>Section 2</strong> below to configure the database host, port, database name, and user for this Moodle server.
                    </div>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Table Name &amp; Purpose</th>
                                <th>Connection / Schema Status</th>
                                <th>Verified Columns</th>
                                <th>Records Count</th>
                                <th style="text-align: right;">Initialize / Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($table_statuses as $tbl_name => $st): ?>
                                <tr>
                                    <td style="min-width: 240px;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <code style="font-size: 0.95rem; font-weight: 800; color: var(--primary); background: #faf2fa; padding: 2px 8px; border-radius: 6px; border: 1px solid #e5c3e6;">
                                                <?= htmlspecialchars($tbl_name) ?>
                                            </code>
                                            <?php if ($st['is_core']): ?>
                                                <span class="id-badge" style="font-size: 0.7rem;">Moodle Core</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-weight: 700; color: var(--text-primary); margin-top: 0.35rem; font-size: 0.9rem;">
                                            <?= htmlspecialchars($st['title']) ?>
                                        </div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);">
                                            <?= htmlspecialchars($st['role']) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <?php if ($st['exists'] && empty($st['missing_cols'])): ?>
                                            <span class="status-chip chip-ok">✓ Created &amp; Connected</span>
                                            <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.3rem;">
                                                Engine: <?= htmlspecialchars($st['engine']) ?>
                                            </div>
                                        <?php elseif ($st['exists'] && !empty($st['missing_cols'])): ?>
                                            <span class="status-chip chip-warn">⚠ Incomplete Columns</span>
                                        <?php else: ?>
                                            <span class="status-chip chip-missing">✗ Not Created Yet</span>
                                            <div style="font-size: 0.75rem; color: #dc2626; margin-top: 0.3rem;">
                                                Click button to create table &rarr;
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td style="max-width: 310px;">
                                        <?php if ($st['exists']): ?>
                                            <?php foreach ($st['expected_cols'] as $col): ?>
                                                <?php $is_missing = in_array($col, $st['missing_cols'], true); ?>
                                                <span class="col-pill <?= $is_missing ? 'missing' : '' ?>">
                                                    <?= $is_missing ? '✗ ' : '✓ ' ?><?= htmlspecialchars($col) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">
                                                Requires <?= count($st['expected_cols']) ?> columns (`<?= implode('`, `', array_slice($st['expected_cols'], 0, 4)) ?>`, ...)
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($st['exists']): ?>
                                            <strong style="font-size: 1.05rem; color: var(--text-primary);"><?= number_format($st['row_count']) ?></strong>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">rows</span>
                                            <?php if ($st['can_seed'] && $st['row_count'] === 0): ?>
                                                <div style="font-size: 0.75rem; color: #d97706; font-weight: 600;">Empty (Needs seed)</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted);">&mdash;</span>
                                        <?php endif; ?>
                                    </td>

                                    <td style="text-align: right; min-width: 210px;">
                                        <?php if ($st['is_core']): ?>
                                            <?php if ($st['exists']): ?>
                                                <span class="status-chip chip-ok" style="font-size: 0.75rem;">Moodle Core Verified</span>
                                            <?php else: ?>
                                                <span class="status-chip chip-missing" style="font-size: 0.75rem;">Install Moodle First</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="action-btn-group">
                                                <?php if (!$st['exists']): ?>
                                                    <!-- Button to Create Missing Table (+ Seed if applicable) -->
                                                    <form action="isetting.php" method="POST" style="margin: 0;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                        <input type="hidden" name="action" value="create_single_table">
                                                        <input type="hidden" name="table_name" value="<?= htmlspecialchars($tbl_name) ?>">
                                                        <input type="hidden" name="with_seed" value="1">
                                                        <button type="submit" class="btn-accent-sm">
                                                            + Create &amp; Initialize Table
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <!-- Table exists: Offer Seed button if applicable + Re-Verify button -->
                                                    <?php if ($st['can_seed']): ?>
                                                        <form action="isetting.php" method="POST" style="margin: 0;">
                                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                            <input type="hidden" name="action" value="seed_single_table">
                                                            <input type="hidden" name="table_name" value="<?= htmlspecialchars($tbl_name) ?>">
                                                            <button type="submit" class="<?= $st['row_count'] === 0 ? 'btn-accent-sm' : 'btn-outline-sm' ?>" title="Insert default starter records if missing">
                                                                <?= $st['row_count'] === 0 ? '+ ' . htmlspecialchars($st['seed_label']) : 'Re-Seed Defaults' ?>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <form action="isetting.php" method="POST" style="margin: 0;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                        <input type="hidden" name="action" value="create_single_table">
                                                        <input type="hidden" name="table_name" value="<?= htmlspecialchars($tbl_name) ?>">
                                                        <button type="submit" class="btn-outline-sm" title="Run CREATE TABLE IF NOT EXISTS verification">
                                                            ✓ Verify
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- ================================================================== -->
        <!-- SECTION 2: Moodle Location Discovery & Custom DB Connection Setup  -->
        <!-- ================================================================== -->
        <div class="panel-card">
            <div class="panel-header">
                <div>
                    <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-primary); margin-bottom: 0.25rem;">
                        2. Target Moodle Server Discovery &amp; Connection Override
                    </h2>
                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin: 0;">
                        When you copy the <code>register/</code> folder to another Moodle server, it scans for Moodle's <code>config.php</code> automatically. If your new server uses custom DB settings, test and save them below.
                    </p>
                </div>
                <div>
                    <?php if (file_exists(__DIR__ . '/../config.local.php')): ?>
                        <span class="status-chip chip-warn">Using Custom Override (`config.local.php`)</span>
                    <?php elseif (!empty($detected_moodle_dir)): ?>
                        <span class="status-chip chip-ok">Auto-Detected Moodle `config.php`</span>
                    <?php else: ?>
                        <span class="status-chip chip-warn">Using Default Fallback Credentials</span>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 2rem;">
                <!-- 2A: Scanned Moodle Paths -->
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem; color: var(--text-primary);">
                        Auto-Scanned Moodle `config.php` Locations
                    </h3>
                    <div style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1rem; max-height: 290px; overflow-y: auto;">
                        <?php foreach ($searched_paths as $path => $found): ?>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.45rem 0; border-bottom: 1px dashed #e2e8f0; font-size: 0.82rem; font-family: Consolas, monospace;">
                                <span style="word-break: break-all;"><?= htmlspecialchars($path) ?>/config.php</span>
                                <?php if ($found): ?>
                                    <span class="status-chip chip-ok" style="padding: 1px 8px; font-size: 0.7rem;">FOUND ✓</span>
                                <?php else: ?>
                                    <span style="color: var(--text-light); font-size: 0.72rem;">Not here</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 1rem; font-size: 0.85rem; color: var(--text-secondary);">
                        <strong>Active Moodle Root:</strong> <code><?= htmlspecialchars(MOODLE_DIR) ?></code>
                    </div>
                </div>

                <!-- 2B: Interactive Connection Tester & config.local.php Generator -->
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem; color: var(--text-primary);">
                        Test &amp; Save Database Connection (`config.local.php`)
                    </h3>
                    <form action="isetting.php" method="POST" style="background: #f8fafc; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                        <input type="hidden" name="action" value="save_db_override">

                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Database Host</label>
                                <input type="text" name="db_host" class="no-icon" value="<?= htmlspecialchars($db_config['host']) ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                            </div>
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Port (3306 / 3307)</label>
                                <input type="number" name="db_port" class="no-icon" value="<?= (int)$db_config['port'] ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Moodle Database Name</label>
                                <input type="text" name="db_name" class="no-icon" value="<?= htmlspecialchars($db_config['dbname']) ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                            </div>
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Table Prefix</label>
                                <input type="text" name="db_prefix" class="no-icon" value="<?= htmlspecialchars($db_config['prefix']) ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1rem;">
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Database Username</label>
                                <input type="text" name="db_user" class="no-icon" value="<?= htmlspecialchars($db_config['user']) ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;" required>
                            </div>
                            <div class="form-group">
                                <label style="font-size: 0.8rem;">Database Password</label>
                                <input type="password" name="db_pass" class="no-icon" value="<?= htmlspecialchars($db_config['pass']) ?>" style="padding: 0.55rem 0.75rem; font-size: 0.85rem;">
                            </div>
                        </div>

                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <button type="submit" class="btn-purple-sm" style="padding: 0.6rem 1.15rem; font-size: 0.85rem;">
                                Test &amp; Save Connection
                            </button>
                        </div>
                    </form>

                    <?php if (file_exists(__DIR__ . '/../config.local.php')): ?>
                        <form action="isetting.php" method="POST" style="margin-top: 0.65rem;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                            <input type="hidden" name="action" value="remove_db_override">
                            <button type="submit" class="btn-outline-sm" style="color: #dc2626; border-color: #fecaca;">
                                Remove `config.local.php` Override (Use Auto-Detection)
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Migration &amp; Table Initialization (`isetting.php`)</p>
    </footer>

</body>
</html>

