<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';
require_once '../includes/admin_auth.php';


/* ==========================================
   SEARCH
========================================== */

$search =
    trim($_GET['search'] ?? '');

$params = [];
$types = '';


/* ==========================================
   USERS QUERY
========================================== */

$sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        email,
        role,
        profile_image,
        cooking_level,
        is_active,
        created_at
    FROM users
    WHERE 1 = 1
";


if ($search !== '') {

    $sql .= "
        AND (
            first_name LIKE ?
            OR last_name LIKE ?
            OR email LIKE ?
        )
    ";

    $search_value =
        '%' . $search . '%';

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= 'sss';
}


$sql .= "
    ORDER BY created_at DESC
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
        Users | FoodFusion Admin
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
                        Users
                    </h1>

                    <p>
                        Manage FoodFusion members
                        and administrators.
                    </p>

                </div>

            </header>


            <!-- SEARCH -->

            <section class="admin-panel">

                <form
                    method="GET"
                    action="users.php"
                    class="admin-search-form">

                    <input
                        type="text"
                        name="search"
                        value="<?php
                                echo htmlspecialchars(
                                    $search
                                );
                                ?>"
                        placeholder="Search name or email...">

                    <button type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="users.php"
                            class="admin-reset-btn">
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </section>


            <!-- USER TABLE -->

            <section
                class="admin-panel"
                style="margin-top:20px;">

                <div class="admin-panel-heading">

                    <div>

                        <span>
                            Accounts
                        </span>

                        <h2>
                            User Management
                        </h2>

                    </div>

                </div>


                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>User</th>
                                <th>Email</th>
                                <th>Level</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Profile</th>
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
                                    $user =
                                    mysqli_fetch_assoc(
                                        $result
                                    )
                                ): ?>


                                    <tr>


                                        <!-- USER -->

                                        <td>

                                            <div
                                                class="admin-user-cell">

                                                <?php if (
                                                    !empty($user['profile_image'])
                                                ): ?>

                                                    <img
                                                        src="../<?php
                                                                echo htmlspecialchars(
                                                                    $user['profile_image']
                                                                );
                                                                ?>"
                                                        alt="Profile">

                                                <?php else: ?>

                                                    <span
                                                        class="admin-user-placeholder">

                                                        <?php
                                                        echo strtoupper(
                                                            substr(
                                                                $user['first_name'],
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
                                                            $user['first_name']
                                                                . ' '
                                                                . $user['last_name']
                                                        );
                                                        ?>

                                                    </strong>


                                                    <small>

                                                        ID:
                                                        <?php
                                                        echo (int)
                                                        $user['user_id'];
                                                        ?>

                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <!-- EMAIL -->

                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $user['email']
                                            );
                                            ?>

                                        </td>


                                        <!-- COOKING LEVEL -->

                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $user['cooking_level']
                                                    ?? 'Not set'
                                            );
                                            ?>

                                        </td>


                                        <!-- ROLE -->

                                        <td>

                                            <span
                                                class="admin-role <?php
                                                                    echo htmlspecialchars(
                                                                        $user['role']
                                                                    );
                                                                    ?>">

                                                <?php
                                                echo ucfirst(
                                                    htmlspecialchars(
                                                        $user['role']
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <!-- STATUS -->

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


                                        <!-- DATE -->

                                        <td>

                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $user['created_at']
                                                )
                                            );
                                            ?>

                                        </td>


                                        <!-- PROFILE -->

                                        <td>

                                            <a
                                                href="../user/profile.php?id=<?php
                                                                                echo (int)
                                                                                $user['user_id'];
                                                                                ?>"
                                                class="admin-view-btn">

                                                View

                                            </a>

                                        </td>

                                        <td>

                                            <?php if (
                                                (int) $user['user_id']
                                                === (int) $_SESSION['user_id']
                                            ): ?>

                                                <span class="admin-self-label">
                                                    Current Admin
                                                </span>

                                            <?php else: ?>

                                                <div class="admin-user-actions">


                                                    <!-- ACTIVE / DISABLE -->

                                                    <form
                                                        action="actions/update_user_status.php"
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
                                                            name="user_id"
                                                            value="<?php
                                                                    echo (int) $user['user_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="new_status"
                                                            value="<?php
                                                                    echo (int) $user['is_active'] === 1
                                                                        ? 0
                                                                        : 1;
                                                                    ?>">

                                                        <button
                                                            type="submit"
                                                            class="<?php
                                                                    echo (int) $user['is_active'] === 1
                                                                        ? 'admin-disable-btn'
                                                                        : 'admin-enable-btn';
                                                                    ?>">

                                                            <?php
                                                            echo (int) $user['is_active'] === 1
                                                                ? 'Disable'
                                                                : 'Activate';
                                                            ?>

                                                        </button>

                                                    </form>


                                                    <!-- ROLE CHANGE -->

                                                    <form
                                                        action="actions/update_user_role.php"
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
                                                            name="user_id"
                                                            value="<?php
                                                                    echo (int) $user['user_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="new_role"
                                                            value="<?php
                                                                    echo $user['role'] === 'admin'
                                                                        ? 'member'
                                                                        : 'admin';
                                                                    ?>">

                                                        <button
                                                            type="submit"
                                                            class="admin-role-btn">

                                                            <?php
                                                            echo $user['role'] === 'admin'
                                                                ? 'Make Member'
                                                                : 'Make Admin';
                                                            ?>

                                                        </button>

                                                    </form>

                                                </div>

                                            <?php endif; ?>

                                        </td>


                                    </tr>


                                <?php endwhile; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="8"
                                        class="admin-empty">

                                        No users found.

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