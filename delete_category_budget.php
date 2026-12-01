<?php
session_start();
include 'db.php';

if (isset($_GET['id'])) {
    $cat_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("DELETE FROM category_budgets WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $cat_id, $user_id);
    $stmt->execute();
    
    header("Location: budgets.php");
    exit();
}
?>