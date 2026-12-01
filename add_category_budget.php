<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $category_name = trim($_POST['category_name']);
    $budget_limit = $_POST['budget_limit'];

    $stmt = $conn->prepare("INSERT INTO category_budgets (user_id, category_name, budget_limit) VALUES (?, ?, ?)");
    $stmt->bind_param("isd", $user_id, $category_name, $budget_limit);
    
    if ($stmt->execute()) {
        header("Location: budgets.php");
        exit();
    } else {
        echo "Error creating category: " . $stmt->error;
    }
    $stmt->close();
}
?>