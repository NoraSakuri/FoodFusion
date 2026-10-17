<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

// ==========================================
// WHICH USER PROFILE?
// ==========================================

$profile_user_id = 0;

if (
    isset($_GET['id']) &&
    filter_var($_GET['id'], FILTER_VALIDATE_INT)
) {

    // Someone else's public profile
    $profile_user_id = (int) $_GET['id'];
} elseif (isset($_SESSION['user_id'])) {

    // Own profile
    $profile_user_id = (int) $_SESSION['user_id'];
} else {

    header("Location: ../index.php?login=required");
    exit;
}


// ==========================================
// IS THIS MY OWN PROFILE?
// ==========================================

$is_own_profile =
    isset($_SESSION['user_id']) &&
    (int) $_SESSION['user_id'] === $profile_user_id;


// ==========================================
// LOAD USER
// ==========================================

$user_sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        profile_image,
        bio,
        country,
        cooking_level,
        created_at

    FROM users

    WHERE user_id = ?
      AND is_active = 1

    LIMIT 1
";

$user_stmt = mysqli_prepare(
    $conn,
    $user_sql
);

mysqli_stmt_bind_param(
    $user_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $user_stmt
);

$user_result =
    mysqli_stmt_get_result(
        $user_stmt
    );

$profile_user =
    mysqli_fetch_assoc(
        $user_result
    );

mysqli_stmt_close(
    $user_stmt
);

if (!$profile_user) {

    header(
        "Location: ../community_cookbook.php?profile=not_found"
    );

    exit;
}
// ==========================================
// FOLLOW INFORMATION
// ==========================================

$is_following = false;

$follower_count = 0;

$following_count = 0;


// ==========================================
// AM I FOLLOWING THIS USER?
// ==========================================

if (
    isset($_SESSION['user_id']) &&
    !$is_own_profile
) {

    $follow_check_sql = "
        SELECT follower_id
        FROM user_follows
        WHERE follower_id = ?
          AND following_id = ?
        LIMIT 1
    ";

    $follow_check_stmt =
        mysqli_prepare(
            $conn,
            $follow_check_sql
        );

    $logged_user_id =
        (int) $_SESSION['user_id'];

    mysqli_stmt_bind_param(
        $follow_check_stmt,
        "ii",
        $logged_user_id,
        $profile_user_id
    );

    mysqli_stmt_execute(
        $follow_check_stmt
    );

    $follow_check_result =
        mysqli_stmt_get_result(
            $follow_check_stmt
        );

    $is_following =
        mysqli_num_rows(
            $follow_check_result
        ) > 0;

    mysqli_stmt_close(
        $follow_check_stmt
    );
}


// ==========================================
// FOLLOWER COUNT
// ==========================================

$follower_sql = "
    SELECT COUNT(*) AS total
    FROM user_follows
    WHERE following_id = ?
";

$follower_stmt =
    mysqli_prepare(
        $conn,
        $follower_sql
    );

mysqli_stmt_bind_param(
    $follower_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $follower_stmt
);

$follower_result =
    mysqli_stmt_get_result(
        $follower_stmt
    );

$follower_row =
    mysqli_fetch_assoc(
        $follower_result
    );

$follower_count =
    (int) $follower_row['total'];

mysqli_stmt_close(
    $follower_stmt
);


// ==========================================
// FOLLOWING COUNT
// ==========================================

$following_sql = "
    SELECT COUNT(*) AS total
    FROM user_follows
    WHERE follower_id = ?
";

$following_stmt =
    mysqli_prepare(
        $conn,
        $following_sql
    );

mysqli_stmt_bind_param(
    $following_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $following_stmt
);

$following_result =
    mysqli_stmt_get_result(
        $following_stmt
    );

$following_row =
    mysqli_fetch_assoc(
        $following_result
    );

$following_count =
    (int) $following_row['total'];

mysqli_stmt_close(
    $following_stmt
);
// ==========================================
// FOLLOWERS LIST
// ==========================================

$followers = [];

$followers_sql = "
    SELECT
        u.user_id,
        u.first_name,
        u.last_name,
        u.profile_image,
        u.country,
        u.cooking_level
    FROM user_follows uf
    INNER JOIN users u
        ON u.user_id = uf.follower_id
    WHERE uf.following_id = ?
      AND u.is_active = 1
    ORDER BY u.first_name, u.last_name
";

$followers_stmt =
    mysqli_prepare($conn, $followers_sql);

