<?php
include 'db.php';
require_once 'notifications_helper.php';

// 1. FORCE THE TIMEZONE SO PHP KNOWS TODAY'S REAL DATE
date_default_timezone_set('Asia/Manila');

$users_query = $conn->query("SELECT DISTINCT user_id FROM bill_reminders WHERE status = 'Pending'");

while ($row = $users_query->fetch_assoc()) {
    $user_id = $row['user_id'];
    $prefs = getUserNotificationPrefs($conn, $user_id);
    
    $stmt = $conn->prepare("SELECT * FROM bill_reminders WHERE user_id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $bills = $stmt->get_result();
    
    // 2. GET TODAY'S DATE AS A STRING (e.g., "2026-11-29")
    $today_str = date('Y-m-d');
    
    while ($bill = $bills->fetch_assoc()) {
        $due_date_str = $bill['due_date'];
        
        // 3. CALCULATE DAYS DIFFERENCE USING DATE OBJECTS
        $today_obj = new DateTime($today_str);
        $due_obj = new DateTime($due_date_str);
        $days_until_due = (int)$today_obj->diff($due_obj)->format("%r%a"); 

        // 1. UPCOMING BILLS
        if (!empty($prefs['upcoming_bill_reminders']) && $days_until_due >= 0 && $days_until_due <= 3) {
            $title = "Bill Reminder: " . $bill['bill_name'];
            
            if ($days_until_due == 0) {
                $time_text = "is due TODAY";
            } elseif ($days_until_due == 1) {
                $time_text = "is due TOMORROW";
            } else {
                $time_text = "is due in " . $days_until_due . " days";
            }
            
            $message = "Your bill '" . $bill['bill_name'] . "' (₱" . number_format($bill['amount'], 2) . ") " . $time_text . ".";
            
            createNotification($conn, $user_id, $title, $message, 'bill', $bill['id']);
        }

        // 2. OVERDUE BILLS
        if (!empty($prefs['overdue_bill_reminders']) && $days_until_due < 0) {
            $title = "Overdue Bill: " . $bill['bill_name'];
            $message = "Your bill '" . $bill['bill_name'] . "' (₱" . number_format($bill['amount'], 2) . ") was due " . abs($days_until_due) . " day(s) ago.";
            
            createNotification($conn, $user_id, $title, $message, 'bill', $bill['id']);
        }
    }
    $stmt->close();
}

echo "Bill checks complete. Notifications generated.";
?>