
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Login required'
    ]);

    exit;
}

$user_id = (int) $_SESSION['user_id'];

// ==========================================
// GET UNREAD NOTIFICATIONS
// ==========================================


$sql = "
    SELECT
        notification_id,
        event_id,
        title,
        message,
        is_read,
        created_at
    FROM event_notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, notification_id DESC
    LIMIT 20
";


$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $user_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$notifications = [];

while ($row = mysqli_fetch_assoc($result)) {
    $notifications[] = $row;
}

mysqli_stmt_close($stmt);

// ==========================================
// COUNT ALL UNREAD
// ==========================================

$count_sql = "
    SELECT COUNT(*) AS total
    FROM event_notifications
    WHERE user_id = ?
      AND is_read = 0
";

$count_stmt = mysqli_prepare($conn, $count_sql);

mysqli_stmt_bind_param(
    $count_stmt,
    'i',
    $user_id
);

mysqli_stmt_execute($count_stmt);

$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);

$unread_count = (int) ($count_row['total'] ?? 0);

mysqli_stmt_close($count_stmt);

// Release session lock
session_write_close();

echo json_encode([
    'success' => true,
    'unread_count' => $unread_count,
    'notifications' => $notifications
], JSON_UNESCAPED_UNICODE);

exit;
