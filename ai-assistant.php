<?php
session_start();

// Connect to the database
include 'db.php';

// 1. Set the correct timezone so the greeting matches your actual local time
date_default_timezone_set('Asia/Manila');

// Redirect to login if not logged in
if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fullName = $_SESSION['user_name'];
$nameParts = explode(" ", trim($fullName));
$firstName = $nameParts[0];

// 1. Handle "New Conversation" button
if (isset($_GET['new'])) {
    $conn->query("INSERT INTO gio_conversations (user_id, title) VALUES ('$user_id', 'New Conversation')");
    $_SESSION['active_conversation_id'] = $conn->insert_id;
    header("Location: ai-assistant.php");
    exit();
}

// 2. Set Active Conversation from URL (This is what makes history work!)
if (isset($_GET['conversation_id'])) {
    $_SESSION['active_conversation_id'] = (int)$_GET['conversation_id'];
}

// 3. Fallback if no active conversation
if (!isset($_SESSION['active_conversation_id'])) {
    $checkConv = $conn->query("SELECT id FROM gio_conversations WHERE user_id = '$user_id' ORDER BY id DESC LIMIT 1");
    if ($checkConv->num_rows > 0) {
        $_SESSION['active_conversation_id'] = $checkConv->fetch_assoc()['id'];
    } else {
        $conn->query("INSERT INTO gio_conversations (user_id, title) VALUES ('$user_id', 'New Conversation')");
        $_SESSION['active_conversation_id'] = $conn->insert_id;
    }
}

$active_conv_id = $_SESSION['active_conversation_id'];

// If user clicked "New Conversation"
if (isset($_GET['new'])) {
    $conn->query("INSERT INTO gio_conversations (user_id) VALUES ('$user_id')");
    $_SESSION['active_conversation_id'] = $conn->insert_id;
    header("Location: ai-assistant.php");
    exit();
}

// Determine active conversation
if (isset($_GET['conversation_id'])) {
    $_SESSION['active_conversation_id'] = (int)$_GET['conversation_id'];
}

// If no active conversation, create one (or fetch the latest)
if (!isset($_SESSION['active_conversation_id'])) {
    // Check if user has any conversations
    $checkConv = $conn->query("SELECT id FROM gio_conversations WHERE user_id = '$user_id' ORDER BY id DESC LIMIT 1");
    if ($checkConv->num_rows > 0) {
        $convRow = $checkConv->fetch_assoc();
        $_SESSION['active_conversation_id'] = $convRow['id'];
    } else {
        // Create a brand new conversation
        $conn->query("INSERT INTO gio_conversations (user_id) VALUES ('$user_id')");
        $_SESSION['active_conversation_id'] = $conn->insert_id;
    }
}

$active_conv_id = $_SESSION['active_conversation_id'];


// Fetch App Preferences (Currency & Theme)
$prefStmt = $conn->prepare("SELECT default_currency, theme_preference FROM users WHERE id = ?");
$prefStmt->bind_param("i", $user_id);
$prefStmt->execute();
$userPrefs = $prefStmt->get_result()->fetch_assoc();
$prefStmt->close();

$currency_symbol = '₱'; 
if (($userPrefs['default_currency'] ?? 'PHP') === 'USD') $currency_symbol = '$';
elseif (($userPrefs['default_currency'] ?? 'PHP') === 'EUR') $currency_symbol = '€';

// Get initials for profile picture
$initials = strtoupper(substr($firstName, 0, 1));
if (count($nameParts) > 1) {
    $lastName = end($nameParts);
    $initials .= strtoupper(substr($lastName, 0, 1));
}

// 2. Determine the time of day for the greeting and icon
$hour = date("H");
if ($hour < 12) {
    $greeting = "Good morning";
    $greeting_icon = "sun";
    $icon_color = "#f59e0b"; // Amber/Yellow for morning
} elseif ($hour < 18) {
    $greeting = "Good afternoon";
    $greeting_icon = "sun-medium";
    $icon_color = "#ea580c"; // Orange for afternoon
} else {
    $greeting = "Good evening";
    $greeting_icon = "moon";
    $icon_color = "#8b5cf6"; // Purple for evening
}

