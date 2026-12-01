<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $trans_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Make sure the user can only delete their own transaction
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $trans_id, $user_id);

    if ($stmt->execute()) {
        // Success, go back to transactions page
        header("Location: transactions.php");
        exit();
    } else {
        echo "Error deleting record: " . $conn->error;
    }
}
?>