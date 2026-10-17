<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';


// ==========================================
// LOAD ALL INGREDIENTS
// ==========================================

$ingredient_sql = "
    SELECT
        ingredient_id,
        ingredient_name
    FROM ingredients
    ORDER BY ingredient_name ASC
";

$ingredient_result =
    mysqli_query(
        $conn,
        $ingredient_sql
    );


// ==========================================
// SELECTED INGREDIENTS
// ==========================================

$selected_ingredients = [];

if (
    isset($_GET['ingredients']) &&
    is_array($_GET['ingredients'])
) {

    foreach (
        $_GET['ingredients']
        as $ingredient_id
    ) {

        $ingredient_id =
            (int) $ingredient_id;

        if ($ingredient_id > 0) {

            $selected_ingredients[] =
                $ingredient_id;
        }
    }
}


// Remove duplicates
$selected_ingredients =
    array_values(
        array_unique(
            $selected_ingredients
        )
    );


// ==========================================
// FIND MATCHING RECIPES
// ==========================================

$recipe_matches = [];


if (!empty($selected_ingredients)) {

    $ingredient_ids =
        implode(
            ',',
            array_map(
                'intval',
                $selected_ingredients
            )
        );


    $match_sql = "
        SELECT
            r.recipe_id,
            r.title,
            r.description,
            r.image_path,

            COUNT(
    DISTINCT ri.ingredient_id
) AS total_ingredients,


SUM(
    CASE
        WHEN ri.ingredient_id
        IN ($ingredient_ids)
        THEN 1
        ELSE 0
    END
) AS matched_ingredients,


GROUP_CONCAT(
    DISTINCT CASE

        WHEN ri.ingredient_id
        IN ($ingredient_ids)

        THEN i.ingredient_name

    END

    ORDER BY i.ingredient_name

    SEPARATOR ', '
) AS available_ingredient_names,


GROUP_CONCAT(
    DISTINCT CASE

        WHEN ri.ingredient_id
        NOT IN ($ingredient_ids)

        THEN i.ingredient_name

    END

    ORDER BY i.ingredient_name

    SEPARATOR ', '
) AS missing_ingredient_names

        FROM recipes r

        INNER JOIN recipe_ingredients ri
            ON ri.recipe_id = r.recipe_id
        INNER JOIN ingredients i
            ON i.ingredient_id = ri.ingredient_id
        WHERE
            r.status = 'published'

        GROUP BY
            r.recipe_id,
            r.title,
            r.description,
            r.image_path

        HAVING
            SUM(
                CASE
                    WHEN ri.ingredient_id
                    IN ($ingredient_ids)
                    THEN 1
                    ELSE 0
                END
            ) > 0

        ORDER BY
            (
                SUM(
                    CASE
                        WHEN ri.ingredient_id
                        IN ($ingredient_ids)
                        THEN 1
                        ELSE 0
                    END
                )
                /
                COUNT(
                    DISTINCT ri.ingredient_id
                )
            ) DESC,

            matched_ingredients DESC,

            r.title ASC
    ";


    $match_result =
        mysqli_query(
            $conn,
            $match_sql
        );


    if (!$match_result) {

        die('Recipe match query error: '
            . mysqli_error($conn));
    }


    while (
        $recipe =
        mysqli_fetch_assoc(
            $match_result
        )
    ) {

        $total =
            (int)
            $recipe['total_ingredients'];

        $matched =
            (int)
            $recipe['matched_ingredients'];


        $percentage =
            $total > 0
            ? round(
                (
                    $matched
                    /
                    $total
                )
                    * 100
            )
            : 0;


        $recipe['match_percentage'] = $percentage;


        $recipe['missing_count'] =
            max(
                0,
                $total - $matched
            );


        $recipe_matches[] =
            $recipe;
    }
}


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="cook-match-page">


    <!-- ======================================
         HERO
    ======================================= -->

    <section class="cook-match-hero">

        <div class="cook-match-hero-content">

            <span class="cook-match-tag">
                SMART RECIPE FINDER
            </span>

            <h1>
                What Can I
                <span>Cook?</span>
            </h1>

            <p>
                Select the ingredients you already
                have and FoodFusion will find the
                recipes that match them best.
            </p>

        </div>

    </section>



    <!-- ======================================
         INGREDIENT PICKER
    ======================================= -->

    <section class="ingredient-match-section">

        <div class="ingredient-match-container">


            <div class="ingredient-match-card">

                <div class="ingredient-match-heading">

                    <div>

                        <span>
                            YOUR KITCHEN
                        </span>

                        <h2>
                            Choose Your Ingredients
                        </h2>

                    </div>


                    <div
                        class="selected-count"
                        id="selectedIngredientCount">

                        <?php
                        echo count(
                            $selected_ingredients
                        );
                        ?>
                        selected

                    </div>

                </div>


                <div class="ingredient-search-wrap">

                    <input
                        type="search"
                        id="ingredientSearch"
                        placeholder="Search ingredients...">

                </div>


                <form
                    method="GET"
                    action="what_can_i_cook.php"
                    id="ingredientMatchForm">


                    <div
                        class="ingredient-choice-grid"
                        id="ingredientChoiceGrid">


                        <?php while (
                            $ingredient =
                            mysqli_fetch_assoc(
                                $ingredient_result
                            )
                        ): ?>


                            <?php

                            $ingredient_id =
                                (int)
                                $ingredient['ingredient_id'];

                            $checked =
                                in_array(
                                    $ingredient_id,
                                    $selected_ingredients,
                                    true
                                );

                            ?>


                            <label
                                class="ingredient-choice"
                                data-name="<?php
                                            echo htmlspecialchars(
                                                strtolower(
                                                    $ingredient['ingredient_name']
                                                )
                                            );
                                            ?>">


                                <input
                                    type="checkbox"
                                    name="ingredients[]"
                                    value="<?php
                                            echo $ingredient_id;
                                            ?>"
                                    <?php
                                    echo $checked
                                        ? 'checked'
                                        : '';
                                    ?>>


                                <span class="ingredient-check">
                                    ✓
                                </span>


                                <span class="ingredient-choice-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $ingredient['ingredient_name']
                                    );
                                    ?>

                                </span>

                            </label>


                        <?php endwhile; ?>


                    </div>


                    <div class="ingredient-match-actions">

                        <a
                            href="what_can_i_cook.php"
                            class="ingredient-clear-btn">

                            Clear All

                        </a>


                        <button
                            type="submit"
                            class="ingredient-find-btn">

                            ✨ Find Recipes

                        </button>

                    </div>


                </form>

            </div>


        </div>

    </section>



    <!-- ======================================
         RESULTS
    ======================================= -->

    <?php if (
        !empty($selected_ingredients)
    ): ?>


        <section class="cook-match-results">

            <div class="cook-match-container">


                <div class="cook-match-results-heading">

                    <div>

                        <span>
                            BEST MATCHES
                        </span>

                        <h2>
                            Recipes You Can Make
                        </h2>

                    </div>


                    <p>

                        <?php
                        echo count(
                            $recipe_matches
                        );
                        ?>

                        recipe(s) found

                    </p>

                </div>


                <?php if (
                    !empty($recipe_matches)
                ): ?>


                    <div class="cook-match-grid">


                        <?php foreach (
                            $recipe_matches
                            as $recipe
                        ): ?>


                            <article class="cook-match-card">


                                <div class="cook-match-image">


                                    <?php if (
                                        !empty($recipe['image_path'])
                                    ): ?>

                                        <img
                                            src="<?php
                                                    echo htmlspecialchars(
                                                        $recipe['image_path']
                                                    );
                                                    ?>"
                                            alt="<?php
                                                    echo htmlspecialchars(
                                                        $recipe['title']
                                                    );
                                                    ?>">

                                    <?php else: ?>

                                        <div class="cook-match-placeholder">
                                            🍝
                                        </div>

                                    <?php endif; ?>


                                    <div
                                        class="match-percentage
                                        <?php

                                        if (
                                            $recipe['match_percentage'] >= 80
                                        ) {

                                            echo 'match-high';
                                        } elseif (
                                            $recipe['match_percentage'] >= 50
                                        ) {

                                            echo 'match-medium';
                                        } else {

                                            echo 'match-low';
                                        }

                                        ?>">

                                        <?php
                                        echo
                                        (int)
                                        $recipe['match_percentage'];
                                        ?>%

                                        Match

                                    </div>


                                </div>


                                <div class="cook-match-body">

                                    <h3>

                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['title']
                                        );
                                        ?>

                                    </h3>


                                    <p class="cook-match-description">

                                        <?php
                                        echo htmlspecialchars(
                                            mb_strimwidth(
                                                $recipe['description']
                                                    ?? '',
                                                0,
                                                125,
                                                '...'
                                            )
                                        );
                                        ?>

                                    </p>


                                    <div class="cook-match-info">


                                        <div class="match-info-good">

                                            ✓

                                            <?php
                                            echo
                                            (int)
                                            $recipe['matched_ingredients'];
                                            ?>

                                            available

                                        </div>


                                        <div class="match-info-missing">

                                            <?php if (
                                                (int)
                                                $recipe['missing_count'] === 0
                                            ): ?>

                                                🎉 Ready to cook

                                            <?php else: ?>

                                                ✕
                                                <?php
                                                echo
                                                (int)
                                                $recipe['missing_count'];
                                                ?>
                                                missing

                                            <?php endif; ?>

                                        </div>


                                    </div>
                                    <details class="match-ingredient-details">

                                        <summary>
                                            View Ingredient Details
                                        </summary>


                                        <div class="match-detail-content">


                                            <div class="match-detail-group have">

                                                <strong>
                                                    ✓ You Have
                                                </strong>

                                                <p>
                                                    <?php

                                                    $available_names =
                                                        trim(
                                                            (string) (
                                                                $recipe['available_ingredient_names']
                                                                ?? ''
                                                            )
                                                        );

                                                    echo $available_names !== ''
                                                        ? htmlspecialchars(
                                                            $available_names
                                                        )
                                                        : 'No matching ingredients';

                                                    ?>
                                                </p>

                                            </div>


                                            <div class="match-detail-group need">

                                                <strong>
                                                    <?php

                                                    echo
                                                    (int)
                                                    $recipe['missing_count'] === 0
                                                        ? '🎉 Ready to Cook'
                                                        : '✕ You Still Need';

                                                    ?>
                                                </strong>


                                                <p>
                                                    <?php

                                                    $missing_names =
                                                        trim(
                                                            (string) (
                                                                $recipe['missing_ingredient_names']
                                                                ?? ''
                                                            )
                                                        );

                                                    echo $missing_names !== ''
                                                        ? htmlspecialchars(
                                                            $missing_names
                                                        )
                                                        : 'Nothing — you have everything!';

                                                    ?>
                                                </p>

                                            </div>


                                        </div>

                                    </details>


                                    <div class="match-progress-track">

                                        <div
                                            class="match-progress-fill"
                                            style="width: <?php
                                                            echo
                                                            (int)
                                                            $recipe['match_percentage'];
                                                            ?>%;">
                                        </div>

                                    </div>


                                    <a
                                        href="recipe_details.php?id=<?php
                                                                    echo
                                                                    (int)
                                                                    $recipe['recipe_id'];
                                                                    ?>"
                                        class="cook-match-view-btn">

                                        View Recipe →

                                    </a>


                                </div>


                            </article>


                        <?php endforeach; ?>


                    </div>


                <?php else: ?>


                    <div class="cook-match-empty">

                        <div>
                            🥕
                        </div>

                        <h3>
                            No matching recipes yet
                        </h3>

                        <p>
                            Try selecting a few more
                            ingredients.
                        </p>

                    </div>


                <?php endif; ?>


            </div>

        </section>


    <?php else: ?>

        <!-- ======================================
         BEFORE SEARCH - EMPTY STATE
    ======================================= -->

        <section class="cook-match-before-search">

            <div class="cook-match-container">

                <div class="before-search-card">

                    <div class="before-search-icon">
                        🧺
                    </div>

                    <span class="before-search-label">
                        READY TO COOK?
                    </span>

                    <h2>
                        Choose Your Ingredients
                    </h2>

                    <p>
                        Select the ingredients you already have
                        and click <strong>Find Recipes</strong>.
                        FoodFusion will show the recipes that
                        match your kitchen best.
                    </p>

                </div>

            </div>

        </section>

    <?php endif; ?>