// 3. CALCULATE MONTH-END PREDICTION
$current_month = date('m');
$current_year = date('Y');
$current_day = date('j'); // Current day of the month (e.g., 15)
$days_in_month = date('t'); // Total days in this month (e.g., 30)

// Fetch total spent this month
$month_query = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE user_id = '$user_id' AND MONTH(date) = '$current_month' AND YEAR(date) = '$current_year'");
$month_data = $month_query->fetch_assoc();
$total_spent_this_month = $month_data['total'] ? $month_data['total'] : 0;

// Calculate prediction
$month_end_prediction = 0;
if ($total_spent_this_month > 0) {
    $daily_average = $total_spent_this_month / $current_day;
    $month_end_prediction = $daily_average * $days_in_month;
}

// Fetch Chat History for ACTIVE conversation only
$chatStmt = $conn->prepare("SELECT role, message FROM gio_chat_history WHERE user_id = ? AND conversation_id = ? ORDER BY created_at ASC");
$chatStmt->bind_param("ii", $user_id, $active_conv_id);
$chatStmt->execute();
$chatResult = $chatStmt->get_result();
$chatHistory = [];
while ($row = $chatResult->fetch_assoc()) {
    $chatHistory[] = $row;
}
$chatStmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assistant - GastosTracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/ai-assistant.css">
</head>
<body class="<?php 
    $theme = $userPrefs['theme_preference'] ?? 'Light lavender';
    if ($theme === 'Dark mode') echo 'dark-theme';
    elseif ($theme === 'System default') echo 'theme-system';
    else echo 'theme-lavender';
