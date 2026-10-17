<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/auth.php';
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
// GET POST ID
// ==========================================

$post_id =
    filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );


if (!$post_id) {

    header(
        "Location: ../community_cookbook.php"
    );

    exit;
}


$user_id =
    (int) $_SESSION['user_id'];


// ==========================================
// LOAD ONLY USER'S OWN POST
// ==========================================

$sql = "
    SELECT
        post_id,
        user_id,
        post_type,
        title,
        content,
        image_path,
        cooking_tip,
        related_recipe_id

    FROM community_posts

    WHERE post_id = ?
      AND user_id = ?

    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $post_id,
    $user_id
);


mysqli_stmt_execute(
    $stmt
);


$result =
    mysqli_stmt_get_result(
        $stmt
    );


$post =
    mysqli_fetch_assoc(
        $result
    );


// ==========================================
// NOT OWNER / POST NOT FOUND
// ==========================================

if (!$post) {

    header(
        "Location: ../community_cookbook.php?edit=forbidden"
    );

    exit;
}

// ==========================================
// LOAD LINKED RECIPE
// ==========================================

$recipe_data = null;
$recipe_ingredients = [];

if (
    $post['post_type'] === 'recipe' &&
    !empty($post['related_recipe_id'])
) {

    $recipe_id =
        (int)$post['related_recipe_id'];

    $recipe_sql = "
        SELECT
            recipe_id,
            cooking_instructions

        FROM recipes

        WHERE recipe_id = ?
          AND author_user_id = ?

        LIMIT 1
    ";

    $recipe_stmt =
        mysqli_prepare(
            $conn,
            $recipe_sql
        );

    mysqli_stmt_bind_param(
        $recipe_stmt,
        "ii",
        $recipe_id,
        $user_id
    );

    mysqli_stmt_execute(
        $recipe_stmt
    );

    $recipe_result =
        mysqli_stmt_get_result(
            $recipe_stmt
        );

    $recipe_data =
        mysqli_fetch_assoc(
            $recipe_result
        );

    // ==========================================
    // LOAD RECIPE INGREDIENTS
    // ==========================================

    $ingredient_sql = "
    SELECT
        i.ingredient_name,
        ri.quantity,
        ri.display_order

    FROM recipe_ingredients ri

    INNER JOIN ingredients i
        ON ri.ingredient_id = i.ingredient_id

    WHERE ri.recipe_id = ?

    ORDER BY
        ri.display_order ASC,
        i.ingredient_name ASC
";

    $ingredient_stmt =
        mysqli_prepare(
            $conn,
            $ingredient_sql
        );

    mysqli_stmt_bind_param(
        $ingredient_stmt,
        "i",
        $recipe_id
    );

    mysqli_stmt_execute(
        $ingredient_stmt
    );

    $ingredient_result =
        mysqli_stmt_get_result(
            $ingredient_stmt
        );


    while (
        $ingredient =
        mysqli_fetch_assoc(
            $ingredient_result
        )
    ) {

        $quantity_text =
            trim(
                $ingredient['quantity'] ?? ''
            );


        $quantity_value = $quantity_text;
        $unit_value = '';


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


        foreach ($allowed_units as $check_unit) {

            $suffix =
                ' ' . $check_unit;

            if (
                strlen($quantity_text) > strlen($suffix) &&
                substr(
                    $quantity_text,
                    -strlen($suffix)
                ) === $suffix
            ) {

                $quantity_value =
                    trim(
                        substr(
                            $quantity_text,
                            0,
                            -strlen($suffix)
                        )
                    );

                $unit_value =
                    $check_unit;

                break;
            }
        }


        $ingredient['quantity_value'] =
            $quantity_value;

        $ingredient['unit_value'] =
            $unit_value;


        $recipe_ingredients[] =
            $ingredient;
    }
}


include '../includes/header.php';
include '../includes/navbar.php';

?>


<main class="edit-community-page">

    <div class="edit-community-container">
        <?php

$error_message = '';

if (isset($_GET['error'])) {

    switch ($_GET['error']) {

        case 'title':
            $error_message =
                'Title must be 180 characters or less.';
            break;

        case 'instructions':
            $error_message =
                'Cooking instructions are required for recipe posts.';
            break;

        case 'ingredients':
            $error_message =
                'A recipe must have at least 3 ingredients.';
            break;

        case 'ingredient':
            $error_message =
                'Please complete the quantity and unit for every ingredient.';
            break;

        case 'unit':
            $error_message =
                'Please select a valid measurement unit.';
            break;

        case 'duplicate_ingredient':
            $error_message =
                'The same ingredient cannot be added more than once.';
            break;

        case 'image':
            $error_message =
                'There was a problem with the uploaded image.';
            break;

        case 'size':
            $error_message =
                'The image must be smaller than 5 MB.';
            break;

        case 'type':
            $error_message =
                'Only JPG, JPEG, PNG and WEBP images are allowed.';
            break;

        case 'upload':
            $error_message =
                'The new image could not be uploaded.';
            break;

        case 'update':
            $error_message =
                'The post could not be updated. Please try again.';
            break;
    }
}

?>


<?php if ($error_message !== ''): ?>

    <div class="edit-error-message">

        <strong>
            Unable to save changes
        </strong>

        <p>
            <?php
            echo htmlspecialchars(
                $error_message
            );
            ?>
        </p>

    </div>

