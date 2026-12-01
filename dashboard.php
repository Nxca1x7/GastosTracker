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

// ==========================================
// FETCH APP PREFERENCES (Currency & Theme)
// ==========================================
$prefStmt = $conn->prepare("SELECT default_currency, theme_preference FROM users WHERE id = ?");
$prefStmt->bind_param("i", $user_id);
$prefStmt->execute();
$userPrefs = $prefStmt->get_result()->fetch_assoc();
$prefStmt->close();

// Set the currency symbol dynamically
$currency_symbol = '₱'; // Default
if (($userPrefs['default_currency'] ?? 'PHP') === 'USD') {
    $currency_symbol = '$';
} elseif (($userPrefs['default_currency'] ?? 'PHP') === 'EUR') {
    $currency_symbol = '€';
}

// 4. Figure out the first name and initials
$nameParts = explode(" ", trim($fullName));
$firstName = $nameParts[0];
$initials = strtoupper(substr($firstName, 0, 1));
if (count($nameParts) > 1) {
    $lastName = end($nameParts);
    $initials .= strtoupper(substr($lastName, 0, 1));
}

// 5. Determine the greeting
$hour = date("H");
if ($hour < 12) {
    $greeting = "Good morning";
} elseif ($hour < 18) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

// ==========================================
// 6. FETCH REAL DATA FROM DATABASE
// ==========================================

// A. Total Expenses & Total Transactions (All time)
$total_query = $conn->query("SELECT COUNT(id) as total_trans, SUM(amount) as total_amount FROM transactions WHERE user_id = '$user_id'");
$total_data = $total_query->fetch_assoc();
$total_expenses = $total_data['total_amount'] ? $total_data['total_amount'] : 0.00;
$total_transactions = $total_data['total_trans'] ? $total_data['total_trans'] : 0;

// B. Monthly Expenses & Transactions Added Today
$current_month = date('m');
$current_year = date('Y');
$today = date('Y-m-d');

// Monthly total
$month_query = $conn->query("SELECT SUM(amount) as monthly_total FROM transactions WHERE user_id = '$user_id' AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year'");
$month_data = $month_query->fetch_assoc();
$monthly_expenses = $month_data['monthly_total'] ? $month_data['monthly_total'] : 0.00;

// Added today
$today_query = $conn->query("SELECT COUNT(id) as today_count FROM transactions WHERE user_id = '$user_id' AND date = '$today'");
$today_data = $today_query->fetch_assoc();
$added_today = $today_data['today_count'];

// C. Calculate Remaining Budget based on the database
$budget_query = $conn->query("SELECT amount FROM budgets WHERE user_id = '$user_id' AND period = 'Monthly' ORDER BY id DESC LIMIT 1");
$budget_data = $budget_query->fetch_assoc();

$monthly_budget = $budget_data ? $budget_data['amount'] : 0.00; 

$remaining_budget = $monthly_budget - $monthly_expenses;
if ($remaining_budget < 0) $remaining_budget = 0;

if ($monthly_budget > 0) {
    $remaining_percentage = ($remaining_budget / $monthly_budget) * 100;
    $spent_percentage = ($monthly_expenses / $monthly_budget) * 100;
} else {
    $remaining_percentage = 0;
    $spent_percentage = 0;
    $remaining_budget = 0;
}

// D. Fetch Data for Recent Transactions (Limit to 5)
$recent_query = $conn->query("SELECT * FROM transactions WHERE user_id = '$user_id' ORDER BY date DESC, id DESC LIMIT 5");
$recent_transactions = [];
if ($recent_query->num_rows > 0) {
    while($row = $recent_query->fetch_assoc()) {
        $recent_transactions[] = $row;
    }
}

// E. Fetch Data for Expense Distribution
$dist_query = $conn->query("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = '$user_id' GROUP BY category");
$dist_labels = [];
$dist_data = [];
if ($dist_query->num_rows > 0) {
    while($row = $dist_query->fetch_assoc()) {
        $dist_labels[] = $row['category'];
        $dist_data[] = $row['total'];
    }
}

// F. Fetch Data for Charts (Weekly and Monthly)
$week_labels = [];
$week_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime("-$i days"));
    $day_query = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND date = '$date'");
    $day_row = $day_query->fetch_assoc();
    $week_labels[] = $day_name;
    $week_data[] = $day_row['total'] ? $day_row['total'] : 0;
}

$month_labels = [];
$month_data = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('M d', strtotime("-$i days"));
    $day_query = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND date = '$date'");
    $day_row = $day_query->fetch_assoc();
    $month_labels[] = $day_name;
    $month_data[] = $day_row['total'] ? $day_row['total'] : 0;
}

