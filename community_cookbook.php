<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';

include 'includes/header.php';
include 'includes/navbar.php';
// ==========================================
// LOAD RECIPE CATEGORIES
// ==========================================

$community_categories = [];

$category_sql = "
    SELECT category_id, category_name
    FROM categories
    WHERE is_active = 1
    ORDER BY category_name
";

$category_result = mysqli_query(
    $conn,
    $category_sql
);

while (
    $row = mysqli_fetch_assoc(
        $category_result
    )
) {
    $community_categories[] = $row;
}


// ==========================================
// LOAD DIETARY PREFERENCES
// ==========================================

$community_diets = [];

$diet_sql = "
    SELECT diet_id, diet_name
    FROM dietary_preferences
    WHERE is_active = 1
    ORDER BY diet_name
";

$diet_result = mysqli_query(
    $conn,
    $diet_sql
);

while (
    $row = mysqli_fetch_assoc(
        $diet_result
    )
) {
    $community_diets[] = $row;
}


// ==========================================
// LOAD MEAL TYPES
// ==========================================

$community_meal_types = [];

$meal_sql = "
    SELECT
        meal_type_id,
        meal_type_name
    FROM meal_types
    ORDER BY meal_type_id
";

$meal_result = mysqli_query(
    $conn,
    $meal_sql
);

while (
    $row = mysqli_fetch_assoc(
        $meal_result
    )
) {
    $community_meal_types[] = $row;
}

// ==========================================
// LOAD COMMUNITY POSTS
// ==========================================

$current_user_id =
    isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : 0;

$post_sql = "
    SELECT
        cp.post_id,
        cp.user_id,
        cp.post_type,
        cp.related_recipe_id,
        cp.title,
        cp.content,
        cp.image_path,
        cp.cooking_tip,
        cp.created_at,

        u.first_name,
        u.last_name,
        u.profile_image,


        /* ==================================
           IS THIS AUTHOR FOLLOWED BY ME?
        ================================== */

        CASE

            WHEN uf.following_id IS NOT NULL
            THEN 1

            ELSE 0

        END AS followed_author,


        (
            SELECT COUNT(*)
            FROM post_likes pl
            WHERE pl.post_id = cp.post_id
        ) AS total_likes,


        (
            SELECT COUNT(*)
            FROM post_likes pl2
            WHERE pl2.post_id = cp.post_id
              AND pl2.user_id = $current_user_id
        ) AS user_liked,


        (
            SELECT COUNT(*)
            FROM post_comments pc
            WHERE pc.post_id = cp.post_id
              AND pc.status = 'visible'
        ) AS total_comments,


        (
            SELECT COUNT(*)
            FROM post_shares ps
            WHERE ps.post_id = cp.post_id
        ) AS total_shares


    FROM community_posts cp


    INNER JOIN users u
        ON cp.user_id = u.user_id


    /* ==================================
       CHECK FOLLOW RELATION
    ================================== */

    LEFT JOIN user_follows uf

        ON uf.following_id = cp.user_id

        AND uf.follower_id =
            $current_user_id


    WHERE cp.status = 'published'


    /* ==================================
       FOLLOWED USERS FIRST
       THEN NEWEST POSTS
    ================================== */

    ORDER BY

        followed_author DESC,

        cp.created_at DESC,

        cp.post_id DESC
";

$post_result =
    mysqli_query(
        $conn,
        $post_sql
    );
// ==========================================
// LOAD RECENTLY SHARED COMMUNITY POSTS
// ==========================================

$shared_post_sql = "
    SELECT
        ps.share_id,
        ps.post_id,
        ps.shared_by,
        ps.caption,
        ps.created_at AS shared_at,

        sharer.first_name AS sharer_first_name,
        sharer.last_name AS sharer_last_name,
        sharer.profile_image AS sharer_profile_image,

        cp.user_id AS original_user_id,
        cp.post_type,
        cp.title,
        cp.content,
        cp.image_path,
        cp.created_at AS original_created_at,

        author.first_name AS author_first_name,
        author.last_name AS author_last_name,
        author.profile_image AS author_profile_image

    FROM post_shares ps

    INNER JOIN community_posts cp
        ON ps.post_id = cp.post_id

    INNER JOIN users sharer
        ON ps.shared_by = sharer.user_id

    INNER JOIN users author
        ON cp.user_id = author.user_id

    WHERE cp.status = 'published'

    ORDER BY ps.created_at DESC

    LIMIT 5
";

$shared_post_result =
    mysqli_query(
        $conn,
        $shared_post_sql
    );
?>

