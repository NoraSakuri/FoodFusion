<?php

session_start();

require_once 'includes/db.php';
require_once 'includes/csrf.php';

// ==========================================
// GET RECIPE ID
// ==========================================

$recipe_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($recipe_id <= 0) {
    header("Location: recipes.php");
    exit;
}


// ==========================================
// GET RECIPE
// ==========================================

$recipe_sql = "
    SELECT
        r.recipe_id,
        r.title,
        r.description,
        r.cuisine_type,
        r.cooking_difficulty,
        r.cooking_instructions,
        r.prep_time_minutes,
        r.cook_time_minutes,
        r.servings,
        r.image_path,
        r.image_before_path,
        r.image_prep_path,
        r.image_ready_path,
        r.author_user_id,

        u.first_name AS author_first_name,
        u.last_name AS author_last_name,
        u.profile_image AS author_profile_image,

        c.category_name,

        (
            SELECT COUNT(*)
            FROM recipe_likes rl
            WHERE rl.recipe_id = r.recipe_id
        ) AS total_likes,

        (
            SELECT ROUND(AVG(rr.rating), 1)
            FROM recipe_ratings rr
            WHERE rr.recipe_id = r.recipe_id
        ) AS average_rating

    FROM recipes r

    LEFT JOIN users u
    ON r.author_user_id = u.user_id

    LEFT JOIN recipe_categories rc
        ON r.recipe_id = rc.recipe_id

    LEFT JOIN categories c
        ON rc.category_id = c.category_id

    WHERE r.recipe_id = ?
      AND r.status = 'published'

    LIMIT 1
";

$recipe_stmt = mysqli_prepare(
    $conn,
    $recipe_sql
);

