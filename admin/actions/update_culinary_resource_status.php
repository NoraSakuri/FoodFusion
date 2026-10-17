<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../resources.php?section=culinary"
    );

    exit;
}


if (
    !verify_csrf_token(
        $_POST['csrf_token'] ?? ''
    )
) {

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


$resource_id =
    isset($_POST['resource_id'])
    ? (int) $_POST['resource_id']
    : 0;


$status =
    trim(
        $_POST['status']
        ?? ''
    );


if (
    $resource_id <= 0 ||
    !in_array(
        $status,
        ['published', 'hidden'],
        true
    )
) {

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


$sql = "
    UPDATE culinary_resources

    SET status = ?

    WHERE resource_id = ?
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
    $resource_id
);


mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


header(
    "Location: ../resources.php"
    . "?section=culinary"
    . "&resource=updated"
);

exit;