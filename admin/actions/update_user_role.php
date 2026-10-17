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

$new_role =
    trim(
        $_POST['new_role']
        ?? ''
    );


if (
    $user_id <= 0 ||
    !in_array(
        $new_role,
        ['member', 'admin'],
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
| ADMIN CANNOT DEMOTE OWN ACCOUNT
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
    SET role = ?
    WHERE user_id = ?
";

$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );

mysqli_stmt_bind_param(
    $stmt,
    "si",
    $new_role,
    $user_id
);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


header(
    "Location: ../users.php?update=role_success"
);

exit;