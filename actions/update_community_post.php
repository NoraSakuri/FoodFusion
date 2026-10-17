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
    header("Location: ../index.php?login=required");
    exit;
}


// ==========================================
// POST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../community_cookbook.php");
    exit;
}


// ==========================================
// CSRF CHECK
// ==========================================

$csrf_token = $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {
    header("Location: ../community_cookbook.php?edit=csrf");
    exit;
}


// ==========================================
// INPUT DATA
// ==========================================

$user_id = (int) $_SESSION['user_id'];

$post_id = filter_input(
    INPUT_POST,
    'post_id',
    FILTER_VALIDATE_INT
);

$title = trim($_POST['title'] ?? '');

$content = trim($_POST['content'] ?? '');

$cooking_tip = trim(
    $_POST['cooking_tip'] ?? ''
);
$cooking_instructions = trim(
    $_POST['cooking_instructions'] ?? ''
);
$ingredient_names =
    $_POST['ingredient_name'] ?? [];

$ingredient_quantities =
    $_POST['ingredient_quantity'] ?? [];

$ingredient_units =
    $_POST['ingredient_unit'] ?? [];

// ==========================================
// VALIDATION
// ==========================================

if (
    !$post_id ||
    $title === '' ||
    $content === ''
) {
    header(
        "Location: ../community_cookbook.php?edit=invalid"
    );
    exit;
}


if (strlen($title) > 180) {
    header(
        "Location: ../user/edit_community_post.php?id="
            . $post_id
            . "&error=title"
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
        image_path,
        related_recipe_id

    FROM community_posts

    WHERE post_id = ?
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
    $post_id,
    $user_id
);

mysqli_stmt_execute(
    $check_stmt
);

$check_result = mysqli_stmt_get_result(
    $check_stmt
);

$post = mysqli_fetch_assoc(
    $check_result
);


if (!$post) {
    header(
        "Location: ../community_cookbook.php?edit=forbidden"
    );
    exit;
}
// ==========================================
// RECIPE DATA VALIDATION
// ==========================================

$clean_ingredients = [];

if ($post['post_type'] === 'recipe') {

    // Cooking instructions required
    if ($cooking_instructions === '') {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=instructions"
        );

        exit;
    }


    $allowed_units = [
        'Gram',
        'Kilogram',
        'Millilitre',
        'Litre',
        'Teaspoon',
        'Tablespoon',
        'Cup',
        'Piece'
    ];


    $used_ingredient_names = [];


    foreach (
        $ingredient_names
        as $index => $ingredient_name
    ) {

        $ingredient_name =
            trim($ingredient_name);


        // Skip totally empty row
        if ($ingredient_name === '') {
            continue;
        }


        $quantity =
            trim(
                $ingredient_quantities[$index]
                ?? ''
            );


        $unit =
            trim(
                $ingredient_units[$index]
                ?? ''
            );


        // Name exists but quantity/unit missing
        if (
            $quantity === '' ||
            $unit === ''
        ) {

            header(
                "Location: ../user/edit_community_post.php?id="
                    . $post_id
                    . "&error=ingredient"
            );

            exit;
        }


        // Check unit
        if (
            !in_array(
                $unit,
                $allowed_units,
                true
            )
        ) {

            header(
                "Location: ../user/edit_community_post.php?id="
                    . $post_id
                    . "&error=unit"
            );

            exit;
        }


        // Prevent same ingredient twice
        $ingredient_key =
            strtolower($ingredient_name);


        if (
            isset(
                $used_ingredient_names[
                    $ingredient_key
                ]
            )
        ) {

            header(
                "Location: ../user/edit_community_post.php?id="
                    . $post_id
                    . "&error=duplicate_ingredient"
            );

            exit;
        }


        $used_ingredient_names[
            $ingredient_key
        ] = true;


        $clean_ingredients[] = [
            'name' => $ingredient_name,
            'quantity' => $quantity,
            'unit' => $unit
        ];
    }


    // Minimum 3 ingredients
    if (
        count($clean_ingredients) < 3
    ) {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=ingredients"
        );

        exit;
    }
}

