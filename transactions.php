<?php
session_start();
include 'db.php'; // Connect to the database
include 'category_colors.php';

// Redirect to login if not logged in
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

// Get initials for profile picture
$nameParts = explode(" ", trim($fullName));
$firstName = $nameParts[0];
$initials = strtoupper(substr($firstName, 0, 1));
if (count($nameParts) > 1) {
    $lastName = end($nameParts);
    $initials .= strtoupper(substr($lastName, 0, 1));
}

// ==========================================
// FETCH REAL DATA FROM DATABASE
// ==========================================

// A. Fetch Total Transactions and Total Value for the summary bar
$summary_query = $conn->query("SELECT COUNT(id) as total_count, SUM(amount) as total_value FROM transactions WHERE user_id = '$user_id'");
$summary_data = $summary_query->fetch_assoc();
$total_transactions = $summary_data['total_count'] ? $summary_data['total_count'] : 0;
$total_value = $summary_data['total_value'] ? $summary_data['total_value'] : 0.00;

// B. Fetch ALL Transactions for the table
$trans_query = $conn->query("SELECT * FROM transactions WHERE user_id = '$user_id' ORDER BY date DESC, id DESC");
$all_transactions = [];
if ($trans_query->num_rows > 0) {
    while($row = $trans_query->fetch_assoc()) {
        $all_transactions[] = $row;
    }
}

// FETCH CUSTOM CATEGORIES FOR DROPDOWN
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
    <title>Transactions - GastosTracker</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body class="<?php 
    $theme = $userPrefs['theme_preference'] ?? 'Light lavender';
    if ($theme === 'Dark mode') echo 'dark-theme';
    elseif ($theme === 'System default') echo 'theme-system';
    else echo 'theme-lavender';
