<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['reset_user_id'])) {

    header(
        'Location: forgot_password.php'
    );

    exit;
}

include 'includes/header.php';
include 'includes/navbar.php';

?>

<div class="auth-page-wrap">
    <div class="auth-card otp-card">

        <div class="auth-icon-circle">🔢</div>

        <h1 class="auth-title">Enter One Time Code</h1>

        <p class="auth-subtitle">
            Please enter the 4-digit verification code sent to your email.
        </p>

        <form
            action="reset_password.php"
            method="POST"
            class="otp-form">

            <input
                type="hidden"
                name="from_otp"
                value="1">

            <div class="otp-box-wrap">

                <input
                    type="text"
                    maxlength="1"
                    class="otp-box"
                    inputmode="numeric"
                    required>

                <input
                    type="text"
                    maxlength="1"
                    class="otp-box"
                    inputmode="numeric"
                    required>

                <input
                    type="text"
                    maxlength="1"
                    class="otp-box"
                    inputmode="numeric"
                    required>

                <input
                    type="text"
                    maxlength="1"
                    class="otp-box"
                    inputmode="numeric"
                    required>

            </div>

            <button
                type="submit"
                class="auth-btn">

                Verify Code

            </button>

        </form>

        <a href="forgot_password.php" class="back-login-link">
            <span>←</span> Back
        </a>

    </div>
</div>

<style>
    .auth-page-wrap {
        min-height: calc(100vh - 140px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 16px;
    }

    .auth-card {
        width: 100%;
        max-width: 520px;
        background: #ffffff;
        border-radius: 28px;
        padding: 42px 38px;
        box-shadow: 0 18px 45px rgba(17, 50, 58, 0.10);
        border: 1px solid #e6f0ef;
        text-align: center;
    }

    .auth-icon-circle {
        width: 86px;
        height: 86px;
        margin: 0 auto 20px;
        border-radius: 50%;
        background: linear-gradient(135deg, #dff7f5, #eefcfb);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 34px;
    }

    .auth-title {
        font-size: 42px;
        line-height: 1.2;
        margin-bottom: 12px;
        color: #17323a;
        font-weight: 800;
    }

    .auth-subtitle {
        font-size: 17px;
        line-height: 1.8;
        color: #6f7f83;
        margin-bottom: 30px;
    }

    .otp-box-wrap {
        display: flex;
        justify-content: center;
        gap: 14px;
        margin-bottom: 24px;
    }

    .otp-box {
        width: 68px;
        height: 68px;
        border: 1px solid #d7e7e6;
        border-radius: 18px;
        text-align: center;
        font-size: 28px;
        font-weight: 800;
        color: #16323a;
        outline: none;
        transition: 0.25s ease;
        background: #fbfefe;
    }

    .otp-box:focus {
        border-color: #2f9eaa;
        box-shadow: 0 0 0 4px rgba(47, 158, 170, 0.12);
        background: #ffffff;
    }

    .auth-btn {
        width: 100%;
        height: 58px;
        border: none;
        border-radius: 16px;
        background: linear-gradient(135deg, #2f9eaa, #3fb6c3);
        color: #ffffff;
        font-size: 18px;
        font-weight: 800;
        cursor: pointer;
        transition: 0.25s ease;
        box-shadow: 0 12px 24px rgba(47, 158, 170, 0.18);
    }

    .auth-btn:hover {
        transform: translateY(-2px);
    }

    .back-login-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 24px;
        text-decoration: none;
        font-size: 16px;
        font-weight: 700;
        color: #2f9eaa;
    }

    .back-login-link:hover {
        color: #207f89;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const otpInputs = document.querySelectorAll('.otp-box');

        otpInputs.forEach((input, index) => {
            input.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
            });

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && !this.value && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>