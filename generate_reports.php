<?php
include 'db.php';
require_once 'notifications_helper.php';
date_default_timezone_set('Asia/Manila');

// Get all users
$users_query = $conn->query("SELECT id FROM users");

while ($row = $users_query->fetch_assoc()) {
    $user_id = $row['id'];
    $prefs = getUserNotificationPrefs($conn, $user_id);
    
    $today = date('Y-m-d');
    $day_of_week = date('N'); // 1 (Monday) to 7 (Sunday)
    $day_of_month = date('j'); // 1 to 31

    // ==========================================
    // 1. WEEKLY REPORT 
    // ==========================================
    // For testing purposes right now, this triggers every day. 
    // Change `>= 1` back to `== 7` for Sunday before deploying!
    if ($day_of_week == 7 && !empty($prefs['weekly_expense_summary'])) {
        
        $checkStmt = $conn->prepare("SELECT notification_id FROM notifications WHERE user_id = ? AND title = 'Weekly Expense Summary' AND DATE(created_at) = CURDATE()");
        $checkStmt->bind_param("i", $user_id);
        $checkStmt->execute();
        $alreadySent = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if (!$alreadySent) {
            // Get total spent this week (last 7 days)
            $week_start = date('Y-m-d', strtotime('-7 days'));
            $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND date >= ?");
            $stmt->bind_param("is", $user_id, $week_start);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();

            if ($total > 0) {
                $title = "Weekly Expense Summary";
                $message = "You spent ₱" . number_format($total, 2) . " over the last 7 days. Click to view your full report!";
                createNotification($conn, $user_id, $title, $message, 'report');
            }
        }
    } // <--- CLOSED PROPERLY

    // ==========================================
    // 2. MONTHLY REPORT 
    // ==========================================
    if ($day_of_month == 1 && !empty($prefs['monthly_expense_summary'])) {
        
        $checkStmt = $conn->prepare("SELECT notification_id FROM notifications WHERE user_id = ? AND title = 'Monthly Financial Overview' AND DATE(created_at) = CURDATE()");
        $checkStmt->bind_param("i", $user_id);
        $checkStmt->execute();
        $alreadySent = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if (!$alreadySent) {
            // Get total spent last month
            $last_month_start = date('Y-m-01', strtotime('first day of last month'));
            $last_month_end = date('Y-m-t', strtotime('last day of last month'));
            
            $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND date BETWEEN ? AND ?");
            $stmt->bind_param("iss", $user_id, $last_month_start, $last_month_end);
            $stmt->execute();
            $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();

            if ($total > 0) {
                $title = "Monthly Financial Overview";
                $message = "Your total expenses for last month were ₱" . number_format($total, 2) . ". Click to see your category breakdown.";
                createNotification($conn, $user_id, $title, $message, 'report');
            }
        }
    } // <--- CLOSED PROPERLY

    // ==========================================
    // 3. GIO SPENDING INSIGHTS 
    // ==========================================
    if ($day_of_week >= 1 && !empty($prefs['gio_spending_insights'])) {
        
        $checkStmt = $conn->prepare("SELECT notification_id FROM notifications WHERE user_id = ? AND title = 'GIO Financial Insight' AND DATE(created_at) = CURDATE()");
        $checkStmt->bind_param("i", $user_id);
        $checkStmt->execute();
        $alreadySent = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if (!$alreadySent) {
            // Find the highest spending category this month
            $month_start = date('Y-m-01');
            $stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? AND date >= ? GROUP BY category ORDER BY total DESC LIMIT 1");
            $stmt->bind_param("is", $user_id, $month_start);
            $stmt->execute();
            $top_cat = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($top_cat) {
                $title = "GIO Financial Insight";
                $message = "I noticed " . htmlspecialchars($top_cat['category']) . " is your biggest expense this month at ₱" . number_format($top_cat['total'], 2) . ". Consider setting a strict budget for it!";
                createNotification($conn, $user_id, $title, $message, 'insight');
            }
        }
    } 

} 

echo "Report generation complete.";
?>