mysqli_stmt_bind_param(
    $recipe_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute($recipe_stmt);

$recipe_result =
    mysqli_stmt_get_result($recipe_stmt);

$recipe =
    mysqli_fetch_assoc($recipe_result);


if (!$recipe) {
    header("Location: recipes.php");
    exit;
}


// ==========================================
// GET INGREDIENTS
// ==========================================

$ingredient_sql = "
    SELECT
        i.ingredient_name,
        ri.quantity,
        ri.preparation_note

    FROM recipe_ingredients ri

    INNER JOIN ingredients i
        ON ri.ingredient_id = i.ingredient_id

    WHERE ri.recipe_id = ?

    ORDER BY ri.display_order ASC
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


// ==========================================
// GET DIETARY PREFERENCES
// ==========================================

$diet_sql = "
    SELECT d.diet_name
    FROM recipe_dietary_preferences rdp

    INNER JOIN dietary_preferences d
        ON rdp.diet_id = d.diet_id

    WHERE rdp.recipe_id = ?

    ORDER BY d.diet_name
";

$diet_stmt =
    mysqli_prepare(
        $conn,
        $diet_sql
    );

mysqli_stmt_bind_param(
    $diet_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute($diet_stmt);

$diet_result =
    mysqli_stmt_get_result($diet_stmt);

// ==========================================
// GET MEAL TYPES
// ==========================================

$meal_sql = "
    SELECT mt.meal_type_name
    FROM recipe_meal_types rmt

    INNER JOIN meal_types mt
        ON rmt.meal_type_id = mt.meal_type_id

    WHERE rmt.recipe_id = ?

    ORDER BY mt.meal_type_id
";

$meal_stmt = mysqli_prepare(
    $conn,
    $meal_sql
);

mysqli_stmt_bind_param(
    $meal_stmt,
    "i",
    $recipe_id
);

mysqli_stmt_execute($meal_stmt);

$meal_result =
    mysqli_stmt_get_result($meal_stmt);
// ==========================================
// CHECK CURRENT USER LIKE
// ==========================================

$user_liked = false;

if (isset($_SESSION['user_id'])) {

    $like_check_sql = "
        SELECT recipe_id
        FROM recipe_likes
        WHERE recipe_id = ?
        AND user_id = ?
        LIMIT 1
    ";

    $like_check_stmt =
        mysqli_prepare(
            $conn,
            $like_check_sql
        );

    mysqli_stmt_bind_param(
        $like_check_stmt,
        "ii",
        $recipe_id,
        $_SESSION['user_id']
    );

    mysqli_stmt_execute(
        $like_check_stmt
    );

    $like_check_result =
        mysqli_stmt_get_result(
            $like_check_stmt
        );

    $user_liked =
        mysqli_num_rows(
            $like_check_result
        ) > 0;

    mysqli_stmt_close($like_check_stmt);
}

// ==========================================
// GET CURRENT USER RATING
// ==========================================

$user_rating = 0;

if (isset($_SESSION['user_id'])) {

    $user_rating_sql = "
        SELECT rating
        FROM recipe_ratings
        WHERE recipe_id = ?
        AND user_id = ?
        LIMIT 1
    ";

    $user_rating_stmt =
        mysqli_prepare(
            $conn,
            $user_rating_sql
        );

    mysqli_stmt_bind_param(
        $user_rating_stmt,
        "ii",
        $recipe_id,
        $_SESSION['user_id']
    );

    mysqli_stmt_execute(
        $user_rating_stmt
    );

    $user_rating_result =
        mysqli_stmt_get_result(
            $user_rating_stmt
        );

    if (
        mysqli_num_rows(
            $user_rating_result
        ) > 0
    ) {

        $user_rating_row =
            mysqli_fetch_assoc(
                $user_rating_result
            );

        $user_rating =
            (int) $user_rating_row['rating'];
    }
    mysqli_stmt_close($user_rating_stmt);
}
// ==========================================
// CHECK CURRENT USER SAVED RECIPE
// ==========================================

$user_saved = false;

if (isset($_SESSION['user_id'])) {

    $saved_check_sql = "
        SELECT saved_id
        FROM saved_recipes
        WHERE recipe_id = ?
          AND user_id = ?
        LIMIT 1
    ";

    $saved_check_stmt =
        mysqli_prepare(
            $conn,
            $saved_check_sql
        );

    mysqli_stmt_bind_param(
        $saved_check_stmt,
        "ii",
        $recipe_id,
        $_SESSION['user_id']
    );

    mysqli_stmt_execute(
        $saved_check_stmt
    );

    $saved_check_result =
        mysqli_stmt_get_result(
            $saved_check_stmt
        );

    $user_saved =
        mysqli_num_rows(
            $saved_check_result
        ) > 0;

    mysqli_stmt_close(
        $saved_check_stmt
    );
}
// ==========================================
// INCLUDE HEADER
// ==========================================

include 'includes/header.php';
include 'includes/navbar.php';

?>

<main class="recipe-details-page">

    <section class="recipe-details-wrapper">

        <div class="recipe-details-container">

            <!-- BACK -->

            <a
                href="recipes.php"
                class="back-recipes-link">
                <span class="back-icon">←</span>
                <span>Back to Recipes</span>
            </a>


            <!-- TOP SECTION -->

            <div class="recipe-details-top">

                <!-- IMAGE -->

                <div class="recipe-gallery">

                    <?php

                    $recipe_images = [
                        [
                            'path' => $recipe['image_before_path'] ?? '',
                            'label' => 'Before Cooking'
                        ],
                        [
                            'path' => $recipe['image_prep_path'] ?? '',
                            'label' => 'Preparation'
                        ],
                        [
                            'path' => $recipe['image_ready_path'] ?? '',
                            'label' => 'Ready to Cook'
                        ],
                        [
                            'path' => $recipe['image_path'] ?? '',
                            'label' => 'Finished Dish'
                        ]
                    ];

                    $recipe_images = array_values(
                        array_filter(
                            $recipe_images,
                            function ($image) {
                                return !empty($image['path']);
                            }
                        )
                    );

                    ?>


                    <?php if (!empty($recipe_images)): ?>

                        <!-- MAIN IMAGE -->
                        <div class="recipe-gallery-main">

                            <img
                                id="recipeMainImage"
                                src="<?php
                                        echo htmlspecialchars(
                                            $recipe_images[0]['path']
                                        );
                                        ?>"
                                alt="<?php
                                        echo htmlspecialchars(
                                            $recipe['title']
                                        );
                                        ?>">

                            <div
                                class="recipe-gallery-label"
                                id="recipeGalleryLabel">
                                <?php
                                echo htmlspecialchars(
                                    $recipe_images[0]['label']
                                );
                                ?>
                            </div>

                            <button
                                type="button"
                                class="gallery-nav gallery-prev"
                                id="galleryPrev"
                                aria-label="Previous image">
                                ‹
                            </button>

                            <button
                                type="button"
                                class="gallery-nav gallery-next"
                                id="galleryNext"
                                aria-label="Next image">
                                ›
                            </button>

                        </div>


                        <!-- THUMBNAILS -->
                        <div class="recipe-gallery-thumbs">

                            <?php foreach (
                                $recipe_images as $index => $image
                            ): ?>

                                <button
                                    type="button"
                                    class="recipe-thumb
                    <?php
                                echo $index === 0
                                    ? 'active'
                                    : '';
                    ?>"
                                    data-image="<?php
                                                echo htmlspecialchars(
                                                    $image['path']
                                                );
                                                ?>"
                                    data-label="<?php
                                                echo htmlspecialchars(
                                                    $image['label']
                                                );
                                                ?>">

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $image['path']
                                                );
                                                ?>"
                                        alt="<?php
                                                echo htmlspecialchars(
                                                    $image['label']
                                                );
                                                ?>">

                                    <span>
                                        <?php
                                        echo htmlspecialchars(
                                            $image['label']
                                        );
                                        ?>
                                    </span>

                                </button>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- INFORMATION -->

                <div class="recipe-details-info">
                    <!-- RECIPE AUTHOR -->
                    <?php if (!empty($recipe['author_user_id'])): ?>

                        <div class="recipe-details-author">

                            <!-- AUTHOR PROFILE -->
                            <a
                                href="user/profile.php?id=<?php
                                                            echo (int)$recipe['author_user_id'];
                                                            ?>"
                                class="recipe-details-author-link">

                                <?php if (!empty($recipe['author_profile_image'])): ?>

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $recipe['author_profile_image']
                                                );
                                                ?>"
                                        alt="Profile"
                                        class="recipe-details-author-image">

                                <?php else: ?>

                                    <span class="recipe-details-author-placeholder">

                                        <?php
                                        echo strtoupper(
                                            substr(
                                                $recipe['author_first_name'] ?? 'U',
                                                0,
                                                1
                                            )
                                        );
                                        ?>

                                    </span>

                                <?php endif; ?>


                                <div class="recipe-details-author-text">

                                    <small>
                                        Recipe by
                                    </small>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            trim(
                                                ($recipe['author_first_name'] ?? '') .
                                                    ' ' .
                                                    ($recipe['author_last_name'] ?? '')
                                            )
                                        );
                                        ?>

                                    </strong>

                                </div>

                            </a>


                            <!-- SAVE BUTTON -->
                            <?php if (isset($_SESSION['user_id'])): ?>

                                <form
                                    action="actions/save_recipe.php"
                                    method="POST"
                                    class="recipe-save-icon-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php
                                                echo htmlspecialchars(
                                                    generate_csrf_token()
                                                );
                                                ?>">

                                    <input
                                        type="hidden"
                                        name="recipe_id"
                                        value="<?php
                                                echo (int)$recipe_id;
                                                ?>">


                                    <button
                                        type="submit"
                                        class="recipe-save-icon-btn <?php
                                                                    echo $user_saved
                                                                        ? 'saved'
                                                                        : '';
                                                                    ?>"
                                        title="<?php
                                                echo $user_saved
                                                    ? 'Remove from saved recipes'
                                                    : 'Save recipe';
                                                ?>"
                                        aria-label="<?php
                                                    echo $user_saved
                                                        ? 'Remove saved recipe'
                                                        : 'Save recipe';
                                                    ?>">

                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="<?php
                                                    echo $user_saved
                                                        ? 'currentColor'
                                                        : 'none';
                                                    ?>"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true">

                                            <path
                                                d="
                                                    M6 3
                                                    h12
                                                    a1 1 0 0 1 1 1
                                                    v17
                                                    l-7-4
                                                    l-7 4
                                                    V4
                                                    a1 1 0 0 1 1-1
                                                    z
                                ">
                                            </path>

                                        </svg>

                                    </button>

                                </form>

                            <?php else: ?>

                                <button
                                    type="button"
                                    class="recipe-save-icon-btn"
                                    title="Login to save recipe"
                                    onclick="window.location.href='index.php?login=required'">

                                    <i class="bi bi-bookmark"></i>

                                </button>

                            <?php endif; ?>
                            <!-- ==========================================
     SHARE RECIPE
