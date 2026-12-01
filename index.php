<?php
require_once __DIR__ . '/config.php';

$errors = [];
$success_msg = '';

// Pre-fill values
$form = [
    'lastname'         => '',
    'firstname'        => '',
    'idnumber'         => '',
    'idnumber_confirm' => '',
    'institution'      => '',
    'department'       => '',
    'email'            => '',
    'phone1'           => '',
    'city'             => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "Security session expired. Please refresh and try again.";
    }

    // 2. Collect & clean inputs
    $form['lastname']         = clean_input($_POST['lastname'] ?? '');
    $form['firstname']        = clean_input($_POST['firstname'] ?? '');
    $form['idnumber']         = clean_input($_POST['idnumber'] ?? '');
    $form['idnumber_confirm'] = clean_input($_POST['idnumber_confirm'] ?? '');
    $form['institution']      = clean_input($_POST['institution'] ?? '');
    $form['department']       = clean_input($_POST['department'] ?? '');
    $form['email']            = clean_input($_POST['email'] ?? '');
    $form['phone1']           = clean_input($_POST['phone1'] ?? '');
    $form['city']             = clean_input($_POST['city'] ?? '');
    $password                 = $_POST['password'] ?? '';
    $password_confirm         = $_POST['password_confirm'] ?? '';

    // Automatically assign username from Matric / ID Number
    $username = strtolower(trim($form['idnumber']));

    // 3. Validation checks
    if (empty($form['lastname'])) {
        $errors[] = "Last Name / Surname is required.";
    }
    if (empty($form['firstname'])) {
        $errors[] = "Firstname, Middlname is required.";
    }
    if (empty($form['idnumber'])) {
        $errors[] = "Matric / ID Number is required.";
    }
    if (empty($form['idnumber_confirm'])) {
        $errors[] = "Please confirm your Matric / ID Number.";
    } elseif ($form['idnumber'] !== $form['idnumber_confirm']) {
        $errors[] = "Matric / ID Number confirmation does not match.";
    }
    if (empty($form['institution'])) {
        $errors[] = "Institution / College is required.";
    }
    if (empty($form['department'])) {
        $errors[] = "Department / Unit is required.";
    }
    if (empty($form['email'])) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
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

    // 4. Duplicate checks in mdl_user
    if (empty($errors)) {
        if (is_idnumber_taken($form['idnumber'])) {
            $errors[] = "Matric / ID Number '" . htmlspecialchars($form['idnumber']) . "' is already registered to an existing user.";
        }
        if (is_username_taken($username)) {
            $errors[] = "A user account with username/ID '" . htmlspecialchars($username) . "' already exists in Moodle.";
        }
        if (is_email_taken($form['email'])) {
            $errors[] = "Email address '" . htmlspecialchars($form['email']) . "' is already registered in Moodle.";
        }
    }

    // 5. Insert directly into mdl_user
    if (empty($errors)) {
        try {
            $new_user_data = [
                'firstname'   => $form['firstname'],
                'lastname'    => $form['lastname'],
                'idnumber'    => $form['idnumber'],
                'institution' => $form['institution'],
                'department'  => $form['department'],
                'email'       => $form['email'],
                'username'    => $username, // Auto set to idnumber
                'password'    => $password,
                'phone1'      => $form['phone1'],
                'city'        => $form['city'],
            ];

            $new_user_id = register_moodle_user($new_user_data);

            if ($new_user_id > 0) {
                $_SESSION['registration_success'] = [
                    'id'          => $new_user_id,
                    'firstname'   => $form['firstname'],
                    'lastname'    => $form['lastname'],
                    'idnumber'    => $form['idnumber'],
                    'institution' => $form['institution'],
                    'department'  => $form['department'],
                    'email'       => $form['email'],
                    'username'    => $username
                ];

                header("Location: success.php");
                exit;
            } else {
                $errors[] = "Unable to create user account. Please try again.";
            }
        } catch (Exception $e) {
            $errors[] = "System Error: " . $e->getMessage();
        }
    }
}

