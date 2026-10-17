<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    if ($email === '') {

        $error = 'Please enter your email address.';
    } else {

        $sql = "
            SELECT user_id, email
            FROM users
            WHERE email = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $email
        );

        mysqli_stmt_execute($stmt);

        $result =
            mysqli_stmt_get_result($stmt);

        $user =
            mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);


        if ($user) {

            $_SESSION['reset_user_id'] =
                (int)$user['user_id'];

            $_SESSION['reset_email'] =
                $user['email'];

            header(
                'Location: otp_code.php'
            );

            exit;
        } else {

            $error =
                'No account was found with that email.';
        }
    }
}

include 'includes/header.php';
include 'includes/navbar.php';

?>

<main class="forgot-password-page">

    <section class="forgot-password-wrapper">

        <div class="auth-page-wrap">
            <div class="auth-card forgot-card">

                <div class="auth-icon-circle">🔐</div>

                <h1 class="auth-title">Forgot Password?</h1>

                <p class="auth-subtitle">
                    Enter the email address connected to your FoodFusion account.
                    We will guide you to reset your password securely.
                </p>

                <?php if (isset($_GET['status']) && $_GET['status'] === 'sent'): ?>
                    <div class="auth-alert success-alert">
                        Password reset request has been sent successfully.
                    </div>
                <?php endif; ?>

                <form
                    action="forgot_password.php"
                    method="POST"
                    class="auth-form">

                    <div class="form-group">

                        <label
                            for="email"
                            class="auth-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="auth-input"
                            placeholder="Enter your email address"
                            required>

                    </div>

                    <button
                        type="submit"
                        class="auth-btn">

                        Send Reset Code

                    </button>

                </form>

                <a href="index.php" class="back-login-link">
                    <span>←</span> Back to Login
                </a>

            </div>
        </div>

    </section>

</main>

<?php include 'includes/footer.php'; ?>