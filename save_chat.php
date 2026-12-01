<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$conv_id = (int)($_SESSION['active_conversation_id'] ?? 0);
$role = $_POST['role'] ?? '';
$message = $_POST['message'] ?? '';

if ($role && $message && $conv_id > 0) {
    // 1. Save the message
    $stmt = $conn->prepare("INSERT INTO gio_chat_history (user_id, conversation_id, role, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $user_id, $conv_id, $role, $message);
    $stmt->execute();
    $stmt->close();

    // 2. If this is the first USER message, auto-title the conversation
    if ($role === 'user') {
        $checkTitle = $conn->prepare("SELECT title FROM gio_conversations WHERE id = ?");
        $checkTitle->bind_param("i", $conv_id);
        $checkTitle->execute();
        $currentTitle = $checkTitle->get_result()->fetch_assoc()['title'];
        $checkTitle->close();

        if ($currentTitle === 'New Conversation') {
            $newTitle = strip_tags($message);
            $newTitle = strlen($newTitle) > 30 ? substr($newTitle, 0, 30) . '...' : $newTitle;
            
            $updateTitle = $conn->prepare("UPDATE gio_conversations SET title = ? WHERE id = ?");
            $updateTitle->bind_param("si", $newTitle, $conv_id);
            $updateTitle->execute();
            $updateTitle->close();
        }
    }
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}
?>