<main class="community-page">
    <?php if (
        isset($_GET['edit']) &&
        $_GET['edit'] === 'success'
    ): ?>

        <div class="community-success-message">
            ✓ Your post was updated successfully.
        </div>

    <?php endif; ?>
    <?php if (
        isset($_GET['delete']) &&
        $_GET['delete'] === 'success'
    ): ?>

        <div class="community-success-message">
            ✓ Your post was deleted successfully.
        </div>

    <?php endif; ?>

    <?php if (
        (
            isset($_GET['share']) &&
            $_GET['share'] === 'success'
        )
        ||
        (
            isset($_GET['shared']) &&
            $_GET['shared'] === 'success'
        )
    ): ?>

        <div class="community-success-message">

            ✓ Post shared successfully.

        </div>

    <?php endif; ?>

    <?php if (
        isset($_GET['post']) &&
        $_GET['post'] === 'success'
    ): ?>

        <div class="community-success-message">

            ✓ Your community post was published successfully.

        </div>

    <?php endif; ?>

    <?php if (
        isset($_GET['comment']) &&
        $_GET['comment'] === 'success'
    ): ?>

        <div class="community-success-message">
            ✓ Your comment was posted successfully.
        </div>

    <?php endif; ?>


    <!-- =====================================
         HERO
    ====================================== -->

    <section class="community-hero">

        <div class="community-hero-content">

            <span class="community-tag">
                FoodFusion Community
            </span>

            <h1>
                Share. Ask. Cook.
                <span>Together.</span>
            </h1>

            <p>
                Connect with other food lovers,
                share recipes, ask questions and
                exchange cooking experiences.
            </p>

            <?php if (isset($_SESSION['user_id'])): ?>

                <a
                    href="#createPost"
                    class="community-primary-btn">
                    Create a Post
                </a>

            <?php else: ?>

                <button
                    type="button"
                    class="community-primary-btn"
                    onclick="openLoginModal()">
                    Login to Post
                </button>

            <?php endif; ?>

        </div>

    </section>


    <!-- =====================================
         POST TYPE CARDS
    ====================================== -->

    <section class="community-options">

        <div class="community-option-card">

            <div class="option-icon">
                +
            </div>

            <h3>Post Recipe</h3>

            <p>
                Share your favourite recipe,
                ingredients and cooking method.
            </p>

        </div>


        <div class="community-option-card">

            <div class="option-icon">
                ★
            </div>

            <h3>Cooking Tip</h3>

            <p>
                Share useful cooking tips,
                techniques and kitchen advice.
            </p>

        </div>


        <div class="community-option-card">

            <div class="option-icon">
                ♥
            </div>

            <h3>Culinary Experience</h3>

            <p>
                Share your cooking experiences,
                food stories and culinary moments.
            </p>

        </div>

    </section>


    <!-- =====================================
         CREATE POST
    ====================================== -->

    <?php if (isset($_SESSION['user_id'])): ?>

        <section
            class="community-create-section"
            id="createPost">

            <div class="community-section-heading">

                <span>
                    Join the Conversation
                </span>

                <h2>
                    Create a Community Post
                </h2>

                <p>
                    Choose the type of post
                    and share it with the community.
                </p>

            </div>


            <form
                action="actions/add_community_post.php"
                method="POST"
                enctype="multipart/form-data"
                class="community-post-form">

                <!-- CSRF -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                            echo htmlspecialchars(
                                generate_csrf_token()
                            );
                            ?>">


                <!-- POST TYPE -->

                <div class="form-group">

                    <label for="post_type">
                        Post Type
                    </label>

                    <select
                        name="post_type"
                        id="post_type"
                        required
                        onchange="toggleRecipeFields()">

                        <option value="">
                            Select post type
                        </option>

                        <option value="recipe">
                            Post Recipe
                        </option>

                        <option value="cooking_tip">
                            Cooking Tip
                        </option>

                        <option value="culinary_experience">
                            Culinary Experience
                        </option>

                    </select>

                </div>


                <!-- TITLE -->

                <div class="form-group">

                    <label for="community_title">
                        Title
                    </label>

                    <input
                        type="text"
                        id="community_title"
                        name="title"
                        maxlength="180"
                        required
                        placeholder="Enter a clear title">

                </div>




                <!-- CONTENT -->

                <div class="form-group">

                    <label for="community_content">
                        Description
                    </label>

                    <textarea
                        id="community_content"
                        name="content"
                        rows="5"
                        required
                        placeholder="Write your post here..."></textarea>

                </div>


                <!-- ==========================
                     RECIPE ONLY
                =========================== -->

                <div
                    id="recipeFields"
                    class="recipe-extra-fields"
                    style="display:none;">

                    <div class="recipe-field-title">

                        <h3>
                            Recipe Information
                        </h3>

                        <p>
                            Add ingredients and
                            cooking information.
                        </p>

                    </div>
                    <!-- RECIPE BASIC INFORMATION -->
                    <div class="community-recipe-basic">

                        <div class="form-group">

                            <label for="recipe_cuisine">
                                Cuisine
                            </label>

                            <select
                                name="recipe_cuisine"
                                id="recipe_cuisine">

                                <option value="">
                                    Select Cuisine
                                </option>

                                <option value="Italian">
                                    Italian
                                </option>

                                <option value="Myanmar">
                                    Myanmar
                                </option>

                                <option value="Italian-American">
                                    Italian-American
                                </option>

                                <option value="Emilian">
                                    Emilian
                                </option>

                                <option value="Ligurian">
                                    Ligurian
                                </option>

                                <option value="Milanese">
                                    Milanese
                                </option>

                                <option value="Neapolitan">
                                    Neapolitan
                                </option>

                                <option value="Piedmontese">
                                    Piedmontese
                                </option>

                                <option value="Roman">
                                    Roman
                                </option>

                                <option value="Sicilian">
                                    Sicilian
                                </option>

                                <option value="Tuscan">
                                    Tuscan
                                </option>

                                <option value="Venetian">
                                    Venetian
                                </option>

                            </select>

                        </div>


                        <div class="form-group">

                            <label for="recipe_difficulty">
                                Difficulty
                            </label>

                            <select
                                name="recipe_difficulty"
                                id="recipe_difficulty">

                                <option value="">
                                    Select Difficulty
                                </option>

                                <option value="Easy">
                                    Easy
                                </option>

                                <option value="Medium">
                                    Medium
                                </option>

                                <option value="Hard">
                                    Hard
                                </option>

                            </select>

                        </div>
                        <div class="form-group">

                            <label for="recipe_category">
                                Category
                            </label>

                            <select
                                name="recipe_category"
                                id="recipe_category">

                                <option value="">
                                    Select Category
                                </option>

                                <?php foreach (
                                    $community_categories as $category
                                ): ?>

                                    <option
                                        value="<?php
                                                echo (int)$category['category_id'];
                                                ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $category['category_name']
                                        );
                                        ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>
                        <div class="form-group">

                            <label>
                                Dietary Preference
                            </label>

                            <div class="community-checkbox-group">

                                <?php foreach (
                                    $community_diets as $diet
                                ): ?>

                                    <label class="community-check-option">

                                        <input
                                            type="checkbox"
                                            name="recipe_diets[]"
                                            value="<?php
                                                    echo (int)$diet['diet_id'];
                                                    ?>">

                                        <span>
                                            <?php
                                            echo htmlspecialchars(
                                                $diet['diet_name']
                                            );
                                            ?>
                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                        </div>
                        <div class="form-group">

                            <label>
                                Meal Type
                            </label>

                            <div class="community-checkbox-group">

                                <?php foreach (
                                    $community_meal_types as $meal
                                ): ?>

                                    <label class="community-check-option">

                                        <input
                                            type="checkbox"
                                            name="recipe_meal_types[]"
                                            value="<?php
                                                    echo (int)$meal['meal_type_id'];
                                                    ?>">

                                        <span>
                                            <?php
                                            echo htmlspecialchars(
                                                $meal['meal_type_name']
                                            );
                                            ?>
                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>


                    <!-- INGREDIENTS -->

                    <div class="form-group">

                        <label>
                            Ingredients
                        </label>

                        <div id="ingredientContainer">

                            <div class="ingredient-row">

                                <input
                                    type="text"
                                    name="ingredient_name[]"
                                    placeholder="Ingredient">

                                <input
                                    type="text"
                                    name="ingredient_quantity[]"
                                    placeholder="Quantity">

                                <select
                                    name="ingredient_unit[]">

                                    <option value="">
                                        Unit
                                    </option>

                                    <option value="Gram">
                                        Gram
                                    </option>

                                    <option value="Kilogram">
                                        Kilogram
                                    </option>

                                    <option value="Millilitre">
                                        Millilitre
                                    </option>

                                    <option value="Litre">
                                        Litre
                                    </option>

                                    <option value="Teaspoon">
                                        Teaspoon
                                    </option>

                                    <option value="Tablespoon">
                                        Tablespoon
                                    </option>

                                    <option value="Cup">
                                        Cup
                                    </option>

                                    <option value="Piece">
                                        Piece
                                    </option>

                                </select>

                            </div>


                            <div class="ingredient-row">

                                <input
                                    type="text"
                                    name="ingredient_name[]"
                                    placeholder="Ingredient">

                                <input
                                    type="text"
                                    name="ingredient_quantity[]"
                                    placeholder="Quantity">

                                <select
                                    name="ingredient_unit[]">
                                    <option value="">
                                        Unit
                                    </option>

                                    <option value="Gram">
                                        Gram
                                    </option>

                                    <option value="Kilogram">
                                        Kilogram
                                    </option>

                                    <option value="Millilitre">
                                        Millilitre
                                    </option>

                                    <option value="Litre">
                                        Litre
                                    </option>

                                    <option value="Teaspoon">
                                        Teaspoon
                                    </option>

                                    <option value="Tablespoon">
                                        Tablespoon
                                    </option>

                                    <option value="Cup">
                                        Cup
                                    </option>

                                    <option value="Piece">
                                        Piece
                                    </option>
                                </select>

                            </div>


                            <div class="ingredient-row">

                                <input
                                    type="text"
                                    name="ingredient_name[]"
                                    placeholder="Ingredient">

                                <input
                                    type="text"
                                    name="ingredient_quantity[]"
                                    placeholder="Quantity">

                                <select
                                    name="ingredient_unit[]">
                                    <option value="">
                                        Unit
                                    </option>

                                    <option value="Gram">
                                        Gram
                                    </option>

                                    <option value="Kilogram">
                                        Kilogram
                                    </option>

                                    <option value="Millilitre">
                                        Millilitre
                                    </option>

                                    <option value="Litre">
                                        Litre
                                    </option>

                                    <option value="Teaspoon">
                                        Teaspoon
                                    </option>

                                    <option value="Tablespoon">
                                        Tablespoon
                                    </option>

                                    <option value="Cup">
                                        Cup
                                    </option>

                                    <option value="Piece">
                                        Piece
                                    </option>
                                </select>

                            </div>

                        </div>


                        <button
                            type="button"
                            class="add-ingredient-btn"
                            onclick="addIngredient()">
                            + Add Ingredient
                        </button>

                    </div>
                    <div class="recipe-time-fields">

                        <div class="form-group">
                            <label for="prep_time_minutes">
                                Prep Time (minutes)
                            </label>

                            <input
                                type="number"
                                id="prep_time_minutes"
                                name="prep_time_minutes"
                                min="1"
                                max="1440"
                                placeholder="Example: 15">
                        </div>


                        <div class="form-group">
                            <label for="cook_time_minutes">
                                Cook Time (minutes)
                            </label>

                            <input
                                type="number"
                                id="cook_time_minutes"
                                name="cook_time_minutes"
                                min="1"
                                max="1440"
                                placeholder="Example: 30">
                        </div>


                        <div class="form-group">
                            <label for="servings">
                                Servings
                            </label>

                            <input
                                type="number"
                                id="servings"
                                name="servings"
                                min="1"
                                max="100"
                                placeholder="Example: 4">
                        </div>

                    </div>

                    <!-- COOKING INSTRUCTIONS -->

                    <div class="form-group">

                        <label for="cooking_instructions">
                            Cooking Instructions
                        </label>

                        <textarea
                            id="cooking_instructions"
                            name="cooking_instructions"
                            rows="6"
                            placeholder="Explain the cooking steps..."></textarea>

                    </div>


                    <!-- COOKING TIP -->

                    <div class="form-group">

                        <label for="cooking_tip">
                            Cooking Tip
                        </label>

                        <textarea
                            id="cooking_tip"
                            name="cooking_tip"
                            rows="3"
                            placeholder="Share a useful cooking tip..."></textarea>

                    </div>

                    <!-- ==========================================
     RECIPE IMAGES - RECIPE ONLY
