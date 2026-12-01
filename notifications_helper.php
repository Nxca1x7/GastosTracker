<?php
/**
 * notifications_helper.php
 * Include this file wherever you need to generate notifications.
 * Requires $conn and $user_id in scope (or pass them explicitly).
 */

function createNotification($conn, $userId, $title, $message, $type, $relatedId = null) {
    // De-duplication guard
    if ($relatedId !== null) {
        $dupStmt = $conn->prepare(
            "SELECT notification_id FROM notifications
             WHERE user_id = ? AND type = ? AND related_id = ? AND title = ?
             AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
             LIMIT 1"
        );
        $dupStmt->bind_param("isis", $userId, $type, $relatedId, $title);
        $dupStmt->execute();
        $dupStmt->store_result();
        if ($dupStmt->num_rows > 0) {
            $dupStmt->close();
            return false;
        }
        $dupStmt->close();
    }

    $stmt = $conn->prepare(
        "INSERT INTO notifications (user_id, title, message, type, related_id)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("isssi", $userId, $title, $message, $type, $relatedId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getUserNotificationPrefs($conn, $userId) {
    $stmt = $conn->prepare(
        "SELECT * FROM notification_preferences WHERE user_id = ? LIMIT 1"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $res ?: [];
}


/**
 * Checks if an expense is unusually high compared to past spending in the same category.
 */
function checkUnusualExpense($conn, $userId, $category, $newAmount, $newExpenseId) {
    // 1. Get the user's preferences
    $prefs = getUserNotificationPrefs($conn, $userId);
    
    // 2. If the user turned this feature OFF, stop here.
    if (empty($prefs['unusual_expense_alerts'])) {
        return false;
    }

    // 3. Fetch the last 30 days of expenses in this specific category
    $stmt = $conn->prepare(
        "SELECT amount FROM transactions 
         WHERE user_id = ? AND category = ? 
         AND date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         AND id != ?"
    );
    // We exclude the new expense (id != ?) so it doesn't skew the average
    $stmt->bind_param("isi", $userId, $category, $newExpenseId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $pastAmounts = [];
    while ($row = $result->fetch_assoc()) {
        $pastAmounts[] = (float)$row['amount'];
    }
    $stmt->close();

    // 4. Require at least 5 past transactions to prevent false alarms for new users
    if (count($pastAmounts) < 5) {
        return false;
    }

    // 5. Calculate the average of past expenses
    $average = array_sum($pastAmounts) / count($pastAmounts);

    // 6. Detection Rule: Is the new expense more than 2x the average?
    if ($newAmount > ($average * 2)) {
        $title = "Unusual Expense Detected";
        $message = "Your ₱" . number_format($newAmount, 2) . " expense in {$category} is much higher than your usual ₱" . number_format($average, 2) . " average.";
        
        // Send the notification!
        createNotification($conn, $userId, $title, $message, 'transaction', $newExpenseId);
        return true;
    }

    return false;
}