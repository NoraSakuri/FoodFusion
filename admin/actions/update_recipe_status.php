<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../recipes.php"
    );

    exit;
}


$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../recipes.php?update=csrf_error"
    );

    exit;
}


$recipe_id =
    isset($_POST['recipe_id'])
    ? (int) $_POST['recipe_id']
    : 0;

$status =
    trim(
        $_POST['status']
        ?? ''
    );


$allowed_statuses = [
    'published',
    'rejected'
];


if (
    $recipe_id <= 0 ||
    !in_array(
        $status,
        $allowed_statuses,
        true
    )
) {

    header(
        "Location: ../recipes.php?update=invalid"
    );

    exit;
}


$sql = "
    UPDATE recipes

    SET
        status = ?,
        updated_at = CURRENT_TIMESTAMP

    WHERE recipe_id = ?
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
    $recipe_id
);


mysqli_stmt_execute(
    $stmt
);


mysqli_stmt_close(
    $stmt
);


header(
    "Location: ../recipes.php?update=status_success"
);

exit;