<?php

session_start();

require_once 'includes/db.php';
require_once 'includes/csrf.php';

// ==========================================
// SURPRISE ME
// ==========================================

if (
    isset($_GET['surprise']) &&
    $_GET['surprise'] === '1'
) {

    $surprise_sql = "
        SELECT recipe_id
        FROM recipes
        WHERE status = 'published'
        ORDER BY RAND()
        LIMIT 1
    ";

    $surprise_result =
        mysqli_query(
            $conn,
            $surprise_sql
        );


    if (
        $surprise_result &&
        $surprise_recipe =
        mysqli_fetch_assoc(
            $surprise_result
        )
    ) {

        header(
            'Location: recipe_details.php?id='
                . (int)$surprise_recipe['recipe_id']
        );

        exit;
    }
}

$user_id_for_like = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : 0;

// ==========================================
// FILTER VALUES
// ==========================================

$search = trim($_GET['search'] ?? '');

$category_id = isset($_GET['category'])
    ? (int) $_GET['category']
    : 0;

$cuisine_type = trim(
    $_GET['cuisine_type'] ?? ''
);

$diet_id = isset($_GET['diet'])
    ? (int) $_GET['diet']
    : 0;
$meal_type_id = isset($_GET['meal_type'])
    ? (int) $_GET['meal_type']
    : 0;
$difficulty = trim($_GET['difficulty'] ?? '');



// ==========================================
// LOAD CATEGORIES
// ==========================================

$categories = [];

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

while ($row = mysqli_fetch_assoc($category_result)) {
    $categories[] = $row;
}


// ==========================================
// LOAD DIETARY PREFERENCES
// ==========================================

$diets = [];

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

while ($row = mysqli_fetch_assoc($diet_result)) {
    $diets[] = $row;
}

// ==========================================
// LOAD CUISINE TYPES
// ==========================================

$cuisines = [];

$cuisine_sql = "
    SELECT DISTINCT cuisine_type
    FROM recipes
    WHERE status = 'published'
      AND cuisine_type IS NOT NULL
      AND TRIM(cuisine_type) <> ''
    ORDER BY cuisine_type
";

$cuisine_result = mysqli_query(
    $conn,
    $cuisine_sql
);

while (
    $row = mysqli_fetch_assoc(
        $cuisine_result
    )
) {
    $cuisines[] = $row;
}

// ==========================================
// LOAD MEAL TYPES
// ==========================================

$meal_types = [];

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

while ($row = mysqli_fetch_assoc($meal_result)) {
    $meal_types[] = $row;
}

// ==========================================
// BUILD RECIPE QUERY
// ==========================================

$sql = "
    SELECT
        r.recipe_id,
        r.author_user_id,
        r.title,
        r.description,
        r.cuisine_type,
        r.cooking_difficulty,
        r.prep_time_minutes,
        r.cook_time_minutes,
        r.servings,
        r.image_path,
        r.created_at,

        u.first_name AS author_first_name,
        u.last_name AS author_last_name,
        u.profile_image AS author_profile_image,

        GROUP_CONCAT(
            DISTINCT c.category_name
            ORDER BY c.category_name
            SEPARATOR ', '
        ) AS category_name,

        (
            SELECT COUNT(*)
            FROM recipe_likes rl
            WHERE rl.recipe_id = r.recipe_id
        ) AS total_likes,

        (
            SELECT COUNT(*)
            FROM recipe_likes rl2
            WHERE rl2.recipe_id = r.recipe_id
              AND rl2.user_id = $user_id_for_like
        ) AS user_liked,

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

    WHERE r.status = 'published'
";


$params = [];
$types = "";


// SEARCH
if ($search !== '') {

    $sql .= "
        AND (
            r.title LIKE ?
            OR r.description LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "ss";
}


// CATEGORY
if ($category_id > 0) {

    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM recipe_categories rc_filter
            WHERE rc_filter.recipe_id = r.recipe_id
              AND rc_filter.category_id = ?
        )
    ";

    $params[] = $category_id;
    $types .= "i";
}
// CUISINE TYPE
if ($cuisine_type !== '') {

    $sql .= "
        AND r.cuisine_type = ?
    ";

    $params[] = $cuisine_type;

    $types .= "s";
}

