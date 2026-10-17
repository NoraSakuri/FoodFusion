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

    header('Location: ../recipes.php');
    exit;
}


// ==========================================
// LOGIN REQUIRED
// ==========================================

if (empty($_SESSION['user_id'])) {

    header('Location: ../index.php?login=required');
    exit;
}


$user_id = (int) $_SESSION['user_id'];


// ==========================================
// CSRF CHECK
// ==========================================

$csrf_token = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header('Location: ../recipes.php?save=csrf_error');
    exit;
}


// ==========================================
// GET RECIPE ID
// ==========================================

$recipe_id = filter_input(
    INPUT_POST,
    'recipe_id',
    FILTER_VALIDATE_INT
);


if (!$recipe_id) {

    header('Location: ../recipes.php?save=invalid_recipe');
    exit;
}


// ==========================================
// CHECK RECIPE EXISTS
// ==========================================

$check_recipe_sql = "
    SELECT recipe_id
    FROM recipes
    WHERE recipe_id = ?
      AND status = 'published'
    LIMIT 1
";

$check_recipe_stmt =
    mysqli_prepare(
        $conn,
        $check_recipe_sql
    );

mysqli_stmt_bind_param(
    $check_recipe_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute(
    $check_recipe_stmt
);

$check_recipe_result =
    mysqli_stmt_get_result(
        $check_recipe_stmt
    );

$recipe_exists =
    mysqli_num_rows(
        $check_recipe_result
    ) > 0;

mysqli_stmt_close(
    $check_recipe_stmt
);


if (!$recipe_exists) {

    header('Location: ../recipes.php?save=recipe_not_found');
    exit;
}


// ==========================================
// CHECK ALREADY SAVED
// ==========================================

$check_saved_sql = "
    SELECT saved_id
    FROM saved_recipes
    WHERE user_id = ?
      AND recipe_id = ?
    LIMIT 1
";

$check_saved_stmt =
    mysqli_prepare(
        $conn,
        $check_saved_sql
    );

mysqli_stmt_bind_param(
    $check_saved_stmt,
    "ii",
    $user_id,
    $recipe_id
);

mysqli_stmt_execute(
    $check_saved_stmt
);

$check_saved_result =
    mysqli_stmt_get_result(
        $check_saved_stmt
    );

$already_saved =
    mysqli_num_rows(
        $check_saved_result
    ) > 0;

mysqli_stmt_close(
    $check_saved_stmt
);


// ==========================================
// SAVE / UNSAVE
// ==========================================

if ($already_saved) {

    // --------------------------------------
    // REMOVE FROM SAVED
    // --------------------------------------

    $delete_sql = "
        DELETE FROM saved_recipes
        WHERE user_id = ?
          AND recipe_id = ?
    ";

    $delete_stmt =
        mysqli_prepare(
            $conn,
            $delete_sql
        );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "ii",
        $user_id,
        $recipe_id
    );

    mysqli_stmt_execute(
        $delete_stmt
    );

    mysqli_stmt_close(
        $delete_stmt
    );


    header(
        'Location: ../recipe_details.php?id='
        . $recipe_id
        . '&save=removed'
    );

    exit;

} else {

    // --------------------------------------
    // SAVE RECIPE
    // --------------------------------------

    $insert_sql = "
        INSERT INTO saved_recipes
        (
            user_id,
            recipe_id
        )
        VALUES (?, ?)
    ";

    $insert_stmt =
        mysqli_prepare(
            $conn,
            $insert_sql
        );

    mysqli_stmt_bind_param(
        $insert_stmt,
        "ii",
        $user_id,
        $recipe_id
    );

    mysqli_stmt_execute(
        $insert_stmt
    );

    mysqli_stmt_close(
        $insert_stmt
    );


    header(
        'Location: ../recipe_details.php?id='
        . $recipe_id
        . '&save=success'
    );

    exit;
}