<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['message' => "Please log in first."]);
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Receive the amount extracted by Tesseract
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    
    $amount = (float)$_POST['amount'];
    
    // Set the details for the transaction
    $merchant = "Scanned Receipt";
    $category = "Food"; 
    $date = date('Y-m-d');
    $payment = "Cash";

    // Save to database!
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, description, amount, category, date, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $notes = "Scanned automatically by GIO OCR.";
    $stmt->bind_param("isdssss", $user_id, $merchant, $amount, $category, $date, $payment, $notes);
    
    if ($stmt->execute()) {
        $response = "I analyzed your receipt! 🧾<br><br>";
        $response .= "<b>Detected Amount:</b> ₱" . number_format($amount, 2) . "<br>";
        $response .= "<b>Category:</b> " . $category . "<br><br>";
        $response .= "✅ <b>I have automatically saved this as an expense in your Transactions.</b>";
        
        echo json_encode(['message' => $response]);
    } else {
        echo json_encode(['message' => "I read the receipt, but failed to save it to the database."]);
    }
} else {
    echo json_encode(['message' => "No amount data received."]);
}
?>