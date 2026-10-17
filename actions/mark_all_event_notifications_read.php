
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond($success, $message, $status = 200)
{
    http_response_code($status);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed', 405);
}

// Login required
if (empty($_SESSION['user_id'])) {
    respond(false, 'Login required', 401);
}

// CSRF protection
$token = $_POST['csrf_token'] ?? '';
$savedToken = $_SESSION['event_notification_csrf'] ?? '';

if (
    !is_string($token) ||
    !is_string($savedToken) ||
    $savedToken === '' ||
    !hash_equals($savedToken, $token)
) {
    respond(false, 'Invalid request', 403);
}

$userId = (int) $_SESSION['user_id'];

// Mark only current user's notifications
$sql = "
    UPDATE event_notifications
    SET is_read = 1
    WHERE user_id = ?
      AND is_read = 0
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $userId
);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    respond(false, 'Unable to update notifications', 500);
}

mysqli_stmt_close($stmt);

respond(true, 'All notifications marked as read');
