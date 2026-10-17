<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

mysqli_report(
    MYSQLI_REPORT_ERROR |
        MYSQLI_REPORT_STRICT
);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';


// ==========================================
// SEARCH WORD
// ==========================================

$search_term =
    trim($_GET['q'] ?? '');

$results = [];

$exact_results = [];


// ==========================================
// ADD RESULT FUNCTION
// ==========================================

function add_search_result(
    &$results,
    &$exact_results,
    $search_term,
    $type,
    $title,
    $description,
    $url,
    $image = ''
) {

    $item = [

        'type' => $type,

        'title' => $title,

        'description' => $description,

        'url' => $url,

        'image' => $image

    ];


    $results[] = $item;


    // Exact title match
    if (
        mb_strtolower(trim($title))
        ===
        mb_strtolower(trim($search_term))
    ) {

        $exact_results[] = $item;
    }
}
function table_exists(
    $conn,
    $table_name
) {

    $sql = "
        SELECT COUNT(*) AS total
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = ?
    ";

    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );

    mysqli_stmt_bind_param(
        $stmt,
        "s",
        $table_name
    );

    mysqli_stmt_execute(
        $stmt
    );

    $result =
        mysqli_stmt_get_result(
            $stmt
        );

    $row =
        mysqli_fetch_assoc(
            $result
        );

    mysqli_stmt_close(
        $stmt
    );

    return (int)$row['total'] > 0;
}


// ==========================================
// SEARCH
// ==========================================