$csrf_token = generate_csrf_token();
$institutions = get_all_institutions();
$departments = get_all_departments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Registration &bull; Moodle Integration</title>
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
            <a href="index.php" class="nav-link active">Register</a>
            <a href="directory.php" class="nav-link">Member Directory</a>
            <a href="<?= MOODLE_LOGIN_URL ?>" target="_blank" class="nav-btn primary">
                <span>Moodle Login</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                    <polyline points="15 3 21 3 21 9"></polyline>
                    <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
            </a>
        </div>
    </header>

    <!-- Main Form Container -->
    <main class="container">
        <div class="hero-header">
            <div class="badge">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                    <circle cx="12" cy="12" r="10"/>
                </svg>
                Direct Database Provisioning
            </div>
            <h1 class="hero-title">Account Registration</h1>
            <p class="hero-subtitle">Complete the fields below to create your official member profile directly in Moodle.</p>
        </div>

        <div class="form-card">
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

            <!-- Info Callout regarding Username -->
            <div class="info-callout">
                <div class="info-callout-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                </div>
                <div>
                    <strong>Moodle Login Notice:</strong> Your <strong>Matric / ID Number</strong> will automatically serve as your Moodle login username.
                </div>
            </div>

            <form action="index.php" method="POST" autocomplete="off" id="registration_form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <!-- SECTION 1: Personal Profile -->
                <div class="form-section-title">
                    <div class="section-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <span>Personal Profile</span>
                </div>

                <div class="form-grid">
                    <!-- 1. Last Name / Surname (FIRST in the form) -->
                    <div class="form-group">
                        <label for="lastname">Last Name/ Surname <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input type="text" id="lastname" name="lastname" value="<?= htmlspecialchars($form['lastname']) ?>" placeholder="e.g. Adeyemi" required autofocus>
                        </div>
                    </div>

                    <!-- 2. Firstname, Middlname (SECOND in the form) -->
                    <div class="form-group">
                        <label for="firstname">Firstname, Middlname <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input type="text" id="firstname" name="firstname" value="<?= htmlspecialchars($form['firstname']) ?>" placeholder="e.g. David Oluwaseun" required>
                        </div>
                    </div>

                    <!-- 3. Matric / ID Number -->
                    <div class="form-group">
                        <label for="idnumber">Matric /ID Number <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                                <line x1="7" y1="8" x2="17" y2="8"></line>
                                <line x1="7" y1="12" x2="11" y2="12"></line>
                            </svg>
                            <input type="text" id="idnumber" name="idnumber" value="<?= htmlspecialchars($form['idnumber']) ?>" placeholder="e.g. MAT/2026/0482" required>
                        </div>
                    </div>

                    <!-- 4. Confirm Matric / ID Number (like password confirmation) -->
                    <div class="form-group">
                        <label for="idnumber_confirm">Confirm Matric /ID Number <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                                <polyline points="9 11 12 14 22 4"></polyline>
                            </svg>
                            <input type="text" id="idnumber_confirm" name="idnumber_confirm" value="<?= htmlspecialchars($form['idnumber_confirm']) ?>" placeholder="Re-enter Matric / ID Number" required>
                        </div>
                        <span class="match-indicator" id="idnumber_match_hint"></span>
                    </div>
                </div>

                <!-- SECTION 2: Institution & Unit -->
                <div class="form-section-title">
                    <div class="section-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                    </div>
                    <span>Institution & Unit</span>
                </div>

                <div class="form-grid">
                    <!-- 5. Institution / College -->
                    <div class="form-group">
                        <label for="institution">Institution / College <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                            </svg>
                            <select id="institution" name="institution" required>
                                <option value="">-- Select Institution / College --</option>
                                <?php foreach ($institutions as $inst): ?>
                                    <option value="<?= htmlspecialchars($inst['code']) ?>" <?= $form['institution'] === $inst['code'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($inst['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- 6. Department / Unit -->
                    <div class="form-group">
                        <label for="department">Department / Unit <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="2" y1="12" x2="22" y2="12"></line>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                            </svg>
                            <select id="department" name="department" required>
                                <option value="">-- Select Department / Unit --</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept['code']) ?>" <?= $form['department'] === $dept['code'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: Account Credentials & Login -->
                <div class="form-section-title">
                    <div class="section-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <span>Account Security & Login</span>
                </div>

                <div class="form-grid">
                    <!-- Email Address (Full Width) -->
                    <div class="form-group col-full">
                        <label for="email">Email Address <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($form['email']) ?>" placeholder="user@example.com" required>
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="form-group">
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

                    <!-- Confirm Password -->
                    <div class="form-group">
                        <label for="password_confirm">Confirm Password <span class="required-badge">*</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                            <input type="password" id="password_confirm" name="password_confirm" placeholder="Re-type password" required>
                            <button type="button" class="toggle-password-btn" data-target="password_confirm" aria-label="Toggle password view">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <span class="match-indicator" id="match_hint"></span>
                    </div>
                </div>

                <!-- SECTION 4: Contact Details (Optional) -->
                <div class="form-section-title">
                    <div class="section-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </div>
                    <span>Additional Contact (Optional)</span>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="phone1">Phone Number <span class="label-hint">Optional</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                            </svg>
                            <input type="tel" id="phone1" name="phone1" value="<?= htmlspecialchars($form['phone1']) ?>" placeholder="e.g. +234 801 234 5678">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="city">City / Town <span class="label-hint">Optional</span></label>
                        <div class="input-wrapper">
                            <svg class="field-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                                <line x1="8" y1="2" x2="8" y2="18"></line>
                                <line x1="16" y1="6" x2="16" y2="22"></line>
                            </svg>
                            <input type="text" id="city" name="city" value="<?= htmlspecialchars($form['city']) ?>" placeholder="e.g. Lagos">
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="submit-btn" id="submit_registration_btn">
                    <span>Complete Registration</span>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date('Y') ?> Moodle Registration Portal &bull; Connected to Moodle Localhost (Port 3307)</p>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>