========================================== -->

                            <div class="recipe-share-wrap">

                                <button
                                    type="button"
                                    class="recipe-share-icon-btn"
                                    id="recipeShareToggle"
                                    title="Share recipe"
                                    aria-label="Share recipe">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true">

                                        <circle cx="18" cy="5" r="3"></circle>
                                        <circle cx="6" cy="12" r="3"></circle>
                                        <circle cx="18" cy="19" r="3"></circle>

                                        <line
                                            x1="8.6"
                                            y1="10.7"
                                            x2="15.4"
                                            y2="6.3">
                                        </line>

                                        <line
                                            x1="8.6"
                                            y1="13.3"
                                            x2="15.4"
                                            y2="17.7">
                                        </line>

                                    </svg>

                                </button>


                                <!-- SHARE MENU -->


                                <!-- MODERN SHARE MODAL -->
                                <div
                                    class="ff-share-overlay"
                                    id="recipeShareMenu"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="ffShareTitle"
                                    hidden>

                                    <div class="ff-share-modal">

                                        <div class="ff-share-header">
                                            <h2 id="ffShareTitle">
                                                Share this Recipe
                                            </h2>

                                            <button
                                                type="button"
                                                class="ff-share-close"
                                                id="ffShareClose"
                                                aria-label="Close share popup">
                                                &times;
                                            </button>
                                        </div>

                                        <p class="ff-share-description">
                                            Share this delicious recipe with
                                            friends and family.
                                        </p>

                                        <div class="ff-share-platforms">

                                            <button type="button"
                                                class="ff-share-option"
                                                data-share="facebook">
                                                <span class="ff-share-circle ff-facebook">
                                                    f
                                                </span>
                                                <span>Facebook</span>
                                            </button>

                                            <button type="button"
                                                class="ff-share-option"
                                                data-share="whatsapp">
                                                <span class="ff-share-circle ff-whatsapp">
                                                    <i class="bi bi-whatsapp"></i>
                                                </span>
                                                <span>WhatsApp</span>
                                            </button>

                                            <button type="button"
                                                class="ff-share-option"
                                                data-share="viber">
                                                <span class="ff-share-circle ff-viber">
                                                    <i class="bi bi-telephone"></i>
                                                </span>
                                                <span>Viber</span>
                                            </button>

                                            <button type="button"
                                                class="ff-share-option"
                                                data-share="telegram">
                                                <span class="ff-share-circle ff-telegram">
                                                    <i class="bi bi-telegram"></i>
                                                </span>
                                                <span>Telegram</span>
                                            </button>

                                            <button type="button"
                                                class="ff-share-option"
                                                data-share="twitter">
                                                <span class="ff-share-circle ff-twitter">
                                                    X
                                                </span>
                                                <span>X</span>
                                            </button>

                                        </div>

                                        <div class="ff-share-divider"></div>

                                        <label class="ff-share-link-label"
                                            for="ffShareLink">
                                            Recipe Link
                                        </label>

                                        <div class="ff-share-link-box">

                                            <input
                                                type="text"
                                                id="ffShareLink"
                                                readonly
                                                aria-label="Recipe share link">

                                            <button
                                                type="button"
                                                id="ffCopyLink">
                                                Copy
                                            </button>

                                        </div>

                                        <p class="ff-share-feedback"
                                            id="ffShareFeedback"
                                            role="status"
                                            aria-live="polite"></p>

                                    </div>

                                </div>


                            </div>

                        </div>

                    <?php endif; ?>

                    <div class="recipe-labels">

                        <span class="category-label">
                            <?php
                            echo htmlspecialchars(
                                $recipe['category_name']
                                    ?? 'Italian'
                            );
                            ?>
                        </span>

                        <span class="difficulty-label">
                            <?php
                            echo htmlspecialchars(
                                $recipe['cooking_difficulty']
                            );
                            ?>
                        </span>

                    </div>


                    <h1>
                        <?php
                        echo htmlspecialchars(
                            $recipe['title']
                        );
                        ?>
                    </h1>




                    <p class="recipe-main-description">
                        <?php
                        echo htmlspecialchars(
                            $recipe['description']
                        );
                        ?>
                    </p>


                    <!-- TIME -->

                    <div class="details-meta-grid">

                        <div class="meta-box">
                            <span class="meta-title">
                                Prep Time
                            </span>

                            <strong>
                                <?php
                                echo (int)
                                $recipe['prep_time_minutes'];
                                ?>
                                min
                            </strong>
                        </div>


                        <div class="meta-box">
                            <span class="meta-title">
                                Cook Time
                            </span>

                            <strong>
                                <?php
                                echo (int)
                                $recipe['cook_time_minutes'];
                                ?>
                                min
                            </strong>
                        </div>


                        <div class="meta-box">
                            <span class="meta-title">
                                Servings
                            </span>

                            <strong>
                                <?php
                                echo (int)
                                $recipe['servings'];
                                ?>
                            </strong>
                        </div>


                        <div class="meta-box">
                            <span class="meta-title">
                                Cuisine
                            </span>

                            <strong>
                                <?php
                                echo htmlspecialchars(
                                    $recipe['cuisine_type']
                                );
                                ?>
                            </strong>
                        </div>

                    </div>


                    <!-- STATS -->

                    <div class="recipe-details-stats">

                        <?php if (isset($_SESSION['user_id'])): ?>

                            <form
                                action="actions/like_recipe.php"
                                method="POST"
                                class="recipe-like-form">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                                <input
                                    type="hidden"
                                    name="recipe_id"
                                    value="<?php echo $recipe_id; ?>">

                                <input
                                    type="hidden"
                                    name="return_to"
                                    value="recipe_details.php">

                                <button
                                    type="submit"
                                    class="recipe-like-button <?php
                                                                echo $user_liked
                                                                    ? 'liked'
                                                                    : '';
                                                                ?>">

                                    <span class="heart-icon">
                                        <?php
                                        echo $user_liked
                                            ? '♥'
                                            : '♡';
                                        ?>
                                    </span>

                                    <span>
                                        <?php
                                        echo (int)
                                        $recipe['total_likes'];
                                        ?>
                                        Likes
                                    </span>

                                </button>

                            </form>

                        <?php else: ?>

                            <span class="login-like-message">
                                ♡
                                <?php
                                echo (int)
                                $recipe['total_likes'];
                                ?>
                                Likes
                            </span>

                        <?php endif; ?>




                        <span>
                            ★
                            <?php
                            echo $recipe['average_rating'] !== null
                                ? htmlspecialchars(
                                    $recipe['average_rating']
                                )
                                : 'No rating';
                            ?>
                        </span>

                    </div>




                    <div class="rating-section">

                        <h3>Rate This Recipe</h3>

                        <?php if (isset($_SESSION['user_id'])): ?>

                            <form
                                action="actions/rate_recipe.php"
                                method="POST"
                                class="rating-form">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                                <input
                                    type="hidden"
                                    name="recipe_id"
                                    value="<?php echo $recipe_id; ?>">

                                <div class="star-rating">

                                    <?php for ($i = 1; $i <= 5; $i++): ?>

                                        <input
                                            type="radio"
                                            name="rating"
                                            id="star<?php echo $i; ?>"
                                            value="<?php echo $i; ?>"
                                            <?php
                                            echo $user_rating === $i
                                                ? 'checked'
                                                : '';
                                            ?>>

                                        <label
                                            for="star<?php echo $i; ?>"
                                            title="<?php echo $i; ?> star">
                                            ★
                                        </label>

                                    <?php endfor; ?>

                                </div>

                                <button
                                    type="submit"
                                    class="rating-submit-btn">
                                    Submit Rating
                                </button>

                            </form>

                            <?php if ($user_rating > 0): ?>

                                <p class="your-rating-text">
                                    Your rating:
                                    <strong>
                                        <?php echo $user_rating; ?>/5
                                    </strong>
                                </p>

                            <?php endif; ?>

                        <?php else: ?>

                            <p class="rating-login-message">
                                Please login to rate this recipe.
                            </p>

                        <?php endif; ?>

                    </div>

                    <!-- DIETARY -->

                    <?php if (
                        mysqli_num_rows(
                            $diet_result
                        ) > 0
                    ): ?>

                        <div class="dietary-section">

                            <strong>
                                Dietary:
                            </strong>

                            <div class="dietary-tags">

                                <?php while (
                                    $diet =
                                    mysqli_fetch_assoc(
                                        $diet_result
                                    )
                                ): ?>

                                    <span>
                                        <?php
                                        echo htmlspecialchars(
                                            $diet['diet_name']
                                        );
                                        ?>
                                    </span>

                                <?php endwhile; ?>

                            </div>

                        </div>

                    <?php endif; ?>
                    <!-- MEAL TYPES -->
                    <?php if (
                        mysqli_num_rows($meal_result) > 0
                    ): ?>

                        <div class="meal-type-section">

                            <strong>
                                Meal Type:
                            </strong>

                            <div class="meal-type-tags">

                                <?php while (
                                    $meal =
                                    mysqli_fetch_assoc(
                                        $meal_result
                                    )
                                ): ?>

                                    <span class="meal-type-tag">
                                        <?php
                                        echo htmlspecialchars(
                                            $meal['meal_type_name']
                                        );
                                        ?>
                                    </span>

                                <?php endwhile; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- LOWER SECTION -->

            <div class="recipe-content-grid">


                <!-- INGREDIENTS -->

                <section class="ingredients-card">

                    <h2>
                        Ingredients
                    </h2>

                    <?php if (
                        mysqli_num_rows(
                            $ingredient_result
                        ) > 0
                    ): ?>

                        <ul class="ingredient-list">

                            <?php while (
                                $ingredient =
                                mysqli_fetch_assoc(
                                    $ingredient_result
                                )
                            ): ?>

                                <li>

                                    <span class="ingredient-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $ingredient['ingredient_name']
                                        );
                                        ?>

                                    </span>


                                    <span class="ingredient-amount">

                                        <?php
                                        echo htmlspecialchars(
                                            $ingredient['quantity']
                                                ?? ''
                                        );
                                        ?>

                                        <?php if (
                                            !empty($ingredient['preparation_note'])
                                        ): ?>

                                            <small>
                                                (
                                                <?php
                                                echo htmlspecialchars(
                                                    $ingredient['preparation_note']
                                                );
                                                ?>
                                                )
                                            </small>

                                        <?php endif; ?>

                                    </span>

                                </li>

                            <?php endwhile; ?>

                        </ul>

                    <?php else: ?>

                        <p>
                            No ingredient information
                            available.
                        </p>

                    <?php endif; ?>

                </section>


                <!-- COOKING INSTRUCTIONS -->

                <section class="instructions-card">

                    <h2>
                        Cooking Instructions
                    </h2>
                    <button
                        type="button"
                        class="start-cooking-btn"
                        id="startCookingBtn">

                        👨‍🍳 Start Cooking Mode

                    </button>

                    <div class="instruction-content">

                        <?php

                        $instruction_text = trim(
                            (string) (
                                $recipe['cooking_instructions']
                                ?? ''
                            )
                        );

                        $instruction_steps = preg_split(
                            '/(?<=[.!?])\s+|\R+/u',
                            $instruction_text,
                            -1,
                            PREG_SPLIT_NO_EMPTY
                        );

                        ?>

                        <?php if (!empty($instruction_steps)): ?>

                            <ol class="instruction-steps">

                                <?php foreach (
                                    $instruction_steps as $step
                                ): ?>

                                    <li>
                                        <?php
                                        echo htmlspecialchars(
                                            trim($step),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        );
                                        ?>
                                    </li>

                                <?php endforeach; ?>

                            </ol>

                        <?php else: ?>

                            <p>
                                No cooking instructions available.
                            </p>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </div>

    </section>
    <?php if (!empty($instruction_steps)): ?>

        <div
            class="cooking-mode-overlay"
            id="cookingModeOverlay">

            <div class="cooking-mode-panel">

                <!-- TOP -->

                <div class="cooking-mode-top">

                    <div>
                        <span class="cooking-mode-label">
                            COOKING MODE
                        </span>

                        <h2>
                            <?php
                            echo htmlspecialchars(
                                $recipe['title']
                            );
                            ?>
                        </h2>
                    </div>


                    <button
                        type="button"
                        class="cooking-mode-close"
                        id="closeCookingMode"
                        aria-label="Close Cooking Mode">

                        ×

                    </button>

                </div>


                <!-- PROGRESS -->

                <div class="cooking-progress">

                    <div class="cooking-progress-info">

                        <span id="cookingStepNumber">
                            Step 1
                        </span>

                        <span>
                            of
                            <?php
                            echo count(
                                $instruction_steps
                            );
                            ?>
                        </span>

                    </div>


                    <div class="cooking-progress-track">

                        <div
                            class="cooking-progress-bar"
                            id="cookingProgressBar">
                        </div>

                    </div>

                </div>


                <!-- STEP -->

                <div class="cooking-step-area">

                    <div class="cooking-step-icon">
                        🍳
                    </div>

                    <div
                        class="cooking-step-text"
                        id="cookingStepText">
                    </div>

                </div>


                <!-- TIMER -->

                <div class="cooking-timer-box">

                    <div class="timer-heading">

                        <div>
                            <span class="timer-small">
                                COOKING TIMER
                            </span>

                            <strong id="timerDisplay">
                                00:00
                            </strong>
                        </div>

                    </div>


                    <div class="timer-controls">

                        <input
                            type="number"
                            id="timerMinutes"
                            min="1"
                            max="180"
                            value="5"
                            aria-label="Timer minutes">


                        <span class="timer-minutes-label">
                            minutes
                        </span>


                        <button
                            type="button"
                            id="startTimerBtn"
                            class="timer-btn">

                            Start

                        </button>


                        <button
                            type="button"
                            id="resetTimerBtn"
                            class="timer-btn timer-reset-btn">

                            Reset

                        </button>

                    </div>

                </div>


                <!-- NAVIGATION -->

                <div class="cooking-mode-navigation">

                    <button
                        type="button"
                        class="cooking-nav-btn cooking-prev-btn"
                        id="previousCookingStep">

                        ← Previous

                    </button>


                    <button
                        type="button"
                        class="cooking-nav-btn cooking-next-btn"
                        id="nextCookingStep">

                        Next Step →

                    </button>

                </div>

            </div>

        </div>


        <script>
            const cookingSteps = <?php
                                    echo json_encode(
                                        array_values(
                                            $instruction_steps
                                        ),
                                        JSON_UNESCAPED_UNICODE
                                    );
                                    ?>;
        </script>

    <?php endif; ?>
