
<?php
session_start();
include 'db.php';

date_default_timezone_set('Asia/Manila');



// ==========================================
// CHECK USER SESSION
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// ==========================================
// INITIALIZE MESSAGES AND ACTIVE TAB
// ==========================================

$successMessage = "";
$errorMessage = "";

$passwordSuccessMessage = "";
$passwordErrorMessage = "";


$notificationSuccessMessage = "";
$notificationErrorMessage = "";

$activeTab = "profile";
// ==========================================
// SAVE PROFILE INFORMATION
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['save_profile'])
) {

    $newFullName = trim($_POST['full_name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');

    if (empty($newFullName)) {

        $errorMessage = "Full name is required.";

    } elseif (strlen($newFullName) > 150) {

        $errorMessage = "Full name is too long.";

    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {

        $errorMessage = "Please enter a valid email address.";

    } else {

        try {

            $updateStmt = $conn->prepare(
                "UPDATE users SET full_name = ?, email = ? WHERE id = ?"
            );

            $updateStmt->bind_param(
                "ssi",
                $newFullName,
                $newEmail,
                $user_id
            );

            if ($updateStmt->execute()) {

                $_SESSION['user_name'] = $newFullName;
                $_SESSION['user_email'] = $newEmail;

                $successMessage = "Your profile information has been updated successfully!";

            } else {

                $errorMessage = "Unable to update your profile.";

            }

            $updateStmt->close();

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {

                $errorMessage = "This email address is already registered.";

            } else {

                $errorMessage = "Something went wrong while updating your profile.";

            }
        }
    }
}

// ==========================================
// ACCOUNT SECURITY - CHANGE PASSWORD
// ==========================================

// Display success message after redirect
if (
    isset($_GET['success']) &&
    $_GET['success'] === 'password'
) {

    $passwordSuccessMessage = "Your password has been changed successfully!";
    $activeTab = "security";

}

// Process password change - ONLY ONE HANDLER
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['change_password'])
) {

    $activeTab = "security";

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate all password fields
    if (
        $currentPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {

        $passwordErrorMessage = "Please complete all password fields.";

    } elseif (strlen($newPassword) < 6) {

        $passwordErrorMessage = "New password must contain at least 6 characters.";

    } elseif ($newPassword !== $confirmPassword) {

        $passwordErrorMessage = "New password and confirm password do not match.";

    } elseif ($currentPassword === $newPassword) {

        $passwordErrorMessage = "Your new password must be different from your current password.";

    } else {

        try {

            // STEP 1: Retrieve the existing password hash
            $passStmt = $conn->prepare(
                "SELECT password FROM users WHERE id = ? LIMIT 1"
            );

            $passStmt->bind_param("i", $user_id);
            $passStmt->execute();

            $passResult = $passStmt->get_result();
            $passRow = $passResult->fetch_assoc();

            $passStmt->close();

            if (!$passRow) {

                $passwordErrorMessage = "User account not found.";

            } elseif (
                !password_verify(
                    $currentPassword,
                    $passRow['password']
                )
            ) {

                $passwordErrorMessage = "Your current password is incorrect.";

            } else {

                // STEP 2: Generate the new password hash
                $newPasswordHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                // STEP 3: Update the password in the database
                $updatePassStmt = $conn->prepare(
                    "UPDATE users SET password = ? WHERE id = ?"
                );

                $updatePassStmt->bind_param(
                    "si",
                    $newPasswordHash,
                    $user_id
                );

                if ($updatePassStmt->execute()) {

                    // Confirm that the database update succeeded
                    if ($updatePassStmt->affected_rows === 1) {

                        $updatePassStmt->close();

                        // STEP 4: Redirect after successful update
                        header("Location: settings.php?success=password");
                        exit();

                    } else {

                        $passwordErrorMessage = "The password was not updated. Please try again.";

                        $updatePassStmt->close();

                    }

                } else {

                    $passwordErrorMessage = "Unable to change your password. Please try again.";

                    $updatePassStmt->close();

                }
            }

        } catch (mysqli_sql_exception $e) {

            $passwordErrorMessage = "A database error occurred. Please try again.";

        }
    }
}

// ==========================================
// NOTIFICATION PREFERENCES (LOAD & SAVE LOGIC)
// ==========================================

// 1. ALWAYS LOAD PREFERENCES FIRST (So the page knows which toggles are ON/OFF)
require_once 'notifications_helper.php';
$prefs = getUserNotificationPrefs($conn, $user_id);

// 2. CHECK FOR SUCCESS MESSAGE FROM REDIRECT
if (isset($_GET['success']) && $_GET['success'] === 'notifications') {
    $notificationSuccessMessage = "Notification preferences saved successfully!";
    $activeTab = "notifications";
}

// 3. HANDLE SAVING
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['save_notifications'])
) {
    $toggles = [
        'budget_limit_alerts', 'budget_exceeded_alerts', 'low_remaining_budget',
        'unusual_expense_alerts', 'expense_confirmation',
        'upcoming_bill_reminders', 'overdue_bill_reminders',
        'weekly_expense_summary', 'monthly_expense_summary', 'gio_spending_insights'
    ];

    try {
        $updateParts = [];
        $bindTypes = "";
        $bindValues = [];

        // Loop through toggles: 1 if checked, 0 if unchecked
        foreach ($toggles as $field) {
            $updateParts[] = "$field = ?";
            $bindTypes .= "i";
            $bindValues[] = isset($_POST[$field]) ? 1 : 0;
        }

        // Handle time and day
        $dailyTime = $_POST['daily_reminder_time'] ?? '08:00:00';
        if (strlen($dailyTime) === 5) $dailyTime .= ':00';
        $updateParts[] = "daily_reminder_time = ?";
        $bindTypes .= "s";
        $bindValues[] = $dailyTime;

        $weeklyDay = $_POST['weekly_summary_day'] ?? 'Monday';
        $updateParts[] = "weekly_summary_day = ?";
        $bindTypes .= "s";
        $bindValues[] = $weeklyDay;

        // Add user_id for the WHERE clause
        $bindTypes .= "i";
        $bindValues[] = $user_id;

        $sql = "UPDATE notification_preferences SET " . implode(", ", $updateParts) . " WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($bindTypes, ...$bindValues);

        if ($stmt->execute()) {
            $stmt->close();
            // Redirect back to the notifications tab to clear POST data and stop the popup
            header("Location: settings.php?success=notifications");
            exit();
        } else {
            $notificationErrorMessage = "Failed to save: " . $stmt->error;
        }
        
    } catch (Exception $e) {
        $notificationErrorMessage = "Database Error: " . $e->getMessage();
    }
}
// ==========================================
// FETCH UPDATED USER INFORMATION
// ==========================================

