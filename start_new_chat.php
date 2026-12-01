<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    // Create a new conversation
    $conn->query("INSERT INTO gio_conversations (user_id) VALUES ('$user_id')");
    $_SESSION['active_conversation_id'] = $conn->insert_id;
}

echo json_encode(['status' => 'success']);
?>