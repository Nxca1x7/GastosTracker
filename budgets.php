<?php
session_start();
include 'db.php'; // Connect to the database
include 'category_colors.php';

// 1. Set the correct timezone
date_default_timezone_set('Asia/Manila');

// 2. Check if the user is logged in
if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

// 3. Get the user's name and ID
$fullName = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// Fetch App Preferences (Currency & Theme)
$prefStmt = $conn->prepare("SELECT default_currency, theme_preference FROM users WHERE id = ?");
$prefStmt->bind_param("i", $user_id);
$prefStmt->execute();
$userPrefs = $prefStmt->get_result()->fetch_assoc();
$prefStmt->close();

$currency_symbol = '₱'; 
if (($userPrefs['default_currency'] ?? 'PHP') === 'USD') $currency_symbol = '$';
elseif (($userPrefs['default_currency'] ?? 'PHP') === 'EUR') $currency_symbol = '€';

require_once 'notifications_helper.php';
$prefs = getUserNotificationPrefs($conn, $user_id);

// 4. Figure out the first name and initials
$nameParts = explode(" ", trim($fullName));
$firstName = $nameParts[0];
$initials = strtoupper(substr($firstName, 0, 1));
if (count($nameParts) > 1) {
    $lastName = end($nameParts);
    $initials .= strtoupper(substr($lastName, 0, 1));
}


// ==========================================
// 1. FETCH OVERALL MONTHLY BUDGET
// ==========================================
$overall_query = $conn->query("SELECT amount FROM budgets WHERE user_id = '$user_id' AND period = 'Monthly' ORDER BY id DESC LIMIT 1");
$overall_data = $overall_query->fetch_assoc();
$overall_limit = $overall_data ? $overall_data['amount'] : 0.00;

// Fetch Total Spent This Month
$current_month = date('m');
$current_year = date('Y');
$spent_query = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year'");
$spent_data = $spent_query->fetch_assoc();
$overall_spent = $spent_data['total'] ? $spent_data['total'] : 0.00;

$remaining_budget = $overall_limit - $overall_spent;
if ($remaining_budget < 0) $remaining_budget = 0;

$spent_percentage = 0;
$health_score = 100;
$health_text = "Excellent";
$health_color = "#10b981"; // Default Green

if ($overall_limit > 0) {
    $spent_percentage = ($overall_spent / $overall_limit) * 100;
    $health_score = 100 - $spent_percentage;
    if ($health_score < 0) $health_score = 0;
    
    // Determine health color and text
    if ($spent_percentage < 50) { 
        $health_text = "Good"; 
        $health_color = "#10b981"; // Green
    } elseif ($spent_percentage < 80) { 
        $health_text = "Warning"; 
        $health_color = "#f59e0b"; // Orange
    } else { 
        $health_text = "Critical"; 
        $health_color = "#ef4444"; // Red
    }
}

// ==========================================
// 2. FETCH CUSTOM CATEGORY BUDGETS
// ==========================================
$cat_budgets = [];
$cat_query = $conn->query("SELECT * FROM category_budgets WHERE user_id = '$user_id' ORDER BY id DESC");
while($row = $cat_query->fetch_assoc()) {
    $cat_name = $row['category_name'];
    $cat_limit = $row['budget_limit'];
    
    // Calculate how much is spent in this custom category
    // Note: This assumes the user typed the exact category name when adding an expense
    $cat_spent_query = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND category = '$cat_name' AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year'");
    $cat_spent_data = $cat_spent_query->fetch_assoc();
    $cat_spent = $cat_spent_data['total'] ? $cat_spent_data['total'] : 0;
    
    $cat_remaining = $cat_limit - $cat_spent;
    if ($cat_remaining < 0) $cat_remaining = 0;
    
    $cat_percent = 0;
    if ($cat_limit > 0) {
        $cat_percent = ($cat_spent / $cat_limit) * 100;
        if ($cat_percent > 100) $cat_percent = 100;
    }
    
    $row['spent'] = $cat_spent;
    $row['remaining'] = $cat_remaining;
    $row['percent'] = $cat_percent;
    $cat_budgets[] = $row;
}


// Fetch ALL transactions for the user (to be used by the JS modal)
$all_trans_query = $conn->query("SELECT * FROM transactions WHERE user_id = '$user_id'");
$all_user_transactions = [];
while($row = $all_trans_query->fetch_assoc()) {
    $all_user_transactions[] = $row;
}


