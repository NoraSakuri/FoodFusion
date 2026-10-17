<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php?login=required");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../recipes.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$recipe_id = isset($_POST['recipe_id'])
    ? (int) $_POST['recipe_id']
    : 0;

$return_to = $_POST['return_to'] ?? 'recipes.php';

if ($recipe_id <= 0) {
    header("Location: ../recipes.php");
    exit;
}
// ==========================================
// VERIFY CSRF TOKEN
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../recipes.php?error=csrf"
    );

    exit;
}

// CHECK EXISTING LIKE

$check_sql = "
    SELECT recipe_id
    FROM recipe_likes
    WHERE recipe_id = ?
    AND user_id = ?
    LIMIT 1
";

$check_stmt = mysqli_prepare(
    $conn,
    $check_sql
);

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $recipe_id,
    $user_id
);

mysqli_stmt_execute($check_stmt);

$check_result =
    mysqli_stmt_get_result($check_stmt);


// IF LIKED → UNLIKE

if (mysqli_num_rows($check_result) > 0) {

    $delete_sql = "
        DELETE FROM recipe_likes
        WHERE recipe_id = ?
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
        $recipe_id,
        $user_id
    );

    mysqli_stmt_execute($delete_stmt);

}


// IF NOT LIKED → LIKE

else {

    $insert_sql = "
        INSERT INTO recipe_likes
        (recipe_id, user_id)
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
        $recipe_id,
        $user_id
    );

    mysqli_stmt_execute($insert_stmt);
}


// RETURN

if (
    strpos($return_to, 'recipes.php') === 0 ||
    strpos($return_to, 'recipe_details.php') === 0
) {

    header(
        "Location: ../" . $return_to
    );

} else {

    header(
        "Location: ../recipes.php"
    );
}

exit;