?>">

    <!-- Top Navigation -->
    <nav class="top-nav">
        <!-- Left: Logo & Brand -->
        <a href="ai-assistant.php" class="brand-area">
            <img src="gastos_logo.png" alt="GastosTracker Logo" class="brand-icon">
            <div class="brand-text-wrapper">
                <div class="brand-title">Gastos<span>Tracker</span></div>
                <div class="brand-tagline">SPEND SMARTER. LIVE BETTER.</div>
            </div>
        </a>

        <!-- Center: Navigation Pill -->
        <div class="nav-pill-container">
            <a href="dashboard.php" class="nav-link"><i data-lucide="layout-dashboard" size="18"></i> Overview</a>
            <a href="transactions.php" class="nav-link"><i data-lucide="receipt" size="18"></i> Transactions</a>
            <a href="budgets.php" class="nav-link"><i data-lucide="wallet" size="18"></i> Budgets</a>
            <a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" size="18"></i> Reports</a>
            <a href="ai-assistant.php" class="nav-link active"><i data-lucide="sparkles" size="18"></i> GIO Assistant</a>
        </div>

        <!-- Right: Actions & Profile -->
        <div class="header-actions">
            <button class="icon-btn"><i data-lucide="search" size="18"></i></button>
             <a href="bills.php" class="icon-btn" title="Bill Reminders" style="text-decoration: none; color: inherit;">
              <i data-lucide="file-text" size="18"></i>
             </a>
            <!-- Notification Dropdown -->
            <div class="notification-wrapper">
                <button class="icon-btn" onclick="toggleNotifications(event)">
                    <i data-lucide="bell" size="18"></i>
                    <div class="notification-dot"></div>
                </button>
                
                <div class="notifications-dropdown" id="notifDropdown">
                    <div class="notif-header">
                        <h3>Notifications</h3>
                        <span class="badge-new">3 new</span>
                    </div>
                    <div class="notif-list">
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Budget is looking healthy</h4>
                                <p>39% of your monthly budget has been used.</p>
                            </div>
                        </div>
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Food spending update</h4>
                                <p>Food remains your highest spending category this month.</p>
                            </div>
                        </div>
                        <div class="notif-item">
                            <div class="notif-icon"><i data-lucide="bell" size="18"></i></div>
                            <div class="notif-content">
                                <h4>Monthly summary ready</h4>
                                <p>Your latest expense report is now available.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CHANGED: Dynamic Profile Data -->
            <a href="settings.php" class="profile-menu" style="text-decoration: none; color: inherit;">
            <div class="profile-avatar"
                data-user-id="<?php echo (int)$_SESSION['user_id']; ?>"
                data-initials="<?php echo htmlspecialchars($initials); ?>"
                style="background: #a78bfa;">

                <?php echo htmlspecialchars($initials); ?>

            </div>
                <div class="profile-info">
                    <span class="profile-name"><?php echo $fullName; ?></span>
                    <span class="profile-subtext">Personal account</span>
                </div>
            </a>
        </div>
    </nav>

       <!-- Main Content -->
    <main class="main-content">
        <div class="ai-main-container">

            <!-- HISTORY DRAWER (Slide-out) -->
            <div id="historyDrawer" style="
                position: fixed; top: 0; right: -350px; width: 350px; height: 100vh;
                background: white; box-shadow: -5px 0 15px rgba(0,0,0,0.1);
                z-index: 1000; transition: right 0.3s ease; display: flex; flex-direction: column;
                border-left: 1px solid #f3f4f6;
            ">
                <div style="padding: 20px; border-bottom: 1px solid #f3f4f6; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 1.1rem;">Chat History</h3>
                    <button onclick="toggleHistoryDrawer()" style="background: none; border: none; cursor: pointer; color: #6b7280;">
                        <i data-lucide="x" size="20"></i>
                    </button>
                </div>
                <div id="historyList" style="flex: 1; overflow-y: auto; padding: 10px;">
                    <!-- JavaScript will load history items here -->
                </div>
            </div>

            <!-- Status Bar -->
            <div class="ai-status-bar">
                <div class="status-pill">
                    <div class="status-dot"></div>
                    <strong>Simulated AI</strong> 
                    <span>Responses are generated locally from your expense data</span>
                </div>

                <!-- Buttons -->
                <div style="display: flex; gap: 10px;">
                    <button class="btn-new-chat" onclick="toggleHistoryDrawer()" style="background: white; border: 1px solid #e5e7eb; color: #4b5563;">
                        <i data-lucide="history" size="18"></i> History
                    </button>
                    <button class="btn-new-chat" onclick="resetChat()">
                        <i data-lucide="plus-circle" size="18"></i> New conversation
                    </button>
                </div>
            </div>

            <!-- Hero Section -->
            <div class="ai-hero">
                
                <div class="ai-hero-text">
                    <!-- designed Greeting Badge -->
                    <div class="greeting-badge">
                       <span class="greeting-icon-wrapper">
                            <i data-lucide="<?php echo $greeting_icon; ?>" size="21" style="color: <?php echo $icon_color; ?>;"></i>
                            
                            <!-- This little star only shows up if it's evening -->
                            <?php if ($greeting_icon == 'moon'): ?>
                                <i data-lucide="star" class="tiny-star"></i>
                            <?php endif; ?>
                        </span>
                        <span>
                            <?php echo $greeting . ", " . htmlspecialchars($firstName); ?>!
                            Let's track your expenses!
                        </span>
                    </div>
                    
                    <!-- UPDATED TEXT -->
                    <h1>Hey! I'm GIO, your <span class="gradient-text">smart money buddy.</span></h1>
                    <p>I'm here to make managing your expenses easier. Ask me about your spending, discover where your money goes, and get helpful insights to make smarter financial decisions.</p>
                    
                    <!-- Redesigned Prediction Box -->
                    <div class="month-prediction">
                        <div class="prediction-icon-wrap">
                            <i data-lucide="sparkles" size="20"></i>
                        </div>
                        <div class="prediction-info">
                            <span class="label">Month-end prediction</span>
                            <span class="value">
                                <?= $currency_symbol ?><?php echo number_format($month_end_prediction, 2); ?>                                <span class="small">estimated spend</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Robot Visual (Image) -->
                <div class="ai-hero-visual">
                    <img src="ai-robot.png" alt="GastosTracker AI Robot" class="ai-robot-img">
                </div>
            </div>

            <!-- Suggestions -->
            <div id="chat-interface">
                <div class="suggestions-header">
                    <span>Try asking GIO Assistant</span>
                    <span>Based on your live records</span>
                </div>
                
                <div class="suggestions-grid">
                    <button class="suggestion-card" onclick="askAI('How much did I spend this month?')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="calendar" size="16"></i></div>
                            How much did I spend this month?
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>

                    <button class="suggestion-card" onclick="askAI('What are my biggest expenses?')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="bar-chart" size="16"></i></div>
                            What are my biggest expenses?
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>

                    <button class="suggestion-card" onclick="askAI('Which category do I spend the most on?')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="layout-grid" size="16"></i></div>
                            Which category do I spend the most on?
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>

                    <button class="suggestion-card" onclick="askAI('Am I staying within my budget?')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="wallet" size="16"></i></div>
                            Am I staying within my budget?
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>

                    <button class="suggestion-card" onclick="askAI('Analyze my spending habits.')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="sparkles" size="16"></i></div>
                            Analyze my spending habits.
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>

                    <button class="suggestion-card" onclick="askAI('How can I reduce my expenses?')">
                        <div class="suggestion-content">
                            <div class="suggestion-icon"><i data-lucide="credit-card" size="16"></i></div>
                            How can I reduce my expenses?
                        </div>
                        <i data-lucide="chevron-right" size="16" class="chevron"></i>
                    </button>
                </div>
            </div>

                        
                     