if ($search_term !== '') {

    $like_term =
        '%' . $search_term . '%';


    // ======================================
    // 1. RECIPES
    // ======================================

    $recipe_sql = "
    SELECT
        recipe_id,
        title,
        description,
        cuisine_type,
        cooking_difficulty,
        cooking_instructions,
        image_path

    FROM recipes

    WHERE status = 'published'

      AND (
            title LIKE ?
            OR description LIKE ?
            OR cuisine_type LIKE ?
            OR cooking_instructions LIKE ?
      )

    ORDER BY created_at DESC

    LIMIT 30
";


    $recipe_stmt =
        mysqli_prepare(
            $conn,
            $recipe_sql
        );


    mysqli_stmt_bind_param(
        $recipe_stmt,
        "ssss",
        $like_term,
        $like_term,
        $like_term,
        $like_term
    );


    mysqli_stmt_execute(
        $recipe_stmt
    );


    $recipe_result =
        mysqli_stmt_get_result(
            $recipe_stmt
        );


    while (
        $recipe =
        mysqli_fetch_assoc(
            $recipe_result
        )
    ) {

        add_search_result(

            $results,

            $exact_results,

            $search_term,

            'Recipe',

            $recipe['title'],

            $recipe['description'] ?? '',

            'recipe_details.php?id='
                . (int)$recipe['recipe_id'],

            $recipe['image_path'] ?? ''

        );
    }


    mysqli_stmt_close(
        $recipe_stmt
    );


    // ======================================
    // 2. COMMUNITY POSTS
    // ======================================

    $post_sql = "
        SELECT
            post_id,
            title,
            content,
            image_path
        FROM community_posts
        WHERE status = 'published'
          AND (
                title LIKE ?
                OR content LIKE ?
                OR cooking_tip LIKE ?
          )
        ORDER BY created_at DESC
        LIMIT 30
    ";


    $post_stmt =
        mysqli_prepare(
            $conn,
            $post_sql
        );


    mysqli_stmt_bind_param(
        $post_stmt,
        "sss",
        $like_term,
        $like_term,
        $like_term
    );


    mysqli_stmt_execute(
        $post_stmt
    );


    $post_result =
        mysqli_stmt_get_result(
            $post_stmt
        );


    while (
        $post =
        mysqli_fetch_assoc(
            $post_result
        )
    ) {

        add_search_result(

            $results,

            $exact_results,

            $search_term,

            'Community Post',

            $post['title'],

            $post['content'] ?? '',

            'community_cookbook.php#post-'
                . (int)$post['post_id'],

            $post['image_path'] ?? ''

        );
    }


    mysqli_stmt_close(
        $post_stmt
    );
// ======================================
// 3. USER PROFILES
// ======================================

$user_sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        profile_image,
        bio,
        country,
        cooking_level
    FROM users
    WHERE is_active = 1
      AND (
            first_name LIKE ?
            OR last_name LIKE ?
            OR CONCAT(first_name, ' ', last_name) LIKE ?
            OR country LIKE ?
            OR cooking_level LIKE ?
      )
    ORDER BY first_name ASC, last_name ASC
    LIMIT 20
";


$user_stmt =
    mysqli_prepare(
        $conn,
        $user_sql
    );


mysqli_stmt_bind_param(
    $user_stmt,
    "sssss",
    $like_term,
    $like_term,
    $like_term,
    $like_term,
    $like_term
);


mysqli_stmt_execute(
    $user_stmt
);


$user_result =
    mysqli_stmt_get_result(
        $user_stmt
    );


while (
    $user =
    mysqli_fetch_assoc(
        $user_result
    )
) {

    $full_name =
        trim(
            $user['first_name']
            . ' '
            . $user['last_name']
        );


    $profile_description = '';

    if (!empty($user['bio'])) {

        $profile_description =
            $user['bio'];

    } elseif (!empty($user['country'])) {

        $profile_description =
            'FoodFusion member from '
            . $user['country'];

    } else {

        $profile_description =
            'FoodFusion community member';

    }


    add_search_result(

        $results,

        $exact_results,

        $search_term,

        'User Profile',

        $full_name,

        $profile_description,

        'user/profile.php?id='
            . (int)$user['user_id'],

        $user['profile_image'] ?? ''

    );

}


mysqli_stmt_close(
    $user_stmt
);

    // ======================================
    // 4. LEARNING / EDUCATIONAL RESOURCES
    // ======================================

    if (
        table_exists(
            $conn,
            'learning_media'
        )
        &&
        table_exists(
            $conn,
            'learning_media_type'
        )
    ) {

        $media_sql = "
        SELECT
            lm.media_id,
            lm.title,
            lm.description,
            lmt.type_name

        FROM learning_media lm

        INNER JOIN learning_media_type lmt
            ON lmt.media_type_id =
               lm.media_type_id

        WHERE
            lm.title LIKE ?
            OR lm.description LIKE ?
            OR lmt.type_name LIKE ?

        ORDER BY lm.created_at DESC

        LIMIT 30
    ";


        $media_stmt =
            mysqli_prepare(
                $conn,
                $media_sql
            );


        mysqli_stmt_bind_param(
            $media_stmt,
            "sss",
            $like_term,
            $like_term,
            $like_term
        );


        mysqli_stmt_execute(
            $media_stmt
        );


        $media_result =
            mysqli_stmt_get_result(
                $media_stmt
            );


        while (
            $media =
            mysqli_fetch_assoc(
                $media_result
            )
        ) {

            add_search_result(

                $results,

                $exact_results,

                $search_term,

                'Learning Resource',

                $media['title'],

                $media['description'] ?? '',

                'educational_resources.php'

            );
        }


        mysqli_stmt_close(
            $media_stmt
        );
    }


    // ======================================
    // 5. KITCHEN HACKS
    // ======================================

    if (
        table_exists(
            $conn,
            'kitchen_hacks'
        )
    ) {

        $hack_sql = "
        SELECT
            hack_id,
            title,
            hack_text,
            image_path

        FROM kitchen_hacks

        WHERE status IN (
            'approved',
            'published'
        )

          AND (
                title LIKE ?
                OR hack_text LIKE ?
          )

        ORDER BY created_at DESC

        LIMIT 20
    ";


        $hack_stmt =
            mysqli_prepare(
                $conn,
                $hack_sql
            );


        mysqli_stmt_bind_param(
            $hack_stmt,
            "ss",
            $like_term,
            $like_term
        );


        mysqli_stmt_execute(
            $hack_stmt
        );


        $hack_result =
            mysqli_stmt_get_result(
                $hack_stmt
            );


        while (
            $hack =
            mysqli_fetch_assoc(
                $hack_result
            )
        ) {

            add_search_result(

                $results,

                $exact_results,

                $search_term,

                'Kitchen Hack',

                $hack['title'],

                $hack['hack_text'] ?? '',

                'culinary_resources.php',

                $hack['image_path'] ?? ''

            );
        }


        mysqli_stmt_close(
            $hack_stmt
        );
    }


    // ======================================
    // 6. UPCOMING EVENTS
    // ======================================

    if (
        table_exists(
            $conn,
            'cooking_events'
        )
    ) {

        $event_sql = "
        SELECT
            event_id,
            title,
            description,
            location,
            image_path

        FROM cooking_events

        WHERE
            title LIKE ?
            OR description LIKE ?
            OR location LIKE ?

        ORDER BY event_date ASC

        LIMIT 20
    ";


        $event_stmt =
            mysqli_prepare(
                $conn,
                $event_sql
            );


        mysqli_stmt_bind_param(
            $event_stmt,
            "sss",
            $like_term,
            $like_term,
            $like_term
        );


        mysqli_stmt_execute(
            $event_stmt
        );


        $event_result =
            mysqli_stmt_get_result(
                $event_stmt
            );


        while (
            $event =
            mysqli_fetch_assoc(
                $event_result
            )
        ) {

            add_search_result(

                $results,

                $exact_results,

                $search_term,

                'Event',

                $event['title'],

                $event['description'] ?? '',

                'upcoming-events.php#event-'
                    . (int)$event['event_id'],

                $event['image_path'] ?? ''

            );
        }


        mysqli_stmt_close(
            $event_stmt
        );
    }

    if (count($results) === 0) {

        // WEBSITE PAGES search code here

    }
    // ======================================
    // 7. WEBSITE PAGES
    // ======================================

    $pages = [

        [
            'title' => 'Home',
            'description' =>
            'FoodFusion home page with featured recipes, culinary trends and upcoming events.',
            'keywords' =>
            'home featured recipes culinary trends upcoming events',
            'url' =>
            'index.php'
        ],

        [
            'title' => 'Recipes',
            'description' =>
            'Browse FoodFusion recipes, categories and cooking ideas.',
            'keywords' =>
            'recipe recipes appetizer main course soup pasta pizza dessert cooking',
            'url' =>
            'recipes.php'
        ],

        [
            'title' => 'Community Cookbook',
            'description' =>
            'Recipes, cooking tips and culinary experiences shared by FoodFusion members.',
            'keywords' =>
            'community cookbook post posts members cooking tips culinary experience',
            'url' =>
            'community_cookbook.php'
        ],

        [
            'title' => 'Culinary Resources',
            'description' =>
            'Recipe cards, tutorials, cooking videos and kitchen hacks.',
            'keywords' =>
            'culinary resources recipe cards tutorial video kitchen hacks',
            'url' =>
            'culinary_resources.php'
        ],

        [
            'title' => 'Educational Resources',
            'description' =>
            'Educational guides, infographics and cooking learning resources.',
            'keywords' =>
            'education educational guide pdf infographic learning video',
            'url' =>
            'educational_resources.php'
        ],

        [
            'title' => 'Upcoming Events',
            'description' =>
            'FoodFusion cooking events and activities.',
            'keywords' =>
            'event events upcoming cooking workshop activity',
            'url' =>
            'upcoming-events.php'
        ],

        [
            'title' => 'About Us',
            'description' =>
            'Learn about FoodFusion, its mission and values.',
            'keywords' =>
            'about mission values philosophy foodfusion',
            'url' =>
            'about.php'
        ],

        [
            'title' => 'Contact',
            'description' =>
            'Contact FoodFusion for enquiries, recipe requests and feedback.',
            'keywords' =>
            'contact enquiry feedback request email',
            'url' =>
            'contact.php'
        ]

    ];


    foreach ($pages as $page) {

        $page_text =
            mb_strtolower(
                $page['title']
                    . ' '
                    . $page['description']
                    . ' '
                    . $page['keywords']
            );


        if (
            mb_stripos(
                $page_text,
                $search_term
            ) !== false
        ) {

            add_search_result(

                $results,

                $exact_results,

                $search_term,

                'Page',

                $page['title'],

                $page['description'],

                $page['url']

            );
        }
    }


    // ======================================
    // HYBRID REDIRECT
    // ======================================

    /*
        Exact title result ONE only
        => go directly there.
    */

    if (
        count($exact_results) === 1
    ) {

        header(
            'Location: '
                . $exact_results[0]['url']
        );

        exit;
    }


    /*
        No exact match but only ONE
        overall result
        => go directly there.
    */

    if (
        count($exact_results) === 0
        &&
        count($results) === 1
    ) {

        header(
            'Location: '
                . $results[0]['url']
        );

        exit;
    }
}


