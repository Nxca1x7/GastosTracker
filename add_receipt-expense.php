<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$amount = (float)$_POST['amount'];
$category = $_POST['category'];
$description = $_POST['description'] ?? 'Scanned Receipt';
$date = date('Y-m-d');
$payment = 'Cash';

$stmt = $conn->prepare("INSERT INTO transactions (user_id, description, amount, category, date, payment_method) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isdsss", $user_id, $description, $amount, $category, $date, $payment);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}
?>