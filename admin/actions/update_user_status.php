<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../users.php"
    );

    exit;
}


$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../users.php?update=csrf_error"
    );

    exit;
}


$user_id =
    isset($_POST['user_id'])
    ? (int) $_POST['user_id']
    : 0;

$new_status =
    isset($_POST['new_status'])
    ? (int) $_POST['new_status']
    : -1;


if (
    $user_id <= 0 ||
    !in_array(
        $new_status,
        [0, 1],
        true
    )
) {

    header(
        "Location: ../users.php?update=invalid"
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| ADMIN CANNOT DISABLE OWN ACCOUNT
|--------------------------------------------------------------------------
*/

if (
    $user_id ===
    (int) $_SESSION['user_id']
) {

    header(
        "Location: ../users.php?update=self"
    );

    exit;
}


$sql = "
    UPDATE users
    SET is_active = ?
    WHERE user_id = ?
";

$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $new_status,
    $user_id
);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


header(
    "Location: ../users.php?update=status_success"
);

exit;