<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../events.php"
    );

    exit;
}


// ==========================================
// CSRF
// ==========================================

if (
    !verify_csrf_token(
        $_POST['csrf_token']
        ?? ''
    )
) {

    header(
        "Location: ../events.php?event=csrf_error"
    );

    exit;
}


// ==========================================
// VALUES
// ==========================================

$event_id =
    isset($_POST['event_id'])
    ? (int) $_POST['event_id']
    : 0;


$status =
    trim(
        $_POST['status']
        ?? ''
    );


$allowed_statuses = [
    'published',
    'cancelled',
    'completed'
];


if (
    $event_id <= 0 ||
    !in_array(
        $status,
        $allowed_statuses,
        true
    )
) {

    header(
        "Location: ../events.php?event=invalid"
    );

    exit;
}


// ==========================================
// UPDATE STATUS
// ==========================================

$sql = "
    UPDATE cooking_events

    SET
        status = ?,
        updated_at = CURRENT_TIMESTAMP

    WHERE event_id = ?
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "si",
    $status,
    $event_id
);


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close($stmt);

    header(
        "Location: ../events.php?event=error"
    );

    exit;
}


mysqli_stmt_close($stmt);


header(
    "Location: ../events.php?event=status_updated"
);

exit;