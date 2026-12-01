<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $trans_id = $_POST['trans_id'];
    $description = $_POST['description'];
    $amount = $_POST['amount'];
    $category = $_POST['category'];
    $date = $_POST['date'];
    $payment_method = $_POST['payment_method'];
    $notes = $_POST['notes'];

    // Update the transaction in the database
    $stmt = $conn->prepare("UPDATE transactions SET description=?, amount=?, category=?, date=?, payment_method=?, notes=? WHERE id=? AND user_id=?");
    
    // FIXED: The string "sdsssssi" matches the 8 variables correctly
    $stmt->bind_param("sdsssssi", $description, $amount, $category, $date, $payment_method, $notes, $trans_id, $user_id);
    
    if ($stmt->execute()) {
        header("Location: transactions.php");
        exit();
    } else {
        echo "Error updating record: " . $stmt->error;
    }
    $stmt->close();
}
?>