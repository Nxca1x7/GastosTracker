<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $description = $_POST['description'];
    $amount = $_POST['amount'];
    $category = $_POST['category'];
    $date = $_POST['date'];
    $payment_method = $_POST['payment_method'];
    $notes = $_POST['notes'];

    // 1. Insert the expense
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, description, amount, category, date, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isdssss", $user_id, $description, $amount, $category, $date, $payment_method, $notes);
    
    if ($stmt->execute()) {
        
        
        $newExpenseId = $conn->insert_id; // Get the ID of the expense we just added
        
        require_once 'notifications_helper.php';
        $prefs = getUserNotificationPrefs($conn, $user_id);

        // Only send if the user turned it ON in settings
        if (!empty($prefs['expense_confirmation'])) {
            createNotification(
                $conn, 
                $user_id, 
                "Expense recorded", 
                "Your expense of ₱" . number_format($amount, 2) . " was saved.", 
                'transaction', 
                $newExpenseId
            );
        }
        
        // 2. ADD THIS NEW UNUSUAL EXPENSE CHECK 
        checkUnusualExpense($conn, $user_id, $category, $amount, $newExpenseId);

        // Redirect back
        $referer = $_SERVER['HTTP_REFERER'] ?? 'transactions.php';
        header("Location: " . $referer);
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>