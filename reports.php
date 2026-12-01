<?php
session_start();
include 'db.php';
include 'category_colors.php';

date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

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

$nameParts = explode(" ", trim($fullName));
$firstName = $nameParts[0];
$initials = strtoupper(substr($firstName, 0, 1));
if (count($nameParts) > 1) {
    $lastName = end($nameParts);
    $initials .= strtoupper(substr($lastName, 0, 1));
}

// ==========================================
// FETCH REPORTS DATA
// ==========================================
$current_month = date('m');
$current_year = date('Y');
$period = isset($_GET['period']) ? $_GET['period'] : 'month';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';

// Build the SQL conditions
$date_condition = ($period === 'month') ? "AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year'" : "";
$cat_condition = ($category !== 'all') ? "AND category = '$category'" : "";

$where_clause = "WHERE user_id = '$user_id' $date_condition $cat_condition";

// 1. Total & Average Expenses
$total_query = $conn->query("SELECT SUM(amount) as total, COUNT(id) as count FROM transactions $where_clause");
$total_data = $total_query->fetch_assoc();
$total_spent = $total_data['total'] ? $total_data['total'] : 0;
$total_trans = $total_data['count'] ? $total_data['count'] : 0;
$average_daily = $total_trans > 0 ? ($total_spent / $total_trans) : 0;

// 2. Highest Category & Highest Expense
$cat_query = $conn->query("SELECT category, SUM(amount) as total FROM transactions $where_clause GROUP BY category ORDER BY total DESC LIMIT 1");
$cat_data = $cat_query->fetch_assoc();
$highest_category = $cat_data ? $cat_data['category'] : 'N/A';
$highest_cat_amount = $cat_data ? $cat_data['total'] : 0;

$exp_query = $conn->query("SELECT description, amount FROM transactions $where_clause ORDER BY amount DESC LIMIT 1");
$exp_data = $exp_query->fetch_assoc();
$highest_expense = $exp_data ? $exp_data['description'] : 'N/A';
$highest_expense_amount = $exp_data ? $exp_data['amount'] : 0;

// 3. Category Comparison Data
$comp_query = $conn->query("SELECT category, SUM(amount) as total FROM transactions $where_clause GROUP BY category ORDER BY total DESC");
$comparisons = [];
$max_cat_amount = 1;
$total_percentage = 0;

if ($comp_query->num_rows > 0) {
    $comp_rows = [];
    while($row = $comp_query->fetch_assoc()) {
        $comp_rows[] = $row;
        if ($row['total'] > $max_cat_amount) $max_cat_amount = $row['total'];
    }
    
    $total_categories = count($comp_rows);
    
    foreach ($comp_rows as $index => $row) {
        if ($index === $total_categories - 1) {
            $percentage = 100 - $total_percentage;
        } else {
            $percentage = round(($row['total'] / $total_spent) * 100);
            $total_percentage += $percentage;
        }
        $row['percentage'] = $percentage;
        $comparisons[] = $row;
    }
}

// 4. Budget Performance
$budget_query = $conn->query("SELECT amount FROM budgets WHERE user_id = '$user_id' AND period = 'Monthly' ORDER BY id DESC LIMIT 1");
$budget_data = $budget_query->fetch_assoc();
$monthly_budget = $budget_data ? $budget_data['amount'] : 0;
$budget_percent = $monthly_budget > 0 ? ($total_spent / $monthly_budget) * 100 : 0;
$budget_remaining = $monthly_budget - $total_spent;
if($budget_remaining < 0) $budget_remaining = 0;

// 5. Data for Charts
$trend_labels = [];
$trend_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime("-$i days"));
    
    $trend_where = "WHERE user_id = '$user_id' AND date = '$date' $cat_condition";
    $day_query = $conn->query("SELECT SUM(amount) as total FROM transactions $trend_where");
    $day_row = $day_query->fetch_assoc();
    
    $trend_labels[] = $day_name;
    $trend_data[] = $day_row['total'] ? $day_row['total'] : 0;
}