mysqli_stmt_bind_param(
    $followers_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute($followers_stmt);

$followers_result =
    mysqli_stmt_get_result($followers_stmt);

while ($row = mysqli_fetch_assoc($followers_result)) {
    $followers[] = $row;
}

mysqli_stmt_close($followers_stmt);


// ==========================================
// FOLLOWING LIST
// ==========================================

$following_users = [];

$following_list_sql = "
    SELECT
        u.user_id,
        u.first_name,
        u.last_name,
        u.profile_image,
        u.country,
        u.cooking_level
    FROM user_follows uf
    INNER JOIN users u
        ON u.user_id = uf.following_id
    WHERE uf.follower_id = ?
      AND u.is_active = 1
    ORDER BY u.first_name, u.last_name
";

$following_list_stmt =
    mysqli_prepare(
        $conn,
        $following_list_sql
    );

mysqli_stmt_bind_param(
    $following_list_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $following_list_stmt
);

$following_list_result =
    mysqli_stmt_get_result(
        $following_list_stmt
    );

while (
    $row =
    mysqli_fetch_assoc(
        $following_list_result
    )
) {
    $following_users[] = $row;
}

mysqli_stmt_close(
    $following_list_stmt
);
// ==========================================
// LOAD USER COMMUNITY POSTS
// ==========================================

$post_sql = "
    SELECT
        cp.post_id,
        cp.post_type,
        cp.related_recipe_id,
        cp.title,
        cp.content,
        cp.image_path,
        cp.cooking_tip,
        cp.created_at,

        (
            SELECT COUNT(*)
            FROM post_likes pl
            WHERE pl.post_id = cp.post_id
        ) AS total_likes,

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

    WHERE cp.user_id = ?
      AND cp.status = 'published'

    ORDER BY cp.created_at DESC
";

$post_stmt = mysqli_prepare(
    $conn,
    $post_sql
);

mysqli_stmt_bind_param(
    $post_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $post_stmt
);

$post_result =
    mysqli_stmt_get_result(
        $post_stmt
    );
mysqli_stmt_close(
    $post_stmt
);

// ==========================================
// POST COUNT
// ==========================================

$total_posts =
    mysqli_num_rows(
        $post_result
    );
// ==========================================
// ACHIEVEMENT BADGES
// ==========================================


// ------------------------------------------
// RECIPE POSTS COUNT
// ------------------------------------------

$badge_recipe_posts = 0;

$badge_recipe_sql = "
    SELECT COUNT(*) AS total
    FROM community_posts
    WHERE user_id = ?
      AND post_type = 'recipe'
      AND status = 'published'
";

$badge_recipe_stmt =
    mysqli_prepare(
        $conn,
        $badge_recipe_sql
    );

if ($badge_recipe_stmt) {

    mysqli_stmt_bind_param(
        $badge_recipe_stmt,
        "i",
        $profile_user_id
    );

    mysqli_stmt_execute(
        $badge_recipe_stmt
    );

    $badge_recipe_result =
        mysqli_stmt_get_result(
            $badge_recipe_stmt
        );

    $badge_recipe_row =
        mysqli_fetch_assoc(
            $badge_recipe_result
        );

    $badge_recipe_posts =
        (int) (
            $badge_recipe_row['total']
            ?? 0
        );

    mysqli_stmt_close(
        $badge_recipe_stmt
    );
}


// ------------------------------------------
// SAVED RECIPES COUNT
// ------------------------------------------

$badge_saved_count = 0;

$badge_saved_sql = "
    SELECT COUNT(*) AS total
    FROM saved_recipes
    WHERE user_id = ?
";

$badge_saved_stmt =
    mysqli_prepare(
        $conn,
        $badge_saved_sql
    );

if ($badge_saved_stmt) {

    mysqli_stmt_bind_param(
        $badge_saved_stmt,
        "i",
        $profile_user_id
    );

    mysqli_stmt_execute(
        $badge_saved_stmt
    );

    $badge_saved_result =
        mysqli_stmt_get_result(
            $badge_saved_stmt
        );

    $badge_saved_row =
        mysqli_fetch_assoc(
            $badge_saved_result
        );

    $badge_saved_count =
        (int) (
            $badge_saved_row['total']
            ?? 0
        );

    mysqli_stmt_close(
        $badge_saved_stmt
    );
}


// ------------------------------------------
// FOLLOWERS COUNT
// ------------------------------------------

$badge_followers_count = 0;

$badge_followers_sql = "
    SELECT COUNT(*) AS total
    FROM user_follows
    WHERE following_id = ?
";

$badge_followers_stmt =
    mysqli_prepare(
        $conn,
        $badge_followers_sql
    );

if ($badge_followers_stmt) {

    mysqli_stmt_bind_param(
        $badge_followers_stmt,
        "i",
        $profile_user_id
    );

    mysqli_stmt_execute(
        $badge_followers_stmt
    );

    $badge_followers_result =
        mysqli_stmt_get_result(
            $badge_followers_stmt
        );

    $badge_followers_row =
        mysqli_fetch_assoc(
            $badge_followers_result
        );

    $badge_followers_count =
        (int) (
            $badge_followers_row['total']
            ?? 0
        );

    mysqli_stmt_close(
        $badge_followers_stmt
    );
}


// ------------------------------------------
// BADGE DEFINITIONS
// ------------------------------------------

$achievement_badges = [

    [
        'icon' => '🌱',

        'name' =>
        'First Post',

        'description' =>
        'Publish your first community post.',

        'current' =>
        (int) $total_posts,

        'target' =>
        1
    ],

    [
        'icon' => '👨‍🍳',

        'name' =>
        'Recipe Creator',

        'description' =>
        'Share 3 recipes with the community.',

        'current' =>
        $badge_recipe_posts,

        'target' =>
        3
    ],

    [
        'icon' => '🔖',

        'name' =>
        'Recipe Collector',

        'description' =>
        'Save 5 recipes to your collection.',

        'current' =>
        $badge_saved_count,

        'target' =>
        5
    ],

    [
        'icon' => '⭐',

        'name' =>
        'Community Star',

        'description' =>
        'Reach 5 followers.',

        'current' =>
        $badge_followers_count,

        'target' =>
        5
    ]

];


// Calculate unlock + progress

foreach (
    $achievement_badges
    as $key => $badge
) {

    $current =
        (int) $badge['current'];

    $target =
        (int) $badge['target'];


    $achievement_badges[$key]['unlocked'] =
        $current >= $target;


    $achievement_badges[$key]['progress'] =
        $target > 0
        ? min(
            100,
            round(
                (
                    $current
                    /
                    $target
                )
                    * 100
            )
        )
        : 0;
}
// ==========================================
// LOAD USER RECIPES
// ==========================================

$recipe_sql = "
    SELECT
        r.recipe_id,
        r.title,
        r.description,
        r.cuisine_type,
        r.cooking_difficulty,
        r.image_path,
        r.created_at,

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

    WHERE r.author_user_id = ?
      AND r.status = 'published'

    ORDER BY r.created_at DESC
";
// ==========================================
// LOAD USER SAVED RECIPES
// ==========================================

$saved_recipe_sql = "
    SELECT

        sr.saved_id,
        sr.created_at AS saved_at,

        r.recipe_id,
        r.title,
        r.description,
        r.cuisine_type,
        r.cooking_difficulty,
        r.image_path,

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

    FROM saved_recipes sr

    INNER JOIN recipes r
        ON r.recipe_id = sr.recipe_id

    WHERE sr.user_id = ?
      AND r.status = 'published'

    ORDER BY sr.created_at DESC
";


$saved_recipe_stmt =
    mysqli_prepare(
        $conn,
        $saved_recipe_sql
    );


mysqli_stmt_bind_param(
    $saved_recipe_stmt,
    "i",
    $profile_user_id
);


mysqli_stmt_execute(
    $saved_recipe_stmt
);


$saved_recipe_result =
    mysqli_stmt_get_result(
        $saved_recipe_stmt
    );


$total_saved_recipes =
    mysqli_num_rows(
        $saved_recipe_result
    );

$recipe_stmt = mysqli_prepare(
    $conn,
    $recipe_sql
);

mysqli_stmt_bind_param(
    $recipe_stmt,
    "i",
    $profile_user_id
);

mysqli_stmt_execute(
    $recipe_stmt
);

$recipe_result =
    mysqli_stmt_get_result(
        $recipe_stmt
    );

$total_recipes =
    mysqli_num_rows(
        $recipe_result
    );

include '../includes/header.php';
include '../includes/navbar.php';

?>

<main class="public-profile-page">

    <?php if (
        isset($_GET['update']) &&
        $_GET['update'] === 'success'
    ): ?>

        <div class="profile-update-success">
            ✓ Your profile was updated successfully.
        </div>

    <?php endif; ?>

    <!-- =====================================
         PROFILE HEADER
    ====================================== -->

    <section class="public-profile-hero">

        <div class="public-profile-container">

            <div class="public-profile-card">

                <div class="public-profile-avatar-wrapper">

                    <?php if (
                        !empty($profile_user['profile_image'])
                    ): ?>

                        <img
                            src="../<?php
                                    echo htmlspecialchars(
                                        $profile_user['profile_image']
                                    );
                                    ?>"
                            alt="Profile"
                            class="public-profile-avatar">

                    <?php else: ?>

                        <div class="public-profile-placeholder">

                            <?php

                            echo strtoupper(
                                substr(
                                    $profile_user['first_name'],
                                    0,
                                    1
                                )
                            );

                            ?>

                        </div>

                    <?php endif; ?>

                </div>


                <div class="public-profile-main-info">

                    <span class="profile-community-label">
                        FOODFUSION COMMUNITY
                    </span>

                    <h1>
                        <?php

                        echo htmlspecialchars(
                            $profile_user['first_name']
                                . ' '
                                . $profile_user['last_name']
                        );

                        ?>
                    </h1>


                    <div class="public-profile-meta">

                        <?php if (
                            !empty($profile_user['country'])
                        ): ?>

                            <span>
                                📍
                                <?php
                                echo htmlspecialchars(
                                    $profile_user['country']
                                );
                                ?>
                            </span>

                        <?php endif; ?>


                        <?php if (
                            !empty($profile_user['cooking_level'])
                        ): ?>

                            <span>
                                👨‍🍳
                                <?php
                                echo htmlspecialchars(
                                    $profile_user['cooking_level']
                                );
                                ?>
                                Cook
                            </span>

                        <?php endif; ?>


                        <span>
                            📅 Joined
                            <?php

                            echo date(
                                'M Y',
                                strtotime(
                                    $profile_user['created_at']
                                )
                            );

                            ?>
                        </span>

                    </div>


                    <?php if (
                        !empty($profile_user['bio'])
                    ): ?>

                        <p class="public-profile-bio">

                            <?php

                            echo nl2br(
                                htmlspecialchars(
                                    $profile_user['bio']
                                )
                            );

                            ?>

                        </p>

                    <?php else: ?>

                        <p class="public-profile-bio profile-empty-bio">
                            This member has not added a bio yet.
                        </p>

                    <?php endif; ?>


                    <?php if ($is_own_profile): ?>

                        <div class="profile-owner-actions">

                            <a
                                href="edit_profile.php"
                                class="profile-edit-btn">

                                ✎ Edit Profile

                            </a>


                            <a
                                href="../community_cookbook.php"
                                class="profile-post-btn">

                                + Create Post

                            </a>

                        </div>


                    <?php elseif (!empty($_SESSION['user_id'])): ?>


                        <div class="profile-follow-actions">

                            <form
                                action="../actions/follow_user.php"
                                method="POST"
                                class="profile-follow-form">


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
                                    name="target_user_id"
                                    value="<?php
                                            echo (int)$profile_user_id;
                                            ?>">


                                <input
                                    type="hidden"
                                    name="follow_action"
                                    value="<?php
                                            echo $is_following
                                                ? 'unfollow'
                                                : 'follow';
                                            ?>">


                                <button
                                    type="submit"
                                    class="profile-follow-btn <?php
                                                                echo $is_following
                                                                    ? 'following'
                                                                    : '';
                                                                ?>">

                                    <?php if ($is_following): ?>

                                        ✓ Following

                                    <?php else: ?>

                                        + Follow

                                    <?php endif; ?>

                                </button>

                            </form>

                        </div>


                    <?php else: ?>


                        <div class="profile-follow-actions">

                            <a
                                href="../index.php?login=required"
                                class="profile-follow-btn">

                                + Follow

                            </a>

                        </div>


                    <?php endif; ?>

                </div>


                <div class="public-profile-stats">

                    <a
                        href="#myRecipes"
                        class="public-profile-stat profile-stat-link">

                        <strong>
                            <?php echo (int)$total_recipes; ?>
                        </strong>

                        <span>
                            Recipes
                        </span>

                    </a>


                    <a
                        href="#myPosts"
                        class="public-profile-stat profile-stat-link">

                        <strong>
                            <?php echo (int)$total_posts; ?>
                        </strong>

                        <span>
                            Posts
                        </span>

                    </a>

                    <a
                        href="#savedRecipes"
                        class="public-profile-stat profile-stat-link">

                        <strong>
                            <?php
                            echo (int)$total_saved_recipes;
                            ?>
                        </strong>

                        <span>
                            Saved
                        </span>

                    </a>
                    <button
                        type="button"
                        class="public-profile-stat profile-follow-stat"
                        data-follow-panel="followersPanel">

                        <strong>
                            <?php
                            echo (int)$follower_count;
                            ?>
                        </strong>

                        <span>
                            Followers
                        </span>

                    </button>


                    <button
                        type="button"
                        class="public-profile-stat profile-follow-stat"
                        data-follow-panel="followingPanel">

                        <strong>
                            <?php
                            echo (int)$following_count;
                            ?>
                        </strong>

                        <span>
                            Following
                        </span>

                    </button>

                </div>
                <!-- =========================================
     FOLLOWERS DROPDOWN
========================================== -->

                <div
                    class="profile-follow-dropdown"
                    id="followersPanel">

                    <div class="profile-follow-dropdown-head">

                        <div>
                            <span>COMMUNITY</span>
                            <h3>Followers</h3>
                        </div>

                        <button
                            type="button"
                            class="profile-follow-close"
                            aria-label="Close">
                            ×
                        </button>

                    </div>


                    <div class="profile-follow-list">

                        <?php if (!empty($followers)): ?>

                            <?php foreach ($followers as $person): ?>

                                <a
                                    href="profile.php?id=<?php
                                                            echo (int)$person['user_id'];
                                                            ?>"
                                    class="profile-follow-user">

                                    <div class="profile-follow-avatar">

                                        <?php if (
                                            !empty($person['profile_image'])
                                        ): ?>

                                            <img
                                                src="../<?php
                                                        echo htmlspecialchars(
                                                            $person['profile_image']
                                                        );
                                                        ?>"
                                                alt="<?php
                                                        echo htmlspecialchars(
                                                            $person['first_name']
                                                        );
                                                        ?>">

                                        <?php else: ?>

                                            <span>
                                                <?php
                                                echo htmlspecialchars(
                                                    strtoupper(
                                                        substr(
                                                            $person['first_name'],
                                                            0,
                                                            1
                                                        )
                                                    )
                                                );
                                                ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <div class="profile-follow-user-info">

                                        <strong>
                                            <?php
                                            echo htmlspecialchars(
                                                $person['first_name']
                                                    . ' '
                                                    . $person['last_name']
                                            );
                                            ?>
                                        </strong>

                                        <small>
                                            <?php
                                            echo htmlspecialchars(
                                                $person['country']
                                                    ?: 'FoodFusion Member'
                                            );
                                            ?>
                                        </small>

                                    </div>

                                    <span class="profile-follow-arrow">
                                        →
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="profile-follow-empty">
                                <span>👥</span>
                                <strong>No followers yet</strong>
                                <p>Followers will appear here.</p>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- =========================================
     FOLLOWING DROPDOWN
========================================== -->

                <div
                    class="profile-follow-dropdown"
                    id="followingPanel">

                    <div class="profile-follow-dropdown-head">

                        <div>
                            <span>COMMUNITY</span>
                            <h3>Following</h3>
                        </div>

                        <button
                            type="button"
                            class="profile-follow-close"
                            aria-label="Close">
                            ×
                        </button>

                    </div>


                    <div class="profile-follow-list">

                        <?php if (!empty($following_users)): ?>

                            <?php foreach (
                                $following_users
                                as $person
                            ): ?>

                                <a
                                    href="profile.php?id=<?php
                                                            echo (int)$person['user_id'];
                                                            ?>"
                                    class="profile-follow-user">

                                    <div class="profile-follow-avatar">

                                        <?php if (
                                            !empty($person['profile_image'])
                                        ): ?>

                                            <img
                                                src="../<?php
                                                        echo htmlspecialchars(
                                                            $person['profile_image']
                                                        );
                                                        ?>"
                                                alt="<?php
                                                        echo htmlspecialchars(
                                                            $person['first_name']
                                                        );
                                                        ?>">

                                        <?php else: ?>

                                            <span>
                                                <?php
                                                echo htmlspecialchars(
                                                    strtoupper(
                                                        substr(
                                                            $person['first_name'],
                                                            0,
                                                            1
                                                        )
                                                    )
                                                );
                                                ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                    <div class="profile-follow-user-info">

                                        <strong>
                                            <?php
                                            echo htmlspecialchars(
                                                $person['first_name']
                                                    . ' '
                                                    . $person['last_name']
                                            );
                                            ?>
                                        </strong>

                                        <small>
                                            <?php
                                            echo htmlspecialchars(
                                                $person['cooking_level']
                                                    ? $person['cooking_level'] . ' Cook'
                                                    : 'FoodFusion Member'
                                            );
                                            ?>
                                        </small>

                                    </div>


                                    <span class="profile-follow-arrow">
                                        →
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="profile-follow-empty">
                                <span>👨‍🍳</span>
                                <strong>Not following anyone yet</strong>
                                <p>People you follow will appear here.</p>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </section>
    <!-- =====================================
     USER RECIPES
====================================== -->

    <section class="profile-recipes-section" id="myRecipes">

        <div class="public-profile-container">

            <div class="profile-section-heading">

                <div>

                    <span>
                        RECIPE COLLECTION
                    </span>

                    <h2>
                        <?php
                        if ($is_own_profile) {
                            echo 'My Recipes';
                        } else {
                            echo htmlspecialchars(
                                $profile_user['first_name']
                            ) . "'s Recipes";
                        }
                        ?>
                    </h2>

                </div>

                <div class="profile-post-count">
                    <?php echo (int)$total_recipes; ?>
                    Published
                </div>

            </div>


            <?php if ($total_recipes > 0): ?>

                <div class="profile-recipe-grid">

                    <?php while (
                        $recipe =
                        mysqli_fetch_assoc(
                            $recipe_result
                        )
                    ): ?>

                        <article class="profile-recipe-card">

                            <?php if (!empty($recipe['image_path'])): ?>

                                <img
                                    src="../<?php
                                            echo htmlspecialchars(
                                                $recipe['image_path']
                                            );
                                            ?>"
                                    alt="<?php
                                            echo htmlspecialchars(
                                                $recipe['title']
                                            );
                                            ?>">

                            <?php endif; ?>


                            <div class="profile-recipe-body">

                                <div class="profile-recipe-tags">

                                    <span>
                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['cuisine_type']
                                        );
                                        ?>
                                    </span>

                                    <span>
                                        <?php
                                        echo htmlspecialchars(
                                            $recipe['cooking_difficulty']
                                        );
                                        ?>
                                    </span>

                                </div>


                                <h3>
                                    <?php
                                    echo htmlspecialchars(
                                        $recipe['title']
                                    );
                                    ?>
                                </h3>


                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $recipe['description'],
                                            0,
                                            120,
                                            '...'
                                        )
                                    );
                                    ?>
                                </p>


                                <div class="profile-recipe-stats">

                                    <span>
                                        ♥
                                        <?php
                                        echo (int)$recipe['total_likes'];
                                        ?>
                                    </span>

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


                                <a
                                    href="../recipe_details.php?id=<?php
                                                                    echo (int)$recipe['recipe_id'];
                                                                    ?>"
                                    class="profile-view-recipe-btn">

                                    View Recipe →

                                </a>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="profile-no-posts">

                    <div class="profile-no-post-icon">
                        🍽️
                    </div>

                    <h3>
                        No recipes yet
                    </h3>

                    <p>
                        Published recipes will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>
    <!-- =====================================
     SAVED RECIPES
