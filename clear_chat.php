<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $conn->query("DELETE FROM gio_chat_history WHERE user_id = $user_id");
}

echo json_encode(['status' => 'success']);
?>