<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php?login=required");
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {
    header("Location: ../recipes.php?error=csrf");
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

$rating = isset($_POST['rating'])
    ? (int) $_POST['rating']
    : 0;

if ($recipe_id <= 0 || $rating < 1 || $rating > 5) {
    header("Location: ../recipes.php");
    exit;
}

$check_sql = "
    SELECT rating_id
    FROM recipe_ratings
    WHERE recipe_id = ?
    AND user_id = ?
    LIMIT 1
";

$check_stmt = mysqli_prepare($conn, $check_sql);

mysqli_stmt_bind_param(
    $check_stmt,
    "ii",
    $recipe_id,
    $user_id
);

mysqli_stmt_execute($check_stmt);

$check_result =
    mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {

    $update_sql = "
        UPDATE recipe_ratings
        SET rating = ?,
            updated_at = NOW()
        WHERE recipe_id = ?
        AND user_id = ?
    ";

    $update_stmt =
        mysqli_prepare($conn, $update_sql);

    mysqli_stmt_bind_param(
        $update_stmt,
        "iii",
        $rating,
        $recipe_id,
        $user_id
    );

    mysqli_stmt_execute($update_stmt);

} else {

    $insert_sql = "
        INSERT INTO recipe_ratings
        (recipe_id, user_id, rating)
        VALUES (?, ?, ?)
    ";

    $insert_stmt =
        mysqli_prepare($conn, $insert_sql);

    mysqli_stmt_bind_param(
        $insert_stmt,
        "iii",
        $recipe_id,
        $user_id,
        $rating
    );

    mysqli_stmt_execute($insert_stmt);
}

header(
    "Location: ../recipe_details.php?id="
    . $recipe_id
);

exit;