// ==========================================
// CURRENT IMAGE
// ==========================================

$old_image =
    $post['image_path'] ?? '';

$new_image_path =
    $old_image;

$uploaded_new_image =
    false;


// ==========================================
// NEW IMAGE UPLOAD
// ==========================================

if (
    isset($_FILES['image']) &&
    $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
) {

    if (
        $_FILES['image']['error'] !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=image"
        );

        exit;
    }


    // Maximum 5 MB
    if (
        $_FILES['image']['size'] >
        5 * 1024 * 1024
    ) {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=size"
        );

        exit;
    }


    // Check actual image MIME type
    $finfo = new finfo(
        FILEINFO_MIME_TYPE
    );

    $mime = $finfo->file(
        $_FILES['image']['tmp_name']
    );


    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];


    if (!isset($allowed_types[$mime])) {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=type"
        );

        exit;
    }


    $extension =
        $allowed_types[$mime];


    $file_name =
        'community_'
        . $user_id
        . '_'
        . bin2hex(random_bytes(8))
        . '.'
        . $extension;


    $upload_directory =
        dirname(__DIR__)
        . '/assets/images/community/';


    if (!is_dir($upload_directory)) {

        mkdir(
            $upload_directory,
            0755,
            true
        );
    }


    $destination =
        $upload_directory
        . $file_name;


    if (
        !move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $destination
        )
    ) {

        header(
            "Location: ../user/edit_community_post.php?id="
                . $post_id
                . "&error=upload"
        );

        exit;
    }


    $new_image_path =
        'assets/images/community/'
        . $file_name;

    $uploaded_new_image =
        true;
}


// ==========================================
// UPDATE DATABASE
// ==========================================

mysqli_begin_transaction($conn);

