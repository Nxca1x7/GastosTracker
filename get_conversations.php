<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$active_conv_id = (int)($_SESSION['active_conversation_id'] ?? 0);

// We only want to show conversations that actually have messages!
$stmt = $conn->prepare("
    SELECT c.id, c.title, c.created_at 
    FROM gio_conversations c
    JOIN gio_chat_history h ON c.id = h.conversation_id
    WHERE c.user_id = ? 
    GROUP BY c.id
    ORDER BY c.created_at DESC 
    LIMIT 20
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$convs = [];
while ($row = $result->fetch_assoc()) {
    $convs[] = [
        'id' => $row['id'],
        'title' => $row['title'],
        'date' => date('M d, Y', strtotime($row['created_at'])),
        'is_active' => ($row['id'] == $active_conv_id)
    ];
}

echo json_encode($convs);
?>