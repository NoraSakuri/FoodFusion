<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';


if (empty($_SESSION['reset_user_id'])) {

    header(
        'Location: forgot_password.php'
    );

    exit;
}


$reset_user_id =
    (int)$_SESSION['reset_user_id'];

$error = '';


if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && !isset($_POST['from_otp'])
) {

    $new_password =
        $_POST['new_password'] ?? '';

    $confirm_password =
        $_POST['confirm_password'] ?? '';


    if (
        $new_password === ''
        ||
        $confirm_password === ''
    ) {

        $error =
            'Please complete both password fields.';
    } elseif (strlen($new_password) < 8) {

        $error =
            'Password must be at least 8 characters.';
    } elseif (
        $new_password !==
        $confirm_password
    ) {

        $error =
            'Passwords do not match.';
    } else {

        $password_hash =
            password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );


        $sql = "
            UPDATE users
            SET password_hash = ?
            WHERE user_id = ?
            LIMIT 1
        ";


        $stmt =
            mysqli_prepare(
                $conn,
                $sql
            );


        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $password_hash,
            $reset_user_id
        );


        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);


        unset(
            $_SESSION['reset_user_id'],
            $_SESSION['reset_email']
        );


        header(
            'Location: index.php?password=reset_success'
        );

        exit;
    }
}


include 'includes/header.php';
include 'includes/navbar.php';

?>

<main class="reset-password-page">

    <section class="reset-password-wrapper">

        <div class="reset-password-card">

            <div class="reset-password-icon">
                🔑
            </div>

            <h1>Reset Password</h1>

            <p>
                Create a new secure password for your FoodFusion account.
            </p>

            <?php if (isset($_GET['status'])): ?>

                <?php if ($_GET['status'] === 'invalid'): ?>

                    <div class="forgot-error">
                        The reset link is invalid or has expired.
                    </div>

                <?php elseif ($_GET['status'] === 'mismatch'): ?>

                    <div class="forgot-error">
                        Passwords do not match.
                    </div>

                <?php elseif ($_GET['status'] === 'weak'): ?>

                    <div class="forgot-error">
                        Password must be at least 8 characters and include
                        uppercase, lowercase, number and special character.
                    </div>

                <?php elseif ($_GET['status'] === 'same_password'): ?>

                    <div class="forgot-error">
                        Your new password cannot be the same as your old password.
                        Please choose a different password.
                    </div>

                <?php endif; ?>

            <?php endif; ?>

            <form
                action="reset_password.php"
                method="POST"
                class="reset-password-form">

                <?php if ($error !== ''): ?>

                    <div class="forgot-error">
                        <?php
                        echo htmlspecialchars($error);
                        ?>
                    </div>

                <?php endif; ?>


                <div class="form-group">

                    <label for="new_password">
                        New Password
                    </label>

                    <input
                        type="password"
                        id="new_password"
                        name="new_password"
                        minlength="8"
                        required>

                </div>


                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required>

                </div>


                <button
                    type="submit"
                    class="auth-btn">

                    Change Password

                </button>

            </form>

        </div>

    </section>

</main>

<?php include 'includes/footer.php'; ?>