$stmt = $conn->prepare(
    "SELECT full_name, email FROM users WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {

    session_destroy();

    header("Location: login.php");
    exit();

}

$fullName = $user['full_name'];
$email = $user['email'];

// Keep session synchronized with database
$_SESSION['user_name'] = $fullName;
$_SESSION['user_email'] = $email;

// ==========================================
// GENERATE PROFILE INITIALS
// ==========================================

$nameParts = explode(" ", trim($fullName));

$firstName = $nameParts[0] ?? '';
$initials = strtoupper(substr($firstName, 0, 1));

if (count($nameParts) > 1) {

    $lastName = end($nameParts);

    $initials .= strtoupper(substr($lastName, 0, 1));

}

// ==========================================
// APP PREFERENCES (SAVE LOGIC)
// ==========================================
$prefSuccessMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_app_preferences'])) {
    
    $currency = $_POST['default_currency'] ?? 'PHP';
    $theme = $_POST['theme'] ?? 'Light lavender';
    $first_day = $_POST['first_day_of_week'] ?? 'Monday';

    $stmt = $conn->prepare("UPDATE users SET default_currency = ?, theme_preference = ?, first_day_of_week = ? WHERE id = ?");
    $stmt->bind_param("sssi", $currency, $theme, $first_day, $user_id);
    
    if ($stmt->execute()) {
        $prefSuccessMessage = "App preferences saved successfully!";
    }
    $stmt->close();
}

// FETCH APP PREFERENCES (So the dropdowns remember the choice)
$prefStmt = $conn->prepare("SELECT default_currency, theme_preference, first_day_of_week FROM users WHERE id = ?");
$prefStmt->bind_param("i", $user_id);
$prefStmt->execute();
$userPrefs = $prefStmt->get_result()->fetch_assoc();
$prefStmt->close();

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - GastosTracker</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/settings.css">
</head>
<body class="<?php 
    $theme = $userPrefs['theme_preference'] ?? 'Light lavender';
    if ($theme === 'Dark mode') echo 'dark-theme';
    elseif ($theme === 'System default') echo 'theme-system';
    else echo 'theme-lavender';