try {

    $update_sql = "
        UPDATE community_posts

        SET
            title = ?,
            content = ?,
            cooking_tip = ?,
            image_path = ?

        WHERE post_id = ?
          AND user_id = ?
    ";


    $update_stmt =
        mysqli_prepare(
            $conn,
            $update_sql
        );


    mysqli_stmt_bind_param(
        $update_stmt,
        "ssssii",
        $title,
        $content,
        $cooking_tip,
        $new_image_path,
        $post_id,
        $user_id
    );


    mysqli_stmt_execute(
        $update_stmt
    );


    // ======================================
    // IF RECIPE POST
    // UPDATE LINKED RECIPE TOO
    // ======================================

    if (
        $post['post_type'] === 'recipe' &&
        !empty($post['related_recipe_id'])
    ) {

        $recipe_id =
            (int)$post['related_recipe_id'];


        $recipe_sql = "
    UPDATE recipes

    SET
        title = ?,
        description = ?,
        cooking_instructions = ?,
        image_path = ?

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
            "ssssii",
            $title,
            $content,
            $cooking_instructions,
            $new_image_path,
            $recipe_id,
            $user_id
        );


        mysqli_stmt_execute(
            $recipe_stmt
        );

                // ======================================
        // DELETE OLD RECIPE INGREDIENTS
        // ======================================

        $delete_ingredient_sql = "
            DELETE FROM recipe_ingredients
            WHERE recipe_id = ?
        ";


        $delete_ingredient_stmt =
            mysqli_prepare(
                $conn,
                $delete_ingredient_sql
            );


        mysqli_stmt_bind_param(
            $delete_ingredient_stmt,
            "i",
            $recipe_id
        );


        if (
            !mysqli_stmt_execute(
                $delete_ingredient_stmt
            )
        ) {

            throw new Exception(
                mysqli_stmt_error(
                    $delete_ingredient_stmt
                )
            );
        }


        mysqli_stmt_close(
            $delete_ingredient_stmt
        );


        // ======================================
        // INSERT EDITED INGREDIENTS
        // ======================================

        foreach (
            $clean_ingredients
            as $index => $ingredient_data
        ) {

            $ingredient_name =
                $ingredient_data['name'];

            $quantity =
                $ingredient_data['quantity'];

            $unit =
                $ingredient_data['unit'];


            // Example:
            // 250 + Gram = "250 Gram"

            $quantity_text =
                trim(
                    $quantity
                    . ' '
                    . $unit
                );


            // ==================================
            // FIND INGREDIENT
            // ==================================

            $find_ingredient_sql = "
                SELECT ingredient_id
                FROM ingredients
                WHERE ingredient_name = ?
                LIMIT 1
            ";


            $find_ingredient_stmt =
                mysqli_prepare(
                    $conn,
                    $find_ingredient_sql
                );


            mysqli_stmt_bind_param(
                $find_ingredient_stmt,
                "s",
                $ingredient_name
            );


            mysqli_stmt_execute(
                $find_ingredient_stmt
            );


            $ingredient_result =
                mysqli_stmt_get_result(
                    $find_ingredient_stmt
                );


            $ingredient =
                mysqli_fetch_assoc(
                    $ingredient_result
                );


            mysqli_stmt_close(
                $find_ingredient_stmt
            );


            // ==================================
            // CREATE INGREDIENT IF NEW
            // ==================================

            if ($ingredient) {

                $ingredient_id =
                    (int)
                    $ingredient[
                        'ingredient_id'
                    ];

            } else {

                $insert_ingredient_sql = "
                    INSERT INTO ingredients
                    (
                        ingredient_name
                    )
                    VALUES (?)
                ";


                $insert_ingredient_stmt =
                    mysqli_prepare(
                        $conn,
                        $insert_ingredient_sql
                    );


                mysqli_stmt_bind_param(
                    $insert_ingredient_stmt,
                    "s",
                    $ingredient_name
                );


                if (
                    !mysqli_stmt_execute(
                        $insert_ingredient_stmt
                    )
                ) {

                    throw new Exception(
                        mysqli_stmt_error(
                            $insert_ingredient_stmt
                        )
                    );
                }


                $ingredient_id =
                    mysqli_insert_id(
                        $conn
                    );


                mysqli_stmt_close(
                    $insert_ingredient_stmt
                );
            }


            // ==================================
            // LINK INGREDIENT TO RECIPE
            // ==================================

            $display_order =
                $index + 1;


            $link_ingredient_sql = "
                INSERT INTO recipe_ingredients
                (
                    recipe_id,
                    ingredient_id,
                    quantity,
                    display_order
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?
                )
            ";


            $link_ingredient_stmt =
                mysqli_prepare(
                    $conn,
                    $link_ingredient_sql
                );


            mysqli_stmt_bind_param(
                $link_ingredient_stmt,
                "iisi",
                $recipe_id,
                $ingredient_id,
                $quantity_text,
                $display_order
            );


            if (
                !mysqli_stmt_execute(
                    $link_ingredient_stmt
                )
            ) {

                throw new Exception(
                    mysqli_stmt_error(
                        $link_ingredient_stmt
                    )
                );
            }


            mysqli_stmt_close(
                $link_ingredient_stmt
            );
        }
    }


    mysqli_commit($conn);
} catch (Throwable $e) {

    mysqli_rollback($conn);


    // Remove newly uploaded image if update failed
    if (
        $uploaded_new_image &&
        !empty($new_image_path)
    ) {

        $failed_image =
            dirname(__DIR__)
            . '/'
            . $new_image_path;


        if (is_file($failed_image)) {
            @unlink($failed_image);
        }
    }


    header(
        "Location: ../user/edit_community_post.php?id="
            . $post_id
            . "&error=update"
    );

    exit;
}


// ==========================================
// REMOVE OLD IMAGE
// ==========================================

if (
    $uploaded_new_image &&
    !empty($old_image) &&
    $old_image !== $new_image_path
) {

    $clean_old_image =
        ltrim(
            $old_image,
            '/'
        );


    if (
        strpos(
            $clean_old_image,
            '..'
        ) === false &&
        str_starts_with(
            $clean_old_image,
            'assets/images/community/'
        )
    ) {

        $old_file =
            dirname(__DIR__)
            . '/'
            . $clean_old_image;


        if (is_file($old_file)) {
            @unlink($old_file);
        }
    }
}


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../community_cookbook.php?edit=success#post-"
        . $post_id
);

exit;