// ==========================================
// SEARCH RESULT PAGE
// ==========================================

$pageTitle =
    'Search | FoodFusion';

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main class="global-search-page">


    <section class="global-search-hero">

        <div class="global-search-container">

            <span class="global-search-label">
                FOODFUSION SEARCH
            </span>

            <h1>
                Search FoodFusion
            </h1>


            <form
                action="search.php"
                method="GET"
                class="global-search-form">

                <input
                    type="search"
                    name="q"
                    value="<?php
                            echo htmlspecialchars(
                                $search_term
                            );
                            ?>"
                    placeholder="Search recipes, posts, resources..."
                    required>

                <button type="submit">
                    Search
                </button>

            </form>

        </div>

    </section>


    <section class="global-search-results">

        <div class="global-search-container">


            <?php if ($search_term === ''): ?>


                <div class="search-empty">

                    <h2>
                        Search FoodFusion
                    </h2>

                    <p>
                        Find recipes, community posts,
                        resources and events.
                    </p>

                </div>


            <?php elseif (
                count($results) > 0
            ): ?>


                <div class="search-result-heading">

                    <div>

                        <span>
                            SEARCH RESULTS
                        </span>

                        <h2>

                            Results for
                            “<?php
                                echo htmlspecialchars(
                                    $search_term
                                );
                                ?>”

                        </h2>

                    </div>


                    <strong>

                        <?php
                        echo count($results);
                        ?>

                        results

                    </strong>

                </div>


                <div class="global-search-grid">


                    <?php foreach (
                        $results as $result
                    ): ?>


                        <article
                            class="global-search-card">


                            <?php if (
                                !empty($result['image'])
                            ): ?>


                                <a
                                    href="<?php
                                            echo htmlspecialchars(
                                                $result['url']
                                            );
                                            ?>"
                                    class="search-result-image">

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $result['image']
                                                );
                                                ?>"
                                        alt="<?php
                                                echo htmlspecialchars(
                                                    $result['title']
                                                );
                                                ?>">

                                </a>


                            <?php endif; ?>


                            <div class="search-result-body">


                                <span
                                    class="search-result-type">

                                    <?php
                                    echo htmlspecialchars(
                                        $result['type']
                                    );
                                    ?>

                                </span>


                                <h3>

                                    <a
                                        href="<?php
                                                echo htmlspecialchars(
                                                    $result['url']
                                                );
                                                ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $result['title']
                                        );
                                        ?>

                                    </a>

                                </h3>


                                <p>

                                    <?php

                                    echo htmlspecialchars(

                                        mb_strimwidth(

                                            (string)
                                            $result['description'],

                                            0,

                                            180,

                                            '...'

                                        )

                                    );

                                    ?>

                                </p>


                                <a
                                    href="<?php
                                            echo htmlspecialchars(
                                                $result['url']
                                            );
                                            ?>"
                                    class="search-open-link">

                                    View Result →

                                </a>


                            </div>

                        </article>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <div class="search-empty">

                    <h2>
                        No results found
                    </h2>

                    <p>

                        No content matched
                        “<?php
                            echo htmlspecialchars(
                                $search_term
                            );
                            ?>”.

                    </p>

                    <a
                        href="recipes.php"
                        class="search-browse-btn">

                        Browse Recipes

                    </a>

                </div>


            <?php endif; ?>


        </div>

    </section>

</main>


<?php

include 'includes/footer.php';

?>