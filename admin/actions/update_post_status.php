<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../community_posts.php"
    );

    exit;
}


if (
    !verify_csrf_token(
        $_POST['csrf_token'] ?? ''
    )
) {

    header(
        "Location: ../community_posts.php?update=csrf_error"
    );

    exit;
}


$post_id =
    isset($_POST['post_id'])
    ? (int) $_POST['post_id']
    : 0;

$status =
    trim(
        $_POST['status']
        ?? ''
    );


if (
    $post_id <= 0 ||
    !in_array(
        $status,
        ['published', 'hidden'],
        true
    )
) {

    header(
        "Location: ../community_posts.php?update=invalid"
    );

    exit;
}


$sql = "
    UPDATE community_posts
    SET status = ?
    WHERE post_id = ?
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
    $post_id
);


mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


header(
    "Location: ../community_posts.php?update=success"
);

exit;