// ==========================================
// AI RECOMMENDATION LOGIC
// ==========================================
$days_left = date('t') - date('j');
$ai_title = "Your pace looks sustainable";
$ai_message = "You have plenty of budget left. Keep up the good work!";
$ai_icon_color = "#10b981"; // Green

if ($overall_limit > 0) {
    if ($spent_percentage >= 100) {
        $ai_title = "You have exceeded your budget!";
        $ai_message = "You've spent more than your monthly limit. You should pause non-essential spending immediately.";
        $ai_icon_color = "#ef4444"; // Red
    } elseif ($spent_percentage >= 80) {
        $ai_title = "Slow down your spending";
        $ai_message = "You've used " . round($spent_percentage) . "% of your budget. Try to limit spending to essentials for the rest of the month.";
        $ai_icon_color = "#f59e0b"; // Orange
    } elseif ($days_left > 0) {
        $daily_allowance = $remaining_budget / $days_left;
        $ai_message = "You can safely spend about ₱" . number_format($daily_allowance, 0) . " per day for the remaining " . $days_left . " days.";
    }
}

?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Budgets - GastosTracker</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Base styles -->
    <link rel="stylesheet" href="css/dashboard.css">
    <!-- Page specific styles -->
    <link rel="stylesheet" href="css/budgets.css">
</head>
<body class="<?php 
    $theme = $userPrefs['theme_preference'] ?? 'Light lavender';
    if ($theme === 'Dark mode') echo 'dark-theme';
    elseif ($theme === 'System default') echo 'theme-system';
    else echo 'theme-lavender';
