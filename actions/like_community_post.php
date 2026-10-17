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
        "Location: ../community_cookbook.php?error=csrf"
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


if (!$post_id) {

    header(
        "Location: ../community_cookbook.php"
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


if (!$post_stmt) {

    header(
        "Location: ../community_cookbook.php"
    );

    exit;
}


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
        "Location: ../community_cookbook.php"
    );

    exit;
}


// ==========================================
// CHECK EXISTING LIKE
// ==========================================

$check_sql = "
    SELECT post_id
    FROM post_likes
    WHERE post_id = ?
      AND user_id = ?
    LIMIT 1
";

$check_stmt =
    mysqli_prepare(
        $conn,
        $check_sql
    );


if (!$check_stmt) {

    header(
        "Location: ../community_cookbook.php#post-"
        . $post_id
    );

    exit;
}


mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $post_id,
    $user_id
);

mysqli_stmt_execute(
    $check_stmt
);

$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );

$already_liked =
    mysqli_num_rows(
        $check_result
    ) === 1;

mysqli_stmt_close(
    $check_stmt
);


// ==========================================
// TOGGLE LIKE
// ==========================================

if ($already_liked) {

    // ======================================
    // UNLIKE
    // ======================================

    $delete_sql = "
        DELETE FROM post_likes
        WHERE post_id = ?
          AND user_id = ?
    ";

    $delete_stmt =
        mysqli_prepare(
            $conn,
            $delete_sql
        );


    if ($delete_stmt) {

        mysqli_stmt_bind_param(
            $delete_stmt,
            "ii",
            $post_id,
            $user_id
        );

        mysqli_stmt_execute(
            $delete_stmt
        );

        mysqli_stmt_close(
            $delete_stmt
        );
    }

} else {

    // ======================================
    // LIKE
    // ======================================

    $insert_sql = "
        INSERT INTO post_likes
        (
            post_id,
            user_id
        )
        VALUES (?, ?)
    ";

    $insert_stmt =
        mysqli_prepare(
            $conn,
            $insert_sql
        );


    if ($insert_stmt) {

        mysqli_stmt_bind_param(
            $insert_stmt,
            "ii",
            $post_id,
            $user_id
        );

        mysqli_stmt_execute(
            $insert_stmt
        );

        mysqli_stmt_close(
            $insert_stmt
        );
    }
}


// ==========================================
// RETURN TO SAME POST
// ==========================================

header(
    "Location: ../community_cookbook.php#post-"
    . $post_id
);

exit;