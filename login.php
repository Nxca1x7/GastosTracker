<?php
// 1. Start the session to remember the user
session_start();
include 'db.php'; // Include the database connection we created earlier

// 2. Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // 3. Look for the user in the database (Using Prepared Statements for security)
    $stmt = $conn->prepare("SELECT id, full_name, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // 4. Verify the password
        if (password_verify($password, $user['password'])) {
            // Success! Save user info to session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            
            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "No account found with that email.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In - GastosTracker</title>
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
                <div class="auth-icon"><i data-lucide="wallet" size="24"></i></div>
                <h2>Welcome back</h2>
                <p>Log in to continue tracking your expenses.</p>
            </div>

            <!-- Display PHP Error Message if login fails -->
            <?php if (isset($error_message)): ?>
                <div style="background-color: #fee2e2; color: #b91c1c; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; border: 1px solid #f87171;">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <!-- CHANGED: Added action="login.php" and method="POST" to the form -->
            <form action="login.php" method="POST">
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
                            id="login-password"
                            class="form-input"
                            placeholder="At least 6 characters"
                            required
                        >

                        <button type="button" class="toggle-password" aria-label="Show password">
                            <i data-lucide="eye-off"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox"> Remember me
                    </label>
                    <a href="forgot-password.html" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn">
                    Log in
                </button>
            </form>

            <div class="auth-footer">
                New to GastosTracker? <a href="register.php">Create an account</a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>