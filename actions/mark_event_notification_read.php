<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../includes/db.php';


if (empty($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['event_notification_csrf'] ?? '';

if (
    !is_string($submittedToken) ||
    $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit('Invalid request');
}

$userId = (int) $_SESSION['user_id'];
$notificationId = filter_var(
    $_POST['notification_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$notificationId || $notificationId < 1) {
    http_response_code(400);
    exit('Invalid notification');
}

$sql = "
    SELECT event_id
    FROM event_notifications
    WHERE notification_id = ?
      AND user_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    'ii',
    $notificationId,
    $userId
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$notification = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$notification) {
    http_response_code(404);
    exit('Notification not found');
}

$sql = "
    UPDATE event_notifications
    SET is_read = 1
    WHERE notification_id = ?
      AND user_id = ?
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    'ii',
    $notificationId,
    $userId
);

mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);



$eventId = (int) $notification['event_id'];

header(
    'Location: /event_details.php?id=' . $eventId
);

exit;