<!-- GIO CHAT INPUT -->
<div class="chat-input-wrapper">

    <form id="chat-form" onsubmit="handleFormSubmit(event)" style="width: 100%;">

        <div class="chat-input-main">

            <!-- Attachment preview -->
            <div id="attachment-preview" class="attachment-preview" style="display:none;">
                <div class="attachment-preview-content">
                    <img id="attachment-image-preview" src="" alt="Attachment preview" style="display:none;">
                    <div id="attachment-file-info"></div>
                </div>
                <button type="button" id="remove-attachment" class="remove-attachment" title="Remove attachment">
                    <i data-lucide="x"></i>
                </button>
            </div>

            <!-- Top Row -->
            <div class="input-top-row">

                <i data-lucide="message-circle" class="chat-input-icon"></i>

                <input
                    type="text"
                    id="chat-input"
                    placeholder="Hey! Ask GIO about your expenses..."
                    autocomplete="off"
                >

                <button type="submit" class="btn-send" id="send-button" title="Send message">
                    <i data-lucide="send"></i>
                </button>

            </div>

            <!-- Bottom Row -->
            <div class="input-bottom-row">

                <div class="left-controls">

                    <!-- Attachment Button -->
                    <button type="button" class="chat-tool-btn"
                            id="attach-button" title="Attach receipt or image">
                        <i data-lucide="paperclip"></i>
                    </button>

                    <input
                        type="file"
                        id="attachment-input"
                        accept="image/*,.pdf"
                        hidden
                    >

                                <!-- Voice Recording Button -->
                                <button type="button" class="chat-tool-btn"
                                        id="voice-button" title="Start voice input">
                                    <i data-lucide="mic"></i>
                                </button>

                                <span id="voice-status" class="voice-status"></span>

                            </div>

                            <span class="send-hint">Press Enter to send</span>

                        </div>

                    </div>

                </form>
            </div>

        </div>
    </main>

    <script>
        const savedChatHistory = <?php echo json_encode($chatHistory); ?>;
    </script>

    <!-- Load Tesseract.js for OCR -->
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>

    <script src="js/profile-photo.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="js/ai-assistant.js"></script>
</body>
</html>