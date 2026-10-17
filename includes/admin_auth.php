<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
|--------------------------------------------------------------------------
| ADMIN LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['user_id'])) {

    header(
        "Location: /index.php?login=required"
    );

    exit;
}

$admin_user_id =
    (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| VERIFY ADMIN FROM DATABASE
|--------------------------------------------------------------------------
*/

$admin_sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        email,
        role,
        is_active
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$admin_stmt =
    mysqli_prepare(
        $conn,
        $admin_sql
    );

mysqli_stmt_bind_param(
    $admin_stmt,
    "i",
    $admin_user_id
);

mysqli_stmt_execute(
    $admin_stmt
);

$admin_result =
    mysqli_stmt_get_result(
        $admin_stmt
    );

$admin_user =
    mysqli_fetch_assoc(
        $admin_result
    );

mysqli_stmt_close(
    $admin_stmt
);


/*
|--------------------------------------------------------------------------
| ADMIN ACCESS CHECK
|--------------------------------------------------------------------------
*/

if (
    !$admin_user ||
    $admin_user['role'] !== 'admin' ||
    (int) $admin_user['is_active'] !== 1
) {

    header(
        "Location: /index.php?login=admin_required"
    );

    exit;
}