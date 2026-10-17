<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


// POST ONLY

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        'Location: ../messages.php'
    );

    exit;
}


// CSRF

$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        'Location: ../messages.php?reply=csrf_error'
    );

    exit;
}


// DATA

$message_id =
    (int)($_POST['message_id'] ?? 0);

$admin_reply =
    trim($_POST['admin_reply'] ?? '');

$admin_id =
    (int)$_SESSION['user_id'];


if (
    $message_id <= 0
    ||
    $admin_reply === ''
) {

    header(
        'Location: ../messages.php?reply=invalid'
    );

    exit;
}


// UPDATE

$sql = "
    UPDATE contact_messages
    SET
        admin_reply = ?,
        replied_by = ?,
        replied_at = NOW(),
        status = 'resolved'
    WHERE message_id = ?
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "sii",
    $admin_reply,
    $admin_id,
    $message_id
);


mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


header(
    'Location: ../messages.php?reply=success'
);

exit;