// DIETARY
if ($diet_id > 0) {

    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM recipe_dietary_preferences rdp_filter
            WHERE rdp_filter.recipe_id = r.recipe_id
              AND rdp_filter.diet_id = ?
        )
    ";

    $params[] = $diet_id;
    $types .= "i";
}

// MEAL TYPE
if ($meal_type_id > 0) {

    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM recipe_meal_types rmt
            WHERE rmt.recipe_id = r.recipe_id
            AND rmt.meal_type_id = ?
        )
    ";

    $params[] = $meal_type_id;

    $types .= "i";
}



// DIFFICULTY
$allowed_difficulties = [
    'Easy',
    'Medium',
    'Hard'
];

if (
    $difficulty !== '' &&
    in_array(
        $difficulty,
        $allowed_difficulties,
        true
    )
) {

    $sql .= "
        AND r.cooking_difficulty = ?
    ";

    $params[] = $difficulty;

    $types .= "s";
}


$sql .= "
    GROUP BY
        r.recipe_id,
        r.author_user_id,
        r.title,
        r.description,
        r.cuisine_type,
        r.cooking_difficulty,
        r.prep_time_minutes,
        r.cook_time_minutes,
        r.servings,
        r.image_path,
        r.created_at,
        u.first_name,
        u.last_name,
        u.profile_image

    ORDER BY r.created_at DESC
";


// ==========================================
// PREPARE QUERY
// ==========================================

$stmt = mysqli_prepare(
    $conn,
    $sql
);

if (!$stmt) {

    die("Recipe query error: "
        . mysqli_error($conn));
}


if (!empty($params)) {

    $bind_params = [];
    $bind_params[] = $stmt;
    $bind_params[] = $types;

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array(
        'mysqli_stmt_bind_param',
        $bind_params
    );
}


mysqli_stmt_execute($stmt);

$recipes_result =
    mysqli_stmt_get_result($stmt);


// ==========================================
// HEADER
// ==========================================

include 'includes/header.php';
include 'includes/navbar.php';

?>

<main class="recipes-page">

    <!-- ======================================
         HERO
    ======================================= -->

    <section class="recipes-hero">

        <div class="recipes-hero-content">

            <span class="section-label">
                FoodFusion Recipes
            </span>

            <h1>
                Discover Delicious
                Italian Recipes
            </h1>

            <p>
                Explore traditional and modern Italian
                dishes, from appetisers and pasta to
                pizza and desserts.
            </p>
            <a
                href="recipes.php?surprise=1"
                class="surprise-me-btn">

                🎲 Surprise Me

            </a>
        </div>

    </section>
    <!-- ======================================
     RECENTLY VIEWED
