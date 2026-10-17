<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../messages.php"
    );

    exit;
}


// ==========================================
// CSRF
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';


if (
    !verify_csrf_token(
        $csrf_token
    )
) {

    header(
        "Location: ../messages.php?update=csrf_error"
    );

    exit;
}


// ==========================================
// INPUT
// ==========================================

$message_id =
    isset($_POST['message_id'])
    ? (int) $_POST['message_id']
    : 0;


$status =
    trim(
        $_POST['status']
        ?? ''
    );


$admin_reply =
    trim(
        $_POST['admin_reply']
        ?? ''
    );


$admin_user_id =
    (int) $_SESSION['user_id'];


// ==========================================
// VALIDATION
// ==========================================

$allowed_statuses = [
    'new',
    'in_progress',
    'resolved',
    'closed'
];


if (
    $message_id <= 0 ||
    !in_array(
        $status,
        $allowed_statuses,
        true
    )
) {

    header(
        "Location: ../messages.php?update=invalid"
    );

    exit;
}


// ==========================================
// CHECK MESSAGE EXISTS
// ==========================================

$check_sql = "
    SELECT message_id
    FROM contact_messages
    WHERE message_id = ?
    LIMIT 1
";


$check_stmt =
    mysqli_prepare(
        $conn,
        $check_sql
    );


mysqli_stmt_bind_param(
    $check_stmt,
    "i",
    $message_id
);


mysqli_stmt_execute(
    $check_stmt
);


$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );


$message_exists =
    mysqli_fetch_assoc(
        $check_result
    );


mysqli_stmt_close(
    $check_stmt
);


if (!$message_exists) {

    header(
        "Location: ../messages.php?update=not_found"
    );

    exit;
}


// ==========================================
// UPDATE
// ==========================================

if ($admin_reply !== '') {


    /*
    |--------------------------------------------------------------------------
    | REPLY + STATUS
    |--------------------------------------------------------------------------
    */

    $sql = "
        UPDATE contact_messages

        SET
            status = ?,
            admin_reply = ?,
            replied_by = ?,
            replied_at = NOW()

        WHERE message_id = ?
    ";


    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );


    mysqli_stmt_bind_param(
        $stmt,
        "ssii",
        $status,
        $admin_reply,
        $admin_user_id,
        $message_id
    );


} else {


    /*
    |--------------------------------------------------------------------------
    | STATUS ONLY
    |--------------------------------------------------------------------------
    |
    | Existing admin reply will not be deleted.
    |
    */

    $sql = "
        UPDATE contact_messages

        SET status = ?

        WHERE message_id = ?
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
        $message_id
    );

}


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close(
        $stmt
    );


    header(
        "Location: ../messages.php"
        . "?view="
        . $message_id
        . "&update=error"
    );

    exit;
}


mysqli_stmt_close(
    $stmt
);


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../messages.php"
    . "?view="
    . $message_id
    . "&update=success"
);

exit;