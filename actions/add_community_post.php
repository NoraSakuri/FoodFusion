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
        "Location: ../community_cookbook.php?post=csrf_error"
    );

    exit;
}


// ==========================================
// BASIC DATA
// ==========================================

$user_id =
    (int) $_SESSION['user_id'];

$post_type =
    trim($_POST['post_type'] ?? '');

$title =
    trim($_POST['title'] ?? '');

$content =
    trim($_POST['content'] ?? '');

$cooking_tip =
    trim($_POST['cooking_tip'] ?? '');

$cooking_instructions =
    trim(
        $_POST['cooking_instructions']
            ?? ''
    );

$recipe_cuisine =
    trim(
        $_POST['recipe_cuisine']
            ?? ''
    );

$recipe_difficulty =
    trim(
        $_POST['recipe_difficulty']
            ?? ''
    );

$recipe_category =
    isset($_POST['recipe_category'])
    ? (int) $_POST['recipe_category']
    : 0;

$recipe_diets =
    isset($_POST['recipe_diets']) &&
    is_array($_POST['recipe_diets'])
    ? array_map(
        'intval',
        $_POST['recipe_diets']
    )
    : [];

$recipe_meal_types =
    isset($_POST['recipe_meal_types']) &&
    is_array($_POST['recipe_meal_types'])
    ? array_map(
        'intval',
        $_POST['recipe_meal_types']
    )
    : [];
$prep_time_minutes =
    isset($_POST['prep_time_minutes'])
    ? (int) $_POST['prep_time_minutes']
    : 0;

$cook_time_minutes =
    isset($_POST['cook_time_minutes'])
    ? (int) $_POST['cook_time_minutes']
    : 0;

$servings =
    isset($_POST['servings'])
    ? (int) $_POST['servings']
    : 0;

// ==========================================
// ALLOWED POST TYPES
// ==========================================

$allowed_types = [
    'recipe',
    'cooking_tip',
    'culinary_experience'
];

if (
    !in_array(
        $post_type,
        $allowed_types,
        true
    )
) {

    header(
        "Location: ../community_cookbook.php?post=invalid_type"
    );

    exit;
}


// ==========================================
// REQUIRED FIELDS
// ==========================================

if (
    $title === '' ||
    $content === ''
) {

    header(
        "Location: ../community_cookbook.php?post=empty"
    );

    exit;
}


// ==========================================
// LENGTH VALIDATION
// ==========================================

if (mb_strlen($title) > 180) {

    header(
        "Location: ../community_cookbook.php?post=title_too_long"
    );

    exit;
}


// ==========================================
// RECIPE VALIDATION
// ==========================================

if ($post_type === 'recipe') {

    $allowed_cuisines = [
        'Italian',
        'Myanmar',
        'Italian-American',
        'Emilian',
        'Ligurian',
        'Milanese',
        'Neapolitan',
        'Piedmontese',
        'Roman',
        'Sicilian',
        'Tuscan',
        'Venetian'
    ];

    if ($recipe_category <= 0) {

        header(
            "Location: ../community_cookbook.php?post=missing_category"
        );

        exit;
    }


    if (empty($recipe_meal_types)) {

        header(
            "Location: ../community_cookbook.php?post=missing_meal_type"
        );

        exit;
    }

    $allowed_difficulties = [
        'Easy',
        'Medium',
        'Hard'
    ];


    if (
        !in_array(
            $recipe_cuisine,
            $allowed_cuisines,
            true
        )
    ) {
        header(
            "Location: ../community_cookbook.php?post=invalid_cuisine"
        );
        exit;
    }


    if (
        !in_array(
            $recipe_difficulty,
            $allowed_difficulties,
            true
        )
    ) {
        header(
            "Location: ../community_cookbook.php?post=invalid_difficulty"
        );
        exit;
    }

    if (
        $prep_time_minutes <= 0 ||
        $cook_time_minutes <= 0 ||
        $servings <= 0
    ) {
        header(
            "Location: ../community_cookbook.php?post=invalid_recipe_info"
        );
        exit;
    }

    if ($cooking_instructions === '') {

        header(
            "Location: ../community_cookbook.php?post=missing_instructions"
        );

        exit;
    }

    $ingredient_names =
        $_POST['ingredient_name']
        ?? [];

    $ingredient_quantities =
        $_POST['ingredient_quantity']
        ?? [];

    $ingredient_units =
        $_POST['ingredient_unit']
        ?? [];


    // Count valid ingredients

    $valid_ingredient_count = 0;

    foreach (
        $ingredient_names
        as $ingredient_name
    ) {

        if (
            trim($ingredient_name) !== ''
        ) {

            $valid_ingredient_count++;
        }
    }


    if ($valid_ingredient_count < 3) {

        header(
            "Location: ../community_cookbook.php?post=ingredients"
        );

        exit;
    }
}