?>">

    <!-- Top Navigation -->
    <nav class="top-nav">
        <!-- Left: Logo & Brand -->
        <a href="transactions.php" class="brand-area">
            <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon">
            <div class="brand-text-wrapper">
                <div class="brand-title">Gastos<span>Tracker</span></div>
                <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
            </div>
        </a>

        <div class="nav-pill-container">
            <a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" size="16"></i> Overview</a>
            <a href="transactions.php" class="nav-link active"><i data-lucide="receipt" size="16"></i> Transactions</a>
            <a href="budgets.php" class="nav-link"><i data-lucide="wallet" size="16"></i> Budgets</a>
            <a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" size="16"></i> Reports</a>
            <a href="ai-assistant.php" class="nav-link"><i data-lucide="sparkles" size="16"></i> GIO Assistant</a>
        </div>
        
        <div class="header-actions">
            <button class="icon-btn"><i data-lucide="search" size="20"></i></button>
            
            <!-- BILL -->
            <a href="bills.php" class="icon-btn" title="Bill Reminders" style="text-decoration: none; color: inherit;">
                <i data-lucide="file-text" size="18"></i>
            </a>
            <!-- Notification Dropdown -->
            <div class="notification-wrapper">
                <button class="icon-btn" onclick="toggleNotifications(event)">
                    <i data-lucide="bell" size="20"></i>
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
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Food spending update</h4>
                                <p>Food remains your highest spending category this month.</p>
                            </div>
                        </div>
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Monthly summary ready</h4>
                                <p>Your latest expense report is now available.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <a href="settings.php" class="profile-menu" style="text-decoration: none; color: inherit;">
                <div
                    class="profile-avatar"
                    data-user-id="<?php echo (int)$_SESSION['user_id']; ?>"
                    data-initials="<?php echo htmlspecialchars($initials); ?>"
                    style="background: #a78bfa;">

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
        
        <!-- Page Header -->
        <header class="page-header">
            <div class="page-title">
                <span class="eyebrow">EXPENSE RECORDS</span>
                <h1>Transactions</h1>
                <p>Record, search, and organize every expense in one place.</p>
            </div>
            <!-- Added onclick to trigger the Add Expense Modal -->
            <button class="btn-primary" onclick="checkCategoriesAndOpen()">
                <i data-lucide="plus" size="18"></i> Add expense
            </button>
        </header>

        <!-- Summary Bar -->
        <div class="summary-bar">
            <div class="summary-item">
                <span class="summary-label">Showing</span>
                <!-- Dynamic Transaction Count -->
                <div class="summary-value"><?php echo $total_transactions; ?> expenses</div>
            </div>
            <div class="summary-item">
                <span class="summary-label">Total value</span>
                <!-- Dynamic Total Value -->
                <div class="summary-value"><?= $currency_symbol ?><?php echo number_format($total_value, 2); ?></div>
            </div>
        </div>

                <!-- Filters -->
        <div class="filter-bar">
            <!-- Search Bar -->
            <div class="search-box">
                <i data-lucide="search" size="18"></i>
                <input type="text" id="searchInput" placeholder="Search expenses...">
            </div>
            
            <!-- Category Filter -->
            <select class="filter-select" id="categoryFilter">
                <option value="All">All Categories</option>
                <option value="Food">Food</option>
                <option value="Bills">Bills</option>
                <option value="Transportation">Transportation</option>
                <option value="Shopping">Shopping</option>
                <option value="Education">Education</option>
                <option value="Health">Health</option>
                <option value="Entertainment">Entertainment</option>
            </select>

            <!-- Date Filter -->
            <select class="filter-select" id="dateFilter">
                <option value="All">All time</option>
                <option value="This week">This week</option>
                <option value="This month">This month</option>
            </select>

            <!-- Payment Filter -->
            <select class="filter-select" id="paymentFilter">
                <option value="All">All Payments</option>
                <option value="Cash">Cash</option>
                <option value="GCash">GCash</option>
                <option value="Credit Card">Credit Card</option>
                <option value="Online Banking">Online Banking</option>
            </select>

            <!-- Sort Filter -->
            <select class="filter-select" id="sortFilter">
                <option value="Newest">Newest</option>
                <option value="Oldest">Oldest</option>
                <option value="Highest">Highest amount</option>
                <option value="Lowest">Lowest amount</option>
            </select>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table class="transaction-table">
                <thead>
                    <tr>
                        <th>Expense</th>
                        <th>Category</th>
                        <th>Date</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                
                                <tbody>
                    <?php if (empty($all_transactions)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #6b7280;">
                                No transactions found. Click "Add expense" to get started!
                            </td>
                        </tr>
                    <?php else: ?>
                       <?php foreach ($all_transactions as $trans): ?>
    <?php 
        $icon = getCategoryIcon($trans['category']);
        $color_hex = getCategoryColor($trans['category']);
        
        // Create a custom style for the badge using the dynamic color
        $badge_style = "background: {$color_hex}20; color: {$color_hex};";
        $formatted_date = date("M d, Y", strtotime($trans['date']));
    ?>
    <tr class="transaction-row" data-amount="<?= $trans['amount'] ?>" data-date="<?= strtotime($trans['date']) ?>">
        <td>
            <div class="expense-cell">
                <div class="expense-icon" style="background: <?= $color_hex ?>20; color: <?= $color_hex ?>;">
                    <i data-lucide="<?= $icon ?>" size="20"></i>
                </div>
                <div class="expense-info">
                    <h4 class="search-description"><?= htmlspecialchars($trans['description']) ?></h4>
                    <p class="search-notes"><?= !empty($trans['notes']) ? htmlspecialchars($trans['notes']) : 'No notes added' ?></p>
                </div>
            </div>
        </td>
        
        <td><span class="category-badge search-category" style="<?= $badge_style ?> border: none;"><?= htmlspecialchars($trans['category']) ?></span></td>
        
        <td class="date-cell"><?= $formatted_date ?></td>
        <td class="payment-cell search-payment"><?= htmlspecialchars($trans['payment_method']) ?></td>
        <td class="amount-cell"><?= $currency_symbol ?><?= number_format($trans['amount'], 2) ?></td>
        
        <td>
            <div class="actions-cell">
                <button class="action-btn" onclick='openEditModal(<?= json_encode($trans) ?>)'><i data-lucide="edit-2" size="14"></i></button>
                <button class="action-btn delete" onclick="openDeleteModal('delete_transaction.php?id=<?= $trans['id'] ?>')"><i data-lucide="trash-2" size="14"></i></button>
            </div>
        </td>
    </tr>
<?php endforeach; ?>
                    <?php endif; ?>
                </tbody>

            </table>
        </div>

    </main>

    <!-- Add Expense Modal Overlay (Copy from dashboard.php) -->
    <div id="expenseModal" class="modal-overlay">
      <div class="modal-content">
        
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">New record</span>
            <h2>Add an expense</h2>
          </div>
          <button class="close-modal" onclick="toggleModal()">
            <i data-lucide="x" size="24"></i></button>
        </div>

        <form action="add_expense.php" method="POST" class="modal-form">
          
          <div class="form-group">
            <label>Expense description</label>
            <input type="text" name="description" placeholder="e.g. Weekly groceries" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Amount (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)

</label>
              <input type="number" name="amount" placeholder="0.00" step="0.01" required>
            </div>

            <!-- FIXED CATEGORY DROPDOWN -->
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

        <!-- Edit Expense Modal Overlay -->
    <div id="editExpenseModal" class="modal-overlay">
      <div class="modal-content">
        
        <div class="modal-header">
          <div>
            <span class="modal-eyebrow">Update record</span>
            <h2>Edit expense</h2>
          </div>
          <button class="close-modal" onclick="toggleEditModal()">
            <i data-lucide="x" size="24"></i>
          </button>
        </div>

               <form action="update_transaction.php" method="POST" class="modal-form">
          
          <input type="hidden" name="trans_id" id="edit-trans-id">

          <div class="form-group">
            <label>Expense description</label>
            <input type="text" name="description" id="edit-description" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Amount (PHP)</label>
              <input type="number" name="amount" id="edit-amount" step="0.01" required>
            </div>

            <!-- FIXED CATEGORY DROPDOWN -->
            <div class="form-group">
              <label>Category</label>
              <select name="category" id="edit-category" required>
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
              <input type="date" name="date" id="edit-date" required>
            </div>
            <div class="form-group">
              <label>Payment method</label>
              <select name="payment_method" id="edit-payment" required>
                <option value="Cash">Cash</option>
                <option value="Credit Card">Credit Card</option>
                <option value="GCash">GCash</option>
                <option value="Online Banking">Online Banking</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label>Notes <span style="color: #9ca3af; font-weight: normal;">Optional</span></label>
            <textarea name="notes" id="edit-notes" rows="3"></textarea>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="toggleEditModal()">Cancel</button>
            <button type="submit" class="btn-submit">Save changes</button>
          </div>
        </form>

      </div>
    </div>

        <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay">
      <div class="modal-content" style="max-width: 400px; text-align: center;">
        
        <div class="modal-header" style="justify-content: center; margin-bottom: 10px;">
          <div class="stat-icon" style="background: #fee2e2; color: #dc2626; width: 50px; height: 50px; border-radius: 50%;">
            <i data-lucide="alert-triangle" size="24"></i>
          </div>
        </div>

        <h2 style="font-size: 1.25rem; margin-bottom: 8px; color: #111827;">Delete this expense?</h2>
        <p style="font-size: 0.9rem; color: #6b7280; margin-bottom: 24px;">
          This action cannot be undone. This expense will be permanently removed from your records.
        </p>

        <div class="modal-footer" style="justify-content: center; margin-top: 0;">
          <button type="button" class="btn-cancel" onclick="toggleDeleteModal(event)">Cancel</button>
          <a href="#" id="confirmDeleteBtn" class="btn-submit" style="background: #dc2626; text-decoration: none; color: white;">Delete</a>
        </div>

      </div>
    </div>

        <script>
            function checkCategoriesAndOpen() {
                <?php if (empty($custom_categories)): ?>
                    alert("Please create a budget category first before adding an expense.");
                    window.location.href = "budgets.php";
                <?php else: ?>
                    toggleModal();
                <?php endif; ?>
            }
        </script>

    <!-- Custom JS -->
    <script src="js/dashboard.js"></script>
    <script src="js/profile-photo.js"></script>
</body>
</html>