</main>
<?php

$recent_recipe_data = [

    'id' =>
    (int) $recipe_id,

    'title' =>
    $recipe['title'] ?? '',

    'image' =>
    $recipe['image_path'] ?? '',

    'url' =>
    'recipe_details.php?id='
        . (int) $recipe_id

];

?>
<script
    type="application/json"
    id="recentRecipeData">
    <?php
    echo json_encode(
        $recent_recipe_data,
        JSON_UNESCAPED_UNICODE
            |
            JSON_UNESCAPED_SLASHES
    );
    ?>
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const mainImage =
                document.getElementById(
                    'recipeMainImage'
                );

            const galleryLabel =
                document.getElementById(
                    'recipeGalleryLabel'
                );

            const thumbnails =
                Array.from(
                    document.querySelectorAll(
                        '.recipe-thumb'
                    )
                );

            const previousButton =
                document.getElementById(
                    'galleryPrev'
                );

            const nextButton =
                document.getElementById(
                    'galleryNext'
                );


            if (
                !mainImage ||
                thumbnails.length === 0
            ) {
                return;
            }


            let currentIndex = 0;


            function showImage(index) {

                if (index < 0) {
                    index =
                        thumbnails.length - 1;
                }

                if (
                    index >=
                    thumbnails.length
                ) {
                    index = 0;
                }


                const selected =
                    thumbnails[index];

                const newImage =
                    selected.dataset.image;

                const newLabel =
                    selected.dataset.label;


                mainImage.style.opacity = '0';


                setTimeout(
                    function() {

                        mainImage.src =
                            newImage;

                        mainImage.alt =
                            newLabel;

                        galleryLabel.textContent =
                            newLabel;

                        mainImage.style.opacity =
                            '1';

                    },
                    180
                );


                thumbnails.forEach(
                    function(thumb) {

                        thumb.classList.remove(
                            'active'
                        );

                    }
                );


                selected.classList.add(
                    'active'
                );


                currentIndex = index;
            }


            thumbnails.forEach(
                function(thumb, index) {

                    thumb.addEventListener(
                        'click',
                        function() {

                            showImage(index);

                        }
                    );

                }
            );


            if (previousButton) {

                previousButton.addEventListener(
                    'click',
                    function() {

                        showImage(
                            currentIndex - 1
                        );

                    }
                );

            }


            if (nextButton) {

                nextButton.addEventListener(
                    'click',
                    function() {

                        showImage(
                            currentIndex + 1
                        );

                    }
                );

            }

        }
    );
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const toggle = document.getElementById('recipeShareToggle');
    const modal = document.getElementById('recipeShareMenu');
    const closeBtn = document.getElementById('ffShareClose');
    const linkInput = document.getElementById('ffShareLink');
    const copyBtn = document.getElementById('ffCopyLink');
    const feedback = document.getElementById('ffShareFeedback');

    if (!toggle || !modal || !closeBtn || !linkInput || !copyBtn) {
        return;
    }

    const recipeTitle = <?php
        echo json_encode(
            (string) $recipe['title'],
            JSON_HEX_TAG | JSON_HEX_AMP |
            JSON_HEX_APOS | JSON_HEX_QUOT
        );
    ?>;

    const recipeUrl = new URL(
        'recipe_details.php?id=<?php echo (int) $recipe_id; ?>',
        window.location.href
    ).href;

    let previousFocus = null;
    let oldOverflow = '';

    // OPEN MODAL
    toggle.addEventListener('click', function () {
        previousFocus = document.activeElement;
        oldOverflow = document.body.style.overflow;

        linkInput.value = recipeUrl;
        feedback.textContent = '';

        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        closeBtn.focus();
    });

    // CLOSE MODAL
    function closeModal() {
        if (modal.hidden) return;

        modal.hidden = true;
        document.body.style.overflow = oldOverflow;

        if (previousFocus) {
            previousFocus.focus();
        }
    }

    closeBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;

        if (event.key === 'Escape') {
            closeModal();
        }

        if (event.key === 'Tab') {
            const focusable = Array.from(
                modal.querySelectorAll(
                    'button:not([disabled]), input:not([disabled])'
                )
            );

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (
                !event.shiftKey &&
                document.activeElement === last
            ) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // COPY RECIPE LINK
    copyBtn.addEventListener('click', async function () {
        try {
            await navigator.clipboard.writeText(recipeUrl);

            copyBtn.textContent = 'Copied!';
            feedback.textContent = 'Recipe link copied successfully.';

            setTimeout(function () {
                copyBtn.textContent = 'Copy';
            }, 1800);

        } catch (error) {
            linkInput.focus();
            linkInput.select();

            feedback.textContent =
                'Select the link and press Cmd+C to copy.';
        }
    });

    // SOCIAL SHARING
    modal.querySelectorAll('[data-share]').forEach(function (button) {

        button.addEventListener('click', function () {
            const platform = button.dataset.share;

            const url = encodeURIComponent(recipeUrl);
            const title = encodeURIComponent(recipeTitle);

            let shareUrl = '';

            switch (platform) {

                case 'facebook':
                    shareUrl =
                        'https://www.facebook.com/sharer/sharer.php?u=' +
                        url;
                    break;

                case 'whatsapp':
                    shareUrl =
                        'https://api.whatsapp.com/send?text=' +
                        title + '%20' + url;
                    break;

                case 'telegram':
                    shareUrl =
                        'https://t.me/share/url?url=' +
                        url + '&text=' + title;
                    break;

                case 'twitter':
                    shareUrl =
                        'https://twitter.com/intent/tweet?text=' +
                        title + '&url=' + url;
                    break;

                case 'viber':
                    shareUrl =
                        'viber://forward?text=' +
                        title + '%20' + url;
                    break;
            }

            if (!shareUrl) return;

            if (platform === 'viber') {
                window.location.href = shareUrl;
            } else {
                window.open(
                    shareUrl,
                    '_blank',
                    'noopener,noreferrer'
                );
            }
        });
    });

});
</script>

