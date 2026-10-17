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
// CSRF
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
// DATA
// ==========================================

$user_id =
    (int)$_SESSION['user_id'];

$post_id =
    filter_input(
        INPUT_POST,
        'post_id',
        FILTER_VALIDATE_INT
    );

$recipe_id =
    filter_input(
        INPUT_POST,
        'recipe_id',
        FILTER_VALIDATE_INT
    );

$caption =
    trim(
        $_POST['caption'] ?? ''
    );


if (
    !$post_id ||
    !$recipe_id ||
    $caption === ''
) {

    header(
        "Location: ../community_cookbook.php?share=invalid"
    );

    exit;
}


if (mb_strlen($caption) > 500) {

    header(
        "Location: ../community_cookbook.php?share=long"
    );

    exit;
}


// ==========================================
// VERIFY COMMUNITY RECIPE
// ==========================================

$check_sql = "
    SELECT post_id
    FROM community_posts

    WHERE post_id = ?
      AND related_recipe_id = ?
      AND post_type = 'recipe'
      AND status = 'published'

    LIMIT 1
";

$check_stmt =
    mysqli_prepare(
        $conn,
        $check_sql
    );

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $post_id,
    $recipe_id
);

mysqli_stmt_execute(
    $check_stmt
);

$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );

if (
    mysqli_num_rows(
        $check_result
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
    INSERT INTO recipe_shares
    (
        recipe_id,
        shared_by,
        caption,
        created_at
    )

    VALUES
    (
        ?,
        ?,
        ?,
        NOW()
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
    $recipe_id,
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