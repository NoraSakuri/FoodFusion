<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/admin_auth.php';

// ==========================================
// ADMIN PROFILE IMAGE
// ==========================================

$admin_profile_image = '';

$profile_sql = "
    SELECT profile_image
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$profile_stmt =
    mysqli_prepare(
        $conn,
        $profile_sql
    );

mysqli_stmt_bind_param(
    $profile_stmt,
    "i",
    $_SESSION['user_id']
);

mysqli_stmt_execute($profile_stmt);

$profile_result =
    mysqli_stmt_get_result($profile_stmt);

$profile_data =
    mysqli_fetch_assoc($profile_result);

if ($profile_data) {

    $admin_profile_image =
        $profile_data['profile_image']
        ?? '';
}

mysqli_stmt_close($profile_stmt);
/*
|--------------------------------------------------------------------------
| COUNT HELPER
|--------------------------------------------------------------------------
*/

function getAdminCount(
    $conn,
    $sql
) {

    $result =
        mysqli_query(
            $conn,
            $sql
        );

    if (!$result) {
        return 0;
    }

    $row =
        mysqli_fetch_row(
            $result
        );

    return isset($row[0])
        ? (int) $row[0]
        : 0;
}


/*
|--------------------------------------------------------------------------
| DASHBOARD COUNTS
|--------------------------------------------------------------------------
*/


// Total registered members
$total_users =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM users
        WHERE role = 'member'
        "
    );


// Published recipes
$published_recipes =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM recipes
        WHERE status = 'published'
        "
    );


// All community posts
$total_posts =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM community_posts
        "
    );


// New contact messages
$new_messages =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM contact_messages
        WHERE status = 'new'
        "
    );


// Upcoming published events
$upcoming_events =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM cooking_events
        WHERE status = 'published'
        AND event_date >= CURDATE()
        "
    );


// Published culinary resources
$culinary_resources =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM culinary_resources
        WHERE status = 'published'
        "
    );


// Published educational resources
$educational_resources =
    getAdminCount(
        $conn,
        "
        SELECT COUNT(*)
        FROM educational_resources
        WHERE status = 'published'
        "
    );


/*
|--------------------------------------------------------------------------
| RECENT USERS
|--------------------------------------------------------------------------
*/

$recent_users_sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        email,
        role,
        is_active,
        created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 5
";

$recent_users =
    mysqli_query(
        $conn,
        $recent_users_sql
    );


/*
|--------------------------------------------------------------------------
| RECENT RECIPES
|--------------------------------------------------------------------------
*/

$recent_recipes_sql = "
    SELECT
        r.recipe_id,
        r.title,
        r.status,
        r.created_at,
        u.first_name,
        u.last_name
    FROM recipes r

    LEFT JOIN users u
        ON r.author_user_id = u.user_id

    ORDER BY r.created_at DESC
    LIMIT 5
";

$recent_recipes =
    mysqli_query(
        $conn,
        $recent_recipes_sql
    );

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Admin Dashboard | FoodFusion
    </title>

    <link
        rel="stylesheet"
        href="../assets/css/admin.css">

</head>