$js_week_labels = json_encode($week_labels);
$js_week_data = json_encode($week_data);
$js_month_labels = json_encode($month_labels);
$js_month_data = json_encode($month_data);
$js_dist_labels = json_encode($dist_labels);
$js_dist_data = json_encode($dist_data);

// FETCH CUSTOM CATEGORIES FOR DROPDOWN
$custom_cats_query = $conn->query("SELECT category_name FROM category_budgets WHERE user_id = '$user_id' ORDER BY category_name ASC");
$custom_categories = [];
while($row = $custom_cats_query->fetch_assoc()) {
    $custom_categories[] = $row['category_name'];
}

// ==========================================
// AI EXPENSE INSIGHT LOGIC
// ==========================================
$highest_cat_name = "None";
$highest_cat_amount = 0;
$cat_insight_query = $conn->query("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year' GROUP BY category ORDER BY total DESC LIMIT 1");
if ($cat_insight_query->num_rows > 0) {
    $cat_row = $cat_insight_query->fetch_assoc();
    $highest_cat_name = $cat_row['category'];
    $highest_cat_amount = $cat_row['total'];
}

$current_day = date('j');
$days_in_month = date('t');
$month_end_prediction = 0;
if ($monthly_expenses > 0) {
    $daily_average = $monthly_expenses / $current_day;
    $month_end_prediction = $daily_average * $days_in_month;
}

$insight_title = "You are doing great!";
$insight_message = "Keep tracking your expenses to stay on top of your finances.";
$insight_icon_color = "#10b981"; 

