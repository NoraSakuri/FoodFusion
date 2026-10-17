<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
// POST REQUEST ONLY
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
        "Location: ../community_cookbook.php?delete=csrf"
    );

    exit;
}


// ==========================================
// GET VALUES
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
        "Location: ../community_cookbook.php?delete=invalid"
    );

    exit;
}


// ==========================================
// CHECK POST OWNERSHIP
// ==========================================

$check_sql = "
    SELECT
        post_id,
        user_id,
        post_type,
        related_recipe_id,
        image_path

    FROM community_posts

    WHERE post_id = ?
      AND user_id = ?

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
    $user_id
);

mysqli_stmt_execute(
    $check_stmt
);

$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );

$post =
    mysqli_fetch_assoc(
        $check_result
    );


if (!$post) {

    header(
        "Location: ../community_cookbook.php?delete=forbidden"
    );

    exit;
}


// ==========================================
// KEEP VALUES BEFORE DELETE
// ==========================================

$image_path =
    $post['image_path'] ?? '';

$related_recipe_id =
    !empty($post['related_recipe_id'])
    ? (int) $post['related_recipe_id']
    : 0;

$post_type =
    $post['post_type'];


// ==========================================
// START TRANSACTION
// ==========================================

mysqli_begin_transaction($conn);

try {

    // ======================================
    // DELETE COMMUNITY POST
    // ======================================

    $delete_sql = "
        DELETE FROM community_posts
        WHERE post_id = ?
          AND user_id = ?
    ";

    $delete_stmt =
        mysqli_prepare(
            $conn,
            $delete_sql
        );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "ii",
        $post_id,
        $user_id
    );

    mysqli_stmt_execute(
        $delete_stmt
    );


    if (
        mysqli_stmt_affected_rows(
            $delete_stmt
        ) !== 1
    ) {

        throw new Exception(
            "Unable to delete post."
        );
    }


    // ======================================
    // IF IT WAS A RECIPE POST,
    // DELETE LINKED RECIPE TOO
    // ======================================

    if (
        $post_type === 'recipe' &&
        $related_recipe_id > 0
    ) {

        $recipe_sql = "
            DELETE FROM recipes
            WHERE recipe_id = ?
              AND author_user_id = ?
        ";

        $recipe_stmt =
            mysqli_prepare(
                $conn,
                $recipe_sql
            );

        mysqli_stmt_bind_param(
            $recipe_stmt,
            "ii",
            $related_recipe_id,
            $user_id
        );

        mysqli_stmt_execute(
            $recipe_stmt
        );
    }


    mysqli_commit($conn);


} catch (Throwable $e) {

    mysqli_rollback($conn);

    header(
        "Location: ../community_cookbook.php?delete=failed"
    );

    exit;
}


// ==========================================
// DELETE UPLOADED COMMUNITY IMAGE
// ==========================================

if (!empty($image_path)) {

    $clean_path =
        ltrim(
            $image_path,
            '/'
        );

    if (
        strpos(
            $clean_path,
            '..'
        ) === false &&
        str_starts_with(
            $clean_path,
            'assets/images/community/'
        )
    ) {

        $full_path =
            dirname(__DIR__)
            . '/'
            . $clean_path;

        if (is_file($full_path)) {

            @unlink($full_path);
        }
    }
}


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../community_cookbook.php?delete=success"
);

exit;