<?php
session_start();
include 'db.php'; // Connect to the database

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $amount = $_POST['amount'];
    $period = $_POST['period'];

    // Insert the new budget into the database
    // We removed the budget name, so we just insert the user, amount, and period
    $stmt = $conn->prepare("INSERT INTO budgets (user_id, amount, period) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $user_id, $amount, $period);
    
    if ($stmt->execute()) {
        // Success! Go back to the dashboard
        header("Location: dashboard.php");
        exit();
    } else {
        echo "Error saving budget: " . $stmt->error;
    }
    $stmt->close();
}
?>