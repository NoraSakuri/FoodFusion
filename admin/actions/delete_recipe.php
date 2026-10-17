<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../recipes.php"
    );

    exit;
}


$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../recipes.php?delete=csrf_error"
    );

    exit;
}


$recipe_id =
    isset($_POST['recipe_id'])
    ? (int) $_POST['recipe_id']
    : 0;


if ($recipe_id <= 0) {

    header(
        "Location: ../recipes.php?delete=invalid"
    );

    exit;
}


mysqli_begin_transaction($conn);


try {


    /*
    |--------------------------------------------------------------------------
    | DISCONNECT COMMUNITY POST
    |--------------------------------------------------------------------------
    */

    $community_sql = "
        UPDATE community_posts
        SET related_recipe_id = NULL
        WHERE related_recipe_id = ?
    ";

    $community_stmt =
        mysqli_prepare(
            $conn,
            $community_sql
        );

    mysqli_stmt_bind_param(
        $community_stmt,
        "i",
        $recipe_id
    );

    mysqli_stmt_execute(
        $community_stmt
    );

    mysqli_stmt_close(
        $community_stmt
    );


    /*
    |--------------------------------------------------------------------------
    | DISCONNECT CULINARY RESOURCE
    |--------------------------------------------------------------------------
    */

    $resource_sql = "
        UPDATE culinary_resources
        SET related_recipe_id = NULL
        WHERE related_recipe_id = ?
    ";

    $resource_stmt =
        mysqli_prepare(
            $conn,
            $resource_sql
        );

    mysqli_stmt_bind_param(
        $resource_stmt,
        "i",
        $recipe_id
    );

    mysqli_stmt_execute(
        $resource_stmt
    );

    mysqli_stmt_close(
        $resource_stmt
    );


    /*
    |--------------------------------------------------------------------------
    | DELETE RECIPE
    |--------------------------------------------------------------------------
    |
    | Recipe categories / ingredients / dietary links
    | already use recipe foreign keys.
    |
    */

    $delete_sql = "
        DELETE FROM recipes
        WHERE recipe_id = ?
    ";

    $delete_stmt =
        mysqli_prepare(
            $conn,
            $delete_sql
        );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "i",
        $recipe_id
    );

    if (
        !mysqli_stmt_execute(
            $delete_stmt
        )
    ) {

        throw new Exception(
            mysqli_stmt_error(
                $delete_stmt
            )
        );
    }


    mysqli_stmt_close(
        $delete_stmt
    );


    mysqli_commit($conn);


    header(
        "Location: ../recipes.php?delete=success"
    );

    exit;


} catch (Throwable $e) {


    mysqli_rollback($conn);


    header(
        "Location: ../recipes.php?delete=error"
    );

    exit;
}