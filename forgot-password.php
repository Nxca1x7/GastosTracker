<?php
session_start();
include 'db.php';

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    // Check if email exists in the database
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        // In a real app, you would generate a token and send an email here.
        // For now, we simulate a successful email send.
        $message = "Success! A password reset link has been sent to your email.";
        $message_type = "success";
    } else {
        $message = "No account found with that email address.";
        $message_type = "error";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - GastosTracker</title>
    <link rel="stylesheet" href="css/authentication.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

    <div class="auth-wrapper">
        <!-- Left Side: Branding -->
        <div class="auth-left">
            <div class="brand-logo">
                <img src="gastos_logo.png" alt="Logo" style="width: 40px; height: 40px; border-radius: 10px;">
                <div class="brand-text">Gastos<span>Tracker</span></div>
            </div>

            <div class="auth-hero-text">
                <span class="eyebrow">A CLEARER FINANCIAL ROUTINE</span>
                <h1>Know where every peso goes.</h1>
                <p>Simple expense tracking and thoughtful AI guidance, all in one calm workspace.</p>
            </div>

            <div class="insight-card">
                <div class="insight-icon"><i data-lucide="sparkles" size="18"></i></div>
                <div class="insight-text">
                    <h4>Smart insight</h4>
                    <p>Your food spending is trending lower this week.</p>
                </div>
            </div>
        </div>

        <!-- Right Side: Form -->
        <div class="auth-right">
            <a href="landingpage.html" class="back-link"><i data-lucide="arrow-left" size="16"></i> Back to home</a>

            <div class="auth-header">
                <div class="auth-icon"><i data-lucide="lock" size="24"></i></div>
                <h2>Reset your password</h2>
                <p>We'll send a reset link to your email address.</p>
            </div>

            <!-- Show PHP Message Here -->
            <?php if (!empty($message)): ?>
                <div style="background-color: <?php echo $message_type == 'success' ? '#d1fae5' : '#fee2e2'; ?>; 
                            color: <?php echo $message_type == 'success' ? '#065f46' : '#b91c1c'; ?>; 
                            padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; 
                            border: 1px solid <?php echo $message_type == 'success' ? '#10b981' : '#f87171'; ?>;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- CHANGED: Action and Method -->
            <form action="forgot-password.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Email address</label>
                    <!-- CHANGED: Added name="email" -->
                    <input type="email" name="email" class="form-input" placeholder="you@example.com" required>
                </div>

                <button type="submit" class="btn" style="margin-top: 10px;">
                    Send reset link <i data-lucide="chevron-right" size="18"></i>
                </button>
            </form>

            <div class="auth-footer">
                <!-- CHANGED: Link to login.php -->
                <a href="login.php" style="font-weight: 600;">Return to login</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>