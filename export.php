<?php
/**
 * Export & Migration Utility
 * Provides downloadable SQL schema, CSV member directory export,
 * and institution/department data exports.
 */

require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';

// 1. Download schema.sql (Public or Admin, useful during setup on new servers)
if ($action === 'schema') {
    $schema_file = __DIR__ . '/schema.sql';
    if (!file_exists($schema_file)) {
        die("schema.sql file not found.");
    }
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="moodle_registration_schema.sql"');
    header('Content-Length: ' . filesize($schema_file));
    readfile($schema_file);
    exit;
}

// All subsequent data exports require active administrator authentication
$current_admin = get_current_admin();
if (!$current_admin) {
    header('Location: admin/index.php?error=' . urlencode('Please log in as an administrator to export data.'));
    exit;
}

$db = get_db();

// 2. Export Registered Members to CSV (Excel / Sheet compatible)
if ($action === 'members_csv') {
    $filename = 'moodle_members_inventory_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Microsoft Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Headers
    fputcsv($output, [
        'User ID',
        'Last Name / Surname',
        'First Name, Middle Name',
        'Matric / ID Number',
        'Moodle Username',
        'Email Address',
        'Plain Text Password',
        'Institution Name',
        'Institution Code',
        'Department Name',
        'Department Code',
        'Account Status',
        'Registration Date'
    ]);

    $query = "
        SELECT 
            u.id,
            u.lastname,
            u.firstname,
            u.idnumber,
            u.username,
            u.email,
            u.institution,
            u.department,
            u.confirmed,
            u.timecreated,
            c.plain_password
        FROM mdl_user u
        LEFT JOIN mdl_user_credentials c ON u.id = c.user_id
        WHERE u.deleted = 0 AND u.username != 'guest'
        ORDER BY u.timecreated DESC
    ";

    $stmt = $db->query($query);
    while ($row = $stmt->fetch()) {
        $inst_name = get_institution_name_by_code($row['institution']);
        $dept_name = get_department_name_by_code($row['department']);
        $status = $row['confirmed'] == 1 ? 'Active' : 'Pending';
        $reg_date = $row['timecreated'] ? date('Y-m-d H:i:s', $row['timecreated']) : 'N/A';

        fputcsv($output, [
            $row['id'],
            $row['lastname'],
            $row['firstname'],
            $row['idnumber'],
            $row['username'],
            $row['email'],
            $row['plain_password'] ?: 'N/A',
            $inst_name,
            $row['institution'],
            $dept_name,
            $row['department'],
            $status,
            $reg_date
        ]);
    }

    fclose($output);
    exit;
}

// 3. Export Institutions to CSV
if ($action === 'institutions_csv') {
    $filename = 'institutions_list_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['ID', 'Institution Name', 'Code', 'Created Date']);

    $stmt = $db->query("SELECT * FROM reg_institutions ORDER BY name ASC");
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['code'],
            date('Y-m-d H:i:s', $row['timecreated'])
        ]);
    }
    fclose($output);
    exit;
}

// 4. Export Departments to CSV
if ($action === 'departments_csv') {
    $filename = 'departments_list_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, ['ID', 'Department Name', 'Code', 'Created Date']);

    $stmt = $db->query("SELECT * FROM reg_departments ORDER BY name ASC");
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['name'],
            $row['code'],
            date('Y-m-d H:i:s', $row['timecreated'])
        ]);
    }
    fclose($output);
    exit;
}

// Default redirect
header('Location: admin/');
exit;