====================================== -->

    <section class="profile-recipes-section" id="savedRecipes">

        <div class="public-profile-container">

            <div class="profile-section-heading">

                <div>

                    <span>
                        SAVED COLLECTION
                    </span>

                    <h2>

                        <?php

                        if ($is_own_profile) {

                            echo 'My Saved Recipes';
                        } else {

                            echo htmlspecialchars(
                                $profile_user['first_name']
                            ) . "'s Saved Recipes";
                        }

                        ?>

                    </h2>

                </div>


                <div class="profile-post-count">

                    <?php
                    echo (int)$total_saved_recipes;
                    ?>

                    Saved

                </div>

            </div>


            <?php if ($total_saved_recipes > 0): ?>


                <div class="profile-recipe-grid">


                    <?php while (
                        $saved_recipe =
                        mysqli_fetch_assoc(
                            $saved_recipe_result
                        )
                    ): ?>


                        <article class="profile-recipe-card">


                            <?php if (
                                !empty($saved_recipe['image_path'])
                            ): ?>

                                <img
                                    src="../<?php
                                            echo htmlspecialchars(
                                                $saved_recipe['image_path']
                                            );
                                            ?>"
                                    alt="<?php
                                            echo htmlspecialchars(
                                                $saved_recipe['title']
                                            );
                                            ?>">

                            <?php endif; ?>


                            <div class="profile-recipe-body">


                                <div class="profile-recipe-tags">

                                    <span>

                                        <?php
                                        echo htmlspecialchars(
                                            $saved_recipe['cuisine_type']
                                        );
                                        ?>

                                    </span>


                                    <span>

                                        <?php
                                        echo htmlspecialchars(
                                            $saved_recipe['cooking_difficulty']
                                        );
                                        ?>

                                    </span>

                                </div>


                                <h3>

                                    <?php
                                    echo htmlspecialchars(
                                        $saved_recipe['title']
                                    );
                                    ?>

                                </h3>


                                <p>

                                    <?php

                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $saved_recipe['description'],
                                            0,
                                            120,
                                            '...'
                                        )
                                    );

                                    ?>

                                </p>


                                <div class="profile-recipe-stats">

                                    <span>

                                        ♥

                                        <?php
                                        echo (int)
                                        $saved_recipe['total_likes'];
                                        ?>

                                    </span>


                                    <span>

                                        ★

                                        <?php

                                        echo
                                        $saved_recipe['average_rating'] !== null

                                            ? htmlspecialchars(
                                                $saved_recipe['average_rating']
                                            )

                                            : 'No rating';

                                        ?>

                                    </span>

                                </div>


                                <a
                                    href="../recipe_details.php?id=<?php
                                                                    echo (int)
                                                                    $saved_recipe['recipe_id'];
                                                                    ?>"
                                    class="profile-view-recipe-btn">

                                    View Recipe →

                                </a>

                            </div>

                        </article>


                    <?php endwhile; ?>


                </div>


            <?php else: ?>


                <div class="profile-no-posts">

                    <div class="profile-no-post-icon">
                        ♡
                    </div>

                    <h3>
                        No saved recipes yet
                    </h3>

                    <p>
                        Saved recipes will appear here.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </section>
    <!-- =====================================
     ACHIEVEMENT BADGES
