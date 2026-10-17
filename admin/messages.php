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

$message_type =
    trim($_GET['message_type'] ?? '');

$status =
    trim($_GET['status'] ?? '');


$allowed_types = [
    'enquiry',
    'recipe_request',
    'feedback'
];

$allowed_statuses = [
    'new',
    'in_progress',
    'resolved',
    'closed'
];


if (
    $message_type !== '' &&
    !in_array(
        $message_type,
        $allowed_types,
        true
    )
) {
    $message_type = '';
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
// LOAD MESSAGES
// ==========================================

$sql = "
    SELECT
        message_id,
        user_id,
        sender_name,
        sender_email,
        message_type,
        subject,
        message,
        status,
        admin_reply,
        replied_by,
        replied_at,
        created_at
    FROM contact_messages
    WHERE 1 = 1
";


$params = [];
$types = '';


// SEARCH
if ($search !== '') {

    $sql .= "
        AND (
            sender_name LIKE ?
            OR sender_email LIKE ?
            OR subject LIKE ?
            OR message LIKE ?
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


// MESSAGE TYPE
if ($message_type !== '') {

    $sql .= "
        AND message_type = ?
    ";

    $params[] = $message_type;
    $types .= 's';
}


// STATUS
if ($status !== '') {

    $sql .= "
        AND status = ?
    ";

    $params[] = $status;
    $types .= 's';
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


// ==========================================
// VIEW ONE MESSAGE
// ==========================================

$selected_message = null;

$view_id =
    isset($_GET['view'])
    ? (int) $_GET['view']
    : 0;


if ($view_id > 0) {

    $view_sql = "
        SELECT
            cm.*,

            u.first_name,
            u.last_name

        FROM contact_messages cm

        LEFT JOIN users u
            ON cm.user_id = u.user_id

        WHERE cm.message_id = ?

        LIMIT 1
    ";


    $view_stmt =
        mysqli_prepare(
            $conn,
            $view_sql
        );


    mysqli_stmt_bind_param(
        $view_stmt,
        "i",
        $view_id
    );


    mysqli_stmt_execute(
        $view_stmt
    );


    $view_result =
        mysqli_stmt_get_result(
            $view_stmt
        );


    $selected_message =
        mysqli_fetch_assoc(
            $view_result
        );


    mysqli_stmt_close(
        $view_stmt
    );
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Messages | FoodFusion Admin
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
                        Contact Messages
                    </h1>

                    <p>
                        View enquiries, recipe requests
                        and feedback from visitors.
                    </p>

                </div>

            </header>


            <!-- FILTER -->

            <section class="admin-panel">

                <form
                    method="GET"
                    action="messages.php"
                    class="admin-message-filter">


                    <input
                        type="text"
                        name="search"
                        value="<?php
                                echo htmlspecialchars(
                                    $search
                                );
                                ?>"
                        placeholder="Search name, email or message...">


                    <select name="message_type">

                        <option value="">
                            All Types
                        </option>

                        <option
                            value="enquiry"
                            <?php
                            echo $message_type === 'enquiry'
                                ? 'selected'
                                : '';
                            ?>>
                            Enquiry
                        </option>

                        <option
                            value="recipe_request"
                            <?php
                            echo $message_type === 'recipe_request'
                                ? 'selected'
                                : '';
                            ?>>
                            Recipe Request
                        </option>

                        <option
                            value="feedback"
                            <?php
                            echo $message_type === 'feedback'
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
                            value="new"
                            <?php
                            echo $status === 'new'
                                ? 'selected'
                                : '';
                            ?>>
                            New
                        </option>

                        <option
                            value="in_progress"
                            <?php
                            echo $status === 'in_progress'
                                ? 'selected'
                                : '';
                            ?>>
                            In Progress
                        </option>

                        <option
                            value="resolved"
                            <?php
                            echo $status === 'resolved'
                                ? 'selected'
                                : '';
                            ?>>
                            Resolved
                        </option>

                        <option
                            value="closed"
                            <?php
                            echo $status === 'closed'
                                ? 'selected'
                                : '';
                            ?>>
                            Closed
                        </option>

                    </select>


                    <button type="submit">
                        Search
                    </button>


                    <?php if (
                        $search !== '' ||
                        $message_type !== '' ||
                        $status !== ''
                    ): ?>

                        <a
                            href="messages.php"
                            class="admin-reset-btn">

                            Clear

                        </a>

                    <?php endif; ?>

                </form>

            </section>


            <!-- =====================================
             SELECTED MESSAGE
        ====================================== -->

            <?php if ($selected_message): ?>
                <?php if (
                    isset($_GET['update']) &&
                    $_GET['update'] === 'success'
                ): ?>

                    <div class="admin-alert success">

                        Message updated successfully.

                    </div>

                <?php endif; ?>


                <?php if (
                    isset($_GET['update']) &&
                    $_GET['update'] === 'error'
                ): ?>

                    <div class="admin-alert error">

                        Unable to update the message.

                    </div>

                <?php endif; ?>

                <section
                    class="admin-panel admin-message-detail">

                    <div class="admin-panel-heading">

                        <div>

                            <span>
                                Message Details
                            </span>

                            <h2>
                                <?php
                                echo htmlspecialchars(
                                    $selected_message['subject']
                                        ?: 'No Subject'
                                );
                                ?>
                            </h2>

                        </div>


                        <a
                            href="messages.php"
                            class="admin-reset-btn">

                            Close

                        </a>

                    </div>


                    <div class="admin-message-meta">

                        <div>

                            <strong>
                                From
                            </strong>

                            <span>

                                <?php
                                echo htmlspecialchars(
                                    $selected_message['sender_name']
                                );
                                ?>

                            </span>

                        </div>


                        <div>

                            <strong>
                                Email
                            </strong>

                            <span>

                                <?php
                                echo htmlspecialchars(
                                    $selected_message['sender_email']
                                );
                                ?>

                            </span>

                        </div>


                        <div>

                            <strong>
                                Type
                            </strong>

                            <span>

                                <?php
                                echo htmlspecialchars(
                                    ucwords(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $selected_message['message_type']
                                        )
                                    )
                                );
                                ?>

                            </span>

                        </div>


                        <div>

                            <strong>
                                Status
                            </strong>

                            <span
                                class="admin-message-status <?php
                                                            echo htmlspecialchars(
                                                                $selected_message['status']
                                                            );
                                                            ?>">

                                <?php
                                echo htmlspecialchars(
                                    ucwords(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $selected_message['status']
                                        )
                                    )
                                );
                                ?>

                            </span>

                        </div>

                    </div>


                    <div class="admin-full-message">

                        <strong>
                            Message
                        </strong>

                        <p>

                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $selected_message['message']
                                )
                            );
                            ?>

                        </p>

                    </div>


                    <?php if (
                        !empty($selected_message['admin_reply'])
                    ): ?>

                        <div class="admin-existing-reply">

                            <strong>
                                Admin Reply
                            </strong>

                            <p>

                                <?php
                                echo nl2br(
                                    htmlspecialchars(
                                        $selected_message['admin_reply']
                                    )
                                );
                                ?>

                            </p>

                        </div>

                    <?php endif; ?>

                    <div class="admin-reply-section">

                        <h3>
                            Reply and Update Status
                        </h3>

                        <form
                            action="actions/update_contact_message.php"
                            method="POST"
                            class="admin-reply-form">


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
                                name="message_id"
                                value="<?php
                                        echo (int)
                                        $selected_message['message_id'];
                                        ?>">


                            <!-- REPLY -->

                            <div class="admin-form-group">

                                <label for="admin_reply">
                                    Admin Reply
                                </label>

                                <textarea
                                    id="admin_reply"
                                    name="admin_reply"
                                    rows="6"
                                    placeholder="Write a reply..."><?php
                                                                    echo htmlspecialchars(
                                                                        $selected_message['admin_reply']
                                                                            ?? ''
                                                                    );
                                                                    ?></textarea>

                            </div>


                            <!-- STATUS -->

                            <div class="admin-form-group">

                                <label for="message_status">
                                    Status
                                </label>

                                <select
                                    id="message_status"
                                    name="status"
                                    required>


                                    <option
                                        value="new"
                                        <?php
                                        echo $selected_message['status']
                                            === 'new'
                                            ? 'selected'
                                            : '';
                                        ?>>

                                        New

                                    </option>


                                    <option
                                        value="in_progress"
                                        <?php
                                        echo $selected_message['status']
                                            === 'in_progress'
                                            ? 'selected'
                                            : '';
                                        ?>>

                                        In Progress

                                    </option>


                                    <option
                                        value="resolved"
                                        <?php
                                        echo $selected_message['status']
                                            === 'resolved'
                                            ? 'selected'
                                            : '';
                                        ?>>

                                        Resolved

                                    </option>


                                    <option
                                        value="closed"
                                        <?php
                                        echo $selected_message['status']
                                            === 'closed'
                                            ? 'selected'
                                            : '';
                                        ?>>

                                        Closed

                                    </option>


                                </select>

                            </div>


                            <button
                                type="submit"
                                class="admin-save-reply-btn">

                                Save Reply & Status

                            </button>


                        </form>

                    </div>


                </section>

            <?php endif; ?>


            <!-- =====================================
             MESSAGE LIST
        ====================================== -->

            <section
                class="admin-panel"
                style="margin-top:20px;">

                <div class="admin-panel-heading">

                    <div>

                        <span>
                            Inbox
                        </span>

                        <h2>
                            Messages
                        </h2>

                    </div>


                    <strong class="admin-result-count">

                        <?php
                        echo mysqli_num_rows(
                            $result
                        );
                        ?>

                        message(s)

                    </strong>

                </div>


                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Sender</th>
                                <th>Subject</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>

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
                                    $message =
                                    mysqli_fetch_assoc(
                                        $result
                                    )
                                ): ?>


                                    <tr>


                                        <!-- SENDER -->

                                        <td>

                                            <div class="admin-message-sender">

                                                <strong>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $message['sender_name']
                                                    );
                                                    ?>

                                                </strong>

                                                <small>

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $message['sender_email']
                                                    );
                                                    ?>

                                                </small>

                                            </div>

                                        </td>


                                        <!-- SUBJECT -->

                                        <td>

                                            <strong>

                                                <?php
                                                echo htmlspecialchars(
                                                    $message['subject']
                                                        ?: 'No Subject'
                                                );
                                                ?>

                                            </strong>

                                        </td>


                                        <!-- TYPE -->

                                        <td>

                                            <span class="admin-post-type">

                                                <?php
                                                echo htmlspecialchars(
                                                    ucwords(
                                                        str_replace(
                                                            '_',
                                                            ' ',
                                                            $message['message_type']
                                                        )
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>


                                        <!-- STATUS -->

                                        <td>

                                            <span
                                                class="admin-message-status <?php
                                                                            echo htmlspecialchars(
                                                                                $message['status']
                                                                            );
                                                                            ?>">

                                                <?php
                                                echo htmlspecialchars(
                                                    ucwords(
                                                        str_replace(
                                                            '_',
                                                            ' ',
                                                            $message['status']
                                                        )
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
                                                    $message['created_at']
                                                )
                                            );
                                            ?>

                                        </td>


                                        <!-- VIEW -->

                                        <td>

                                            <a
                                                href="messages.php?view=<?php
                                                                        echo (int)
                                                                        $message['message_id'];
                                                                        ?>"
                                                class="admin-view-btn">

                                                View

                                            </a>

                                        </td>


                                    </tr>


                                <?php endwhile; ?>


                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="6"
                                        class="admin-empty">

                                        No messages found.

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