</main>


</main>


<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {


            const search =
                document.getElementById(
                    'ingredientSearch'
                );


            const choices =
                document.querySelectorAll(
                    '.ingredient-choice'
                );


            const checkboxes =
                document.querySelectorAll(
                    '.ingredient-choice input'
                );


            const countDisplay =
                document.getElementById(
                    'selectedIngredientCount'
                );


            /* SEARCH INGREDIENTS */

            if (search) {

                search.addEventListener(
                    'input',
                    function() {

                        const value =
                            search.value
                            .trim()
                            .toLowerCase();


                        choices.forEach(
                            function(choice) {

                                const name =
                                    choice.dataset.name;


                                choice.style.display =
                                    name.includes(
                                        value
                                    ) ?
                                    'flex' :
                                    'none';

                            }
                        );

                    }
                );

            }


            /* UPDATE SELECTED COUNT */

            function updateSelectedCount() {

                let count = 0;


                checkboxes.forEach(
                    function(checkbox) {

                        if (
                            checkbox.checked
                        ) {
                            count++;
                        }

                    }
                );


                if (countDisplay) {

                    countDisplay.textContent =
                        count + ' selected';
                }
            }


            checkboxes.forEach(
                function(checkbox) {

                    checkbox.addEventListener(
                        'change',
                        updateSelectedCount
                    );

                }
            );


            updateSelectedCount();

        }
    );
</script>


<?php
include 'includes/footer.php';
?>