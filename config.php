<?php
/**
 * Custom Registration Configuration & Database Connector
 * Integrates directly with Bitnami Moodle 4.1.0 (MariaDB)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -------------------------------------------------------------
// 1. Moodle Database & Portal Settings
// -------------------------------------------------------------
// -------------------------------------------------------------
// 1. Cross-Platform Moodle Path Discovery (Linux & Windows)
// -------------------------------------------------------------
define('MOODLE_LOGIN_URL', '/moodle/login/index.php');
define('MOODLE_HOME_URL', '/moodle/');

// Default Admin Credentials (First-run seeding)
define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'AdminPassword2026!');
define('DEFAULT_ADMIN_EMAIL', 'admin@localhost.local');

// Candidate locations to search for Moodle's root directory across platforms
$moodle_candidate_dirs = [
    // 1. Environment variable if set
    getenv('MOODLE_DIR') ?: '',
    // 2. Parent directory (e.g. /var/www/html/moodle/register -> /var/www/html/moodle)
    dirname(__DIR__),
    // 3. Grandparent directory
    dirname(dirname(__DIR__)),
    // 4. Linux standard locations
    '/var/www/html/moodle',
    '/var/www/moodle',
    '/var/www/html',
    '/opt/bitnami/moodle',
    '/opt/bitnami/moodle/htdocs',
    '/usr/share/moodle',
    // 5. Windows standard locations
    'C:/moodle-4.1.0-0/apps/moodle/htdocs',
	'C:/Bitnami/moodle-4.1.0-0/apps/moodle/htdocs',
    'C:/Bitnami/moodle/apps/moodle/htdocs',
    'C:/xampp/htdocs/moodle',
    'D:/moodle-4.1.0-0/apps/moodle/htdocs'
];

$detected_moodle_dir = null;
$searched_paths = [];

foreach ($moodle_candidate_dirs as $dir) {
    if (empty($dir)) continue;
    $normalized = rtrim(str_replace('\\', '/', $dir), '/');
    $searched_paths[$normalized] = false;
    if (file_exists($normalized . '/config.php')) {
        $detected_moodle_dir = $normalized;
        $searched_paths[$normalized] = true;
        break;
    }
}

define('MOODLE_DIR', $detected_moodle_dir ?: 'C:/moodle-4.1.0-0/apps/moodle/htdocs');

// Default database fallback configuration
$db_config = [
    'host'    => '127.0.0.1',
    'port'    => (PHP_OS_FAMILY === 'Windows' ? 3307 : 3306),
    'dbname'  => 'bitnami_moodle',
    'user'    => 'bn_moodle',
    'pass'    => 'd4d050b64e',
    'prefix'  => 'mdl_',
    'charset' => 'utf8mb4'
];

// 1A. Optional local override file (config.local.php) - highest precedence for custom servers
$local_config_file = __DIR__ . '/config.local.php';
if (file_exists($local_config_file)) {
    $custom_cfg = include $local_config_file;
    if (is_array($custom_cfg)) {
        $db_config = array_merge($db_config, $custom_cfg);
    }
} elseif ($detected_moodle_dir && file_exists($detected_moodle_dir . '/config.php')) {
    // 1B. Dynamic parsing from Moodle's config.php
    $content = @file_get_contents($detected_moodle_dir . '/config.php');
    if ($content) {
        if (preg_match('/\$CFG->dbhost\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $m)) {
            $host_val = $m[1];
            if (strpos($host_val, ':') !== false) {
                list($h, $p) = explode(':', $host_val, 2);
                $db_config['host'] = $h;
                if (is_numeric($p)) $db_config['port'] = (int)$p;
            } else {
                $db_config['host'] = $host_val;
            }
        }
        if (preg_match('/\$CFG->dbname\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $m)) {
            $db_config['dbname'] = $m[1];
        }
        if (preg_match('/\$CFG->dbuser\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $m)) {
            $db_config['user'] = $m[1];
        }
        if (preg_match('/\$CFG->dbpass\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $m)) {
            $db_config['pass'] = $m[1];
        }
        if (preg_match('/\$CFG->prefix\s*=\s*[\'"]([^\'"]+)[\'"]/', $content, $m)) {
            $db_config['prefix'] = $m[1];
        }
        if (preg_match('/[\'"]dbport[\'"]\s*=>\s*([0-9]+)/', $content, $m)) {
            $db_config['port'] = (int)$m[1];
        }
    }
}

/**
 * Returns PDO Database Connection with intelligent Error Help
 */
function get_db() {
    global $db_config, $searched_paths, $detected_moodle_dir;
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db_config['host'],
            $db_config['port'],
            $db_config['dbname'],
            $db_config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], $options);
            ensure_tables_and_seed_admin($pdo);
        } catch (PDOException $e) {
            render_database_error_help($e, $db_config, $searched_paths, $detected_moodle_dir);
            exit;
        }
    }

    return $pdo;
}