<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const startCookingBtn =
                document.getElementById(
                    'startCookingBtn'
                );

            const overlay =
                document.getElementById(
                    'cookingModeOverlay'
                );

            if (
                !startCookingBtn ||
                !overlay ||
                typeof cookingSteps === 'undefined'
            ) {
                return;
            }


            const closeBtn =
                document.getElementById(
                    'closeCookingMode'
                );

            const stepNumber =
                document.getElementById(
                    'cookingStepNumber'
                );

            const stepText =
                document.getElementById(
                    'cookingStepText'
                );

            const progressBar =
                document.getElementById(
                    'cookingProgressBar'
                );

            const previousBtn =
                document.getElementById(
                    'previousCookingStep'
                );

            const nextBtn =
                document.getElementById(
                    'nextCookingStep'
                );


            let currentStep = 0;


            function showCookingStep() {

                stepText.textContent =
                    cookingSteps[currentStep];

                stepNumber.textContent =
                    'Step ' + (currentStep + 1);


                const progress =
                    (
                        (currentStep + 1) /
                        cookingSteps.length
                    ) *
                    100;


                progressBar.style.width =
                    progress + '%';


                previousBtn.disabled =
                    currentStep === 0;


                if (
                    currentStep ===
                    cookingSteps.length - 1
                ) {

                    nextBtn.textContent =
                        '✓ Finish Cooking';

                    nextBtn.classList.add(
                        'finish'
                    );

                } else {

                    nextBtn.textContent =
                        'Next Step →';

                    nextBtn.classList.remove(
                        'finish'
                    );
                }
            }


            startCookingBtn.addEventListener(
                'click',
                function() {

                    currentStep = 0;

                    showCookingStep();

                    overlay.classList.add(
                        'show'
                    );

                    document.body.style.overflow =
                        'hidden';

                }
            );


            closeBtn.addEventListener(
                'click',
                closeCookingMode
            );


            function closeCookingMode() {

                overlay.classList.remove(
                    'show'
                );

                document.body.style.overflow =
                    '';

            }


            previousBtn.addEventListener(
                'click',
                function() {

                    if (currentStep > 0) {

                        currentStep--;

                        showCookingStep();
                    }

                }
            );


            nextBtn.addEventListener(
                'click',
                function() {

                    if (
                        currentStep <
                        cookingSteps.length - 1
                    ) {

                        currentStep++;

                        showCookingStep();

                    } else {

                        closeCookingMode();

                    }

                }
            );


            overlay.addEventListener(
                'click',
                function(event) {

                    if (event.target === overlay) {

                        closeCookingMode();

                    }

                }
            );


            document.addEventListener(
                'keydown',
                function(event) {

                    if (
                        event.key === 'Escape' &&
                        overlay.classList.contains(
                            'show'
                        )
                    ) {

                        closeCookingMode();

                    }

                }
            );


            /* =====================================
               TIMER
            ====================================== */

            const timerDisplay =
                document.getElementById(
                    'timerDisplay'
                );

            const timerMinutes =
                document.getElementById(
                    'timerMinutes'
                );

            const startTimerBtn =
                document.getElementById(
                    'startTimerBtn'
                );

            const resetTimerBtn =
                document.getElementById(
                    'resetTimerBtn'
                );


            let timerInterval = null;

            let remainingSeconds = 0;

            let timerRunning = false;


            function updateTimerDisplay() {

                const minutes =
                    Math.floor(
                        remainingSeconds / 60
                    );

                const seconds =
                    remainingSeconds % 60;


                timerDisplay.textContent =
                    String(minutes).padStart(
                        2,
                        '0'
                    ) +
                    ':' +
                    String(seconds).padStart(
                        2,
                        '0'
                    );

            }


            startTimerBtn.addEventListener(
                'click',
                function() {

                    if (timerRunning) {

                        clearInterval(
                            timerInterval
                        );

                        timerRunning = false;

                        startTimerBtn.textContent =
                            'Resume';

                        return;
                    }


                    if (
                        remainingSeconds <= 0
                    ) {

                        const selectedMinutes =
                            parseInt(
                                timerMinutes.value,
                                10
                            );

                        if (
                            !selectedMinutes ||
                            selectedMinutes < 1
                        ) {
                            return;
                        }

                        remainingSeconds =
                            selectedMinutes * 60;
                    }


                    timerRunning = true;

                    startTimerBtn.textContent =
                        'Pause';


                    timerInterval =
                        setInterval(
                            function() {

                                remainingSeconds--;

                                updateTimerDisplay();


                                if (
                                    remainingSeconds <= 0
                                ) {

                                    clearInterval(
                                        timerInterval
                                    );

                                    timerRunning =
                                        false;

                                    startTimerBtn.textContent =
                                        'Start';


                                    alert(
                                        '⏰ Cooking timer finished!'
                                    );

                                }

                            },
                            1000
                        );

                }
            );


            resetTimerBtn.addEventListener(
                'click',
                function() {

                    clearInterval(
                        timerInterval
                    );

                    timerInterval = null;

                    timerRunning = false;

                    remainingSeconds = 0;

                    timerDisplay.textContent =
                        '00:00';

                    startTimerBtn.textContent =
                        'Start';

                }
            );

        }
    );
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const dataElement =
                document.getElementById(
                    'recentRecipeData'
                );

            if (!dataElement) {
                return;
            }

            const currentRecipe =
                JSON.parse(
                    dataElement.textContent
                );


            const storageKey =
                'foodfusionRecentlyViewed';


            let recentlyViewed = [];

            try {

                recentlyViewed =
                    JSON.parse(
                        localStorage.getItem(
                            storageKey
                        )
                    ) || [];

            } catch (error) {

                recentlyViewed = [];
            }


            recentlyViewed =
                recentlyViewed.filter(
                    function(recipe) {

                        return Number(
                                recipe.id
                            ) !==
                            Number(
                                currentRecipe.id
                            );

                    }
                );


            recentlyViewed.unshift(
                currentRecipe
            );


            recentlyViewed =
                recentlyViewed.slice(
                    0,
                    5
                );


            localStorage.setItem(
                storageKey,
                JSON.stringify(
                    recentlyViewed
                )
            );

        }
    );
</script>
<?php
include 'includes/footer.php';
?>