$pie_labels = [];
$pie_data = [];
$pie_query = $conn->query("SELECT category, SUM(amount) as total FROM transactions $where_clause GROUP BY category");
while($row = $pie_query->fetch_assoc()) {
    $pie_labels[] = $row['category'];
    $pie_data[] = $row['total'];
}

$js_trend_labels = json_encode($trend_labels);
$js_trend_data = json_encode($trend_data);
$js_pie_labels = json_encode($pie_labels);
$js_pie_data = json_encode($pie_data);

// Fetch custom categories for the filter dropdown
$custom_cats_query = $conn->query("SELECT category_name FROM category_budgets WHERE user_id = '$user_id' ORDER BY category_name ASC");
$custom_categories = [];
while($row = $custom_cats_query->fetch_assoc()) {
    $custom_categories[] = $row['category_name'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - GastosTracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/reports.css">
</head>
<body class="<?php 
    $theme = $userPrefs['theme_preference'] ?? 'Light lavender';
    if ($theme === 'Dark mode') echo 'dark-theme';
    elseif ($theme === 'System default') echo 'theme-system';
    else echo 'theme-lavender';
?>">

    <!-- Top Navigation -->
    <nav class="top-nav">
        <a href="reports.php" class="brand-area">
            <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon">
            <div class="brand-text-wrapper">
                <div class="brand-title">Gastos<span>Tracker</span></div>
                <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
            </div>
        </a>

        <div class="nav-pill-container">
            <a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" size="18"></i> Overview</a>
            <a href="transactions.php" class="nav-link"><i data-lucide="receipt" size="18"></i> Transactions</a>
            <a href="budgets.php" class="nav-link"><i data-lucide="wallet" size="18"></i> Budgets</a>
            <a href="reports.php" class="nav-link active"><i data-lucide="bar-chart-2" size="18"></i> Reports</a>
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
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        
        <header class="page-header">
            <div class="page-title">
                <span class="eyebrow">EXPENSE ANALYTICS</span>
                <h1>Reports</h1>
                <p>Turn your expense records into useful spending decisions.</p>
            </div>
        </header>

        <!-- Filter & Export Bar -->
        <div class="report-filters">
            <div class="filter-controls">
                               <!-- Period Filter -->
                <div class="filter-group custom-dropdown" style="background: #E8ECF1; border: none; padding: 12px 16px; border-radius: 8px; position: relative;">
                    <i data-lucide="calendar" size="18" style="color: #3D007A;"></i>
                    <div class="dropdown-display" onclick="toggleDropdown(this)" style="color: #3D007A; font-weight: 600; font-size: 0.95rem; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <span class="selected-text">This Month</span>
                        <i data-lucide="chevron-down" size="14" style="color: #3D007A; margin-left: 4px;"></i>
                    </div>
                    
                    <!-- The options menu -->
                    <div class="dropdown-menu">
                        <div class="dropdown-item" onclick="selectOption(this, 'month')">This Month</div>
                        <div class="dropdown-item" onclick="selectOption(this, 'all')">All Time</div>
                    </div>

                    <!-- Hidden native select for JS/PHP to use -->
                    <select id="reportPeriodFilter" style="display: none;">
                        <option value="month" <?php echo (!isset($_GET['period']) || $_GET['period'] == 'month') ? 'selected' : ''; ?>>This Month</option>
                        <option value="all" <?php echo (isset($_GET['period']) && $_GET['period'] == 'all') ? 'selected' : ''; ?>>All Time</option>
                    </select>
                </div>
                
                <!-- Category Filter -->
                <div class="filter-group custom-dropdown" style="background: #E8ECF1; border: none; padding: 12px 16px; border-radius: 8px; position: relative;">
                    <i data-lucide="layout-grid" size="18" style="color: #3D007A;"></i>
                    <div class="dropdown-display" onclick="toggleDropdown(this)" style="color: #3D007A; font-weight: 600; font-size: 0.95rem; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <span class="selected-text"><?php echo (isset($_GET['category']) && $_GET['category'] != 'all') ? htmlspecialchars($_GET['category']) : 'All Categories'; ?></span>
                        <i data-lucide="chevron-down" size="14" style="color: #3D007A; margin-left: 4px;"></i>
                    </div>
                    
                    <!-- The options menu -->
                    <div class="dropdown-menu">
                        <div class="dropdown-item" onclick="selectOption(this, 'all')">All Categories</div>
                        <?php foreach ($custom_categories as $cat): ?>
                            <div class="dropdown-item" onclick="selectOption(this, '<?php echo htmlspecialchars($cat); ?>')">
                                <?php echo htmlspecialchars($cat); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Hidden native select for JS/PHP to use -->
                    <select id="reportCategoryFilter" style="display: none;">
                        <option value="all" <?php echo (!isset($_GET['category']) || $_GET['category'] == 'all') ? 'selected' : ''; ?>>All Categories</option>
                        <?php foreach ($custom_categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Apply Button -->
                <button class="btn-apply" onclick="applyReportFilters()">
                    Apply Filter
                </button>
            </div>

            <!-- Export Button -->
            <button class="btn-export-clean" onclick="window.print()">
                <i data-lucide="download" size="18"></i> Export summary
            </button>
            
        </div>

        <!-- Stats Grid -->
        <div class="report-stats-grid">
            <div class="report-stat-card">
                <span class="label">Total expenses</span>
                <div class="value"><?= $currency_symbol ?><?php echo number_format($total_spent, 2); ?></div>
                <div class="sub" style="color: #6b7280;">Selected period</div>
            </div>
            <div class="report-stat-card">
                <span class="label">Average daily</span>
                <div class="value"><?= $currency_symbol ?><?php echo number_format($total_spent, 2); ?></div>
                <div class="sub" style="color: #6b7280;">Across <?php echo $total_trans; ?> transactions</div>
            </div>
            <div class="report-stat-card">
                <span class="label">Highest category</span>
                <div class="value"><?php echo htmlspecialchars($highest_category); ?></div>
                <div class="sub"><?= $currency_symbol ?><?php echo number_format($total_spent, 2); ?> spent</div>
            </div>
            <div class="report-stat-card">
                <span class="label">Highest expense</span>
                <div class="value"><?= $currency_symbol ?><?php echo number_format($total_spent, 2); ?></div>
                <div class="sub"><?php echo htmlspecialchars($highest_expense); ?></div>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="reports-charts-row-1">
            <div class="chart-card">
                <div class="card-header">
                    <div>
                        <h3>Spending trend</h3>
                        <p>Daily expense activity</p>
                    </div>
                    <span class="badge-active" style="background:#d1fae5; color:#065f46;">Live data</span>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="spendingTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="card-header">
                    <div>
                        <h3>Category distribution</h3>
                        <p>Where your expenses go</p>
                    </div>
                </div>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="categoryPieChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="reports-charts-row-2">
                        <!-- Budget Performance Card -->
            <div class="chart-card budget-perf-card">
                <div class="card-header">
                    <div>
                        <h3>Budget performance</h3>
                        <p>Monthly utilization</p>
                    </div>
                </div>
                
                <div class="budget-perf-content">
                    
                    <!-- The fixed-size circle container -->
                    <div class="budget-circle-wrapper">
                        <canvas id="budgetPerformanceChart"></canvas>
                        <div class="budget-circle-text">
                            <div class="pct"><?php echo round($budget_percent); ?>%</div>
                            <div class="lbl">used</div>
                        </div>
                    </div>

                    <!-- The text underneath -->
                    <div class="budget-perf-labels">
                        <h4><?= $currency_symbol ?><?php echo number_format($budget_remaining, 2); ?> remaining</h4>
                        <p>of your <?= $currency_symbol ?><?php echo number_format($monthly_budget, 2); ?> monthly budget</p>
                    </div>

                </div>
            </div>

            <div class="chart-card">
                <div class="card-header">
                    <div>
                        <h3>Category comparison</h3>
                        <p>Expenses ranked highest to lowest</p>
                    </div>
                </div>
                <div class="comparison-list">
                    <?php if (empty($comparisons)): ?>
                        <p style="color: #6b7280; font-size: 0.9rem;">No expenses this month yet.</p>
                    <?php else: ?>
                      <?php foreach ($comparisons as $comp): ?>
                            <?php 
                                $color_hex = getCategoryColor($comp['category']);
                                $width = ($comp['total'] / $max_cat_amount) * 100;
                            ?>
                            <div class="comp-item" data-category="<?= htmlspecialchars($comp['category']) ?>">
                                <div class="comp-header">
                                    <span style="display: flex; align-items: center; gap: 8px;">
                                        <!-- Color dot -->
                                        <span style="width: 10px; height: 10px; border-radius: 50%; background: <?= $color_hex ?>;"></span>
                                        <?= htmlspecialchars($comp['category']) ?>
                                        <span style="font-size: 0.7rem; background: <?= $color_hex ?>20; color: <?= $color_hex ?>; padding: 2px 6px; border-radius: 4px; font-weight: 600;">
                                            <?= round($comp['percentage']) ?>%
                                        </span>
                                    </span>
                                    <span><?= $currency_symbol ?><?= number_format($comp['total'], 2) ?></span>
                                </div>
                                <div class="comp-track">
                                    <div class="comp-fill" style="width: <?= $width ?>%; background: <?= $color_hex ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </main>

    <!-- Pass  data to Javascript -->
    <script>
        const currencySymbol = "<?php echo $currency_symbol; ?>";
        
        const trendLabels = <?php echo $js_trend_labels; ?>;
        const trendData = <?php echo $js_trend_data; ?>;
        const pieLabels = <?php echo $js_pie_labels; ?>;
        const pieData = <?php echo $js_pie_data; ?>;
        const budgetPercent = <?php echo round($budget_percent); ?>;

        // Map dynamic colors to pie chart labels
        const pieColorsData = <?php 
            $color_map = [];
            foreach ($pie_labels as $label) {
                $color_map[$label] = getCategoryColor($label);
            }
            echo json_encode($color_map);
        ?>;
    </script>

    <script>
        function applyReportFilters() {
            const period = document.getElementById('reportPeriodFilter').value;
            const category = document.getElementById('reportCategoryFilter').value;
            // Redirect with both filters in the URL
            window.location.href = `?period=${period}&category=${category}`;
        }
    </script>

        <script>
        // Toggle the dropdown menu
        function toggleDropdown(element) {
            const parent = element.closest('.custom-dropdown');
            // Close other open dropdowns
            document.querySelectorAll('.custom-dropdown').forEach(drop => {
                if (drop !== parent) drop.classList.remove('active');
            });
            parent.classList.toggle('active');
        }

        // When an option is clicked
        function selectOption(element, value) {
            const parent = element.closest('.custom-dropdown');
            const displayText = parent.querySelector('.selected-text');
            const hiddenSelect = parent.querySelector('select');
            
            // Update the display text
            displayText.textContent = element.textContent.trim();
            
            // Update the hidden select value
            hiddenSelect.value = value;
            
            // Close the menu
            parent.classList.remove('active');
        }

        // Close dropdown if clicked outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.custom-dropdown')) {
                document.querySelectorAll('.custom-dropdown').forEach(drop => {
                    drop.classList.remove('active');
                });
            }
        });
    </script>
    
    <script src="js/profile-photo.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/reports.js"></script>
</body>
</html>