====================================== -->

    <section class="profile-achievements-section">

        <div class="public-profile-container">


            <div class="achievement-heading">

                <div>

                    <span>
                        COMMUNITY ACHIEVEMENTS
                    </span>

                    <h2>
                        Achievement Badges
                    </h2>

                </div>


                <p>
                    <?php

                    $unlocked_badges = 0;

                    foreach (
                        $achievement_badges
                        as $badge
                    ) {

                        if (
                            $badge['unlocked']
                        ) {

                            $unlocked_badges++;
                        }
                    }

                    echo
                    $unlocked_badges
                        . ' / '
                        . count(
                            $achievement_badges
                        )
                        . ' unlocked';

                    ?>
                </p>

            </div>


            <div class="achievement-grid">


                <?php foreach (
                    $achievement_badges
                    as $badge
                ): ?>


                    <article
                        class="achievement-card <?php
                                                echo
                                                $badge['unlocked']
                                                    ? 'unlocked'
                                                    : 'locked';
                                                ?>">


                        <div class="achievement-icon">

                            <?php
                            echo $badge['icon'];
                            ?>

                        </div>


                        <div class="achievement-content">

                            <div class="achievement-title-row">

                                <h3>

                                    <?php
                                    echo htmlspecialchars(
                                        $badge['name']
                                    );
                                    ?>

                                </h3>


                                <?php if (
                                    $badge['unlocked']
                                ): ?>

                                    <span class="badge-unlocked">

                                        ✓ Unlocked

                                    </span>

                                <?php else: ?>

                                    <span class="badge-locked">

                                        🔒 Locked

                                    </span>

                                <?php endif; ?>

                            </div>


                            <p>

                                <?php
                                echo htmlspecialchars(
                                    $badge['description']
                                );
                                ?>

                            </p>


                            <div class="achievement-progress-info">

                                <span>

                                    <?php
                                    echo min(
                                        (int)
                                        $badge['current'],
                                        (int)
                                        $badge['target']
                                    );
                                    ?>

                                    /

                                    <?php
                                    echo
                                    (int)
                                    $badge['target'];
                                    ?>

                                </span>


                                <span>

                                    <?php
                                    echo
                                    (int)
                                    $badge['progress'];
                                    ?>%

                                </span>

                            </div>


                            <div class="achievement-progress">

                                <div
                                    class="achievement-progress-fill"
                                    style="width: <?php
                                                    echo
                                                    (int)
                                                    $badge['progress'];
                                                    ?>%;">
                                </div>

                            </div>


                        </div>

                    </article>


                <?php endforeach; ?>


            </div>

        </div>

    </section>
    <!-- =====================================
         COMMUNITY POSTS
    ====================================== -->

    <section class="profile-posts-section" id="myPosts">

        <div class="public-profile-container">

            <div class="profile-section-heading">

                <div>

                    <span>
                        COMMUNITY ACTIVITY
                    </span>

                    <h2>
                        <?php

                        if ($is_own_profile) {

                            echo 'My Posts';
                        } else {

                            echo htmlspecialchars(
                                $profile_user['first_name']
                            )
                                . "'s Posts";
                        }

                        ?>
                    </h2>

                </div>

                <div class="profile-post-count">

                    <?php
                    echo (int)$total_posts;
                    ?>
                    Published

                </div>

            </div>


            <?php if ($total_posts > 0): ?>

                <div class="profile-community-posts">

                    <?php while (
                        $post =
                        mysqli_fetch_assoc(
                            $post_result
                        )
                    ): ?>

                        <article class="profile-community-card">


                            <!-- POST TOP -->

                            <div class="profile-post-top">


                                <?php
                                $profilePostType = trim((string)($post['post_type'] ?? ''));

                                $profileBadgeClass = match ($profilePostType) {
                                    'cooking_tip' => 'badge-tip',
                                    'culinary_experience' => 'badge-experience',
                                    'recipe' => 'badge-recipe',
                                    default => ''
                                };

                                $profilePostLabel = match ($profilePostType) {
                                    'cooking_tip' => 'Cooking Tip',
                                    'culinary_experience' => 'Culinary Experience',
                                    'recipe' => 'Recipe',
                                    default => ucwords(str_replace('_', ' ', $profilePostType))
                                };
                                ?>

                                <span class="profile-post-type-badge <?php
                                                                        echo htmlspecialchars($profileBadgeClass, ENT_QUOTES, 'UTF-8');
                                                                        ?>">
                                    <?php
                                    echo htmlspecialchars($profilePostLabel, ENT_QUOTES, 'UTF-8');
                                    ?>
                                </span>


                                <span class="profile-post-date">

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


                            <!-- TITLE -->

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $post['title']
                                );
                                ?>
                            </h3>


                            <!-- CONTENT -->

                            <p class="profile-post-description">

                                <?php

                                echo nl2br(
                                    htmlspecialchars(
                                        $post['content']
                                    )
                                );

                                ?>

                            </p>


                            <!-- IMAGE -->

                            <?php if (
                                !empty($post['image_path'])
                            ): ?>

                                <img
                                    src="../<?php
                                            echo htmlspecialchars(
                                                $post['image_path']
                                            );
                                            ?>"
                                    alt="<?php
                                            echo htmlspecialchars(
                                                $post['title']
                                            );
                                            ?>"
                                    class="profile-post-image">

                            <?php endif; ?>


                            <!-- COOKING TIP -->

                            <?php if (
                                !empty($post['cooking_tip'])
                            ): ?>

                                <div class="profile-post-tip">

                                    <strong>
                                        💡 Cooking Tip
                                    </strong>

                                    <p>
                                        <?php

                                        echo nl2br(
                                            htmlspecialchars(
                                                $post['cooking_tip']
                                            )
                                        );

                                        ?>
                                    </p>

                                </div>

                            <?php endif; ?>


                            <!-- STATS -->

                            <div class="profile-post-footer">

                                <div class="profile-post-stats">

                                    <span>
                                        ♥
                                        <?php
                                        echo (int)$post['total_likes'];
                                        ?>
                                    </span>

                                    <span>
                                        💬
                                        <?php
                                        echo (int)$post['total_comments'];
                                        ?>
                                    </span>

                                    <span>
                                        ↗
                                        <?php
                                        echo (int)$post['total_shares'];
                                        ?>
                                    </span>

                                </div>


                                <div class="profile-post-actions">

                                    <a
                                        href="../community_cookbook.php#post-<?php
                                                                                echo (int)$post['post_id'];
                                                                                ?>"
                                        class="view-community-post-btn">
                                        View Post →
                                    </a>


                                    <?php if (
                                        $post['post_type'] === 'recipe' &&
                                        !empty($post['related_recipe_id'])
                                    ): ?>

                                        <a
                                            href="../recipe_details.php?id=<?php
                                                                            echo (int)$post['related_recipe_id'];
                                                                            ?>"
                                            class="profile-view-recipe-btn">
                                            🍴 View Full Recipe
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="profile-no-posts">

                    <div class="profile-no-post-icon">
                        🍳
                    </div>

                    <h3>
                        No posts yet
                    </h3>

                    <p>
                        Published community posts
                        will appear here.
                    </p>

                    <?php if ($is_own_profile): ?>

                        <a href="../community_cookbook.php">
                            Create Your First Post
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const buttons =
                document.querySelectorAll(
                    '.profile-follow-stat'
                );

            const panels =
                document.querySelectorAll(
                    '.profile-follow-dropdown'
                );

            const closeButtons =
                document.querySelectorAll(
                    '.profile-follow-close'
                );


            function closeFollowPanels() {

                panels.forEach(
                    function(panel) {

                        panel.classList.remove(
                            'show'
                        );

                    }
                );

            }


            buttons.forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function(event) {

                            event.stopPropagation();

                            const panelId =
                                button.dataset
                                .followPanel;

                            const panel =
                                document.getElementById(
                                    panelId
                                );

                            const alreadyOpen =
                                panel.classList.contains(
                                    'show'
                                );

                            closeFollowPanels();

                            if (!alreadyOpen) {

                                panel.classList.add(
                                    'show'
                                );

                            }

                        }
                    );

                }
            );


            closeButtons.forEach(
                function(button) {

                    button.addEventListener(
                        'click',
                        function() {

                            closeFollowPanels();

                        }
                    );

                }
            );


            panels.forEach(
                function(panel) {

                    panel.addEventListener(
                        'click',
                        function(event) {

                            event.stopPropagation();

                        }
                    );

                }
            );


            document.addEventListener(
                'click',
                function() {

                    closeFollowPanels();

                }
            );


            document.addEventListener(
                'keydown',
                function(event) {

                    if (
                        event.key === 'Escape'
                    ) {

                        closeFollowPanels();

                    }

                }
            );

        }
    );
</script>
<?php

include '../includes/footer.php';

?>