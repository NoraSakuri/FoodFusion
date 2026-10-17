<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';


// ==========================================
// LOGIN REQUIRED
// ==========================================

if (!isset($_SESSION['user_id'])) {

    header(
        "Location: ../index.php?login=required"
    );

    exit;
}


// ==========================================
// POST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../community_cookbook.php"
    );

    exit;
}


// ==========================================
// CSRF CHECK
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../community_cookbook.php?comment=csrf_error"
    );

    exit;
}


// ==========================================
// GET DATA
// ==========================================

$user_id =
    (int) $_SESSION['user_id'];

$post_id =
    filter_input(
        INPUT_POST,
        'post_id',
        FILTER_VALIDATE_INT
    );

$comment_text =
    trim(
        $_POST['comment_text'] ?? ''
    );


// ==========================================
// VALIDATION
// ==========================================

if (!$post_id) {

    header(
        "Location: ../community_cookbook.php?comment=invalid_post"
    );

    exit;
}


if ($comment_text === '') {

    header(
        "Location: ../community_cookbook.php?comment=empty#post-"
        . $post_id
    );

    exit;
}


if (mb_strlen($comment_text) > 1000) {

    header(
        "Location: ../community_cookbook.php?comment=too_long#post-"
        . $post_id
    );

    exit;
}


// ==========================================
// CHECK POST EXISTS
// ==========================================

$post_sql = "
    SELECT post_id
    FROM community_posts
    WHERE post_id = ?
      AND status = 'published'
    LIMIT 1
";

$post_stmt =
    mysqli_prepare(
        $conn,
        $post_sql
    );

mysqli_stmt_bind_param(
    $post_stmt,
    "i",
    $post_id
);

mysqli_stmt_execute(
    $post_stmt
);

$post_result =
    mysqli_stmt_get_result(
        $post_stmt
    );

$post_exists =
    mysqli_num_rows(
        $post_result
    ) === 1;

mysqli_stmt_close(
    $post_stmt
);


if (!$post_exists) {

    header(
        "Location: ../community_cookbook.php?comment=post_not_found"
    );

    exit;
}


// ==========================================
// INSERT COMMENT
// ==========================================

$insert_sql = "
    INSERT INTO post_comments
    (
        post_id,
        user_id,
        comment_text,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        'visible'
    )
";

$insert_stmt =
    mysqli_prepare(
        $conn,
        $insert_sql
    );


if (!$insert_stmt) {

    header(
        "Location: ../community_cookbook.php?comment=error#post-"
        . $post_id
    );

    exit;
}


mysqli_stmt_bind_param(
    $insert_stmt,
    "iis",
    $post_id,
    $user_id,
    $comment_text
);


if (!mysqli_stmt_execute($insert_stmt)) {

    mysqli_stmt_close(
        $insert_stmt
    );

    header(
        "Location: ../community_cookbook.php?comment=error#post-"
        . $post_id
    );

    exit;
}


mysqli_stmt_close(
    $insert_stmt
);


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../community_cookbook.php?comment=success#post-"
    . $post_id
);

exit;