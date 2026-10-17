<?php
session_start();
require_once '../includes/db.php';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    // Basic validation
    if (
        empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password)
    ) {
        header("Location: ../index.php?register=empty");
        exit;
    }
    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../index.php?register=invalid_email");
        exit;
    }
    // Password length
    if (strlen($password) < 8) {
        header("Location: ../index.php?register=short_password");
        exit;
    }
    // Confirm password
    if ($password !== $confirm_password) {
        header("Location: ../index.php?register=password_mismatch");
        exit;
    }
    // Check existing email
    $check_sql = "
        SELECT user_id
        FROM users
        WHERE email = ?
        LIMIT 1
    ";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param(
        $check_stmt,
        "s",
        $email
    );
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        mysqli_stmt_close($check_stmt);
        header("Location: ../index.php?register=email_exists");
        exit;
    }
    mysqli_stmt_close($check_stmt);
    // Hash password
    $password_hash = password_hash( $password, PASSWORD_DEFAULT);
    // Insert user
    $insert_sql = "
        INSERT INTO users
        (
            first_name,
            last_name,
            email,
            password_hash
        )
        VALUES (?, ?, ?, ?)
    ";
    $insert_stmt = mysqli_prepare( $conn, $insert_sql);
    mysqli_stmt_bind_param(
        $insert_stmt,
        "ssss",
        $first_name,
        $last_name,
        $email,
        $password_hash
    );
    if (mysqli_stmt_execute($insert_stmt)) {
        mysqli_stmt_close($insert_stmt);
        header(
            "Location: ../index.php?register=success"
        );
        exit;
    } else {
        mysqli_stmt_close($insert_stmt);
        header(
            "Location: ../index.php?register=error"
        );
        exit;
    }
}
header("Location: ../index.php");
exit;