<?php endif; ?>


        <!-- HEADING -->

        <div class="edit-community-heading">

            <span>
                FoodFusion Community
            </span>

            <h1>
                Edit Your Post
            </h1>

            <p>
                Update your community post below.
            </p>

        </div>


        <!-- EDIT FORM -->

        <form
            action="../actions/update_community_post.php"
            method="POST"
            enctype="multipart/form-data"
            class="edit-community-form">


            <!-- CSRF -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?php
                        echo htmlspecialchars(
                            generate_csrf_token()
                        );
                        ?>">


            <!-- POST ID -->

            <input
                type="hidden"
                name="post_id"
                value="<?php
                        echo (int)$post['post_id'];
                        ?>">


            <!-- POST TYPE -->

            <div class="edit-form-group">

                <label>
                    Post Type
                </label>

                <input
                    type="text"
                    value="<?php
                            echo htmlspecialchars(
                                ucwords(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $post['post_type']
                                    )
                                )
                            );
                            ?>"
                    disabled>

                <small>
                    Post type cannot be changed.
                </small>

            </div>


            <!-- TITLE -->

            <div class="edit-form-group">

                <label for="edit_title">
                    Title
                </label>

                <input
                    type="text"
                    id="edit_title"
                    name="title"
                    maxlength="180"
                    required
                    value="<?php
                            echo htmlspecialchars(
                                $post['title']
                            );
                            ?>">

            </div>


            <!-- DESCRIPTION -->

            <div class="edit-form-group">

                <label for="edit_content">
                    Description
                </label>

                <textarea
                    id="edit_content"
                    name="content"
                    rows="7"
                    required><?php
                                echo htmlspecialchars(
                                    $post['content']
                                );
                                ?></textarea>

            </div>


            <!-- COOKING TIP - RECIPE ONLY -->

            <?php if (
                $post['post_type'] === 'recipe'
            ): ?>

                <div class="edit-form-group">

                    <label>
                        Ingredients
                    </label>

                    <div id="editIngredientContainer">

                        <?php foreach (
                            $recipe_ingredients
                            as $ingredient
                        ): ?>

                            <div class="ingredient-row edit-ingredient-row">

                                <input
                                    type="text"
                                    name="ingredient_name[]"
                                    placeholder="Ingredient"
                                    required
                                    value="<?php
                                            echo htmlspecialchars(
                                                $ingredient['ingredient_name']
                                            );
                                            ?>">


                                <input
                                    type="text"
                                    name="ingredient_quantity[]"
                                    placeholder="Quantity"
                                    required
                                    value="<?php
                                            echo htmlspecialchars(
                                                $ingredient['quantity_value']
                                            );
                                            ?>">


                                <select
                                    name="ingredient_unit[]"
                                    required>

                                    <option value="">
                                        Unit
                                    </option>

                                    <?php

                                    $units = [
                                        'Gram',
                                        'Kilogram',
                                        'Millilitre',
                                        'Litre',
                                        'Teaspoon',
                                        'Tablespoon',
                                        'Cup',
                                        'Piece'
                                    ];

                                    foreach ($units as $unit):

                                    ?>

                                        <option
                                            value="<?php echo htmlspecialchars($unit); ?>"
                                            <?php
                                            echo (
                                                $ingredient['unit_value'] === $unit
                                            )
                                                ? 'selected'
                                                : '';
                                            ?>>
                                            <?php echo htmlspecialchars($unit); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>


                                <button
                                    type="button"
                                    class="remove-edit-ingredient-btn"
                                    onclick="removeEditIngredient(this)">
                                    ×
                                </button>

                            </div>

                        <?php endforeach; ?>

                    </div>


                    <button
                        type="button"
                        class="add-ingredient-btn"
                        onclick="addEditIngredient()">
                        + Add Ingredient
                    </button>

                </div>
                
                <div class="edit-form-group">

                    <label for="edit_cooking_instructions">
                        Cooking Instructions
                    </label>

                    <textarea
                        id="edit_cooking_instructions"
                        name="cooking_instructions"
                        rows="7"
                        required><?php
                                    echo htmlspecialchars(
                                        $recipe_data['cooking_instructions'] ?? ''
                                    );
                                    ?></textarea>

                </div>

                <div class="edit-form-group">

                    <label for="edit_cooking_tip">
                        Cooking Tip
                    </label>

                    <textarea
                        id="edit_cooking_tip"
                        name="cooking_tip"
                        rows="4"><?php
                                    echo htmlspecialchars(
                                        $post['cooking_tip'] ?? ''
                                    );
                                    ?></textarea>

                </div>

            <?php endif; ?>


            <!-- CURRENT IMAGE -->

            <?php if (
                !empty($post['image_path'])
            ): ?>

                <div class="edit-current-image">

                    <label>
                        Current Image
                    </label>

                    <img
                        src="../<?php
                                echo htmlspecialchars(
                                    ltrim(
                                        $post['image_path'],
                                        '/'
                                    )
                                );
                                ?>"
                        alt="Current Post Image">

                </div>

            <?php endif; ?>


            <!-- NEW IMAGE -->

            <div class="edit-form-group">

                <label for="edit_image">
                    Change Image
                </label>

                <input
                    type="file"
                    id="edit_image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp">

                <small>
                    Leave empty to keep the current image.
                </small>

            </div>


            <!-- BUTTONS -->

            <div class="edit-community-actions">

                <a
                    href="../community_cookbook.php#post-<?php
                                                            echo (int)$post['post_id'];
                                                            ?>"
                    class="edit-cancel-btn">
                    Cancel
                </a>


                <button
                    type="submit"
                    class="edit-save-btn">
                    Save Changes
                </button>

            </div>


        </form>

    </div>

</main>
<script src="../assets/js/edit_community_post.js"></script>

<?php

include '../includes/footer.php';

?>