?>">

    <!-- Top Navigation -->
    <nav class="top-nav">
        <a href="budgets.php" class="brand-area">
            <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon">
            <div class="brand-text-wrapper">
                <div class="brand-title">Gastos<span>Tracker</span></div>
                <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
            </div>
        </a>

        <div class="nav-pill-container">
            <a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" size="18"></i> Overview</a>
            <a href="transactions.php" class="nav-link"><i data-lucide="receipt" size="18"></i> Transactions</a>
            <a href="budgets.php" class="nav-link active"><i data-lucide="wallet" size="18"></i> Budgets</a>
            <a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" size="18"></i> Reports</a>
            <a href="ai-assistant.php" class="nav-link"><i data-lucide="sparkles" size="18"></i> GIO Assistant</a>
        </div>

        <div class="header-actions">
            <button class="icon-btn"><i data-lucide="search" size="18"></i></button>
            
            <a href="bills.php" class="icon-btn" title="Bill Reminders" style="text-decoration: none; color: inherit;">
                <i data-lucide="file-text" size="18"></i>
            </a> 
            <div class="notification-wrapper">
                <button class="icon-btn" onclick="toggleNotifications(event)">
                    <i data-lucide="bell" size="18"></i>
                    <div class="notification-dot"></div>
                </button>
                <div class="notifications-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <h3>Notifications</h3>
                        <span class="badge-new">3 new</span>
                    </div>
                    <div class="notif-list">
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Budget is looking healthy</h4>
                                <p>39% of your monthly budget has been used.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

                <a href="settings.php" class="profile-menu" style="text-decoration: none; color: inherit">

                    <!-- Profile Avatar -->
                    <div
                        class="profile-avatar"
                        data-user-id="<?php echo (int)$_SESSION['user_id']; ?>"
                        data-initials="<?php echo htmlspecialchars($initials); ?>"
                        style="background: #a78bfa;">

                        <?php echo htmlspecialchars($initials); ?>

                    </div>

                    <!-- Profile Information -->
                    <div class="profile-info">
                        <span class="profile-name">
                            <?php echo htmlspecialchars($fullName); ?>
                        </span>

                        <span class="profile-subtext">
                            Personal account
                        </span>
                    </div>

                </a>
          </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <!-- Page Header -->
        <header class="page-header">
            <div class="page-title">
                <h1>Smart budgets</h1>
                <p>Give every expense category a clear, realistic spending limit.</p>
            </div>
            <!-- Added onclick to trigger the modal -->
            <button class="btn-primary" onclick="toggleCategoryModal()" style="background: #7c3aed; color: white; padding: 12px 20px; border-radius: 8px; border: none; font-weight: 600; display: flex; align-items: center; gap: 8px; cursor: pointer; box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);">
                <i data-lucide="plus" size="18"></i> Create budget
            </button>
        </header>

            <!-- CUSTOM CATEGORY BUDGET MODAL -->
    <div id="createCategoryModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">New Category</span>
            <h2>Create Budget Category</h2>
          </div>
          <button class="close-modal" onclick="toggleCategoryModal()"><i data-lucide="x" size="24"></i></button>
        </div>
        <form action="add_category_budget.php" method="POST" class="modal-form">
          
          <div class="form-group">
            <label>Category Name</label>
            <input type="text" name="category_name" placeholder="e.g. Gym, Pets, Coffee" required>
          </div>

          <div class="form-group">
            <label>Budget Limit (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)</label>
            <input type="number" name="budget_limit" placeholder="0.00" step="0.01" required>
          </div>

          <div class="modal-footer" style="margin-top: 20px;">
            <button type="button" class="btn-cancel" onclick="toggleCategoryModal()">Cancel</button>
            <button type="submit" class="btn-submit">Create Category</button>
          </div>
        </form>
      </div>
    </div>

        <!-- Hero Budget Card -->
        <section class="budget-hero">
            <div class="hero-left">
                <span class="label">Monthly spending budget</span>
                <div class="amount"><?= $currency_symbol ?><?php echo number_format($overall_limit, 2); ?></div>
                <div class="subtext"><?= $currency_symbol ?><?php echo number_format($overall_limit, 2); ?> spent of your total limit</div>
                
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?php echo $spent_percentage; ?>%;"></div>
                </div>
                
                <div class="progress-labels">
                    <span><?php echo round($spent_percentage); ?>% used</span>
                    <span><?= $currency_symbol ?><?php echo number_format($overall_limit, 2); ?> remaining</span>
                </div>
            </div>

                       <div class="hero-middle">
                <span class="label">Budget health</span>
                <div class="circular-meter">
                    <svg>
                        <circle class="bg-circle" cx="60" cy="60" r="50"></circle>
                        <!-- The stroke-dasharray calculates the circle fill based on health score -->
                        <!-- The stroke color dynamically changes based on health_color -->
                        <circle class="progress-circle" cx="60" cy="60" r="50" 
                                style="stroke-dasharray: 314; stroke-dashoffset: <?php echo 314 - (314 * ($health_score / 100)); ?>; stroke: <?php echo $health_color; ?>;">
                        </circle>
                    </svg>
                    <span class="value" style="color: <?php echo $health_color; ?>"><?php echo $health_text; ?></span>
                    <span class="sub"><?php echo round($health_score); ?>/100</span>
                </div>
            </div>

            <div class="hero-right">
                <div class="ai-rec-box">
                    <div class="ai-rec-icon" style="color: <?php echo $ai_icon_color; ?>; background: <?php echo $ai_icon_color; ?>20;">
                        <i data-lucide="sparkles" size="20"></i>
                    </div>
                    <div class="ai-rec-content">
                        <span class="ai-label">AI recommendation</span>
                        <h4><?php echo $ai_title; ?></h4>
                        <p><?php echo $ai_message; ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Category Budgets -->
        <div class="section-title-row">
            <div>
                <h2>Category breakdown</h2>
                <p>Spending limits and usage for your top categories.</p>
            </div>
            <span class="badge-active"><?php echo count($cat_budgets); ?> active categories</span>
        </div>

               <section class="category-grid">
            <?php if (empty($cat_budgets)): ?>
                <p style="color: #6b7280;">No custom categories created yet. Click "Create budget" to add your own!</p>
            <?php else: ?>
                <?php foreach ($cat_budgets as $b): ?>
                    <?php 
                        // --- BUDGET ALERT LOGIC ---
                        $budgetId    = (int)$b['id'];
                        $budgetName  = $b['category_name'];
                        $budgetLimit = (float)$b['budget_limit'];
                        $spent       = (float)$b['spent']; 
                        $pct         = ($budgetLimit > 0) ? ($spent / $budgetLimit) * 100 : 0;

                        if (!empty($prefs['budget_limit_alerts'])) {
                            if ($pct >= 100 && !empty($prefs['budget_exceeded_alerts'])) {
                                createNotification($conn, $user_id, "Budget exceeded", "You've exceeded your budget for {$budgetName}.", 'budget', $budgetId);
                            } elseif ($pct >= 90) {
                                createNotification($conn, $user_id, "Budget at 90%", "You've used 90% of your {$budgetName} budget.", 'budget', $budgetId);
                            } elseif ($pct >= 75) {
                                createNotification($conn, $user_id, "Budget at 75%", "You've used 75% of your {$budgetName} budget.", 'budget', $budgetId);
                            }
                            if (!empty($prefs['low_remaining_budget']) && $pct >= 90 && $pct < 100) {
                                createNotification($conn, $user_id, "Low remaining budget", "Only 10% or less remains in your {$budgetName} budget.", 'budget', $budgetId);
                            }
                        }
                        
                        // --- DYNAMIC ICON LOGIC ---
                        $icon_name = getCategoryIcon($b['category_name']);
                        $color_hex = getCategoryColor($b['category_name']);
                    ?>
                    
                    <!-- SINGLE CLEAN DIV FOR THE CARD -->
                    <div class="category-card" onclick='openCategoryDetails(<?= json_encode($b) ?>)' style="cursor: pointer; transition: transform 0.2s; background: white; border-radius: 16px; padding: 20px; border: 1px solid #f3f4f6;">
                        <div class="cat-header" style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div class="cat-title-wrapper">
                                <!-- Apply dynamic color to icon -->
                                <div class="cat-icon" style="background: <?= $color_hex ?>20; color: <?= $color_hex ?>; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                    <i data-lucide="<?= $icon_name ?>" size="18"></i>
                                </div>
                                <div>
                                    <span style="font-weight: 600; color: #111827;"><?= htmlspecialchars($b['category_name']) ?></span>
                                    <strong style="display: block; font-size: 1.1rem; color: #111827; margin-top: 4px;"><?= $currency_symbol ?><?= number_format($b['budget_limit'], 2) ?></strong>
                                </div>
                            </div>
                            
                            <div class="cat-actions">
                                <!-- Added event.stopPropagation() so clicking Edit/Delete doesn't open the details modal -->
                                <button class="action-btn" onclick='event.stopPropagation(); openEditCategoryModal(<?= json_encode($b) ?>)'><i data-lucide="edit-2" size="14"></i></button>
                                <button class="action-btn delete" onclick="event.stopPropagation(); openDeleteCategoryModal(<?= $b['id'] ?>)"><i data-lucide="trash-2" size="14"></i></button>
                            </div>
                        </div>
                        
                        <div class="cat-progress-info" style="margin-top: 16px;">
                            <span>Spent <?= $currency_symbol ?><?= number_format($b['spent'], 2) ?></span>
                            <span><?= round($b['percent']) ?>%</span>
                        </div>
                        <!-- Apply dynamic color to progress bar -->
                        <div class="cat-progress-track">
                            <div class="cat-progress-fill" style="width: <?= $b['percent'] ?>%; background: <?= $color_hex ?>;"></div>
                        </div>
                        <div class="cat-remaining"><?= $currency_symbol ?><?= number_format($b['remaining'], 2) ?> remaining</div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        

    </main>

    <!-- SET BUDGET MODAL OVERLAY (Copied from dashboard) -->
    <div id="budgetModal" class="modal-overlay">
      <div class="modal-content">
        
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">New limit</span>
            <h2>Set a budget</h2>
          </div>
          <button class="close-modal" onclick="toggleBudgetModal()">
            <i data-lucide="x" size="24"></i>
          </button>
        </div>
       
        <form action="add_budget.php" method="POST" class="modal-form">
          
          <div class="form-row">
            <div class="form-group">
              <label>Amount (<?= $userPrefs['default_currency'] ?? 'PHP' ?>) </label>
              <input type="number" name="amount" placeholder="0.00" step="0.01" required>
            </div>

            <div class="form-group">
              <label>Period</label>
              <select name="period" required>
                <option value="Monthly">Monthly</option>
                <option value="Weekly">Weekly</option>
              </select>
            </div>
          </div>

          <div class="modal-footer" style="margin-top: 20px;">
            <button type="button" class="btn-cancel" onclick="toggleBudgetModal()">Cancel</button>
            <button type="submit" class="btn-submit">Save budget</button>
          </div>
        </form>

      </div>
    </div>

        <!-- EDIT CATEGORY MODAL -->
    <div id="editCategoryModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">Update Category</span>
            <h2>Edit Budget Category</h2>
          </div>
          <button class="close-modal" onclick="toggleEditCategoryModal()"><i data-lucide="x" size="24"></i></button>
        </div>
        <form action="update_category_budget.php" method="POST" class="modal-form">
          
          <!-- Hidden ID -->
          <input type="hidden" name="cat_id" id="edit-cat-id">

          <div class="form-group">
            <label>Category Name</label>
            <input type="text" name="category_name" id="edit-cat-name" required>
          </div>

          <div class="form-group">
            <label> Budget Limit (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)</label>
            <input type="number" name="budget_limit" id="edit-cat-limit" step="0.01" required>
          </div>

          <div class="modal-footer" style="margin-top: 20px;">
            <button type="button" class="btn-cancel" onclick="toggleEditCategoryModal()">Cancel</button>
            <button type="submit" class="btn-submit">Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <!-- DELETE CATEGORY MODAL -->
    <div id="deleteCategoryModal" class="modal-overlay">
      <div class="modal-content" style="max-width: 400px; text-align: center;">
        <div class="modal-header" style="justify-content: center; margin-bottom: 10px;">
          <div class="stat-icon" style="background: #fee2e2; color: #dc2626; width: 50px; height: 50px; border-radius: 50%;">
            <i data-lucide="alert-triangle" size="24"></i>
          </div>
        </div>
        <h2 style="font-size: 1.25rem; margin-bottom: 8px; color: #111827;">Delete Category?</h2>
        <p style="font-size: 0.9rem; color: #6b7280; margin-bottom: 24px;">
          Are you sure you want to delete this budget category? Your past expenses will not be deleted, but this limit will be removed.
        </p>
        <div class="modal-footer" style="justify-content: center; margin-top: 0;">
          <button type="button" class="btn-cancel" onclick="toggleDeleteCategoryModal()">Cancel</button>
          <a href="#" id="confirmDeleteCatBtn" class="btn-submit" style="background: #dc2626; text-decoration: none; color: white;">Delete</a>
        </div>
      </div>
    </div>

        <!-- CATEGORY DETAILS MODAL -->
    <div id="categoryDetailsModal" class="modal-overlay">
      <div class="modal-content" style="max-width: 650px;">
        
        <div class="modal-header">
          <div style="display: flex; align-items: center; gap: 12px;">
            <div class="cat-icon food" id="modal-cat-icon" style="width: 44px; height: 44px; border-radius: 12px;">
               <i data-lucide="folder" size="24" id="modal-cat-icon-svg"></i>
            </div>
            <div>
               <span class="modal-eyebrow" style="margin-bottom: 2px;">Category Details</span>
               <h2 id="modal-cat-name" style="font-size: 1.5rem;">Food</h2>
            </div>
          </div>
          <button class="close-modal" onclick="toggleCategoryDetailsModal()">
            <i data-lucide="x" size="24"></i>
          </button>
        </div>

        <div style="background: #f8f9fc; padding: 16px; border-radius: 12px; margin-bottom: 20px; display: flex; justify-content: space-between;">
            <div>
                <span style="font-size: 0.75rem; color: #6b7280; font-weight: 600; text-transform: uppercase;">Total Spent</span>
                <div id="modal-cat-spent" style="font-size: 1.2rem; font-weight: 800; color: #111827;"><?= $currency_symbol ?>0.00</div>
            </div>
            <div style="text-align: right;">
                <span style="font-size: 0.75rem; color: #6b7280; font-weight: 600; text-transform: uppercase;">Budget Limit</span>
                <div id="modal-cat-limit" style="font-size: 1.2rem; font-weight: 800; color: #7c3aed;"><?= $currency_symbol ?>0.00</div>
            </div>
        </div>

        <!-- List of Transactions -->
        <div class="category-transactions-list" id="modal-transactions-list">
            <!-- Transactions will be injected here by JavaScript -->
        </div>

      </div>
    </div>

        <!-- Pass all transactions to JS so the Category Modal can filter them -->
        <script>
    // Pass the dynamic currency symbol to JS
    const currencySymbol = "<?= $currency_symbol ?>";
    // Pass all transactions to JS so the Category Modal can filter them
    const allTransactions = <?php echo json_encode($all_user_transactions); ?>;
</script>
    
        
    <script src="js/profile-photo.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>