if ($monthly_expenses == 0) {
    $insight_title = "No expenses recorded yet";
    $insight_message = "Add your first expense to see personalized AI insights here.";
} elseif ($monthly_budget > 0 && $month_end_prediction > $monthly_budget) {
    $insight_title = "Warning: Pace is too fast";
    $overage = $month_end_prediction - $monthly_budget;
    $insight_message = "At this pace, you will exceed your budget by " . $currency_symbol . number_format($overage, 0) . " this month.";
    $insight_icon_color = "#ef4444"; 
} elseif ($highest_cat_amount > 0) {
    $insight_title = htmlspecialchars($highest_cat_name) . " spending leads this month";
    $insight_message = "You've spent " . $currency_symbol . number_format($highest_cat_amount, 0) . " on " . htmlspecialchars($highest_cat_name) . ". You could finish the month near " . $currency_symbol . number_format($month_end_prediction, 0) . " at your current pace.";
}
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Overview - GastosTracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/dashboard.css" />
  </head>
  
  <!-- APPLY DYNAMIC THEME CLASS -->
  <body class="<?= ($userPrefs['theme_preference'] ?? 'Light lavender') === 'Dark mode' ? 'dark-theme' : 'theme-lavender' ?>">
    
    <!-- Top Navigation -->
    <nav class="top-nav">
      <a href="dashboard.php" class="brand-area">
        <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon" />
        <div class="brand-text-wrapper">
          <div class="brand-title">Gastos<span>Tracker</span></div>
          <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
        </div>
      </a>

      <div class="nav-pill-container">
        <a href="dashboard.php" class="nav-link active"><i data-lucide="layout-dashboard" size="18"></i> Overview</a>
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
              <!-- AJAX Populates this -->
            </div>
          </div>
        </div>

        <a href="settings.php" class="profile-menu" style="text-decoration: none; color: inherit">
          <div class="profile-avatar" data-user-id="<?php echo (int)$_SESSION['user_id']; ?>" data-initials="<?php echo htmlspecialchars($initials); ?>" style="background: #a78bfa;">
              <?php echo htmlspecialchars($initials); ?>
          </div>
          <div class="profile-info">
            <span class="profile-name"><?php echo $fullName; ?></span>
            <span class="profile-subtext">Personal account</span>
          </div>
        </a>
      </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
      <header class="page-header">
        <div class="page-title">
          <span class="eyebrow"><?php echo strtoupper(date('F')); ?> OVERVIEW</span>
          <h1><?php echo $greeting . ", " . $firstName; ?>!</h1>
          <p>Here's how your expenses are looking today.</p>
        </div>

          <button class="btn-primary" onclick="toggleModal()">
            <i data-lucide="plus" size="18"></i> Add expense
          </button>
      </header>

      <!-- Stat Cards -->
      <section class="stats-grid">
        <div class="stat-card primary">
          <div class="stat-header">
            <span class="stat-title">Total expenses</span>
            <span class="badge-negative">↓ 8.4%</span> 
          </div>
          <div class="stat-icon">
            <i data-lucide="credit-card" size="20"></i>
          </div>
          <div class="stat-value"><?= $currency_symbol ?><?php echo number_format($total_expenses, 2); ?></div>
          <div class="stat-sub">All recorded expenses</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-title">Monthly expenses</span>
            <div class="stat-icon orange">
              <i data-lucide="calendar" size="18"></i>
            </div>
          </div>
          <div class="stat-value"><?= $currency_symbol ?><?php echo number_format($monthly_expenses, 2); ?></div>
          <div class="stat-sub">Current month total</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-title">Remaining budget</span>
            <div class="stat-icon green">
              <i data-lucide="piggy-bank" size="18"></i>
            </div>
          </div>
          <div class="stat-value"><?= $currency_symbol ?><?php echo number_format($remaining_budget, 2); ?></div>
          <div class="stat-sub"><?php echo round($remaining_percentage); ?>% still available</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <span class="stat-title">Total transactions</span>
            <div class="stat-icon blue">
              <i data-lucide="layout-grid" size="18"></i>
            </div>
          </div>
          <div class="stat-value"><?php echo $total_transactions; ?></div>
          <div class="stat-sub"><?php echo $added_today; ?> added today</div>
        </div>
      </section>

      <!-- Charts Area -->
      <section class="charts-grid">
        <div class="chart-card">
          <div class="card-header">
            <div>
              <h3>Monthly spending overview</h3>
              <p>Daily expenses over the past week</p>
            </div>
            <select class="btn-select" id="chartTimeFilter">
              <option value="week">This week</option>
              <option value="month">This month</option>
            </select>
          </div>
          <div class="chart-container">
            <canvas id="spendingChart"></canvas>
          </div>
        </div>

        <div class="chart-card">
          <div class="card-header">
            <div>
              <h3>Expense distribution</h3>
              <p>Spending by category</p>
            </div>
          <a href="reports.php" class="link-primary">View report</a>
          </div>
          <div class="chart-container">
            <canvas id="distributionChart"></canvas>
          </div>
        </div>
      </section>

      <!-- Bottom Grid (Transactions & Budget) -->
      <section class="bottom-grid">
        <div class="chart-card">
          <div class="card-header">
            <div>
              <h3>Recent transactions</h3>
              <p>Your latest recorded expenses</p>
            </div>
            <a href="transactions.php" class="link-primary">View all</a>
          </div>

          <div class="recent-list">
            <?php if (empty($recent_transactions)): ?>
                <p style="color: #6b7280; font-size: 0.9rem;">No transactions found. Click "Add expense" to start!</p>
            <?php else: ?>
                <?php foreach ($recent_transactions as $trans): ?>
                    <?php 
                        // Get dynamic color and icon
                        $icon = getCategoryIcon($trans['category']);
                        $color_hex = getCategoryColor($trans['category']);
                        
                        $formatted_date = date("M d", strtotime($trans['date']));
                    ?>
                    <div class="recent-item">
                        <div class="item-left">
                            <!-- Apply the dynamic color inline -->
                            <div class="item-icon" style="background: <?= $color_hex ?>20; color: <?= $color_hex ?>;">
                                <i data-lucide="<?= $icon ?>" size="18"></i>
                            </div>
                            <div class="item-details">
                                <h4><?= htmlspecialchars($trans['description']) ?></h4>
                                <p><?= htmlspecialchars($trans['category']) ?> • <?= $formatted_date ?></p>
                            </div>
                        </div>
                        <div class="item-amount">-<?= $currency_symbol ?><?= number_format($trans['amount'], 2) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="budget-card">
          <div class="progress-header">
            <h3>Budget progress</h3>
            <span class="percentage"><?php echo round($spent_percentage); ?>%</span>
          </div>
          <p style="font-size: 0.8rem; color: #6b7280; margin: 0">
            Monthly overall budget
          </p>

          <div class="progress-bar-bg">
            <div class="progress-bar-fill" style="width: <?php echo $spent_percentage; ?>%;"></div>
          </div>

          <div class="progress-labels">
            <span>Spent <?= $currency_symbol ?><?php echo number_format($monthly_expenses, 2); ?></span>
            <span>Limit <?= $currency_symbol ?><?php echo number_format($monthly_budget, 2); ?></span>
          </div>

          <div class="ai-insight-box">
            <div class="ai-insight-icon" style="background: <?php echo $insight_icon_color; ?>20; color: <?php echo $insight_icon_color; ?>;">
              <i data-lucide="sparkles" size="18"></i>
            </div>
            <div class="ai-insight-text">
              <h5 style="color: <?php echo $insight_icon_color; ?>;">AI EXPENSE INSIGHT</h5>
              <p><?php echo $insight_title; ?></p>
              <span class="text-sm"><?php echo $insight_message; ?></span>
              <a href="ai-assistant.php" class="ai-insight-link" style="color: <?php echo $insight_icon_color; ?>;">
                Ask AI for advice <i data-lucide="chevron-right" size="14"></i>
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- Quick Actions -->
      <h3 class="quick-actions-header">Quick actions</h3>
      <section class="quick-actions-grid">
        <a href="#" class="action-card" onclick="toggleModal(event)">
          <div class="action-icon"><i data-lucide="plus" size="20"></i></div>
          <div class="action-text">
            <h4>Add expense</h4>
            <p>Record new spending</p>
          </div>
        </a>

        <a href="#" class="action-card" onclick="toggleBudgetModal(event)">
          <div class="action-icon"><i data-lucide="wallet" size="20"></i></div>
          <div class="action-text">
            <h4>Set budget</h4>
            <p>Plan your limits</p>
          </div>
        </a>

        <a href="reports.php" class="action-card">
          <div class="action-icon">
            <i data-lucide="bar-chart-2" size="20"></i>
          </div>
          <div class="action-text">
            <h4>View reports</h4>
            <p>Explore your data</p>
          </div>
        </a>

        <a href="ai-assistant.php" class="action-card">
          <div class="action-icon">
            <i data-lucide="sparkles" size="20"></i>
          </div>
          <div class="action-text">
            <h4>Ask AI assistant</h4>
            <p>Get an insight</p>
          </div>
        </a>
      </section>
    </main>

    <!-- Modals (Unchanged) -->
    <div id="expenseModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">New record</span>
            <h2>Add an expense</h2>
          </div>
          <button class="close-modal" onclick="toggleModal()"><i data-lucide="x" size="24"></i></button>
        </div>
        <form action="add_expense.php" method="POST" class="modal-form">
          <div class="form-group">
            <label>Expense description</label>
            <input type="text" name="description" placeholder="e.g. Weekly groceries" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Amount (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)</label>
              <input type="number" name="amount" placeholder="0.00" step="0.01" required>
            </div>
            <div class="form-group">
              <label>Category</label>
              <select name="category" required>
                <?php if (empty($custom_categories)): ?>
                  <option value="" disabled selected>No categories created</option>
                <?php else: ?>
                  <?php foreach ($custom_categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Date</label>
              <input type="date" name="date" id="expenseDate" required>
            </div>
            <div class="form-group">
              <label>Payment method</label>
              <select name="payment_method" required>
                <option value="Cash">Cash</option>
                <option value="Credit Card">Credit Card</option>
                <option value="GCash">GCash</option>
                <option value="Online Banking">Online Banking</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Notes <span style="color: #9ca3af; font-weight: normal;">Optional</span></label>
            <textarea name="notes" placeholder="Add helpful details..." rows="3"></textarea>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="toggleModal()">Cancel</button>
            <button type="submit" class="btn-submit">Add expense</button>
          </div>
        </form>
      </div>
    </div>

    <div id="budgetModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">New limit</span>
            <h2>Set a budget</h2>
          </div>
          <button class="close-modal" onclick="toggleBudgetModal()"><i data-lucide="x" size="24"></i></button>
        </div>
        <form action="add_budget.php" method="POST" class="modal-form">
          <div class="form-row">
            <div class="form-group">
              <label>Amount (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)</label>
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

    <script>
    const currencySymbol = "<?= $currency_symbol ?>";
    
    // Generate colors for the Doughnut chart based on categories
    const distColors = <?php 
        $colors = [];
        foreach ($dist_labels as $label) {
            $colors[] = getCategoryColor($label);
        }
        echo json_encode($colors);
    ?>;

    const weeklyLabels = <?php echo $js_week_labels; ?>;
    const weeklyData = <?php echo $js_week_data; ?>;
    const monthlyLabels = <?php echo $js_month_labels; ?>;
    const monthlyData = <?php echo $js_month_data; ?>;
    const distLabels = <?php echo $js_dist_labels; ?>;
    const distData = <?php echo $js_dist_data; ?>;
</script>

  
   
    <script src="js/profile-photo.js"></script>
    <script src="js/dashboard.js"></script>
  </body>
</html>