======================================= -->

    <section
        class="recently-viewed-section"
        id="recentlyViewedSection"
        style="display:none;">

        <div class="container">

            <div class="recently-viewed-heading">

                <div>

                    <span class="section-label">
                        YOUR HISTORY
                    </span>

                    <h2>
                        Recently Viewed Recipes
                    </h2>

                </div>


                <button
                    type="button"
                    id="clearRecentlyViewed"
                    class="clear-recent-btn">

                    Clear History

                </button>

            </div>


            <div
                class="recently-viewed-grid"
                id="recentlyViewedGrid">
            </div>

        </div>

    </section>

    <!-- ======================================
         FILTER SECTION
    ======================================= -->

    <section class="recipe-filter-section">

        <div class="container">
            <div class="recipe-filter-header">

                <div>
                    <span class="section-label">
                        Find Your Perfect Dish
                    </span>

                    <h2>
                        Filter Recipes
                    </h2>
                </div>


                <a
                    href="what_can_i_cook.php"
                    class="what-can-i-cook-link">

                    🧺 What Can I Cook?

                </a>

            </div>
            <form
                method="GET"
                action="recipes.php"
                class="recipe-filter-form"
                id="recipeFilterForm">

                <!-- SEARCH -->

                <div class="filter-group search-group">

                    <label for="search">
                        Search Recipes
                    </label>

                    <input
                        type="text"
                        id="search"
                        name="search"
                        placeholder="Search by recipe name..."
                        value="<?php
                                echo htmlspecialchars($search);
                                ?>">

                </div>


                <!-- CATEGORY -->

                <div class="filter-group">

                    <label for="category">
                        Category
                    </label>

                    <select
                        name="category"
                        id="category">

                        <option value="0">
                            All Categories
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?php
                                        echo $category['category_id'];
                                        ?>"
                                <?php
                                echo (
                                    $category_id ==
                                    $category['category_id']
                                )
                                    ? 'selected'
                                    : '';
                                ?>>
                                <?php
                                echo htmlspecialchars(
                                    $category['category_name']
                                );
                                ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- CUISINE TYPE -->
                <div class="filter-group">

                    <label for="cuisine_type">
                        Cuisine
                    </label>

                    <select
                        name="cuisine_type"
                        id="cuisine_type">

                        <option value="">
                            All Cuisines
                        </option>

                        <?php foreach ($cuisines as $cuisine): ?>

                            <option
                                value="<?php
                                        echo htmlspecialchars(
                                            $cuisine['cuisine_type']
                                        );
                                        ?>"
                                <?php
                                echo (
                                    $cuisine_type ===
                                    $cuisine['cuisine_type']
                                )
                                    ? 'selected'
                                    : '';
                                ?>>

                                <?php
                                echo htmlspecialchars(
                                    $cuisine['cuisine_type']
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- DIETARY PREFERENCE -->
                <div class="filter-group">

                    <label for="diet">
                        Dietary Preference
                    </label>

                    <select
                        name="diet"
                        id="diet">

                        <option value="0">
                            All Dietary Types
                        </option>

                        <?php foreach ($diets as $diet): ?>

                            <option
                                value="<?php echo (int)$diet['diet_id']; ?>"
                                <?php
                                echo (
                                    $diet_id == $diet['diet_id']
                                )
                                    ? 'selected'
                                    : '';
                                ?>>

                                <?php
                                echo htmlspecialchars(
                                    $diet['diet_name']
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- MEAL TYPE -->
                <div class="filter-group">

                    <label for="meal_type">
                        Meal Type
                    </label>

                    <select
                        name="meal_type"
                        id="meal_type">

                        <option value="0">
                            All Meal Types
                        </option>

                        <?php foreach ($meal_types as $meal): ?>

                            <option
                                value="<?php echo (int)$meal['meal_type_id']; ?>"
                                <?php
                                echo (
                                    $meal_type_id ==
                                    $meal['meal_type_id']
                                )
                                    ? 'selected'
                                    : '';
                                ?>>

                                <?php
                                echo htmlspecialchars(
                                    $meal['meal_type_name']
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <!-- DIFFICULTY -->

                <div class="filter-group">

                    <label for="difficulty">
                        Difficulty
                    </label>

                    <select
                        name="difficulty"
                        id="difficulty">

                        <option value="">
                            All Levels
                        </option>

                        <option
                            value="Easy"
                            <?php
                            echo $difficulty === 'Easy'
                                ? 'selected'
                                : '';
                            ?>>
                            Easy
                        </option>

                        <option
                            value="Medium"
                            <?php
                            echo $difficulty === 'Medium'
                                ? 'selected'
                                : '';
                            ?>>
                            Medium
                        </option>

                        <option
                            value="Hard"
                            <?php
                            echo $difficulty === 'Hard'
                                ? 'selected'
                                : '';
                            ?>>
                            Hard
                        </option>

                    </select>

                </div>




            </form>

        </div>

    </section>


    <!-- ======================================
         RECIPE COLLECTION
    ======================================= -->

    <section class="recipe-collection">

        <div class="container">

            <div class="section-heading">

                <div>

                    <span class="section-label">
                        Recipe Collection
                    </span>

                    <h2>
                        Explore Our Recipes
                    </h2>

                </div>

                <p class="recipe-count">

                    <?php
                    echo mysqli_num_rows(
                        $recipes_result
                    );
                    ?>
                    recipe(s) found

                </p>

            </div>


            <?php if (
                mysqli_num_rows($recipes_result) > 0
            ): ?>

                <div class="recipe-grid">

                    <?php while (
                        $recipe =
                        mysqli_fetch_assoc(
                            $recipes_result
                        )
                    ): ?>

                        <article class="recipe-card">

                            <!-- IMAGE -->

                            <div class="recipe-image">

                                <?php if (
                                    !empty($recipe['image_path'])
                                ): ?>

                                    <img

                                        src="<?php echo htmlspecialchars($recipe['image_path']); ?>"
                                        alt="<?php echo htmlspecialchars($recipe['title']); ?>"
                                        onerror="
                                        this.style.display='none';
                                        this.parentElement.classList.add('image-missing');
                            ">

                                <?php else: ?>

                                    <div class="recipe-no-image">
                                        <span>🍽️</span>
                                        <p>Recipe Image</p>
                                    </div>

                                <?php endif; ?>


                                <span class="difficulty-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $recipe['cooking_difficulty']
                                    );
                                    ?>

                                </span>

                                <div class="recipe-author">

                                    <?php if (!empty($recipe['author_user_id'])): ?>

                                        <a
                                            href="user/profile.php?id=<?php
                                                                        echo (int) $recipe['author_user_id'];
                                                                        ?>"
                                            class="recipe-author-link">

                                            <?php if (!empty($recipe['author_profile_image'])): ?>

                                                <img
                                                    src="<?php
                                                            echo htmlspecialchars(
                                                                $recipe['author_profile_image']
                                                            );
                                                            ?>"
                                                    alt="Profile"
                                                    class="recipe-author-avatar">

                                            <?php else: ?>

                                                <span class="recipe-author-placeholder">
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

                                            <span class="recipe-author-name">
                                                <?php
                                                echo htmlspecialchars(
                                                    trim(
                                                        ($recipe['author_first_name'] ?? '') .
                                                            ' ' .
                                                            ($recipe['author_last_name'] ?? '')
                                                    )
                                                );
                                                ?>
                                            </span>

                                        </a>

                                    <?php else: ?>

                                        <div class="recipe-author-link">

                                            <span class="recipe-author-placeholder">
                                                F
                                            </span>

                                            <span class="recipe-author-name">
                                                FoodFusion
                                            </span>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- CONTENT -->

                            <div class="recipe-card-content">
                                <div class="recipe-card-top">

                                    <div class="recipe-category">

                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['category_name']
                                                ?? 'Italian'
                                        );
                                        ?>

                                    </div>


                                    <h3>

                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['title']
                                        );
                                        ?>

                                    </h3>


                                    <p class="recipe-description">

                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['description']
                                        );
                                        ?>

                                    </p>


                                    <div class="recipe-meta">

                                        <span>
                                            Prep:
                                            <?php
                                            echo (int)
                                            $recipe['prep_time_minutes'];
                                            ?>
                                            min
                                        </span>

                                        <span>
                                            Cook:
                                            <?php
                                            echo (int)
                                            $recipe['cook_time_minutes'];
                                            ?>
                                            min
                                        </span>

                                        <span>
                                            Serves:
                                            <?php
                                            echo (int)
                                            $recipe['servings'];
                                            ?>
                                        </span>

                                    </div>


                                    <div class="recipe-stats">

                                        <?php if (isset($_SESSION['user_id'])): ?>

                                            <form
                                                action="actions/like_recipe.php"
                                                method="POST"
                                                class="card-like-form">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                                                <input
                                                    type="hidden"
                                                    name="recipe_id"
                                                    value="<?php echo $recipe['recipe_id']; ?>">

                                                <input
                                                    type="hidden"
                                                    name="return_to"
                                                    value="recipes.php">

                                                <button
                                                    type="submit"
                                                    class="card-like-btn <?php
                                                                            echo ((int)$recipe['user_liked'] > 0)
                                                                                ? 'liked'
                                                                                : '';
                                                                            ?>">

                                                    <span class="card-heart">
                                                        <?php
                                                        echo ((int)$recipe['user_liked'] > 0)
                                                            ? '♥'
                                                            : '♡';
                                                        ?>
                                                    </span>

                                                    <span>
                                                        <?php echo (int)$recipe['total_likes']; ?>
                                                    </span>

                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span>
                                                ♡
                                                <?php echo (int)$recipe['total_likes']; ?>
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


                                    <div class="recipe-card-actions">

                                        <a
                                            href="recipe_details.php?id=<?php
                                                                        echo (int) $recipe['recipe_id'];
                                                                        ?>"
                                            class="view-recipe-btn">
                                            View Recipe
                                        </a>




                                    </div>

                                </div>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="no-recipes">

                    <h3>
                        No recipes found
                    </h3>

                    <p>
                        Try changing your search
                        or filter options.
                    </p>

                    <a
                        href="recipes.php"
                        class="reset-btn">
                        View All Recipes
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const navigationEntry =
            performance.getEntriesByType('navigation')[0];

        if (
            navigationEntry &&
            navigationEntry.type === 'reload' &&
            window.location.search !== ''
        ) {
            window.location.replace('recipes.php');
        }

        const filterForm =
            document.getElementById('recipeFilterForm');

        if (!filterForm) {
            return;
        }

        const filterSelects =
            filterForm.querySelectorAll('select');

        filterSelects.forEach(function(select) {

            select.addEventListener('change', function() {
                filterForm.submit();
            });

        });

    });
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const storageKey =
                'foodfusionRecentlyViewed';

            const section =
                document.getElementById(
                    'recentlyViewedSection'
                );

            const grid =
                document.getElementById(
                    'recentlyViewedGrid'
                );

            const clearButton =
                document.getElementById(
                    'clearRecentlyViewed'
                );


            function loadRecentlyViewed() {

                let recipes = [];

                try {

                    recipes =
                        JSON.parse(
                            localStorage.getItem(
                                storageKey
                            )
                        ) || [];

                } catch (error) {

                    recipes = [];
                }


                grid.innerHTML = '';


                if (recipes.length === 0) {

                    section.style.display =
                        'none';

                    return;
                }


                section.style.display =
                    'block';


                recipes.forEach(
                    function(recipe) {

                        const card =
                            document.createElement(
                                'a'
                            );


                        card.className =
                            'recent-recipe-card';


                        card.href =
                            recipe.url;


                        const imageWrap =
                            document.createElement(
                                'div'
                            );

                        imageWrap.className =
                            'recent-recipe-image';


                        if (recipe.image) {

                            const image =
                                document.createElement(
                                    'img'
                                );

                            image.src =
                                recipe.image;

                            image.alt =
                                recipe.title;

                            image.loading =
                                'lazy';

                            imageWrap.appendChild(
                                image
                            );

                        } else {

                            imageWrap.innerHTML =
                                '<span>🍝</span>';
                        }


                        const info =
                            document.createElement(
                                'div'
                            );

                        info.className =
                            'recent-recipe-info';


                        const title =
                            document.createElement(
                                'h3'
                            );

                        title.textContent =
                            recipe.title;


                        const text =
                            document.createElement(
                                'span'
                            );

                        text.textContent =
                            'View again →';


                        info.appendChild(
                            title
                        );

                        info.appendChild(
                            text
                        );


                        card.appendChild(
                            imageWrap
                        );

                        card.appendChild(
                            info
                        );


                        grid.appendChild(
                            card
                        );

                    }
                );

            }


            if (clearButton) {

                clearButton.addEventListener(
                    'click',
                    function() {

                        localStorage.removeItem(
                            storageKey
                        );

                        loadRecentlyViewed();

                    }
                );
            }


            loadRecentlyViewed();

        }
    );
</script>
<?php include 'includes/footer.php'; ?>