=========================================== -->

                    <div
                        id="recipeImageFields"
                        class="community-recipe-images">

                        <div class="form-group">
                            <label for="recipe_before_image">
                                Before Cooking
                            </label>

                            <input
                                type="file"
                                id="recipe_before_image"
                                name="recipe_before_image"
                                accept=".jpg,.jpeg,.png,.webp">
                        </div>


                        <div class="form-group">
                            <label for="recipe_prep_image">
                                Preparation
                            </label>

                            <input
                                type="file"
                                id="recipe_prep_image"
                                name="recipe_prep_image"
                                accept=".jpg,.jpeg,.png,.webp">
                        </div>


                        <div class="form-group">
                            <label for="recipe_ready_image">
                                Ready to Cook
                            </label>

                            <input
                                type="file"
                                id="recipe_ready_image"
                                name="recipe_ready_image"
                                accept=".jpg,.jpeg,.png,.webp">
                        </div>


                        <div class="form-group">
                            <label for="recipe_finished_image">
                                Finished Dish
                            </label>

                            <input
                                type="file"
                                id="recipe_finished_image"
                                name="image"
                                accept=".jpg,.jpeg,.png,.webp">
                        </div>

                    </div>

                </div>


                <!-- ==========================================
                TIP / EXPERIENCE IMAGE
                =========================================== -->

                <div
                    class="form-group"
                    id="storyImageField">

                    <label for="community_image">
                        Photo (optional)
                    </label>

                    <input
                        type="file"
                        id="community_image"
                        name="story_image"
                        accept=".jpg,.jpeg,.png,.webp">

                    <small>
                        Cooking Tip and Culinary Experience
                        can include one optional photo.
                    </small>

                </div>


                <button
                    type="submit"
                    class="community-submit-btn">
                    Publish Post
                </button>

            </form>

        </section>

    <?php endif; ?>

    <?php if (
        $shared_post_result &&
        mysqli_num_rows($shared_post_result) > 0
    ): ?>

        <section class="community-shared-section">

            <div class="community-section-heading">

                <span>
                    Community Activity
                </span>

                <h2>
                    Recently Shared
                </h2>

                <p>
                    See what FoodFusion members
                    are sharing with the community.
                </p>

            </div>


            <div class="shared-community-feed">

                <?php while (
                    $share =
                    mysqli_fetch_assoc(
                        $shared_post_result
                    )
                ): ?>

                    <article class="shared-community-card">


                        <!-- =========================
                     SHARER
                ========================== -->

                        <div class="shared-post-header">

                            <?php if (
                                !empty($share['sharer_profile_image'])
                            ): ?>

                                <img
                                    src="<?php
                                            echo htmlspecialchars(
                                                $share['sharer_profile_image']
                                            );
                                            ?>"
                                    alt="Profile"
                                    class="shared-user-avatar">

                            <?php else: ?>

                                <div class="shared-user-placeholder">

                                    <?php
                                    echo strtoupper(
                                        substr(
                                            $share['sharer_first_name'],
                                            0,
                                            1
                                        )
                                    );
                                    ?>

                                </div>

                            <?php endif; ?>


                            <div class="shared-user-info">

                                <a
                                    href="user/profile.php?id=<?php
                                                                echo (int)$share['shared_by'];
                                                                ?>">

                                    <span>
                                        shared this post
                                    </span>

                                    <small>
                                        <?php
                                        echo date(
                                            'M d, Y H:i',
                                            strtotime(
                                                $share['shared_at']
                                            )
                                        );
                                        ?>
                                    </small>

                            </div>

                        </div>


                        <!-- =========================
                     SHARE CAPTION
                ========================== -->

                        <?php if (
                            !empty($share['caption'])
                        ): ?>

                            <p class="shared-caption">

                                <?php
                                echo nl2br(
                                    htmlspecialchars(
                                        $share['caption']
                                    )
                                );
                                ?>

                            </p>

                        <?php endif; ?>


                        <!-- =========================
                     ORIGINAL POST
                ========================== -->

                        <div class="shared-original-post">

                            <div class="original-post-author">

                                <?php if (
                                    !empty($share['author_profile_image'])
                                ): ?>

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $share['author_profile_image']
                                                );
                                                ?>"
                                        alt="Profile">

                                <?php else: ?>

                                    <div class="original-author-placeholder">

                                        <?php
                                        echo strtoupper(
                                            substr(
                                                $share['author_first_name'],
                                                0,
                                                1
                                            )
                                        );
                                        ?>

                                    </div>

                                <?php endif; ?>


                                <div>

                                    <a
                                        href="user/profile.php?id=<?php
                                                                    echo (int)$share['original_user_id'];
                                                                    ?>">
                                        <?php
                                        echo htmlspecialchars(
                                            $share['author_first_name']
                                                . ' '
                                                . $share['author_last_name']
                                        );
                                        ?>
                                    </a>




                                    <?php
                                    $sharedPostType = trim((string)($share['post_type'] ?? ''));

                                    $sharedBadgeClass = match ($sharedPostType) {
                                        'cooking_tip' => 'badge-tip',
                                        'culinary_experience' => 'badge-experience',
                                        'recipe' => 'badge-recipe',
                                        default => ''
                                    };

                                    $sharedPostTypeLabel = match ($sharedPostType) {
                                        'cooking_tip' => 'Cooking Tip',
                                        'culinary_experience' => 'Culinary Experience',
                                        'recipe' => 'Recipe',
                                        default => ucwords(str_replace('_', ' ', $sharedPostType))
                                    };
                                    ?>

                                    <span class="post-type-badge <?php
                                                                    echo htmlspecialchars($sharedBadgeClass, ENT_QUOTES, 'UTF-8');
                                                                    ?>">
                                        <?php
                                        echo htmlspecialchars($sharedPostTypeLabel, ENT_QUOTES, 'UTF-8');
                                        ?>
                                    </span>



                                </div>

                            </div>


                            <div class="shared-original-content">

                                <h3>
                                    <?php
                                    echo htmlspecialchars(
                                        $share['title']
                                    );
                                    ?>
                                </h3>

                                <p>
                                    <?php
                                    echo nl2br(
                                        htmlspecialchars(
                                            $share['content']
                                        )
                                    );
                                    ?>
                                </p>


                                <?php if (
                                    !empty($share['image_path'])
                                ): ?>

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $share['image_path']
                                                );
                                                ?>"
                                        alt="Shared Post"
                                        class="shared-original-image">

                                <?php endif; ?>

                            </div>


                            <a
                                href="community_cookbook.php#post-<?php
                                                                    echo (int)$share['post_id'];
                                                                    ?>"
                                class="view-original-post">
                                View Original Post →
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

        </section>

    <?php endif; ?>

    <!-- =====================================
         LATEST COMMUNITY POSTS
    ====================================== -->

    <section class="latest-community-section">

        <div class="community-section-heading">

            <span>
                Community Feed
            </span>

            <h2>
                Latest Posts
            </h2>

        </div>

        <div class="community-filter-bar">

            <button
                type="button"
                class="community-filter-btn active"
                data-filter="all">
                All
            </button>

            <button
                type="button"
                class="community-filter-btn"
                data-filter="recipe">
                Recipes
            </button>

            <button
                type="button"
                class="community-filter-btn"
                data-filter="cooking_tip">
                Cooking Tips
            </button>

            <button
                type="button"
                class="community-filter-btn"
                data-filter="culinary_experience">
                Culinary Experiences
            </button>

        </div>


        <div class="community-feed">

            <?php if (
                $post_result &&
                mysqli_num_rows($post_result) > 0
            ): ?>


                <?php while (
                    $post =
                    mysqli_fetch_assoc(
                        $post_result
                    )
                ): ?>


                    <article
                        class="community-post-card"
                        id="post-<?php echo (int)$post['post_id']; ?>"
                        data-post-type="<?php
                                        echo htmlspecialchars($post['post_type']);
                                        ?>">



                        <!-- USER -->

                        <div class="community-post-user">

                            <?php if (
                                !empty($post['profile_image'])
                            ): ?>

                                <img
                                    src="<?php
                                            echo htmlspecialchars(
                                                $post['profile_image']
                                            );
                                            ?>"
                                    alt="Profile">

                            <?php else: ?>

                                <div class="community-avatar">

                                    <?php
                                    echo strtoupper(
                                        substr(
                                            $post['first_name'],
                                            0,
                                            1
                                        )
                                    );
                                    ?>

                                </div>

                            <?php endif; ?>


                            <div>

                                <a
                                    href="user/profile.php?id=<?php
                                                                echo (int)$post['user_id'];
                                                                ?>">
                                    <?php
                                    echo htmlspecialchars(
                                        $post['first_name']
                                            . ' '
                                            . $post['last_name']
                                    );
                                    ?>
                                </a>
                                <?php if (
                                    (int)$post['followed_author'] === 1
                                ): ?>

                                    <span class="community-following-badge">
                                        Following
                                    </span>

                                <?php endif; ?>


                                <div class="post-meta">



                                    <?php
                                    $postType = trim((string)($post['post_type'] ?? ''));

                                    $badgeClass = match ($postType) {
                                        'cooking_tip' => 'badge-tip',
                                        'culinary_experience' => 'badge-experience',
                                        'recipe' => 'badge-recipe',
                                        default => ''
                                    };

                                    $postTypeLabel = match ($postType) {
                                        'cooking_tip' => 'Cooking Tip',
                                        'culinary_experience' => 'Culinary Experience',
                                        'recipe' => 'Recipe',
                                        default => ucwords(str_replace('_', ' ', $postType))
                                    };
                                    ?>

                                    <span class="post-type-badge <?php
                                                                    echo htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8');
                                                                    ?>">
                                        <?php
                                        echo htmlspecialchars($postTypeLabel, ENT_QUOTES, 'UTF-8');
                                        ?>
                                    </span>



                                    <span>
                                        <?php
                                        echo date(
                                            'M d, Y',
                                            strtotime(
                                                $post['created_at']
                                            )
                                        );
                                        ?>
                                    </span>

                                </div>

                            </div>

                        </div>

                        <?php if (
                            isset($_SESSION['user_id']) &&
                            (int) $_SESSION['user_id'] === (int) $post['user_id']
                        ): ?>

                            <div class="community-owner-actions">

                                <a
                                    href="user/edit_community_post.php?id=<?php echo (int)$post['post_id']; ?>"
                                    class="community-edit-btn">
                                    ✎ Edit
                                </a>

                                <button
                                    type="button"
                                    class="community-delete-btn"
                                    onclick="openDeleteModal(<?php echo (int)$post['post_id']; ?>)">
                                    🗑 Delete
                                </button>

                            </div>


                            <div
                                class="community-delete-confirm"
                                id="deleteModal-<?php echo (int)$post['post_id']; ?>"
                                style="display:none;">

                                <div class="delete-confirm-box">

                                    <strong>Delete this post?</strong>

                                    <p>
                                        This action cannot be undone.
                                    </p>

                                    <div class="delete-confirm-actions">

                                        <button
                                            type="button"
                                            class="delete-cancel-btn"
                                            onclick="closeDeleteModal(<?php echo (int)$post['post_id']; ?>)">
                                            Cancel
                                        </button>

                                        <form
                                            action="actions/delete_community_post.php"
                                            method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                                            <input
                                                type="hidden"
                                                name="post_id"
                                                value="<?php echo (int)$post['post_id']; ?>">

                                            <button
                                                type="submit"
                                                class="delete-confirm-btn">
                                                Delete Post
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        <?php endif; ?>


                        <!-- CONTENT -->

                        <div class="community-post-body">

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $post['title']
                                );
                                ?>
                            </h3>

                            <p>
                                <?php
                                echo nl2br(
                                    htmlspecialchars(
                                        $post['content']
                                    )
                                );
                                ?>
                            </p>


                            <?php if (
                                !empty($post['image_path'])
                            ): ?>

                                <img
                                    src="<?php
                                            echo htmlspecialchars(
                                                $post['image_path']
                                            );
                                            ?>"
                                    alt="Community Post"
                                    class="community-post-image">

                            <?php endif; ?>


                            <?php if (
                                !empty($post['cooking_tip'])
                            ): ?>

                                <div class="community-tip">

                                    <strong>
                                        Cooking Tip
                                    </strong>

                                    <p>
                                        <?php
                                        echo htmlspecialchars(
                                            $post['cooking_tip']
                                        );
                                        ?>
                                    </p>

                                </div>

                            <?php endif; ?>
                            <?php if (
                                $post['post_type'] === 'recipe' &&
                                !empty($post['related_recipe_id'])
                            ): ?>

                                <div class="community-recipe-link">

                                    <a
                                        href="/recipe_details.php?id=<?php
                                                                        echo (int) $post['related_recipe_id'];
                                                                        ?>"
                                        class="community-view-recipe-btn">
                                        🍴 View Full Recipe
                                    </a>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- ACTIONS PLACEHOLDER -->

                        <div class="community-post-actions">

                            <?php if (isset($_SESSION['user_id'])): ?>

                                <form
                                    action="actions/like_community_post.php"
                                    method="POST"
                                    class="community-like-form">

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
                                        name="post_id"
                                        value="<?php
                                                echo (int)$post['post_id'];
                                                ?>">

                                    <button
                                        type="submit"
                                        class="community-like-btn <?php
                                                                    echo ((int)$post['user_liked'] > 0)
                                                                        ? 'liked'
                                                                        : '';
                                                                    ?>">

                                        <span>
                                            <?php
                                            echo ((int)$post['user_liked'] > 0)
                                                ? '♥'
                                                : '♡';
                                            ?>
                                        </span>

                                        <span>
                                            Like
                                            (<?php
                                                echo (int)$post['total_likes'];
                                                ?>)
                                        </span>

                                    </button>

                                </form>

                            <?php else: ?>

                                <button
                                    type="button"
                                    class="community-like-btn"
                                    disabled>
                                    ♡ Like
                                    (<?php
                                        echo (int)$post['total_likes'];
                                        ?>)
                                </button>

                            <?php endif; ?>


                            <button
                                type="button"
                                class="community-comment-btn"
                                onclick="toggleCommentBox(<?php echo (int)$post['post_id']; ?>)">
                                💬 Comment
                                (<?php echo (int)$post['total_comments']; ?>)
                            </button>

                            <button
                                type="button"
                                class="community-share-btn"
                                onclick="toggleShareBox(<?php echo (int)$post['post_id']; ?>)">
                                ↗ Share
                                (<?php echo (int)$post['total_shares']; ?>)
                            </button>

                        </div>


                        <div
                            class="community-share-box"
                            id="shareBox-<?php echo (int)$post['post_id']; ?>"
                            style="display:none;">

                            <?php if (isset($_SESSION['user_id'])): ?>

                                <div class="share-box-heading">

                                    <strong>
                                        Share this Post
                                    </strong>

                                    <span>
                                        Add a caption before sharing.
                                    </span>

                                </div>

                                <form
                                    action="actions/share_community_post.php"
                                    method="POST"
                                    class="community-share-form">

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
                                        name="post_id"
                                        value="<?php echo (int)$post['post_id']; ?>">

                                    <textarea
                                        name="caption"
                                        rows="3"
                                        maxlength="500"
                                        required
                                        placeholder="Say something about this post..."></textarea>

                                    <div class="community-share-form-actions">

                                        <button
                                            type="button"
                                            class="share-cancel-btn"
                                            onclick="toggleShareBox(<?php echo (int)$post['post_id']; ?>)">
                                            Cancel
                                        </button>

                                        <button
                                            type="submit"
                                            class="share-submit-btn">
                                            ↗ Share Post
                                        </button>

                                    </div>

                                </form>

                            <?php else: ?>

                                <p class="share-login-message">
                                    Please log in to share this post.
                                </p>

                            <?php endif; ?>

                        </div>

                        <div
                            class="community-comment-section"
                            id="commentBox-<?php echo (int)$post['post_id']; ?>"
                            style="display:none;">

                            <?php if (isset($_SESSION['user_id'])): ?>

                                <form
                                    action="actions/add_comment.php"
                                    method="POST"
                                    class="community-comment-form">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                                    <input
                                        type="hidden"
                                        name="post_id"
                                        value="<?php echo (int)$post['post_id']; ?>">

                                    <textarea
                                        name="comment_text"
                                        rows="3"
                                        maxlength="1000"
                                        required
                                        placeholder="Write a comment..."></textarea>

                                    <button
                                        type="submit"
                                        class="comment-submit-btn">
                                        Post Comment
                                    </button>

                                </form>

                            <?php else: ?>

                                <p class="comment-login-message">
                                    Please log in to write a comment.
                                </p>

                            <?php endif; ?>


                            <?php

                            $comment_sql = "
        SELECT
            pc.comment_id,
            pc.comment_text,
            pc.created_at,

            u.user_id,
            u.first_name,
            u.last_name,
            u.profile_image

        FROM post_comments pc

        INNER JOIN users u
            ON pc.user_id = u.user_id

        WHERE pc.post_id = ?
          AND pc.status = 'visible'

        ORDER BY pc.created_at ASC
    ";

                            $comment_stmt =
                                mysqli_prepare(
                                    $conn,
                                    $comment_sql
                                );

                            $comment_post_id =
                                (int)$post['post_id'];

                            mysqli_stmt_bind_param(
                                $comment_stmt,
                                "i",
                                $comment_post_id
                            );

                            mysqli_stmt_execute(
                                $comment_stmt
                            );

                            $comment_result =
                                mysqli_stmt_get_result(
                                    $comment_stmt
                                );

                            ?>


                            <div class="community-comments-list">

                                <?php if (
                                    mysqli_num_rows($comment_result) > 0
                                ): ?>

                                    <?php while (
                                        $comment =
                                        mysqli_fetch_assoc(
                                            $comment_result
                                        )
                                    ): ?>

                                        <div class="community-comment-item">

                                            <?php if (
                                                !empty($comment['profile_image'])
                                            ): ?>

                                                <img
                                                    src="<?php
                                                            echo htmlspecialchars(
                                                                $comment['profile_image']
                                                            );
                                                            ?>"
                                                    alt="Profile"
                                                    class="comment-avatar">

                                            <?php else: ?>

                                                <div class="comment-avatar-placeholder">

                                                    <?php
                                                    echo strtoupper(
                                                        substr(
                                                            $comment['first_name'],
                                                            0,
                                                            1
                                                        )
                                                    );
                                                    ?>

                                                </div>

                                            <?php endif; ?>


                                            <div class="comment-content">

                                                <div class="comment-header">

                                                    <a
                                                        href="user/profile.php?id=<?php
                                                                                    echo (int)$comment['user_id'];
                                                                                    ?>">
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $comment['first_name']
                                                                . ' '
                                                                . $comment['last_name']
                                                        );
                                                        ?>
                                                    </a>

                                                    <span>
                                                        <?php
                                                        echo date(
                                                            'M d, Y H:i',
                                                            strtotime(
                                                                $comment['created_at']
                                                            )
                                                        );
                                                        ?>
                                                    </span>

                                                </div>

                                                <p>
                                                    <?php
                                                    echo nl2br(
                                                        htmlspecialchars(
                                                            $comment['comment_text']
                                                        )
                                                    );
                                                    ?>
                                                </p>

                                            </div>

                                        </div>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <p class="no-comments">
                                        No comments yet.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </article>


                <?php endwhile; ?>


            <?php else: ?>

                <div class="community-empty">

                    <h3>
                        No community posts yet
                    </h3>

                    <p>
                        Be the first member to
                        start a conversation.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const filterButtons =
            document.querySelectorAll('.community-filter-btn');

        const postCards =
            document.querySelectorAll('.community-post-card');


        filterButtons.forEach(function(button) {

            button.addEventListener('click', function() {

                const selectedFilter =
                    this.dataset.filter;


                // Remove active from all buttons
                filterButtons.forEach(function(btn) {

                    btn.classList.remove('active');

                });


                // Active selected button
                this.classList.add('active');


                // Filter posts
                postCards.forEach(function(card) {

                    const postType =
                        card.dataset.postType;

                    if (
                        selectedFilter === 'all' ||
                        postType === selectedFilter
                    ) {

                        card.style.display = '';

                    } else {

                        card.style.display = 'none';
                    }

                });

            });

        });

    });

    function toggleRecipeFields() {

        const type =
            document.getElementById(
                'post_type'
            ).value;

        const recipeFields =
            document.getElementById(
                'recipeFields'
            );

        const storyImageField =
            document.getElementById(
                'storyImageField'
            );


        const recipeBeforeImage =
            document.getElementById(
                'recipe_before_image'
            );

        const recipePrepImage =
            document.getElementById(
                'recipe_prep_image'
            );

        const recipeReadyImage =
            document.getElementById(
                'recipe_ready_image'
            );

        const recipeFinishedImage =
            document.getElementById(
                'recipe_finished_image'
            );


        if (type === 'recipe') {

            recipeFields.style.display =
                'block';

            storyImageField.style.display =
                'none';


            recipeBeforeImage.required =
                true;

            recipePrepImage.required =
                true;

            recipeReadyImage.required =
                true;

            recipeFinishedImage.required =
                true;

        } else {

            recipeFields.style.display =
                'none';

            storyImageField.style.display =
                'block';


            recipeBeforeImage.required =
                false;

            recipePrepImage.required =
                false;

            recipeReadyImage.required =
                false;

            recipeFinishedImage.required =
                false;
        }
    }

    function toggleCommentBox(postId) {

        const box =
            document.getElementById(
                'commentBox-' + postId
            );

        if (!box) {
            return;
        }

        if (box.style.display === 'none') {

            box.style.display = 'block';

        } else {

            box.style.display = 'none';
        }
    }

    function toggleShareBox(postId) {

        const box =
            document.getElementById(
                'shareBox-' + postId
            );

        if (!box) {
            return;
        }

        if (box.style.display === 'none') {

            box.style.display = 'block';

        } else {

            box.style.display = 'none';
        }
    }

    function openDeleteModal(postId) {

        const modal =
            document.getElementById(
                'deleteModal-' + postId
            );

        if (modal) {
            modal.style.display = 'flex';
        }
    }


    function closeDeleteModal(postId) {

        const modal =
            document.getElementById(
                'deleteModal-' + postId
            );

        if (modal) {
            modal.style.display = 'none';
        }
    }


    function addIngredient() {

        const container =
            document.getElementById(
                'ingredientContainer'
            );

        const row =
            document.createElement(
                'div'
            );

        row.className =
            'ingredient-row';

        row.innerHTML = `

        <input
            type="text"
            name="ingredient_name[]"
            placeholder="Ingredient"
        >

        <input
            type="text"
            name="ingredient_quantity[]"
            placeholder="Quantity"
        >

        <select name="ingredient_unit[]">

            <option value="">
                Unit
            </option>

            <option value="Gram">
                Gram
            </option>

            <option value="Kilogram">
                Kilogram
            </option>

            <option value="Millilitre">
                Millilitre
            </option>

            <option value="Litre">
                Litre
            </option>

            <option value="Teaspoon">
                Teaspoon
            </option>

            <option value="Tablespoon">
                Tablespoon
            </option>

            <option value="Cup">
                Cup
            </option>

            <option value="Piece">
                Piece
            </option>

        </select>

        <button
            type="button"
            class="remove-ingredient-btn"
            onclick="this.parentElement.remove()"
        >
            ×
        </button>
    `;

        container.appendChild(row);
    }
</script>


<?php

include 'includes/footer.php';

?>