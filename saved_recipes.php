<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';

// ==========================================
// LOGIN REQUIRED
// ==========================================

if (empty($_SESSION['user_id'])) {

    header('Location: index.php?login=required');
    exit;
}

$user_id = (int) $_SESSION['user_id'];
// ==========================================
// PAGINATION
// ==========================================

$shares_per_page = 6;

$current_page =
    isset($_GET['page'])
    ? (int) $_GET['page']
    : 1;

if ($current_page < 1) {
    $current_page = 1;
}


// ==========================================
// COUNT SAVED RECIPES
// ==========================================

$count_sql = "
    SELECT COUNT(*) AS total

    FROM saved_recipes sr

    INNER JOIN recipes r
        ON r.recipe_id = sr.recipe_id

    WHERE sr.user_id = ?
      AND r.status = 'published'
";

$count_stmt =
    mysqli_prepare(
        $conn,
        $count_sql
    );

mysqli_stmt_bind_param(
    $count_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute(
    $count_stmt
);

$count_result =
    mysqli_stmt_get_result(
        $count_stmt
    );

$total_shares = 0;

if ($count_result) {

    $count_row =
        mysqli_fetch_assoc(
            $count_result
        );

    $total_shares =
        (int) (
            $count_row['total']
            ?? 0
        );
}


$total_pages =
    max(
        1,
        (int) ceil(
            $total_shares
                / $shares_per_page
        )
    );


if ($current_page > $total_pages) {
    $current_page = $total_pages;
}


$offset =
    ($current_page - 1)
    * $shares_per_page;


// ==========================================
// GET SAVED RECIPES
// ==========================================

$share_sql = "
    SELECT

        sr.saved_id,
        sr.created_at AS saved_at,

        r.recipe_id,
        r.title,
        r.description,
        r.image_path,
        r.cuisine_type,
        r.cooking_difficulty,

        author.user_id AS author_id,
        author.first_name AS author_first_name,
        author.last_name AS author_last_name

    FROM saved_recipes sr

    INNER JOIN recipes r
        ON r.recipe_id = sr.recipe_id

    LEFT JOIN users author
        ON author.user_id = r.author_user_id

    WHERE sr.user_id = ?
      AND r.status = 'published'

    ORDER BY sr.created_at DESC

    LIMIT ?
    OFFSET ?
";


$share_stmt =
    mysqli_prepare(
        $conn,
        $share_sql
    );

mysqli_stmt_bind_param(
    $share_stmt,
    "iii",
    $user_id,
    $shares_per_page,
    $offset
);

mysqli_stmt_execute(
    $share_stmt
);

$share_result =
    mysqli_stmt_get_result(
        $share_stmt
    );


$shared_recipes = [];

if ($share_result) {

    while (
        $row =
        mysqli_fetch_assoc(
            $share_result
        )
    ) {

        $shared_recipes[] = $row;
    }
}


// ==========================================
// IMAGE PATH
// ==========================================

function sharedRecipeImagePath($path)
{
    $path = trim($path ?? '');

    if ($path === '') {
        return '';
    }


    if (
        preg_match(
            '#^https?://#i',
            $path
        )
    ) {
        return $path;
    }


    if (
        str_starts_with(
            $path,
            '/'
        )
    ) {
        return $path;
    }


    return '/'
        . ltrim(
            $path,
            '/'
        );
}


// ==========================================
// PAGE
// ==========================================

include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="shared-recipes-page">


    <!-- =====================================
         HERO
    ====================================== -->

    <section class="shared-recipes-hero">

        <div class="shared-recipes-hero-content">

            <span>
                Your Personal Collection
            </span>

            <h1>
                Saved
                <strong>Recipes</strong>
            </h1>

            <p>
                All recipes you save will appear here,
                making it easy to find and cook them again.
            </p>

        </div>

    </section>



    <!-- =====================================
         SHARED RECIPES
    ====================================== -->

    <section class="shared-recipes-section">

        <div class="shared-recipes-container">
            <?php if (
                isset($_GET['share']) &&
                $_GET['share'] === 'success'
            ): ?>

                <div
                    class="shared-success-message"
                    id="shareSuccessMessage"
                    role="alert">

                    <div class="shared-success-icon">
                        ✓
                    </div>

                    <div class="shared-success-text">

                        <strong>
                            Recipe shared successfully!
                        </strong>

                        <span>
                            Your shared recipe is now visible
                            in the FoodFusion community.
                        </span>

                    </div>

                    <button
                        type="button"
                        class="shared-success-close"
                        id="closeShareSuccess"
                        aria-label="Close success message">
                        ×
                    </button>

                </div>

            <?php endif; ?>


            <?php if (
                !empty($shared_recipes)
            ): ?>


                <div class="shared-recipes-grid">


                    <?php foreach (
                        $shared_recipes
                        as $shared
                    ): ?>


                        <?php

                        $sharer_name =
                            trim(
                                $shared['sharer_first_name']
                                    . ' '
                                    . $shared['sharer_last_name']
                            );


                        $author_name =
                            trim(
                                (
                                    $shared['author_first_name']
                                    ?? ''
                                )
                                    . ' '
                                    .
                                    (
                                        $shared['author_last_name']
                                        ?? ''
                                    )
                            );


                        if (
                            $author_name === ''
                        ) {

                            $author_name =
                                'FoodFusion';
                        }


                        $recipe_image =
                            sharedRecipeImagePath(
                                $shared['image_path']
                            );

                        ?>


                        <article class="shared-recipe-card">


                            <!-- IMAGE -->

                            <?php if (
                                $recipe_image !== ''
                            ): ?>

                                <a
                                    href="/recipe_details.php?id=<?php
                                                                    echo (int)
                                                                    $shared['recipe_id'];
                                                                    ?>"
                                    class="shared-recipe-image">

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $recipe_image
                                                );
                                                ?>"
                                        alt="<?php
                                                echo htmlspecialchars(
                                                    $shared['title']
                                                );
                                                ?>">

                                </a>


                            <?php else: ?>

                                <div
                                    class="shared-recipe-placeholder">
                                    🍝
                                </div>

                            <?php endif; ?>



                            <!-- BODY -->

                            <div class="shared-recipe-body">



                                <!-- ORIGINAL RECIPE -->

                                <span
                                    class="shared-original-label">
                                    Original Recipe
                                </span>


                                <h2>

                                    <a
                                        href="/recipe_details.php?id=<?php
                                                                        echo (int)
                                                                        $shared['recipe_id'];
                                                                        ?>">
                                        <?php
                                        echo htmlspecialchars(
                                            $shared['title']
                                        );
                                        ?>
                                    </a>

                                </h2>


                                <p class="shared-recipe-author">

                                    By

                                    <strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $author_name
                                        );
                                        ?>
                                    </strong>

                                </p>



                                <?php if (
                                    !empty($shared['description'])
                                ): ?>

                                    <p
                                        class="shared-recipe-description">
                                        <?php

                                        echo htmlspecialchars(
                                            mb_strimwidth(
                                                $shared['description'],
                                                0,
                                                150,
                                                '...'
                                            )
                                        );

                                        ?>
                                    </p>

                                <?php endif; ?>



                                <!-- META -->

                                <div
                                    class="shared-recipe-meta">

                                    <span>
                                        🍴
                                        <?php
                                        echo htmlspecialchars(
                                            $shared['cuisine_type']
                                        );
                                        ?>
                                    </span>

                                    <span>
                                        ⏱
                                        <?php
                                        echo htmlspecialchars(
                                            $shared['cooking_difficulty']
                                        );
                                        ?>
                                    </span>

                                </div>



                                <!-- DATE -->

                                <p class="shared-recipe-date">

                                    Saved on

                                    <?php

                                    echo date(
                                        'd M Y',
                                        strtotime(
                                            $shared['saved_at']
                                        )
                                    );

                                    ?>

                                </p>



                                <!-- BUTTON -->

                                <a
                                    href="/recipe_details.php?id=<?php
                                                                    echo (int)
                                                                    $shared['recipe_id'];
                                                                    ?>"
                                    class="shared-recipe-btn">
                                    View Recipe →
                                </a>


                            </div>

                        </article>


                    <?php endforeach; ?>


                </div>



                <!-- =================================
                     PAGINATION
                ================================== -->

                <?php if (
                    $total_pages > 1
                ): ?>

                    <nav
                        class="shared-pagination"
                        aria-label="Shared recipe pages">


                        <?php if (
                            $current_page > 1
                        ): ?>

                            <a
                                href="?page=<?php
                                            echo
                                            $current_page
                                                - 1;
                                            ?>">
                                ← Previous
                            </a>

                        <?php endif; ?>



                        <?php for (
                            $page = 1;
                            $page <= $total_pages;
                            $page++
                        ): ?>

                            <a
                                href="?page=<?php
                                            echo $page;
                                            ?>"
                                class="<?php
                                        echo
                                        $page
                                            === $current_page
                                            ? 'active'
                                            : '';
                                        ?>">
                                <?php
                                echo $page;
                                ?>
                            </a>

                        <?php endfor; ?>



                        <?php if (
                            $current_page
                            < $total_pages
                        ): ?>

                            <a
                                href="?page=<?php
                                            echo
                                            $current_page
                                                + 1;
                                            ?>">
                                Next →
                            </a>

                        <?php endif; ?>


                    </nav>

                <?php endif; ?>



            <?php else: ?>


                <!-- EMPTY STATE -->

                <div class="shared-recipes-empty">

                    <span>
                        🍽️
                    </span>

                    <h3>
                        No saved recipes yet
                    </h3>

                    <p>
                        Save recipes you like and they will appear here.
                    </p>


                    <div
                        class="shared-empty-actions">

                        <a
                            href="/recipes.php"
                            class="shared-recipe-btn">
                            Browse Recipes
                        </a>

                        <a
                            href="/community_cookbook.php"
                            class="shared-outline-btn">
                            Visit Community
                        </a>

                    </div>

                </div>


            <?php endif; ?>


        </div>

    </section>


</main>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const message =
                document.getElementById(
                    'shareSuccessMessage'
                );

            const closeButton =
                document.getElementById(
                    'closeShareSuccess'
                );


            if (
                message &&
                closeButton
            ) {

                closeButton.addEventListener(
                    'click',
                    function() {

                        message.style.display =
                            'none';
                    }
                );
            }

        }
    );
</script>

<?php
include 'includes/footer.php';
?>