<body class="admin-body">

    <div class="admin-layout">


        <?php
        include
            __DIR__
            . '/includes/admin_sidebar.php';
        ?>


        <main class="admin-main">


            <!-- HEADER -->

            <header class="admin-header">

                <div>

                    <span class="admin-page-label">
                        Administration
                    </span>

                    <h1>
                        Dashboard
                    </h1>

                    <p>
                        Welcome back,
                        <?php
                        echo htmlspecialchars(
                            $admin_user['first_name']
                        );
                        ?>.
                    </p>

                </div>


                <div class="admin-header-user">

                    <div class="admin-avatar">

                        <?php if (
                            !empty($admin_profile_image)
                        ): ?>

                            <img
                                src="../<?php
                                        echo htmlspecialchars(
                                            ltrim(
                                                $admin_profile_image,
                                                '/'
                                            )
                                        );
                                        ?>"
                                alt="<?php
                                        echo htmlspecialchars(
                                            $admin_user['first_name']
                                                . ' '
                                                . $admin_user['last_name']
                                        );
                                        ?>">

                        <?php else: ?>

                            <?php
                            echo strtoupper(
                                substr(
                                    $admin_user['first_name'],
                                    0,
                                    1
                                )
                            );
                            ?>

                        <?php endif; ?>

                    </div>

                    <div>

                        <strong>
                            <?php
                            echo htmlspecialchars(
                                $admin_user['first_name']
                                    . ' '
                                    . $admin_user['last_name']
                            );
                            ?>
                        </strong>

                        <span>
                            Administrator
                        </span>

                    </div>

                </div>

            </header>


            <!-- STATISTICS -->

            <section class="admin-stats">


                <!-- USERS -->

                <a
                    href="users.php"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ♙
                    </span>

                    <div>

                        <span>
                            Total Users
                        </span>

                        <strong>
                            <?php
                            echo $total_users;
                            ?>
                        </strong>

                        <small>
                            Manage members
                        </small>

                    </div>

                </a>


                <!-- RECIPES -->

                <a
                    href="recipes.php"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ☷
                    </span>

                    <div>

                        <span>
                            Published Recipes
                        </span>

                        <strong>
                            <?php
                            echo $published_recipes;
                            ?>
                        </strong>

                        <small>
                            Manage recipes
                        </small>

                    </div>

                </a>


                <!-- COMMUNITY -->

                <a
                    href="community_posts.php"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ✎
                    </span>

                    <div>

                        <span>
                            Community Posts
                        </span>

                        <strong>
                            <?php
                            echo $total_posts;
                            ?>
                        </strong>

                        <small>
                            Manage posts
                        </small>

                    </div>

                </a>


                <!-- NEW MESSAGES -->

                <a
                    href="messages.php?status=new"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ✉
                    </span>

                    <div>

                        <span>
                            New Messages
                        </span>

                        <strong>
                            <?php
                            echo $new_messages;
                            ?>
                        </strong>

                        <small>
                            Open inbox
                        </small>

                    </div>

                </a>


                <!-- UPCOMING EVENTS -->

                <a
                    href="events.php"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ◇
                    </span>

                    <div>

                        <span>
                            Upcoming Events
                        </span>

                        <strong>
                            <?php
                            echo $upcoming_events;
                            ?>
                        </strong>

                        <small>
                            Manage events
                        </small>

                    </div>

                </a>


                <!-- CULINARY RESOURCES -->

                <a
                    href="resources.php?section=culinary"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ♨
                    </span>

                    <div>

                        <span>
                            Culinary Resources
                        </span>

                        <strong>
                            <?php
                            echo $culinary_resources;
                            ?>
                        </strong>

                        <small>
                            Manage resources
                        </small>

                    </div>

                </a>


                <!-- EDUCATIONAL RESOURCES -->

                <a
                    href="resources.php?section=educational"
                    class="admin-stat-card">

                    <span class="admin-stat-icon">
                        ▣
                    </span>

                    <div>

                        <span>
                            Educational Resources
                        </span>

                        <strong>
                            <?php
                            echo $educational_resources;
                            ?>
                        </strong>

                        <small>
                            Manage resources
                        </small>

                    </div>

                </a>


            </section>


            <!-- TABLE AREA -->

            <section class="admin-dashboard-grid">


                <!-- RECENT USERS -->

                <div class="admin-panel">

                    <div class="admin-panel-heading">

                        <div>
                            <span>Members</span>
                            <h2>
                                Recent Users
                            </h2>
                        </div>

                        <a href="users.php">
                            View All →
                        </a>

                    </div>


                    <div class="admin-table-wrap">

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (
                                    $recent_users &&
                                    mysqli_num_rows(
                                        $recent_users
                                    ) > 0
                                ): ?>

                                    <?php while (
                                        $user =
                                        mysqli_fetch_assoc(
                                            $recent_users
                                        )
                                    ): ?>

                                        <tr>

                                            <td>

                                                <strong>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $user['first_name']
                                                            . ' '
                                                            . $user['last_name']
                                                    );
                                                    ?>
                                                </strong>

                                            </td>

                                            <td>
                                                <?php
                                                echo htmlspecialchars(
                                                    $user['email']
                                                );
                                                ?>
                                            </td>

                                            <td>

                                                <?php if (
                                                    (int)
                                                    $user['is_active']
                                                    === 1
                                                ): ?>

                                                    <span
                                                        class="admin-status published">
                                                        Active
                                                    </span>

                                                <?php else: ?>

                                                    <span
                                                        class="admin-status rejected">
                                                        Disabled
                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="3"
                                            class="admin-empty">

                                            No users found.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>


                <!-- RECENT RECIPES -->

                <div class="admin-panel">

                    <div class="admin-panel-heading">

                        <div>
                            <span>Recipes</span>

                            <h2>
                                Recent Recipes
                            </h2>
                        </div>

                        <a href="recipes.php">
                            View All →
                        </a>

                    </div>


                    <div class="admin-table-wrap">

                        <table class="admin-table">

                            <thead>

                                <tr>
                                    <th>Recipe</th>
                                    <th>Author</th>
                                    <th>Status</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php if (
                                    $recent_recipes &&
                                    mysqli_num_rows(
                                        $recent_recipes
                                    ) > 0
                                ): ?>

                                    <?php while (
                                        $recipe =
                                        mysqli_fetch_assoc(
                                            $recent_recipes
                                        )
                                    ): ?>

                                        <tr>

                                            <td>

                                                <strong>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        $recipe['title']
                                                    );
                                                    ?>
                                                </strong>

                                            </td>

                                            <td>

                                                <?php

                                                $author_name =
                                                    trim(
                                                        (
                                                            $recipe['first_name']
                                                            ?? ''
                                                        )
                                                            . ' '
                                                            . (
                                                                $recipe['last_name']
                                                                ?? ''
                                                            )
                                                    );

                                                echo htmlspecialchars(
                                                    $author_name !== ''
                                                        ? $author_name
                                                        : 'FoodFusion'
                                                );

                                                ?>

                                            </td>

                                            <td>

                                                <span
                                                    class="admin-status <?php
                                                                        echo htmlspecialchars(
                                                                            $recipe['status']
                                                                        );
                                                                        ?>">

                                                    <?php
                                                    echo ucfirst(
                                                        htmlspecialchars(
                                                            $recipe['status']
                                                        )
                                                    );
                                                    ?>

                                                </span>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="3"
                                            class="admin-empty">

                                            No recipes found.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </section>

        </main>

    </div>

</body>

</html>