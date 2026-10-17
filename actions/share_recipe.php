<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/csrf.php';


// ==========================================
// POST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        'Location: ../recipes.php'
    );

    exit;
}


// ==========================================
// LOGIN REQUIRED
// ==========================================

if (empty($_SESSION['user_id'])) {

    header(
        'Location: ../index.php?login=required'
    );

    exit;
}


$user_id =
    (int) $_SESSION['user_id'];


// ==========================================
// CSRF
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';


if (
    !verify_csrf_token(
        $csrf_token
    )
) {

    header(
        'Location: ../recipes.php?share=csrf_error'
    );

    exit;
}


// ==========================================
// INPUT
// ==========================================

$recipe_id =
    filter_input(
        INPUT_POST,
        'recipe_id',
        FILTER_VALIDATE_INT
    );


// Support both field names
$caption =
    trim(
        $_POST['caption']
        ??
        $_POST['share_caption']
        ??
        ''
    );


// ==========================================
// VALIDATION
// ==========================================

if (!$recipe_id) {

    header(
        'Location: ../recipes.php?share=invalid_recipe'
    );

    exit;
}


if (
    mb_strlen($caption) > 500
) {

    header(
        'Location: ../recipe_details.php?id='
        . $recipe_id
        . '&share=caption_too_long'
    );

    exit;
}


// ==========================================
// CHECK RECIPE
// ==========================================

$check_sql = "
    SELECT recipe_id
    FROM recipes
    WHERE recipe_id = ?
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
    'i',
    $recipe_id
);


mysqli_stmt_execute(
    $check_stmt
);


$check_result =
    mysqli_stmt_get_result(
        $check_stmt
    );


$recipe =
    mysqli_fetch_assoc(
        $check_result
    );


mysqli_stmt_close(
    $check_stmt
);


if (!$recipe) {

    header(
        'Location: ../recipes.php?share=recipe_not_found'
    );

    exit;
}


// ==========================================
// INSERT SHARE
// ==========================================

$insert_sql = "
    INSERT INTO recipe_shares
    (
        recipe_id,
        shared_by,
        caption
    )
    VALUES (?, ?, ?)
";


$insert_stmt =
    mysqli_prepare(
        $conn,
        $insert_sql
    );


if (!$insert_stmt) {

    header(
        'Location: ../recipe_details.php?id='
        . $recipe_id
        . '&share=error'
    );

    exit;
}


mysqli_stmt_bind_param(
    $insert_stmt,
    'iis',
    $recipe_id,
    $user_id,
    $caption
);


if (
    !mysqli_stmt_execute(
        $insert_stmt
    )
) {

    mysqli_stmt_close(
        $insert_stmt
    );

    header(
        'Location: ../recipe_details.php?id='
        . $recipe_id
        . '&share=error'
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
    'Location: ../shared_recipes.php?share=success'
);

exit;