// ==========================================
// IMAGE UPLOAD
// ==========================================

function uploadCommunityImage($file_key, $prefix = 'community')
{
    if (
        !isset($_FILES[$file_key]) ||
        $_FILES[$file_key]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }


    if (
        $_FILES[$file_key]['error']
        !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../community_cookbook.php?post=image_error"
        );

        exit;
    }


    // Maximum 5 MB
    $max_size = 5 * 1024 * 1024;

    if (
        $_FILES[$file_key]['size']
        > $max_size
    ) {

        header(
            "Location: ../community_cookbook.php?post=image_large"
        );

        exit;
    }


    // Check real MIME type
    $finfo =
        finfo_open(
            FILEINFO_MIME_TYPE
        );

    $mime =
        finfo_file(
            $finfo,
            $_FILES[$file_key]['tmp_name']
        );

    finfo_close($finfo);


    $allowed_images = [

        'image/jpeg' => 'jpg',

        'image/png' => 'png',

        'image/webp' => 'webp'

    ];


    if (
        !isset(
            $allowed_images[$mime]
        )
    ) {

        header(
            "Location: ../community_cookbook.php?post=image_type"
        );

        exit;
    }


    $extension =
        $allowed_images[$mime];


    // Upload folder
    $upload_directory =
        __DIR__
        . '/../assets/images/community/';


    if (
        !is_dir($upload_directory)
    ) {

        mkdir(
            $upload_directory,
            0755,
            true
        );
    }


    $filename =
        $prefix
        . '_'
        . bin2hex(
            random_bytes(12)
        )
        . '.'
        . $extension;


    $destination =
        $upload_directory
        . $filename;


    if (
        !move_uploaded_file(
            $_FILES[$file_key]['tmp_name'],
            $destination
        )
    ) {

        header(
            "Location: ../community_cookbook.php?post=image_error"
        );

        exit;
    }


    return
        'assets/images/community/'
        . $filename;
}


// ==========================================
// IMAGE VARIABLES
// ==========================================

$image_path = null;

$image_before_path = null;
$image_prep_path = null;
$image_ready_path = null;
$image_finished_path = null;

$uploaded_paths = [];


// ==========================================
// RECIPE = 4 IMAGES
// ==========================================

if ($post_type === 'recipe') {

    // All four recipe images are required
    $required_recipe_images = [

        'recipe_before_image',
        'recipe_prep_image',
        'recipe_ready_image',
        'image'

    ];


    foreach (
        $required_recipe_images
        as $required_image
    ) {

        if (
            !isset(
                $_FILES[$required_image]
            )
            ||
            $_FILES[$required_image]['error']
            === UPLOAD_ERR_NO_FILE
        ) {

            header(
                "Location: ../community_cookbook.php?post=missing_recipe_images"
            );

            exit;
        }
    }


    // Before Cooking
    $image_before_path =
        uploadCommunityImage(
            'recipe_before_image',
            'recipe_before'
        );


    // Preparation
    $image_prep_path =
        uploadCommunityImage(
            'recipe_prep_image',
            'recipe_prep'
        );


    // Ready to Cook
    $image_ready_path =
        uploadCommunityImage(
            'recipe_ready_image',
            'recipe_ready'
        );


    // Finished Dish
    $image_finished_path =
        uploadCommunityImage(
            'image',
            'recipe_finished'
        );


    // Community card uses Finished Dish image
    $image_path =
        $image_finished_path;


    $uploaded_paths = [

        $image_before_path,
        $image_prep_path,
        $image_ready_path,
        $image_finished_path

    ];


    // ==========================================
    // TIP / EXPERIENCE = 1 OPTIONAL IMAGE
    // ==========================================

} else {

    $image_path =
        uploadCommunityImage(
            'story_image',
            'community_story'
        );


    if (!empty($image_path)) {

        $uploaded_paths[] =
            $image_path;
    }
}


