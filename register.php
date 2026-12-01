<?php
// 1. Start session and connect to database
session_start();
include 'db.php';

$error_message = "";
$success_message = "";

// 2. Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // 3. Validation checks
    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();

        if ($check_email->num_rows > 0) {
            $error_message = "An account with this email already exists.";
        } else {
            // 4. Hash the password and insert into database
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $full_name, $email, $hashed_password);
            
            if ($stmt->execute()) {
                // 5. Automatically log them in and redirect to dashboard
                $_SESSION['user_id'] = $stmt->insert_id;
                $_SESSION['user_name'] = $full_name;
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error_message = "Something went wrong. Please try again.";
            }
            $stmt->close();
        }
        $check_email->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - GastosTracker</title>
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
                <div class="auth-icon"><i data-lucide="plus" size="24"></i></div>
                <h2>Create your account</h2>
                <p>Start building better spending habits today.</p>
            </div>

            <!-- Display PHP Error Message -->
            <?php if (!empty($error_message)): ?>
                <div style="background-color: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; border: 1px solid #f87171;">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- CHANGED: action="register.php" and method="POST" -->
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Full name</label>
                    <!-- CHANGED: Added name="full_name" -->
                    <input type="text" name="full_name" class="form-input" placeholder="Ana Mercado" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email address</label>
                    <!-- CHANGED: Added name="email" -->
                    <input type="email" name="email" class="form-input" placeholder="you@example.com" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>

                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="password"
                            id="reg-password"
                            class="form-input"
                            placeholder="At least 6 characters"
                            required
                            minlength="6"
                        >

                       <button type="button" class="toggle-password" aria-label="Show password">
                            <i data-lucide="eye-off"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm password</label>

                    <div class="input-wrapper">
                        <input
                            type="password"
                            name="confirm_password"
                            id="confirm-password"
                            class="form-input"
                            placeholder="Repeat your password"
                            required
                            minlength="6"
                        >

                       <button type="button" class="toggle-password" aria-label="Show password">
                            <i data-lucide="eye-off"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn" style="margin-top: 10px;">
                    Create account <i data-lucide="chevron-right" size="18"></i>
                </button>
            </form>

            <div class="auth-footer">
                <!-- CHANGED: Link to login.php -->
                Already have an account? <a href="login.php">Log in</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>