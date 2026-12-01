<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cat_id = $_POST['cat_id'];
    $name = $_POST['category_name'];
    $limit = $_POST['budget_limit'];
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("UPDATE category_budgets SET category_name=?, budget_limit=? WHERE id=? AND user_id=?");
    $stmt->bind_param("sdii", $name, $limit, $cat_id, $user_id);
    $stmt->execute();
    
    header("Location: budgets.php");
    exit();
}
?>