
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// Login required
if (empty($_SESSION['user_id'])) {
    header('Location: /events.php');
    exit;
}

// Check CSRF
$token = $_POST['csrf_token'] ?? '';
$savedToken = $_SESSION['event_join_csrf'] ?? '';

if (
    !is_string($token) ||
    $savedToken === '' ||
    !hash_equals($savedToken, $token)
) {
    http_response_code(403);
    exit('Invalid request');
}

$user_id = (int) $_SESSION['user_id'];

$event_id = filter_var(
    $_POST['event_id'] ?? null,
    FILTER_VALIDATE_INT
);

$action = $_POST['join_action'] ?? '';

if (
    !$event_id ||
    $event_id <= 0 ||
    !in_array($action, ['join', 'cancel'], true)
) {
    http_response_code(400);
    exit('Invalid event request');
}

// Check event
$sql = "
    SELECT event_id, status, event_date
    FROM cooking_events
    WHERE event_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $event_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$event) {
    header('Location: /events.php');
    exit;
}

// JOIN EVENT
if ($action === 'join') {

    // Only future or today's published events
    if (
        $event['status'] !== 'published' ||
        $event['event_date'] < date('Y-m-d')
    ) {
        header(
            'Location: /event_details.php?id=' .
            $event_id .
            '&join=closed'
        );
        exit;
    }

    // Prevent duplicate records
    $sql = "
        INSERT INTO event_participants
            (event_id, user_id)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE
            participant_id = participant_id
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        'ii',
        $event_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header(
        'Location: /event_details.php?id=' .
        $event_id .
        '&join=success'
    );

    exit;
}

// CANCEL JOIN
if ($action === 'cancel') {

    $sql = "
        DELETE FROM event_participants
        WHERE event_id = ?
          AND user_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        'ii',
        $event_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header(
        'Location: /event_details.php?id=' .
        $event_id .
        '&join=cancelled'
    );

    exit;
}
