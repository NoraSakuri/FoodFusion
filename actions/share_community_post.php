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
        "Location: ../community_cookbook.php?share=csrf"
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

$caption =
    trim(
        $_POST['caption'] ?? ''
    );


// ==========================================
// VALIDATION
// ==========================================

if (
    !$post_id ||
    $caption === ''
) {

    header(
        "Location: ../community_cookbook.php?share=invalid"
    );

    exit;
}


if (mb_strlen($caption) > 500) {

    header(
        "Location: ../community_cookbook.php?share=too_long"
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

if (
    mysqli_num_rows(
        $post_result
    ) !== 1
) {

    header(
        "Location: ../community_cookbook.php?share=invalid"
    );

    exit;
}


// ==========================================
// INSERT SHARE
// ==========================================

$share_sql = "
    INSERT INTO post_shares
    (
        post_id,
        shared_by,
        caption
    )
    VALUES
    (
        ?,
        ?,
        ?
    )
";

$share_stmt =
    mysqli_prepare(
        $conn,
        $share_sql
    );

mysqli_stmt_bind_param(
    $share_stmt,
    "iis",
    $post_id,
    $user_id,
    $caption
);

if (!mysqli_stmt_execute($share_stmt)) {

    header(
        "Location: ../community_cookbook.php?share=failed"
    );

    exit;
}


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../community_cookbook.php?share=success#post-"
    . $post_id
);

exit;