<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';
require_once '../includes/admin_auth.php';


// ==========================================
// FILTER VALUES
// ==========================================

$search =
    trim($_GET['search'] ?? '');

$status =
    trim($_GET['status'] ?? '');

$allowed_statuses = [
    'pending',
    'published',
    'rejected'
];

if (
    $status !== '' &&
    !in_array(
        $status,
        $allowed_statuses,
        true
    )
) {
    $status = '';
}


// ==========================================
// BUILD QUERY
// ==========================================

$sql = "
    SELECT
        r.recipe_id,
        r.title,
        r.cuisine_type,
        r.cooking_difficulty,
        r.image_path,
        r.status,
        r.created_at,

        u.user_id AS author_user_id,
        u.first_name,
        u.last_name

    FROM recipes r

    LEFT JOIN users u
        ON r.author_user_id = u.user_id

    WHERE 1 = 1
";

$params = [];
$types = '';


// SEARCH
if ($search !== '') {

    $sql .= "
        AND (
            r.title LIKE ?
            OR r.cuisine_type LIKE ?
            OR u.first_name LIKE ?
            OR u.last_name LIKE ?
        )
    ";

    $search_value =
        '%' . $search . '%';

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= 'ssss';
}


// STATUS
if ($status !== '') {

    $sql .= "
        AND r.status = ?
    ";

    $params[] = $status;
    $types .= 's';
}


$sql .= "
    ORDER BY r.created_at DESC
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );
}


mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Recipes | FoodFusion Admin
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
                        Recipes
                    </h1>

                    <p>
                        Review and manage FoodFusion recipes.
                    </p>

                </div>

            </header>


            <!-- FILTERS -->

            <section class="admin-panel">

                <form
                    method="GET"
                    action="recipes.php"
                    class="admin-recipe-filter">

                    <input
                        type="text"
                        name="search"
                        value="<?php
                                echo htmlspecialchars(
                                    $search
                                );
                                ?>"
                        placeholder="Search recipe, cuisine or author...">


                    <select
                        name="status"
                        id="adminRecipeStatus">

                        <option value="">
                            All Statuses
                        </option>

                        <option
                            value="pending"
                            <?php
                            echo $status === 'pending'
                                ? 'selected'
                                : '';
                            ?>>
                            Pending
                        </option>

                        <option
                            value="published"
                            <?php
                            echo $status === 'published'
                                ? 'selected'
                                : '';
                            ?>>
                            Published
                        </option>

                        <option
                            value="rejected"
                            <?php
                            echo $status === 'rejected'
                                ? 'selected'
                                : '';
                            ?>>
                            Rejected
                        </option>

                    </select>


                    <button type="submit">
                        Search
                    </button>


                    <?php if (
                        $search !== '' ||
                        $status !== ''
                    ): ?>

                        <a
                            href="recipes.php"
                            class="admin-reset-btn">

                            Clear

                        </a>

                    <?php endif; ?>

                </form>

            </section>


            <!-- RECIPES TABLE -->

            <section
                class="admin-panel"
                style="margin-top:20px;">

                <div class="admin-panel-heading">

                    <div>

                        <span>
                            Recipe Collection
                        </span>

                        <h2>
                            Manage Recipes
                        </h2>

                    </div>


                    <strong class="admin-result-count">

                        <?php
                        echo mysqli_num_rows(
                            $result
                        );
                        ?>

                        recipe(s)

                    </strong>

                </div>


                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Recipe</th>
                                <th>Author</th>
                                <th>Cuisine</th>
                                <th>Difficulty</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>View</th>
                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php if (
                                $result &&
                                mysqli_num_rows(
                                    $result
                                ) > 0
                            ): ?>


                                <?php while (
                                    $recipe =
                                    mysqli_fetch_assoc(
                                        $result
                                    )
                                ): ?>


                                    <tr>


                                        <!-- RECIPE -->

                                        <td>

                                            <div
                                                class="admin-recipe-cell">


                                                <?php if (
                                                    !empty($recipe['image_path'])
                                                ): ?>

                                                    <img
                                                        src="../<?php
                                                                echo htmlspecialchars(
                                                                    ltrim(
                                                                        $recipe['image_path'],
                                                                        '/'
                                                                    )
                                                                );
                                                                ?>"
                                                        alt="Recipe">

                                                <?php else: ?>

                                                    <div
                                                        class="admin-recipe-placeholder">
                                                        🍴
                                                    </div>

                                                <?php endif; ?>


                                                <div>

                                                    <strong>

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $recipe['title']
                                                        );
                                                        ?>

                                                    </strong>


                                                    <small>

                                                        ID:
                                                        <?php
                                                        echo (int)
                                                        $recipe['recipe_id'];
                                                        ?>

                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- AUTHOR -->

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


                                        <!-- CUISINE -->

                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $recipe['cuisine_type']
                                            );
                                            ?>

                                        </td>


                                        <!-- DIFFICULTY -->

                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $recipe['cooking_difficulty']
                                            );
                                            ?>

                                        </td>


                                        <!-- STATUS -->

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


                                        <!-- DATE -->

                                        <td>

                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $recipe['created_at']
                                                )
                                            );
                                            ?>

                                        </td>


                                        <!-- VIEW -->

                                        <td>

                                            <a
                                                href="../recipe_details.php?id=<?php
                                                                                echo (int)
                                                                                $recipe['recipe_id'];
                                                                                ?>"
                                                target="_blank"
                                                class="admin-view-btn">

                                                View

                                            </a>

                                        </td>
                                        <td>

                                            <div class="admin-recipe-actions">


                                                <?php if (
                                                    $recipe['status'] !== 'published'
                                                ): ?>

                                                    <form
                                                        action="actions/update_recipe_status.php"
                                                        method="POST">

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
                                                                    echo (int)
                                                                    $recipe['recipe_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="published">

                                                        <button
                                                            type="submit"
                                                            class="admin-approve-btn">

                                                            Approve

                                                        </button>

                                                    </form>

                                                <?php endif; ?>


                                                <?php if (
                                                    $recipe['status'] !== 'rejected'
                                                ): ?>

                                                    <form
                                                        action="actions/update_recipe_status.php"
                                                        method="POST">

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
                                                                    echo (int)
                                                                    $recipe['recipe_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="rejected">

                                                        <button
                                                            type="submit"
                                                            class="admin-reject-btn">

                                                            Reject

                                                        </button>

                                                    </form>

                                                <?php endif; ?>


                                                <form
                                                    action="actions/delete_recipe.php"
                                                    method="POST"
                                                    onsubmit="
                return confirm(
                    'Delete this recipe permanently?'
                );
            ">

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
                                                                echo (int)
                                                                $recipe['recipe_id'];
                                                                ?>">

                                                    <button
                                                        type="submit"
                                                        class="admin-delete-btn">

                                                        Delete

                                                    </button>

                                                </form>

                                            </div>

                                        </td>


                                    </tr>


                                <?php endwhile; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="8"
                                        class="admin-empty">

                                        No recipes found.

                                    </td>

                                </tr>


                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


        </main>

    </div>


    <script>
        const statusFilter =
            document.getElementById(
                'adminRecipeStatus'
            );

        if (statusFilter) {

            statusFilter.addEventListener(
                'change',
                function() {

                    this.form.submit();

                }
            );

        }
    </script>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>