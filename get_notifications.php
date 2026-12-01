<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unread_count' => 0, 'html' => '']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Get unread count
$countStmt = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0");
$countStmt->bind_param("i", $user_id);
$countStmt->execute();
$unread_count = $countStmt->get_result()->fetch_assoc()['c'];
$countStmt->close();

// Get latest 5 notifications for the dropdown
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$html = '';
if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
        $bg = $row['is_read'] ? '#ffffff' : '#f3e8ff'; 
        
        // Determine where this notification should link to
        $link = "javascript:void(0);"; 
        if ($row['type'] == 'report' || $row['type'] == 'insight') {
            $link = "reports.php";
        } elseif ($row['type'] == 'bill') {
            $link = "bills.php";
        } elseif ($row['type'] == 'transaction') {
            $link = "transactions.php";
        }

        $html .= '<div class="notif-item" onclick="window.location.href=\''.$link.'\'" style="background: '.$bg.'; padding: 12px; border-bottom: 1px solid #f3f4f6; cursor: pointer;">';
        $html .= '<div class="notif-icon"><i data-lucide="bell" size="18"></i></div>';
        $html .= '<div class="notif-content">';
        $html .= '<h4 style="margin:0; font-size:0.85rem;">' . htmlspecialchars($row['title']) . '</h4>';
        $html .= '<p style="margin:0; font-size:0.75rem; color:#6b7280;">' . htmlspecialchars($row['message']) . '</p>';
        $html .= '</div></div>';
    }
} else {
    $html = '<div style="padding: 20px; text-align: center; color: #6b7280; font-size: 0.85rem;">No notifications yet.</div>';
}

echo json_encode(['unread_count' => $unread_count, 'html' => $html]);

// Mark them as read so the dot goes away next time
$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");