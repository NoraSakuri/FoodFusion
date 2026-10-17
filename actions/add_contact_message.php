<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../contact.php?contact=error');
    exit;
}

// ==========================================
// CSRF CHECK
// ==========================================

$csrf_token =
    $_POST['csrf_token']
    ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../contact.php?contact=error"
    );

    exit;
}

/* =========================
   GET FORM DATA
========================= */
$sender_name = trim($_POST['sender_name'] ?? '');
$sender_email = trim($_POST['sender_email'] ?? '');
$message_type = trim($_POST['message_type'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

$user_id =
    isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null;

/* =========================
   VALIDATION
========================= */
$allowed_types = ['enquiry', 'recipe_request', 'feedback'];

if (
    $sender_name === '' ||
    $sender_email === '' ||
    $message_type === '' ||
    $message === ''
) {
    header('Location: ../contact.php?contact=error');
    exit;
}

if (!filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../contact.php?contact=error');
    exit;
}

if (!in_array($message_type, $allowed_types, true)) {
    header('Location: ../contact.php?contact=error');
    exit;
}

/* =========================
   INSERT MESSAGE
========================= */
$status = 'new';

$sql = "
    INSERT INTO contact_messages
    (
        user_id,
        sender_name,
        sender_email,
        message_type,
        subject,
        message,
        status
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die('Prepare failed: ' . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "issssss",
    $user_id,
    $sender_name,
    $sender_email,
    $message_type,
    $subject,
    $message,
    $status
);

$execute = mysqli_stmt_execute($stmt);

if ($execute) {
    mysqli_stmt_close($stmt);
    header('Location: ../contact.php?contact=success');
    exit;
} else {
    die('Execute failed: ' . mysqli_stmt_error($stmt));
}