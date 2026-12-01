<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['reply' => 'Please log in first.']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$question = strtolower(trim($_POST['question'] ?? ''));

$reply = "I'm not sure how to answer that yet. Try asking about your biggest expenses, your budget, or your monthly spending.";

// 1. Monthly Spending
if (strpos($question, 'month') !== false || strpos($question, 'spend') !== false) {
    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM transactions WHERE user_id = ? AND MONTH(date) = MONTH(CURRENT_DATE())");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $reply = "You have spent ₱" . number_format($total, 2) . " so far this month.";
}
// 2. Biggest Expenses
elseif (strpos($question, 'biggest') !== false || strpos($question, 'highest') !== false) {
    $stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY category ORDER BY total DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $top_cat = $stmt->get_result()->fetch_assoc();
    if ($top_cat) {
        $reply = "Your biggest expense category is " . $top_cat['category'] . " (₱" . number_format($top_cat['total'], 2) . ").";
    } else {
        $reply = "You don't have any recorded expenses yet.";
    }
}
// 3. Budget
elseif (strpos($question, 'budget') !== false) {
    $stmt = $conn->prepare("SELECT amount FROM budgets WHERE user_id = ? AND period = 'Monthly' ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $budget = $stmt->get_result()->fetch_assoc()['amount'] ?? 0;
    
    $stmt = $conn->prepare("SELECT SUM(amount) as spent FROM transactions WHERE user_id = ? AND MONTH(date) = MONTH(CURRENT_DATE())");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $spent = $stmt->get_result()->fetch_assoc()['spent'] ?? 0;
    
    if ($budget > 0) {
        $reply = "Your monthly budget is ₱" . number_format($budget, 2) . ". You've spent ₱" . number_format($spent, 2) . ", leaving you with ₱" . number_format($budget - $spent, 2) . ".";
    } else {
        $reply = "You haven't set a monthly budget yet.";
    }
}
// 4. Category Most Spent On
elseif (strpos($question, 'category') !== false || strpos($question, 'most on') !== false) {
    $stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY category ORDER BY total DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $top_cat = $stmt->get_result()->fetch_assoc();
    if ($top_cat) {
        $reply = "You spend the most on " . $top_cat['category'] . " (₱" . number_format($top_cat['total'], 2) . ").";
    } else {
        $reply = "No expenses recorded yet.";
    }
}
// 5. Reduce Expenses
elseif (strpos($question, 'reduce') !== false || strpos($question, 'save') !== false) {
    $stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY category ORDER BY total DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $top_cat = $stmt->get_result()->fetch_assoc();
    if ($top_cat) {
        $reply = "Your highest expense is " . $top_cat['category'] . " (₱" . number_format($top_cat['total'], 2) . "). Try limiting your spending in this category to save more money!";
    } else {
        $reply = "Track some expenses first, then I can give you advice.";
    }
}

echo json_encode(['reply' => $reply]);
?>