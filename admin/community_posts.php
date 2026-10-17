<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/admin_auth.php';
require_once '../includes/csrf.php';


// ==========================================
// FILTER VALUES
// ==========================================

$search =
    trim($_GET['search'] ?? '');

$post_type =
    trim($_GET['post_type'] ?? '');

$status =
    trim($_GET['status'] ?? '');


$allowed_types = [
    'recipe',
    'enquiry',
    'recipe_request',
    'feedback'
];

$allowed_statuses = [
    'published',
    'hidden',
    'pending',
    'rejected'
];


if (
    $post_type !== '' &&
    !in_array(
        $post_type,
        $allowed_types,
        true
    )
) {
    $post_type = '';
}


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
        cp.post_id,
        cp.user_id,
        cp.post_type,
        cp.related_recipe_id,
        cp.title,
        cp.content,
        cp.image_path,
        cp.status,
        cp.created_at,

        u.first_name,
        u.last_name,
        u.profile_image

    FROM community_posts cp

    INNER JOIN users u
        ON cp.user_id = u.user_id

    WHERE 1 = 1
";


$params = [];
$types = '';


// SEARCH
if ($search !== '') {

    $sql .= "
        AND (
            cp.title LIKE ?
            OR cp.content LIKE ?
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


// POST TYPE
if ($post_type !== '') {

    $sql .= "
        AND cp.post_type = ?
    ";

    $params[] = $post_type;
    $types .= 's';
}


// STATUS
if ($status !== '') {

    $sql .= "
        AND cp.status = ?
    ";

    $params[] = $status;
    $types .= 's';
}


$sql .= "
    ORDER BY cp.created_at DESC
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
        Community Posts | FoodFusion Admin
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


        <header class="admin-header">

            <div>

                <span class="admin-page-label">
                    Administration
                </span>

                <h1>
                    Community Posts
                </h1>

                <p>
                    Manage posts shared by the FoodFusion community.
                </p>

            </div>

        </header>


        <!-- FILTERS -->

        <section class="admin-panel">

            <form
                method="GET"
                action="community_posts.php"
                class="admin-community-filter">


                <input
                    type="text"
                    name="search"
                    value="<?php
                        echo htmlspecialchars(
                            $search
                        );
                    ?>"
                    placeholder="Search post or member...">


                <select name="post_type">

                    <option value="">
                        All Post Types
                    </option>

                    <option
                        value="recipe"
                        <?php
                        echo $post_type === 'recipe'
                            ? 'selected'
                            : '';
                        ?>>
                        Recipe
                    </option>

                    <option
                        value="enquiry"
                        <?php
                        echo $post_type === 'enquiry'
                            ? 'selected'
                            : '';
                        ?>>
                        Enquiry
                    </option>

                    <option
                        value="recipe_request"
                        <?php
                        echo $post_type === 'recipe_request'
                            ? 'selected'
                            : '';
                        ?>>
                        Recipe Request
                    </option>

                    <option
                        value="feedback"
                        <?php
                        echo $post_type === 'feedback'
                            ? 'selected'
                            : '';
                        ?>>
                        Feedback
                    </option>

                </select>


                <select name="status">

                    <option value="">
                        All Statuses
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
                        value="hidden"
                        <?php
                        echo $status === 'hidden'
                            ? 'selected'
                            : '';
                        ?>>
                        Hidden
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
                    $post_type !== '' ||
                    $status !== ''
                ): ?>

                    <a
                        href="community_posts.php"
                        class="admin-reset-btn">

                        Clear

                    </a>

                <?php endif; ?>

            </form>

        </section>


        <!-- POSTS -->

        <section
            class="admin-panel"
            style="margin-top:20px;">

            <div class="admin-panel-heading">

                <div>

                    <span>
                        Community
                    </span>

                    <h2>
                        Manage Posts
                    </h2>

                </div>


                <strong class="admin-result-count">

                    <?php
                    echo mysqli_num_rows(
                        $result
                    );
                    ?>

                    post(s)

                </strong>

            </div>


            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>

                    <tr>

                        <th>Member</th>
                        <th>Post</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date</th>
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
                            $post =
                            mysqli_fetch_assoc(
                                $result
                            )
                        ): ?>


                            <tr>


                                <!-- MEMBER -->

                                <td>

                                    <div
                                        class="admin-user-cell">

                                        <?php if (
                                            !empty(
                                                $post[
                                                    'profile_image'
                                                ]
                                            )
                                        ): ?>

                                            <img
                                                src="../<?php
                                                    echo htmlspecialchars(
                                                        ltrim(
                                                            $post[
                                                                'profile_image'
                                                            ],
                                                            '/'
                                                        )
                                                    );
                                                ?>"
                                                alt="Profile">

                                        <?php else: ?>

                                            <span
                                                class="admin-user-placeholder">

                                                <?php
                                                echo strtoupper(
                                                    substr(
                                                        $post[
                                                            'first_name'
                                                        ],
                                                        0,
                                                        1
                                                    )
                                                );
                                                ?>

                                            </span>

                                        <?php endif; ?>


                                        <div>

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $post[
                                                        'first_name'
                                                    ]
                                                    . ' '
                                                    . $post[
                                                        'last_name'
                                                    ]
                                                );
                                                ?>

                                            </strong>

                                            <small>

                                                User ID:
                                                <?php
                                                echo (int)
                                                    $post[
                                                        'user_id'
                                                    ];
                                                ?>

                                            </small>

                                        </div>

                                    </div>

                                </td>


                                <!-- POST -->

                                <td>

                                    <div
                                        class="admin-post-info">

                                        <strong>

                                            <?php
                                            echo htmlspecialchars(
                                                $post[
                                                    'title'
                                                ]
                                            );
                                            ?>

                                        </strong>


                                        <p>

                                            <?php

                                            $content =
                                                $post[
                                                    'content'
                                                ]
                                                ?? '';

                                            echo htmlspecialchars(
                                                strlen($content)
                                                    > 90
                                                    ? substr(
                                                        $content,
                                                        0,
                                                        90
                                                    )
                                                    . '...'
                                                    : $content
                                            );

                                            ?>

                                        </p>

                                        <small>
                                            Post ID:
                                            <?php
                                            echo (int)
                                                $post[
                                                    'post_id'
                                                ];
                                            ?>
                                        </small>

                                    </div>

                                </td>


                                <!-- TYPE -->

                                <td>

                                    <span
                                        class="admin-post-type">

                                        <?php

                                        echo htmlspecialchars(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $post[
                                                        'post_type'
                                                    ]
                                                )
                                            )
                                        );

                                        ?>

                                    </span>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <span
                                        class="admin-status <?php
                                            echo htmlspecialchars(
                                                $post[
                                                    'status'
                                                ]
                                            );
                                        ?>">

                                        <?php
                                        echo ucfirst(
                                            htmlspecialchars(
                                                $post[
                                                    'status'
                                                ]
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
                                            $post[
                                                'created_at'
                                            ]
                                        )
                                    );
                                    ?>

                                </td>


                                <!-- ACTIONS -->

                                <td>

                                    <div
                                        class="admin-post-actions">


                                        <?php if (
                                            $post['status']
                                            === 'published'
                                        ): ?>

                                            <form
                                                action="actions/update_post_status.php"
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
                                                    name="post_id"
                                                    value="<?php
                                                        echo (int)
                                                            $post[
                                                                'post_id'
                                                            ];
                                                    ?>">

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="hidden">

                                                <button
                                                    type="submit"
                                                    class="admin-hide-btn">

                                                    Hide

                                                </button>

                                            </form>


                                        <?php else: ?>


                                            <form
                                                action="actions/update_post_status.php"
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
                                                    name="post_id"
                                                    value="<?php
                                                        echo (int)
                                                            $post[
                                                                'post_id'
                                                            ];
                                                    ?>">

                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="published">

                                                <button
                                                    type="submit"
                                                    class="admin-restore-btn">

                                                    Restore

                                                </button>

                                            </form>


                                        <?php endif; ?>


                                        <form
                                            action="actions/delete_community_post.php"
                                            method="POST"
                                            onsubmit="
                                                return confirm(
                                                    'Delete this community post permanently?'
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
                                                name="post_id"
                                                value="<?php
                                                    echo (int)
                                                        $post[
                                                            'post_id'
                                                        ];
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
                                colspan="6"
                                class="admin-empty">

                                No community posts found.

                            </td>

                        </tr>


                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>