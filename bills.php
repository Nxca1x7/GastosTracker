<?php
session_start();
include 'db.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$fullName = $_SESSION['user_name'] ?? 'User';
$today = date('Y-m-d');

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

// Handle Adding a Bill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_bill'])) {
    $bill_name = trim($_POST['bill_name']);
    $amount = (float)$_POST['amount'];
    $due_date = $_POST['due_date'];
    $category = $_POST['category'] ?? 'General';
    $notes = trim($_POST['notes'] ?? '');

    $stmt = $conn->prepare("INSERT INTO bill_reminders (user_id, bill_name, amount, due_date, category, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isdsss", $user_id, $bill_name, $amount, $due_date, $category, $notes);
    $stmt->execute();
    $stmt->close();
    
    
    include 'check_bills.php'; 
    
    header("Location: bills.php");
    exit();
}

// Handle Marking as Paid
if (isset($_GET['pay_id'])) {
    $bill_id = (int)$_GET['pay_id'];
    
    // 1. Fetch the bill details first so we know what to add to expenses
    $stmt = $conn->prepare("SELECT * FROM bill_reminders WHERE id = ? AND user_id = ? AND status = 'Pending'");
    $stmt->bind_param("ii", $bill_id, $user_id);
    $stmt->execute();
    $bill = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($bill) {
        // 2. Mark the bill as Paid
        $upd = $conn->prepare("UPDATE bill_reminders SET status = 'Paid' WHERE id = ?");
        $upd->bind_param("i", $bill_id);
        $upd->execute();
        $upd->close();

        // 3. Automatically add this to the transactions (expenses) table
        $description = "Paid Bill: " . $bill['bill_name'];
        $amount = $bill['amount'];
        $category = $bill['category'];
        $date = date('Y-m-d'); // Use today's date as the payment date
        $payment_method = "Cash"; // Default payment method for bills
        $notes = "Automatically recorded from Bill Reminders.";

        $trans_stmt = $conn->prepare("INSERT INTO transactions (user_id, description, amount, category, date, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $trans_stmt->bind_param("isdssss", $user_id, $description, $amount, $category, $date, $payment_method, $notes);
        $trans_stmt->execute();
        $newExpenseId = $conn->insert_id;
        $trans_stmt->close();

        // 4. (Optional) Trigger the "Expense Confirmation" notification
        require_once 'notifications_helper.php';
        $prefs = getUserNotificationPrefs($conn, $user_id);
        
        if (!empty($prefs['expense_confirmation'])) {
            createNotification($conn, $user_id, "Expense recorded", 
                "Your bill payment of ₱" . number_format($amount, 2) . " was saved to your expenses.", 
                'transaction', $newExpenseId);
        }
    }
    
    // 5. Redirect back
    header("Location: bills.php");
    exit();
}

// Fetch Bills
$stmt = $conn->prepare("SELECT * FROM bill_reminders WHERE user_id = ? AND status = 'Pending' ORDER BY due_date ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bills_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Reminders - GastosTracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .bill-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; margin-top: 24px; }
        .bill-card { background: white; border-radius: 16px; padding: 24px; border: 1px solid #f3f4f6; box-shadow: 0 4px 12px rgba(0,0,0,0.03); transition: transform 0.2s; }
        .bill-card:hover { transform: translateY(-2px); }
        .bill-card.overdue { border-left: 6px solid #ef4444; }
        .bill-card.upcoming { border-left: 6px solid #f59e0b; }
        .bill-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .bill-header h3 { margin: 0; font-size: 1.2rem; color: #111827; font-weight: 700; }
        .bill-amount { font-size: 1.8rem; font-weight: 800; color: #7c3aed; margin: 16px 0; }
        .bill-date { font-size: 0.9rem; color: #6b7280; display: flex; align-items: center; gap: 8px; font-weight: 500; }
        .bill-actions { margin-top: 24px; display: flex; gap: 12px; }
        .btn-pay { background: #ecfdf5; color: #047857; border: 1px solid #d1fae5; padding: 10px 16px; border-radius: 8px; font-size: 0.9rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s; width: 100%; justify-content: center; }
        .btn-pay:hover { background: #d1fae5; }
        
        
        .modal-content { background: white; padding: 32px; border-radius: 16px; width: 100%; max-width: 420px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .form-input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-family: inherit; margin-top: 6px; }
    </style>
</head>
<body class="<?= ($userPrefs['theme_preference'] ?? 'Light lavender') === 'Dark mode' ? 'dark-theme' : 'theme-lavender' ?>">
    

    <!-- Top Navigation -->
    <nav class="top-nav">
        <a href="dashboard.php" class="brand-area">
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
            <a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" size="18"></i> Reports</a>
            <a href="ai-assistant.php" class="nav-link"><i data-lucide="sparkles" size="18"></i> GIO Assistant</a>
        </div>

        <div class="header-actions">
            <button class="icon-btn"><i data-lucide="search" size="18"></i></button>
            
            <!-- Bills Icon (Next to Search) -->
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
        <header class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div class="page-title">
                <span class="eyebrow">PAYMENTS</span>
                <h1>Bill Reminders</h1>
                <p>Keep track of your upcoming and overdue payments.</p>
            </div>
            <button class="btn-primary" onclick="document.getElementById('addBillModal').classList.add('active')">
                <i data-lucide="plus" size="18"></i> Add Bill
            </button>
        </header>

        <!-- Bill Grid -->
        <div class="bill-grid">
            <?php if ($bills_result->num_rows === 0): ?>
                <div style="grid-column: 1 / -1; padding: 40px; text-align: center; background: white; border-radius: 16px; border: 1px dashed #d1d5db;">
                    <p style="color: #6b7280; font-size: 0.95rem;">No pending bills. You're all caught up!</p>
                </div>
            <?php else: ?>
                <?php while($bill = $bills_result->fetch_assoc()): 
                    $is_overdue = ($bill['due_date'] < $today);
                    $card_class = $is_overdue ? 'overdue' : 'upcoming';
                ?>
                    <div class="bill-card <?= $card_class ?>">
                        <div class="bill-header">
                            <h3><?= htmlspecialchars($bill['bill_name']) ?></h3>
                            <span class="badge" style="background: <?= $is_overdue ? '#fee2e2; color: #dc2626;' : '#fef3c7; color: #b45309;' ?>; padding: 6px 12px; border-radius: 6px; font-size: 0.75rem; font-weight: 800;">
                                <?= $is_overdue ? 'OVERDUE' : 'UPCOMING' ?>
                            </span>
                        </div>
                        <div class="bill-amount"><?= $currency_symbol ?><?= number_format($bill['amount'], 2) ?></div>
                        <div class="bill-date">
                            <i data-lucide="calendar" size="16"></i> Due: <?= date('M d, Y', strtotime($bill['due_date'])) ?>
                        </div>
                        <?php if($bill['notes']): ?>
                            <p style="font-size: 0.85rem; color: #6b7280; margin-top: 12px;"><?= htmlspecialchars($bill['notes']) ?></p>
                        <?php endif; ?>
                        
                        <div class="bill-actions">
                            <a href="bills.php?pay_id=<?= $bill['id'] ?>" class="btn-pay">
                                <i data-lucide="check-circle" size="18"></i> Mark as Paid
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Bill Modal Overlay -->
<div id="addBillModal" class="modal-overlay">
  <div class="modal-content">
    
    <div class="modal-header">
      <div>
        <span class="modal-eyebrow">New Payment</span>
        <h2>Add a Bill</h2>
      </div>
      <button class="close-modal" onclick="document.getElementById('addBillModal').classList.remove('active')">
            <i data-lucide="x" size="24"></i>
      </button>
    </div>

    <form method="POST" action="bills.php" class="modal-form">
      
      <div class="form-group">
        <label>Bill Name</label>
        <input type="text" name="bill_name" placeholder="e.g. Apartment Rent" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Amount (<?= $userPrefs['default_currency'] ?? 'PHP' ?>)</label>
          <input type="number" step="0.01" name="amount" placeholder="0.00" required>
        </div>

        <div class="form-group">
          <label>Due Date</label>
          <input type="date" name="due_date" required>
        </div>
      </div>

      <div class="form-group">
        <label>Notes <span style="color: #9ca3af; font-weight: normal;">Optional</span></label>
        <textarea name="notes" placeholder="Add helpful details..." rows="3"></textarea>
      </div>

      <div class="modal-footer">
       <button type="button" class="btn-cancel" onclick="document.getElementById('addBillModal').classList.remove('active')">Cancel</button>
        <button type="submit" name="add_bill" class="btn-submit">Save Bill</button>
      </div>

    </form>
  </div>
</div>
    
        <script>
        // Pass currency symbol to JS
        const currencySymbol = "<?= $currency_symbol ?>";
    </script>

    <!-- Load external scripts -->
    <script src="js/profile-photo.js"></script>
    <script src="js/dashboard.js"></script>
    
    <script>
        // Close modal if clicking outside the box
        const addBillModal = document.getElementById('addBillModal');
        if (addBillModal) {
            addBillModal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        }

        // Re-initialize icons
        if (typeof lucide !== "undefined") {
            lucide.createIcons();
        }
    </script>
</body>
</html>