?>">

    <!-- Top Navigation -->
    <nav class="top-nav">
        <!-- CHANGED: dashboard.php -->
        <a href="dashboard.php" class="brand-area">
            <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon">
            <div class="brand-text-wrapper">
                <div class="brand-title">Gastos<span>Tracker</span></div>
                <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
            </div>
        </a>

        <div class="nav-pill-container">
            <!-- CHANGED: Navigation links to .php -->
            <a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" size="18"></i> Overview</a>
            <a href="transactions.php" class="nav-link"><i data-lucide="receipt" size="18"></i> Transactions</a>
            <a href="budgets.php" class="nav-link"><i data-lucide="wallet" size="18"></i> Budgets</a>
            <a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" size="18"></i> Reports</a>
            <a href="ai-assistant.php" class="nav-link"><i data-lucide="sparkles" size="18"></i> GIO Assistant</a>
        </div>

        <div class="header-actions">
            <button class="icon-btn"><i data-lucide="search" size="18"></i></button>
            
             <a href="bills.php" class="icon-btn" title="Bill Reminders" style="text-decoration: none; color: inherit;">
              <i data-lucide="file-text" size="18"></i>
             </a>


            <!-- Notifications -->
            <div class="notification-wrapper">
                <button class="icon-btn" onclick="toggleNotifications(event)">
                    <i data-lucide="bell" size="18"></i>
                    <div class="notification-dot"></div>
                </button>
                <!-- Notifications Dropdown (Same as your other pages) -->
                <div class="notifications-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <h3>Notifications</h3>
                        <span class="badge-new">3 new</span>
                    </div>
                    <div class="notif-list">
                        <!-- Dropdown items are populated by JS -->
                    </div>
                </div>
            </div>
             
            <a href="settings.php" class="profile-menu" style="text-decoration: none;">
                <!-- CHANGED: Dynamic initials -->
                <div class="profile-avatar" id="headerProfileAvatar" data-initials="<?php echo htmlspecialchars($initials); ?>"style="background: #a78bfa;">
                    <?php echo htmlspecialchars($initials); ?>
                </div>

                <div class="profile-info">
                    <!-- CHANGED: Dynamic name -->
                    <span class="profile-name"><?php echo $fullName; ?></span>
                    <span class="profile-subtext">Personal account</span>
                </div>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <header class="page-header" style="margin-bottom: 30px;">
            <div class="page-title">
                <span class="eyebrow">ACCOUNT</span>
                <h1>Settings</h1>
                <p>Manage your profile, security, and GastosTracker preferences.</p>
            </div>
        </header>

        <div class="settings-layout">
            
            <!-- Sidebar -->
            <aside class="settings-sidebar">
                <a class="sidebar-link <?php echo $activeTab === 'profile' ? 'active' : ''; ?>" onclick="switchTab('profile', this)">
                    <div class="link-content">
                        <i data-lucide="user" size="18" class="main-icon"></i> Profile
                    </div>
                    <i data-lucide="chevron-right" size="16" class="chevron"></i>
                </a>
                
                <a class="sidebar-link <?php echo $activeTab === 'security' ? 'active' : ''; ?>" onclick="switchTab('security', this)">
                    <div class="link-content">
                        <i data-lucide="shield" size="18" class="main-icon"></i> Security
                    </div>
                    <i data-lucide="chevron-right" size="16" class="chevron"></i>
                </a>
                
                <a class="sidebar-link <?php echo $activeTab === 'notifications' ? 'active' : ''; ?>" onclick="switchTab('notifications', this)">
                    <div class="link-content">
                        <i data-lucide="bell" size="18" class="main-icon"></i> Notifications
                    </div>
                    <i data-lucide="chevron-right" size="16" class="chevron"></i>
                </a>
                
                <a class="sidebar-link" onclick="switchTab('preferences', this)">
                    <div class="link-content">
                        <i data-lucide="layout-grid" size="18" class="main-icon"></i> Preferences
                    </div>
                    <i data-lucide="chevron-right" size="16" class="chevron"></i>
                </a>

                <div class="sidebar-divider"></div>

                <!-- CHANGED: Point to logout.php -->
                <a href="logout.php" class="sidebar-link logout">
                    <div class="link-content">
                        <i data-lucide="log-out" size="18" class="main-icon"></i> Log out
                    </div>
                </a>
            </aside>

            <!-- Main Panel -->
            <div class="settings-panel">
                
                <!-- 1. PROFILE TAB -->
                <div id="tab-profile" class="tab-content <?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
                    <div class="panel-header">
                        <h2>Profile Information</h2>
                        <p>Update your personal details and profile photo.</p>
                    </div>

                    
                        <div class="profile-photo-area">

                            <!-- Profile Avatar -->
                            <div class="avatar-large" id="profileAvatar"
                                data-user-id="<?php echo (int)$user_id; ?>"
                                data-initials="<?php echo htmlspecialchars($initials); ?>">
                                <?php echo htmlspecialchars($initials); ?>
                            </div>

                            <div class="photo-actions">
                                <h4>Profile Photo</h4>
                                <p>JPG or PNG. Maximum size of 2MB.</p>

                                <!-- Hidden file input -->
                                <input
                                    type="file"
                                    id="photoInput"
                                    accept="image/png, image/jpeg"
                                    hidden
                                >

                                <!-- Change Photo Button -->
                                <button
                                    type="button"
                                    class="btn-change-photo"
                                    id="changePhotoBtn">
                                    Change photo
                                </button>

                                <!-- Remove Photo Button -->
                                <button
                                    type="button"
                                    class="btn-change-photo"
                                    id="removePhotoBtn"
                                    style="display: none; margin-left: 5px;">
                                    Remove photo
                                </button>
                            </div>

                        </div>


                    <div class="form-divider"></div>

                    
                    <form class="settings-form" method="POST" action="settings.php">

                        <div class="form-group">
                            <label class="form-label" for="full_name">
                                Full Name
                            </label>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                class="form-input"
                                value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Enter your full name"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-input"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                placeholder="Enter your email address"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            name="save_profile"
                            value="1"
                            class="btn-save">
                            Save changes
                        </button>

                    </form>


                    <?php if (!empty($successMessage)): ?>

                        <div class="profile-success-message">
                            <i data-lucide="check-circle" size="18"></i>
                            <?php echo htmlspecialchars($successMessage); ?>
                        </div>

                    <?php endif; ?>

                    <?php if (!empty($errorMessage)): ?>

                        <div class="profile-error-message">
                            <i data-lucide="alert-circle" size="18"></i>
                            <?php echo htmlspecialchars($errorMessage); ?>
                        </div>

                    <?php endif; ?>


                </div>

                
                                
                <!-- 2. SECURITY TAB -->
                <div id="tab-security"
                    class="tab-content <?php echo $activeTab === 'security' ? 'active' : ''; ?>">

                    <div class="panel-header">
                        <h2>Account Security</h2>
                        <p>Keep your GastosTracker account protected.</p>
                    </div>

                    <form class="settings-form"
                        method="POST"
                        action="settings.php"
                        id="changePasswordForm">

                                            
                        <!-- CURRENT PASSWORD -->
                        <div class="form-group">
                            <label class="form-label" for="current_password">
                                Current Password
                            </label>

                            <div class="password-wrapper">
                                <input
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    class="form-input"
                                    placeholder="Enter your current password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button type="button" class="toggle-pass"
                                        aria-label="Show password"
                                        aria-pressed="false">
                                    <i data-lucide="eye" class="eye-visible"></i>
                                    <i data-lucide="eye-off" class="eye-hidden"></i>
                                </button>
                            </div>
                        </div>

                        <!-- NEW PASSWORD -->
                        <div class="form-group">
                            <label class="form-label" for="new_password">
                                New Password
                            </label>

                            <div class="password-wrapper">
                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="form-input"
                                    placeholder="Enter your new password"
                                    minlength="6"
                                    autocomplete="new-password"
                                    required
                                >

                                <button type="button" class="toggle-pass"
                                        aria-label="Show password"
                                        aria-pressed="false">
                                    <i data-lucide="eye" class="eye-visible"></i>
                                    <i data-lucide="eye-off" class="eye-hidden"></i>
                                </button>
                            </div>
                        </div>

                        <!-- CONFIRM PASSWORD -->
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">
                                Confirm new Password
                            </label>

                            <div class="password-wrapper">
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    class="form-input"
                                    placeholder="Confirm your new password"
                                    minlength="6"
                                    autocomplete="new-password"
                                    required
                                >

                                <button type="button" class="toggle-pass"
                                        aria-label="Show password"
                                        aria-pressed="false">
                                    <i data-lucide="eye" class="eye-visible"></i>
                                    <i data-lucide="eye-off" class="eye-hidden"></i>
                                </button>
                            </div>
                        </div>

                        <!-- CHANGE PASSWORD BUTTON -->
                        <button
                            type="submit"
                            name="change_password"
                            value="1"
                            class="btn-save">

                            Change password

                        </button>

                    </form>


                    <!-- SUCCESS MESSAGE -->
                    <?php if (!empty($passwordSuccessMessage)): ?>

                        <div class="profile-success-message" style="margin-top: 20px;">

                            <i data-lucide="check-circle" size="18"></i>

                            <span>
                                <?php echo htmlspecialchars($passwordSuccessMessage); ?>
                            </span>

                        </div>

                    <?php endif; ?>


                    <!-- ERROR MESSAGE -->
                    <?php if (!empty($passwordErrorMessage)): ?>

                        <div class="profile-error-message" style="margin-top: 20px;">

                            <i data-lucide="alert-circle" size="18"></i>

                            <span>
                                <?php echo htmlspecialchars($passwordErrorMessage); ?>
                            </span>

                        </div>

                    <?php endif; ?>


                    <!-- SECURITY INFORMATION -->
                    <div class="alert-box">

                        <i data-lucide="shield-check" size="20"></i>

                        <div>
                            <h4>Protect your Account</h4>
                            <p>
                                Never share your password with anyone.
                                Keep your account credentials secure.
                            </p>
                        </div>

                    </div>

                </div>

            <!-- 3. NOTIFICATIONS TAB -->
            <div id="tab-notifications" class="tab-content <?php echo $activeTab === 'notifications' ? 'active' : ''; ?>">
                <div class="panel-header">
                    <h2>Notification Preferences</h2>
                    <p>Manage your financial alerts and reminders.</p>
                </div>

                <form method="POST" action="settings.php" class="notif-form">
                            <input type="hidden" name="save_notifications" value="1">

                            <!-- GROUP 1: Budget alerts -->
                            <div class="notif-group">
                                <div class="notif-group-header">
                                    <h3>Budget Alerts</h3>
                                    <p>Stay informed about your spending limits.</p>
                                </div>

                                <?php
                                $budgetToggles = [
                                    'budget_limit_alerts'    => ['Budget limit alerts', '75%, 90%, and 100% thresholds'],
                                    'budget_exceeded_alerts' => ['Budget exceeded alerts', 'When spending exceeds your budget'],
                                    'low_remaining_budget'   => ['Low remaining budget', 'When 10% or less remains'],
                                ];
                                foreach ($budgetToggles as $field => $info): ?>
                                    <div class="toggle-row">
                                        <div class="toggle-info">
                                            <h4><?= htmlspecialchars($info[0]) ?></h4>
                                            <p><?= htmlspecialchars($info[1]) ?></p>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="<?= $field ?>"
                                                <?= !empty($prefs[$field]) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- GROUP 2: Transaction alerts -->
                            <div class="notif-group">
                                <div class="notif-group-header">
                                    <h3>Transaction Alerts</h3>
                                </div>

                                <?php
                                $txToggles = [
                                    'unusual_expense_alerts' => ['Unusual expense alerts', 'Detect unusually high expenses'],
                                    'expense_confirmation'   => ['Expense recording confirmation', 'After successfully saving a transaction'],
                                ];
                                foreach ($txToggles as $field => $info): ?>
                                    <div class="toggle-row">
                                        <div class="toggle-info">
                                            <h4><?= htmlspecialchars($info[0]) ?></h4>
                                            <p><?= htmlspecialchars($info[1]) ?></p>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="<?= $field ?>"
                                                <?= !empty($prefs[$field]) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- GROUP 3: Bill reminders -->
                            <div class="notif-group">
                                <div class="notif-group-header">
                                    <h3>Bill Reminders</h3>
                                </div>

                                <?php
                                $billToggles = [
                                    'upcoming_bill_reminders' => ['Upcoming bill reminders', 'Before the due date'],
                                    'overdue_bill_reminders'  => ['Overdue bill reminders', 'When a bill becomes overdue'],
                                ];
                                foreach ($billToggles as $field => $info): ?>
                                    <div class="toggle-row">
                                        <div class="toggle-info">
                                            <h4><?= htmlspecialchars($info[0]) ?></h4>
                                            <p><?= htmlspecialchars($info[1]) ?></p>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="<?= $field ?>"
                                                <?= !empty($prefs[$field]) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- GROUP 4: Reports and insights -->
                            <div class="notif-group">
                                <div class="notif-group-header">
                                    <h3>Reports and Insights</h3>
                                </div>

                                <?php
                                $reportToggles = [
                                    'weekly_expense_summary'  => ['Weekly expense summary', 'Your weekly spending overview'],
                                    'monthly_expense_summary' => ['Monthly expense summary', 'Your monthly financial overview'],
                                    'gio_spending_insights'   => ['GIO spending insights', 'Personalized spending observations'],
                                ];
                                foreach ($reportToggles as $field => $info): ?>
                                    <div class="toggle-row">
                                        <div class="toggle-info">
                                            <h4><?= htmlspecialchars($info[0]) ?></h4>
                                            <p><?= htmlspecialchars($info[1]) ?></p>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" name="<?= $field ?>"
                                                <?= !empty($prefs[$field]) ? 'checked' : '' ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            
                    <button type="submit" class="btn-save" style="margin-top: 24px;">Save Notification Preferences</button>
                </form>

                        <?php if ($notificationSuccessMessage): ?>
                            <div class="profile-success-message" style="margin-top: 20px;">
                                <i data-lucide="check-circle" size="18"></i>
                                <span><?= htmlspecialchars($notificationSuccessMessage) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($notificationErrorMessage): ?>
                            <div class="profile-error-message" style="margin-top: 20px;">
                                <i data-lucide="alert-circle" size="18"></i>
                                <span><?= htmlspecialchars($notificationErrorMessage) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 4. APP PREFERENCES TAB -->
                     <div id="tab-preferences" class="tab-content">
                            <div class="panel-header">
                                <h2>App Preferences</h2>
                                <p>Personalize how GastosTracker works for you.</p>
                            </div>

                            <form class="settings-form" method="POST" action="settings.php">
                                <input type="hidden" name="save_app_preferences" value="1">
                                
                                <div class="preferences-grid">
                                    <div class="form-group">
                                        <label class="form-label">Default Currency</label>
                                        <select class="select-input" name="default_currency">
                                            <option value="PHP" <?= ($userPrefs['default_currency'] ?? 'PHP') === 'PHP' ? 'selected' : '' ?>>Philippine Peso (PHP)</option>
                                            <option value="USD" <?= ($userPrefs['default_currency'] ?? 'PHP') === 'USD' ? 'selected' : '' ?>>US Dollar (USD)</option>
                                            <option value="EUR" <?= ($userPrefs['default_currency'] ?? 'PHP') === 'EUR' ? 'selected' : '' ?>>Euro (EUR)</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Theme</label>
                                        <select class="select-input" name="theme">
                                            <option value="Light lavender" <?= ($userPrefs['theme_preference'] ?? 'Light lavender') === 'Light lavender' ? 'selected' : '' ?>>Light lavender</option>
                                            <option value="Dark mode" <?= ($userPrefs['theme_preference'] ?? '') === 'Dark mode' ? 'selected' : '' ?>>Dark mode</option>
                                        </select>
                                    </div>
                                </div>


                                <button type="submit" class="btn-save" style="margin-top: 30px;">Save Preferences</button>
                            </form>

                            <?php if (!empty($prefSuccessMessage)): ?>
                                <div class="profile-success-message" style="margin-top: 20px;">
                                    <i data-lucide="check-circle" size="18"></i>
                                    <span><?= htmlspecialchars($prefSuccessMessage) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                </div>

            </div>
        </div>

    </main>
    
    <script src="https://unpkg.com/lucide@latest"></script>

    <script src="js/dashboard.js"></script>
    <script src="js/settings.js"></script>
</body>
</html>