// ==========================================
// BEGIN TRANSACTION
// ==========================================

mysqli_begin_transaction($conn);

try {

    $related_recipe_id = null;


    // ======================================
    // IF POST TYPE IS RECIPE
    // ======================================

    if ($post_type === 'recipe') {


        // ----------------------------------
        // CREATE RECIPE
        // ----------------------------------

        $recipe_sql = "
    INSERT INTO recipes
    (
        author_user_id,
        title,
        description,
        cuisine_type,
        cooking_difficulty,
        cooking_instructions,
        prep_time_minutes,
        cook_time_minutes,
        servings,

        image_before_path,
        image_prep_path,
        image_ready_path,
        image_path,

        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,

        ?,
        ?,
        ?,
        ?,

        'published'
    )
";


        $recipe_stmt =
            mysqli_prepare(
                $conn,
                $recipe_sql
            );


        if (!$recipe_stmt) {

            throw new Exception(
                mysqli_error($conn)
            );
        }


        mysqli_stmt_bind_param(
            $recipe_stmt,

            "isssssiiissss",

            $user_id,

            $title,

            $content,

            $recipe_cuisine,

            $recipe_difficulty,

            $cooking_instructions,

            $prep_time_minutes,

            $cook_time_minutes,

            $servings,

            $image_before_path,

            $image_prep_path,

            $image_ready_path,

            $image_finished_path
        );


        if (
            !mysqli_stmt_execute(
                $recipe_stmt
            )
        ) {

            throw new Exception(
                mysqli_stmt_error(
                    $recipe_stmt
                )
            );
        }


        $related_recipe_id =
            mysqli_insert_id($conn);


        mysqli_stmt_close(
            $recipe_stmt
        );
        // ==========================================
        // LINK RECIPE CATEGORY
        // ==========================================

        $category_link_sql = "
    INSERT INTO recipe_categories
    (
        recipe_id,
        category_id
    )
    VALUES (?, ?)
";

        $category_link_stmt =
            mysqli_prepare(
                $conn,
                $category_link_sql
            );

        mysqli_stmt_bind_param(
            $category_link_stmt,
            "ii",
            $related_recipe_id,
            $recipe_category
        );

        if (
            !mysqli_stmt_execute(
                $category_link_stmt
            )
        ) {
            throw new Exception(
                mysqli_stmt_error(
                    $category_link_stmt
                )
            );
        }

        mysqli_stmt_close(
            $category_link_stmt
        );


        // ==========================================
        // LINK DIETARY PREFERENCES
        // ==========================================

        if (!empty($recipe_diets)) {

            $diet_link_sql = "
        INSERT IGNORE INTO
        recipe_dietary_preferences
        (
            recipe_id,
            diet_id
        )
        VALUES (?, ?)
    ";

            $diet_link_stmt =
                mysqli_prepare(
                    $conn,
                    $diet_link_sql
                );

            foreach (
                array_unique($recipe_diets)
                as $diet_id
            ) {

                if ($diet_id <= 0) {
                    continue;
                }

                mysqli_stmt_bind_param(
                    $diet_link_stmt,
                    "ii",
                    $related_recipe_id,
                    $diet_id
                );

                if (
                    !mysqli_stmt_execute(
                        $diet_link_stmt
                    )
                ) {
                    throw new Exception(
                        mysqli_stmt_error(
                            $diet_link_stmt
                        )
                    );
                }
            }

            mysqli_stmt_close(
                $diet_link_stmt
            );
        }


        // ==========================================
        // LINK MEAL TYPES
        // ==========================================

        $meal_link_sql = "
    INSERT IGNORE INTO recipe_meal_types
    (
        recipe_id,
        meal_type_id
    )
    VALUES (?, ?)
";

        $meal_link_stmt =
            mysqli_prepare(
                $conn,
                $meal_link_sql
            );

        foreach (
            array_unique($recipe_meal_types)
            as $meal_type_id
        ) {

            if ($meal_type_id <= 0) {
                continue;
            }

            mysqli_stmt_bind_param(
                $meal_link_stmt,
                "ii",
                $related_recipe_id,
                $meal_type_id
            );

            if (
                !mysqli_stmt_execute(
                    $meal_link_stmt
                )
            ) {
                throw new Exception(
                    mysqli_stmt_error(
                        $meal_link_stmt
                    )
                );
            }
        }

        mysqli_stmt_close(
            $meal_link_stmt
        );


        // ==================================
        // INGREDIENTS
        // ==================================

        foreach (
            $ingredient_names
            as $index => $ingredient_name
        ) {

            $ingredient_name =
                trim(
                    $ingredient_name
                );


            if ($ingredient_name === '') {

                continue;
            }


            $quantity =
                trim(
                    $ingredient_quantities[$index] ?? ''
                );


            $unit =
                trim(
                    $ingredient_units[$index] ?? ''
                );


            // Combine quantity + unit
            // because recipe_ingredients.quantity
            // is VARCHAR in current database.

            $quantity_text =
                trim(
                    $quantity
                        . ' '
                        . $unit
                );


            // ------------------------------
            // FIND EXISTING INGREDIENT
            // ------------------------------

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


            // ------------------------------
            // CREATE INGREDIENT IF NEW
            // ------------------------------

            if ($ingredient) {

                $ingredient_id =
                    (int)
                    $ingredient['ingredient_id'];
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


            // ------------------------------
            // LINK INGREDIENT TO RECIPE
            // ------------------------------

            $recipe_ingredient_sql = "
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


            $recipe_ingredient_stmt =
                mysqli_prepare(
                    $conn,
                    $recipe_ingredient_sql
                );


            $display_order =
                $index + 1;


            mysqli_stmt_bind_param(
                $recipe_ingredient_stmt,
                "iisi",
                $related_recipe_id,
                $ingredient_id,
                $quantity_text,
                $display_order
            );


            if (
                !mysqli_stmt_execute(
                    $recipe_ingredient_stmt
                )
            ) {

                throw new Exception(
                    mysqli_stmt_error(
                        $recipe_ingredient_stmt
                    )
                );
            }


            mysqli_stmt_close(
                $recipe_ingredient_stmt
            );
        }
    }


    // ======================================
    // CREATE COMMUNITY POST
    // ======================================

    $post_sql = "
        INSERT INTO community_posts
        (
            user_id,
            post_type,
            title,
            content,
            image_path,
            related_recipe_id,
            cooking_tip,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            'published'
        )
    ";


    $post_stmt =
        mysqli_prepare(
            $conn,
            $post_sql
        );


    mysqli_stmt_bind_param(
        $post_stmt,
        "issssis",
        $user_id,
        $post_type,
        $title,
        $content,
        $image_path,
        $related_recipe_id,
        $cooking_tip
    );


    if (
        !mysqli_stmt_execute(
            $post_stmt
        )
    ) {

        throw new Exception(
            mysqli_stmt_error(
                $post_stmt
            )
        );
    }


    mysqli_stmt_close(
        $post_stmt
    );


    // ======================================
    // SUCCESS
    // ======================================

    mysqli_commit($conn);


    header(
        "Location: ../community_cookbook.php?post=success"
    );

    exit;
} catch (Throwable $error) {


    // ======================================
    // ERROR - ROLLBACK
    // ======================================

    mysqli_rollback($conn);


    // ==========================================
    // DELETE UPLOADED IMAGES IF DB FAILS
    // ==========================================

    foreach (
        $uploaded_paths
        as $uploaded_path
    ) {

        if (empty($uploaded_path)) {
            continue;
        }


        $uploaded_file =
            __DIR__
            . '/../'
            . $uploaded_path;


        if (
            file_exists(
                $uploaded_file
            )
        ) {

            unlink(
                $uploaded_file
            );
        }
    }


    // LOCAL DEVELOPMENT ONLY
    // Error details are intentionally
    // not shown to normal users.

    die('<pre style="padding:20px;color:red;font-size:16px;">'
        . htmlspecialchars($error->getMessage())
        . '</pre>');
}