/**
 * Intelligent Error Help Mechanism
 * Renders a full interactive diagnostics & guidance screen for any server (Linux & Windows)
 */
function render_database_error_help($exception, $db_config, $searched_paths, $detected_moodle_dir) {
    $os = PHP_OS_FAMILY;
    $php_ver = PHP_VERSION;
    $err_msg = $exception->getMessage();
    $err_code = $exception->getCode();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Connection & Setup Assistant &bull; Moodle Registration Portal</title>
        <style>
            :root {
                --primary: #4f46e5;
                --primary-light: #6366f1;
                --danger: #dc2626;
                --warning: #d97706;
                --bg: #f8fafc;
                --card-bg: #ffffff;
                --text: #0f172a;
                --muted: #64748b;
                --border: #e2e8f0;
                --code-bg: #0f172a;
                --code-text: #38bdf8;
            }
            * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
            body { background: var(--bg); color: var(--text); padding: 2.5rem 1.5rem; line-height: 1.6; }
            .container { max-width: 980px; margin: 0 auto; }
            .error-card { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 10px 30px rgba(0,0,0,0.06); overflow: hidden; }
            .header { background: #fef2f2; border-bottom: 1px solid #fee2e2; padding: 2rem 2.5rem; display: flex; align-items: flex-start; gap: 1.25rem; }
            .header-icon { background: #fee2e2; color: var(--danger); width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
            .badge { display: inline-block; background: #fee2e2; color: #991b1b; padding: 2px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.5rem; }
            .title { font-size: 1.5rem; font-weight: 800; color: #991b1b; }
            .body { padding: 2.5rem; }
            .alert-box { background: #fff1f2; border: 1px solid #fecdd3; border-radius: 8px; padding: 1.25rem; color: #9f1239; margin-bottom: 2rem; font-family: Consolas, monospace; font-size: 0.9rem; word-break: break-all; }
            .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
            .panel { background: #f8fafc; border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; }
            .panel-title { font-size: 0.85rem; font-weight: 700; color: var(--muted); text-transform: uppercase; margin-bottom: 0.75rem; display: flex; justify-content: space-between; }
            .kv { display: flex; justify-content: space-between; padding: 0.35rem 0; font-size: 0.875rem; border-bottom: 1px dashed #e2e8f0; }
            .kv:last-child { border-bottom: none; }
            .path-list { font-size: 0.8rem; font-family: monospace; list-style: none; }
            .path-item { padding: 0.35rem 0; display: flex; align-items: center; gap: 0.5rem; word-break: break-all; }
            .tag { padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: 700; }
            .tag-success { background: #dcfce7; color: #166534; }
            .tag-fail { background: #fee2e2; color: #991b1b; }
            .guide-section { margin-top: 2rem; border-top: 1px solid var(--border); padding-top: 2rem; }
            .guide-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem; color: var(--text); }
            .code-block { background: var(--code-bg); color: var(--code-text); padding: 1rem 1.25rem; border-radius: 8px; font-family: Consolas, monospace; font-size: 0.85rem; overflow-x: auto; margin: 0.75rem 0; line-height: 1.5; }
            .actions { display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 2rem; }
            .btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 8px; font-size: 0.95rem; font-weight: 700; text-decoration: none; cursor: pointer; transition: 0.2s; }
            .btn-primary { background: var(--primary); color: #fff; border: none; }
            .btn-primary:hover { background: var(--primary-light); }
            .btn-outline { background: #fff; color: var(--text); border: 1px solid var(--border); }
            .btn-outline:hover { background: #f1f5f9; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="error-card">
                <div class="header">
                    <div class="header-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <div>
                        <div class="badge">Connection Diagnostics & Error Help</div>
                        <h1 class="title">Database Connection Failed</h1>
                        <p style="color: #7f1d1d; font-size: 0.95rem; margin-top: 0.25rem;">
                            The custom registration application could not connect to your MariaDB/MySQL database.
                        </p>
                    </div>
                </div>

                <div class="body">
                    <div class="alert-box">
                        <strong>Error (Code <?= htmlspecialchars($err_code) ?>):</strong><br>
                        <?= htmlspecialchars($err_msg) ?>
                    </div>

                    <div class="grid">
                        <!-- Server Environment -->
                        <div class="panel">
                            <div class="panel-title">Server Environment</div>
                            <div class="kv"><span>Host Operating System</span><strong><?= htmlspecialchars($os) ?></strong></div>
                            <div class="kv"><span>PHP Version</span><strong><?= htmlspecialchars($php_ver) ?></strong></div>
                            <div class="kv"><span>Moodle Root Status</span><strong><?= $detected_moodle_dir ? 'Auto-Detected' : 'Not Found (Using Fallback)' ?></strong></div>
                            <div class="kv"><span>PDO MySQL Extension</span><strong><?= extension_loaded('pdo_mysql') ? 'Enabled ✓' : 'Missing ✗' ?></strong></div>
                        </div>

                        <!-- Attempted Database Target -->
                        <div class="panel">
                            <div class="panel-title">Connection Parameters Used</div>
                            <div class="kv"><span>Database Host</span><code><?= htmlspecialchars($db_config['host']) ?></code></div>
                            <div class="kv"><span>Database Port</span><code><?= htmlspecialchars($db_config['port']) ?></code></div>
                            <div class="kv"><span>Database Name</span><code><?= htmlspecialchars($db_config['dbname']) ?></code></div>
                            <div class="kv"><span>Database User</span><code><?= htmlspecialchars($db_config['user']) ?></code></div>
                            <div class="kv"><span>Table Prefix</span><code><?= htmlspecialchars($db_config['prefix']) ?></code></div>
                        </div>
                    </div>

                    <!-- Moodle Paths Checked -->
                    <div class="panel" style="margin-bottom: 2rem;">
                        <div class="panel-title">Scanned Moodle Configuration Locations</div>
                        <ul class="path-list">
                            <?php foreach ($searched_paths as $p => $found): ?>
                                <li class="path-item">
                                    <span class="tag <?= $found ? 'tag-success' : 'tag-fail' ?>"><?= $found ? 'FOUND' : 'MISSING' ?></span>
                                    <span><?= htmlspecialchars($p) ?>/config.php</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Step-by-Step Resolution Guides -->
                    <div class="guide-section">
                        <h2 class="guide-title">How to Fix This on Your Server:</h2>

                        <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary); margin: 1rem 0 0.5rem 0;">Option 1: Quick Custom Config (Recommended for Linux & Any Server)</h3>
                        <p style="font-size: 0.9rem; color: var(--muted);">
                            Create a file named <code>config.local.php</code> in this <code>register/</code> directory to specify your database credentials directly:
                        </p>
                        <div class="code-block">&lt;?php
// <?= htmlspecialchars(__DIR__) ?>/config.local.php
return [
    'host'   =&gt; '127.0.0.1',  // Or 'localhost' / socket
    'port'   =&gt; <?= $os === 'Linux' ? '3306' : '3307' ?>,        // Standard port: 3306 on Linux, 3307 on Bitnami Windows
    'dbname' =&gt; 'bitnami_moodle', // Your Moodle database name
    'user'   =&gt; 'bn_moodle',       // Your MySQL username
    'pass'   =&gt; 'your_password',   // Your MySQL password
    'prefix' =&gt; 'mdl_'
];</div>

                        <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary); margin: 1.5rem 0 0.5rem 0;">Option 2: Linux Permissions & Service Verification</h3>
                        <p style="font-size: 0.9rem; color: var(--muted);">If running on a Linux server (Ubuntu/Debian/CentOS/Bitnami):</p>
                        <div class="code-block"># 1. Ensure MariaDB/MySQL is running:
sudo systemctl status mariadb  # or: sudo systemctl status mysql

# 2. Grant web server directory ownership:
sudo chown -R www-data:www-data <?= htmlspecialchars(str_replace('\\', '/', __DIR__)) ?>/
sudo chmod -R 755 <?= htmlspecialchars(str_replace('\\', '/', __DIR__)) ?>/

# 3. If database tables are not yet imported, run schema.sql:
mysql -u <?= htmlspecialchars($db_config['user']) ?> -p <?= htmlspecialchars($db_config['dbname']) ?> &lt; <?= htmlspecialchars(str_replace('\\', '/', __DIR__)) ?>/schema.sql</div>

                        <h3 style="font-size: 1rem; font-weight: 700; color: var(--primary); margin: 1.5rem 0 0.5rem 0;">Option 3: Windows Bitnami Verification</h3>
                        <p style="font-size: 0.9rem; color: var(--muted);">If running on Windows Bitnami Moodle:</p>
                        <div class="code-block"># Verify the MariaDB service is running on port 3307:
netstat -ano | findstr 3307</div>
                    </div>

                    <div class="actions">
                        <a href="" class="btn btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="1 4 1 10 7 10"></polyline>
                                <polyline points="23 20 23 14 17 14"></polyline>
                                <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"></path>
                            </svg>
                            <span>Retry Connection</span>
                        </a>
                        <a href="diagnostics.php" class="btn btn-outline">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            <span>Run System Diagnostics (Doctor)</span>
                        </a>
                        <a href="schema.sql" download class="btn btn-outline">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <span>Download schema.sql</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}

/**
 * Ensure reg_admins & mdl_user_credentials tables exist and seed first admin
 */
function ensure_tables_and_seed_admin($pdo) {
    // 1. Create reg_admins table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reg_admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            fullname VARCHAR(150) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            status ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'pending',
            is_super TINYINT(1) NOT NULL DEFAULT 0,
            approved_by INT NULL,
            timecreated BIGINT NOT NULL,
            timemodified BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2. Create mdl_user_credentials table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS mdl_user_credentials (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT NOT NULL,
            idnumber VARCHAR(255) NOT NULL,
            username VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            plain_password VARCHAR(255) NOT NULL,
            timecreated BIGINT NOT NULL,
            INDEX (user_id),
            INDEX (idnumber),
            INDEX (username),
            FOREIGN KEY (user_id) REFERENCES mdl_user(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 3. Create reg_institutions table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reg_institutions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) NOT NULL UNIQUE,
            timecreated BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 4. Create reg_departments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reg_departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            code VARCHAR(50) NOT NULL UNIQUE,
            timecreated BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 4B. Create reg_settings table for portal & login display settings
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reg_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NOT NULL,
            timemodified BIGINT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $stmt_set = $pdo->prepare("INSERT IGNORE INTO reg_settings (setting_key, setting_value, timemodified) VALUES ('show_default_admin_login', '1', :now), ('show_isetting_login_link', '1', :now2)");
    $now_set = time();
    $stmt_set->execute([':now' => $now_set, ':now2' => $now_set]);

    // 5. Seed default first admin if no admins exist
    $stmt = $pdo->query("SELECT COUNT(*) AS total FROM reg_admins");
    $count = (int)$stmt->fetchColumn();

    if ($count === 0) {
        $now = time();
        $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_BCRYPT);
        $insert = $pdo->prepare("
            INSERT INTO reg_admins 
            (username, fullname, email, password, status, is_super, timecreated, timemodified)
            VALUES 
            (:username, :fullname, :email, :password, 'active', 1, :timecreated, :timemodified)
        ");
        $insert->execute([
            ':username'     => DEFAULT_ADMIN_USER,
            ':fullname'     => 'System Administrator',
            ':email'        => DEFAULT_ADMIN_EMAIL,
            ':password'     => $hash,
            ':timecreated'  => $now,
            ':timemodified' => $now
        ]);
    }

    // 6. Seed starter institutions if empty
    $inst_count = (int)$pdo->query("SELECT COUNT(*) FROM reg_institutions")->fetchColumn();
    if ($inst_count === 0) {
        $now = time();
        $stmt = $pdo->prepare("INSERT INTO reg_institutions (name, code, timecreated) VALUES (:name, :code, :timecreated)");
        $starter_insts = [
            ['College of Health Sciences', 'CHS'],
            ['College of Science & Technology', 'CST'],
            ['College of Humanities & Social Sciences', 'CHSS'],
            ['Faculty of Engineering', 'FENG'],
            ['School of Business & Economics', 'SBE']
        ];
        foreach ($starter_insts as $item) {
            $stmt->execute([':name' => $item[0], ':code' => $item[1], ':timecreated' => $now]);
        }
    }

    // 7. Seed starter departments if empty
    $dept_count = (int)$pdo->query("SELECT COUNT(*) FROM reg_departments")->fetchColumn();
    if ($dept_count === 0) {
        $now = time();
        $stmt = $pdo->prepare("INSERT INTO reg_departments (name, code, timecreated) VALUES (:name, :code, :timecreated)");
        $starter_depts = [
            ['Department of Nursing', 'NUR'],
            ['Department of Computer Science', 'CSC'],
            ['Department of Biochemistry', 'BCH'],
            ['Department of Electrical Engineering', 'EEE'],
            ['Department of Business Administration', 'BUS'],
            ['Department of Mechanical Engineering', 'MEE'],
            ['Department of Accounting', 'ACC']
        ];
        foreach ($starter_depts as $item) {
            $stmt->execute([':name' => $item[0], ':code' => $item[1], ':timecreated' => $now]);
        }
    }
}

/**
 * CSRF Protection
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Clean and sanitize string input
 */
function clean_input($val) {
    if ($val === null) return '';
    return trim((string)$val);
}

/**
 * Check if username already exists in mdl_user
 */
function is_username_taken($username, $mnethostid = 1) {
    $db = get_db();
    $stmt = $db->prepare("SELECT id FROM mdl_user WHERE username = :username AND mnethostid = :mnethostid AND deleted = 0 LIMIT 1");
    $stmt->execute([
        ':username'   => strtolower(trim($username)),
        ':mnethostid' => $mnethostid
    ]);
    return (bool)$stmt->fetch();
}

/**
 * Check if email already exists in mdl_user
 */
function is_email_taken($email, $mnethostid = 1) {
    $db = get_db();
    $stmt = $db->prepare("SELECT id FROM mdl_user WHERE email = :email AND mnethostid = :mnethostid AND deleted = 0 LIMIT 1");
    $stmt->execute([
        ':email'      => strtolower(trim($email)),
        ':mnethostid' => $mnethostid
    ]);
    return (bool)$stmt->fetch();
}

/**
 * Check if ID Number already exists in mdl_user
 */
function is_idnumber_taken($idnumber) {
    $idnumber = trim($idnumber);
    if ($idnumber === '') return false;

    $db = get_db();
    $stmt = $db->prepare("SELECT id FROM mdl_user WHERE idnumber = :idnumber AND deleted = 0 LIMIT 1");
    $stmt->execute([':idnumber' => $idnumber]);
    return (bool)$stmt->fetch();
}

/**
 * Register user directly into mdl_user AND store plain text password in mdl_user_credentials
 */
function register_moodle_user($data) {
    $db = get_db();
    $now = time();

    // Standard Bcrypt hash compatible with Moodle auth_manual
    $hashed_password = password_hash($data['password'], PASSWORD_BCRYPT);
    $plain_password = $data['password'];

    $sql = "INSERT INTO mdl_user (
        auth, confirmed, policyagreed, deleted, suspended,
        mnethostid, username, password, idnumber,
        firstname, lastname, email, emailstop,
        phone1, phone2, institution, department,
        address, city, country, lang, calendartype,
        theme, timezone, firstaccess, lastaccess,
        lastlogin, currentlogin, lastip, secret,
        picture, description, descriptionformat, mailformat,
        maildigest, maildisplay, autosubscribe, trackforums,
        timecreated, timemodified, trustbitmask
    ) VALUES (
        :auth, :confirmed, :policyagreed, :deleted, :suspended,
        :mnethostid, :username, :password, :idnumber,
        :firstname, :lastname, :email, :emailstop,
        :phone1, :phone2, :institution, :department,
        :address, :city, :country, :lang, :calendartype,
        :theme, :timezone, :firstaccess, :lastaccess,
        :lastlogin, :currentlogin, :lastip, :secret,
        :picture, :description, :descriptionformat, :mailformat,
        :maildigest, :maildisplay, :autosubscribe, :trackforums,
        :timecreated, :timemodified, :trustbitmask
    )";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':auth'              => 'manual',
        ':confirmed'         => 1, // Instantly confirmed and active
        ':policyagreed'      => 0,
        ':deleted'           => 0,
        ':suspended'         => 0,
        ':mnethostid'        => 1, // Local Moodle host
        ':username'          => strtolower(trim($data['username'])),
        ':password'          => $hashed_password,
        ':idnumber'          => trim($data['idnumber']),
        ':firstname'         => trim($data['firstname']),
        ':lastname'          => trim($data['lastname']),
        ':email'             => strtolower(trim($data['email'])),
        ':emailstop'         => 0,
        ':phone1'            => trim($data['phone1'] ?? ''),
        ':phone2'            => '',
        ':institution'       => trim($data['institution']),
        ':department'        => trim($data['department']),
        ':address'           => trim($data['address'] ?? ''),
        ':city'              => trim($data['city'] ?? ''),
        ':country'           => trim($data['country'] ?? ''),
        ':lang'              => 'en',
        ':calendartype'      => 'gregorian',
        ':theme'             => '',
        ':timezone'          => '99',
        ':firstaccess'       => 0,
        ':lastaccess'        => 0,
        ':lastlogin'         => 0,
        ':currentlogin'      => 0,
        ':lastip'            => $_SERVER['REMOTE_ADDR'] ?? '',
        ':secret'            => '',
        ':picture'           => 0,
        ':description'       => null,
        ':descriptionformat' => 1,
        ':mailformat'        => 1,
        ':maildigest'        => 0,
        ':maildisplay'       => 2,
        ':autosubscribe'     => 1,
        ':trackforums'       => 0,
        ':timecreated'       => $now,
        ':timemodified'      => $now,
        ':trustbitmask'      => 0
    ]);

    $new_user_id = (int)$db->lastInsertId();

    // Insert into second table (mdl_user_credentials) with plain text password
    if ($new_user_id > 0) {
        $cred_sql = "INSERT INTO mdl_user_credentials 
            (user_id, idnumber, username, email, plain_password, timecreated) 
            VALUES (:user_id, :idnumber, :username, :email, :plain_password, :timecreated)";
        $cred_stmt = $db->prepare($cred_sql);
        $cred_stmt->execute([
            ':user_id'        => $new_user_id,
            ':idnumber'       => trim($data['idnumber']),
            ':username'       => strtolower(trim($data['username'])),
            ':email'          => strtolower(trim($data['email'])),
            ':plain_password' => $plain_password,
            ':timecreated'    => $now
        ]);
    }

    return $new_user_id;
}

// -------------------------------------------------------------
// 2. Admin Authentication & Approval Functions
// -------------------------------------------------------------

/**
 * Check if admin is currently logged in
 */
function is_admin_logged_in() {
    return !empty($_SESSION['admin_user_id']);
}

/**
 * Retrieve current logged-in admin details
 */
function get_logged_in_admin() {
    if (!is_admin_logged_in()) return null;
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM reg_admins WHERE id = :id AND status = 'active' LIMIT 1");
    $stmt->execute([':id' => $_SESSION['admin_user_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        unset($_SESSION['admin_user_id']);
        return null;
    }
    return $admin;
}

/**
 * Require admin authentication; redirect to login if not authenticated
 */
function require_admin_login($redirect_target = null) {
    if (!is_admin_logged_in()) {
        $target = $redirect_target ?: $_SERVER['REQUEST_URI'];
        $_SESSION['admin_redirect'] = $target;
        header("Location: /register/admin/");
        exit;
    }
}

/**
 * Attempt admin login
 * Returns array: ['success' => bool, 'error' => string]
 */
function admin_authenticate($username_or_email, $password) {
    $db = get_db();
    $identifier = trim($username_or_email);

    $stmt = $db->prepare("SELECT * FROM reg_admins WHERE username = :u OR email = :e LIMIT 1");
    $stmt->execute([':u' => $identifier, ':e' => $identifier]);
    $admin = $stmt->fetch();

    if (!$admin) {
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    if (!password_verify($password, $admin['password'])) {
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    if ($admin['status'] === 'pending') {
        return ['success' => false, 'error' => 'Your admin account is pending approval by an existing administrator.'];
    }

    if ($admin['status'] === 'rejected') {
        return ['success' => false, 'error' => 'This admin account has been deactivated or rejected.'];
    }

    if ($admin['status'] === 'active') {
        $_SESSION['admin_user_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_fullname'] = $admin['fullname'];
        return ['success' => true, 'admin' => $admin];
    }

    return ['success' => false, 'error' => 'Account status unknown.'];
}

/**
 * Register a new admin (created with status = 'pending')
 */
function register_new_admin($fullname, $username, $email, $password) {
    $db = get_db();
    $now = time();

    // Check duplicate username
    $stmt = $db->prepare("SELECT id FROM reg_admins WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => strtolower(trim($username))]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Username already taken by another admin.'];
    }

    // Check duplicate email
    $stmt = $db->prepare("SELECT id FROM reg_admins WHERE email = :e LIMIT 1");
    $stmt->execute([':e' => strtolower(trim($email))]);
    if ($stmt->fetch()) {
        return ['success' => false, 'error' => 'Email address already registered for an admin.'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $insert = $db->prepare("
        INSERT INTO reg_admins 
        (username, fullname, email, password, status, is_super, timecreated, timemodified)
        VALUES 
        (:username, :fullname, :email, :password, 'pending', 0, :timecreated, :timemodified)
    ");
    $insert->execute([
        ':username'     => strtolower(trim($username)),
        ':fullname'     => trim($fullname),
        ':email'        => strtolower(trim($email)),
        ':password'     => $hash,
        ':timecreated'  => $now,
        ':timemodified' => $now
    ]);

    return ['success' => true, 'id' => (int)$db->lastInsertId()];
}

/**
 * Approve a pending admin
 */
function approve_admin($admin_id, $approved_by) {
    $db = get_db();
    $now = time();
    $stmt = $db->prepare("UPDATE reg_admins SET status = 'active', approved_by = :approver, timemodified = :now WHERE id = :id AND status = 'pending'");
    return $stmt->execute([
        ':approver' => $approved_by,
        ':now'      => $now,
        ':id'       => $admin_id
    ]);
}

/**
 * Reject a pending admin
 */
function reject_admin($admin_id) {
    $db = get_db();
    $now = time();
    $stmt = $db->prepare("UPDATE reg_admins SET status = 'rejected', timemodified = :now WHERE id = :id");
    return $stmt->execute([
        ':now' => $now,
        ':id'  => $admin_id
    ]);
}

/**
 * Get a portal setting from reg_settings
 */
function get_portal_setting($key, $default = null) {
    try {
        $db = get_db();
        $stmt = $db->prepare("SELECT setting_value FROM reg_settings WHERE setting_key = :k LIMIT 1");
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Save or update a portal setting in reg_settings
 */
function set_portal_setting($key, $value) {
    $db = get_db();
    $now = time();
    $stmt = $db->prepare("
        INSERT INTO reg_settings (setting_key, setting_value, timemodified)
        VALUES (:k, :v, :now)
        ON DUPLICATE KEY UPDATE setting_value = :v2, timemodified = :now2
    ");
    return $stmt->execute([
        ':k'    => $key,
        ':v'    => (string)$value,
        ':now'  => $now,
        ':v2'   => (string)$value,
        ':now2' => $now
    ]);
}

/**
 * Verify if the provided password matches the Default Admin Password (DEFAULT_ADMIN_PASS)
 * or the active super-admin's current password.
 */
function verify_default_master_password($password_input) {
    if ($password_input === '') {
        return false;
    }
    if (hash_equals(DEFAULT_ADMIN_PASS, $password_input)) {
        return true;
    }
    $db = get_db();
    $stmt = $db->prepare("SELECT password FROM reg_admins WHERE username = :u OR is_super = 1 ORDER BY id ASC");
    $stmt->execute([':u' => DEFAULT_ADMIN_USER]);
    $supers = $stmt->fetchAll();
    foreach ($supers as $s) {
        if (password_verify($password_input, $s['password'])) {
            return true;
        }
    }
    return false;
}

/**
 * Allow a logged-in admin to change their own password
 */
function change_admin_own_password($admin_id, $current_password, $new_password) {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM reg_admins WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => (int)$admin_id]);
    $admin = $stmt->fetch();

    if (!$admin) {
        return ['success' => false, 'error' => 'Administrator account not found.'];
    }

    if (!password_verify($current_password, $admin['password']) && !hash_equals(DEFAULT_ADMIN_PASS, $current_password)) {
        return ['success' => false, 'error' => 'Current password is incorrect.'];
    }

    if (strlen($new_password) < 8) {
        return ['success' => false, 'error' => 'New password must be at least 8 characters long.'];
    }

    $hash = password_hash($new_password, PASSWORD_BCRYPT);
    $upd = $db->prepare("UPDATE reg_admins SET password = :p, timemodified = :now WHERE id = :id");
    $upd->execute([
        ':p'   => $hash,
        ':now' => time(),
        ':id'  => (int)$admin_id
    ]);

    return ['success' => true, 'admin' => $admin];
}

/**
 * Reset or update any admin's password using the Default Admin Password (or Super Admin privilege)
 */
function reset_or_update_admin_password($target_identifier, $default_password_input, $new_password, $by_id = true, $skip_pass_check = false) {
    $db = get_db();

    if (!$skip_pass_check && !verify_default_master_password($default_password_input)) {
        return ['success' => false, 'error' => 'Invalid Default Administrator Password. Authorization failed.'];
    }

    if (strlen($new_password) < 8) {
        return ['success' => false, 'error' => 'The new password must be at least 8 characters long.'];
    }

    if ($by_id) {
        $stmt = $db->prepare("SELECT * FROM reg_admins WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => (int)$target_identifier]);
    } else {
        $identifier = trim((string)$target_identifier);
        $stmt = $db->prepare("SELECT * FROM reg_admins WHERE username = :u OR email = :e LIMIT 1");
        $stmt->execute([':u' => $identifier, ':e' => $identifier]);
    }

    $target_admin = $stmt->fetch();
    if (!$target_admin) {
        return ['success' => false, 'error' => 'Target administrator account not found.'];
    }

    $hash = password_hash($new_password, PASSWORD_BCRYPT);
    $upd = $db->prepare("UPDATE reg_admins SET password = :p, timemodified = :now WHERE id = :id");
    $upd->execute([
        ':p'   => $hash,
        ':now' => time(),
        ':id'  => (int)$target_admin['id']
    ]);

    return ['success' => true, 'admin' => $target_admin];
}

// -------------------------------------------------------------
// 3. Institution & Department Management Helpers
// -------------------------------------------------------------

function get_all_institutions() {
    $db = get_db();
    $stmt = $db->query("SELECT * FROM reg_institutions ORDER BY name ASC");
    return $stmt->fetchAll();
}

function get_all_departments() {
    $db = get_db();
    $stmt = $db->query("SELECT * FROM reg_departments ORDER BY name ASC");
    return $stmt->fetchAll();
}

function add_institution($name, $code) {
    $db = get_db();
    $now = time();
    $name = trim($name);
    $code = strtoupper(trim($code));

    $check = $db->prepare("SELECT id FROM reg_institutions WHERE code = :code LIMIT 1");
    $check->execute([':code' => $code]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => "Institution code '{$code}' already exists."];
    }

    $stmt = $db->prepare("INSERT INTO reg_institutions (name, code, timecreated) VALUES (:name, :code, :timecreated)");
    $stmt->execute([
        ':name'        => $name,
        ':code'        => $code,
        ':timecreated' => $now
    ]);
    return ['success' => true, 'id' => (int)$db->lastInsertId()];
}

function delete_institution($id) {
    $db = get_db();
    $stmt = $db->prepare("DELETE FROM reg_institutions WHERE id = :id");
    return $stmt->execute([':id' => (int)$id]);
}

function update_institution($id, $name, $code) {
    $db = get_db();
    $id = (int)$id;
    $name = trim($name);
    $code = strtoupper(trim($code));

    $curr_stmt = $db->prepare("SELECT * FROM reg_institutions WHERE id = :id LIMIT 1");
    $curr_stmt->execute([':id' => $id]);
    $current = $curr_stmt->fetch();
    if (!$current) {
        return ['success' => false, 'error' => 'Institution record not found.'];
    }

    $check = $db->prepare("SELECT id FROM reg_institutions WHERE code = :code AND id != :id LIMIT 1");
    $check->execute([':code' => $code, ':id' => $id]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => "Institution code '{$code}' is already in use by another institution."];
    }

    $upd = $db->prepare("UPDATE reg_institutions SET name = :name, code = :code WHERE id = :id");
    $upd->execute([
        ':name' => $name,
        ':code' => $code,
        ':id'   => $id
    ]);

    // If the code changed, keep existing Moodle users' institution code in sync
    if (strtoupper($current['code']) !== $code) {
        $sync = $db->prepare("UPDATE mdl_user SET institution = :new_code WHERE institution = :old_code");
        $sync->execute([':new_code' => $code, ':old_code' => $current['code']]);
    }

    return ['success' => true, 'old' => $current];
}

function add_department($name, $code) {
    $db = get_db();
    $now = time();
    $name = trim($name);
    $code = strtoupper(trim($code));

    $check = $db->prepare("SELECT id FROM reg_departments WHERE code = :code LIMIT 1");
    $check->execute([':code' => $code]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => "Department code '{$code}' already exists."];
    }

    $stmt = $db->prepare("INSERT INTO reg_departments (name, code, timecreated) VALUES (:name, :code, :timecreated)");
    $stmt->execute([
        ':name'        => $name,
        ':code'        => $code,
        ':timecreated' => $now
    ]);
    return ['success' => true, 'id' => (int)$db->lastInsertId()];
}

function delete_department($id) {
    $db = get_db();
    $stmt = $db->prepare("DELETE FROM reg_departments WHERE id = :id");
    return $stmt->execute([':id' => (int)$id]);
}

function update_department($id, $name, $code) {
    $db = get_db();
    $id = (int)$id;
    $name = trim($name);
    $code = strtoupper(trim($code));

    $curr_stmt = $db->prepare("SELECT * FROM reg_departments WHERE id = :id LIMIT 1");
    $curr_stmt->execute([':id' => $id]);
    $current = $curr_stmt->fetch();
    if (!$current) {
        return ['success' => false, 'error' => 'Department record not found.'];
    }

    $check = $db->prepare("SELECT id FROM reg_departments WHERE code = :code AND id != :id LIMIT 1");
    $check->execute([':code' => $code, ':id' => $id]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => "Department code '{$code}' is already in use by another department."];
    }

    $upd = $db->prepare("UPDATE reg_departments SET name = :name, code = :code WHERE id = :id");
    $upd->execute([
        ':name' => $name,
        ':code' => $code,
        ':id'   => $id
    ]);

    // If the code changed, keep existing Moodle users' department code in sync
    if (strtoupper($current['code']) !== $code) {
        $sync = $db->prepare("UPDATE mdl_user SET department = :new_code WHERE department = :old_code");
        $sync->execute([':new_code' => $code, ':old_code' => $current['code']]);
    }

    return ['success' => true, 'old' => $current];
}

function get_institution_name_by_code($code) {
    if (empty($code)) return '';
    $db = get_db();
    $stmt = $db->prepare("SELECT name FROM reg_institutions WHERE code = :code LIMIT 1");
    $stmt->execute([':code' => strtoupper(trim($code))]);
    $res = $stmt->fetchColumn();
    return $res ?: $code;
}

function get_department_name_by_code($code) {
    if (empty($code)) return '';
    $db = get_db();
    $stmt = $db->prepare("SELECT name FROM reg_departments WHERE code = :code LIMIT 1");
    $stmt->execute([':code' => strtoupper(trim($code))]);
    $res = $stmt->fetchColumn();
    return $res ?: $code;
}

