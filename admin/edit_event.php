<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/admin_auth.php';
require_once '../includes/csrf.php';


// ==========================================
// EVENT ID
// ==========================================

$event_id =
    isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


if ($event_id <= 0) {

    header(
        "Location: events.php"
    );

    exit;
}


// ==========================================
// LOAD EVENT
// ==========================================

$sql = "
    SELECT
        event_id,
        title,
        description,
        event_date,
        start_time,
        end_time,
        location,
        image_path,
        registration_url,
        status

    FROM cooking_events

    WHERE event_id = ?

    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $event_id
);


mysqli_stmt_execute(
    $stmt
);


$result =
    mysqli_stmt_get_result(
        $stmt
    );


$event =
    mysqli_fetch_assoc(
        $result
    );


mysqli_stmt_close(
    $stmt
);


if (!$event) {

    header(
        "Location: events.php?event=not_found"
    );

    exit;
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
        Edit Event | FoodFusion Admin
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
                    Edit Event
                </h1>

                <p>
                    Update cooking event information.
                </p>

            </div>

        </header>


        <!-- ERROR -->

        <?php if (
            isset($_GET['update']) &&
            $_GET['update'] === 'error'
        ): ?>

            <div class="admin-alert error">

                Unable to update event.

            </div>

        <?php endif; ?>


        <?php if (
            isset($_GET['update']) &&
            $_GET['update'] === 'image_error'
        ): ?>

            <div class="admin-alert error">

                Please choose a valid JPG, JPEG,
                PNG or WEBP image.

            </div>

        <?php endif; ?>


        <!-- EDIT FORM -->

        <section class="admin-panel">

            <div class="admin-panel-heading">

                <div>

                    <span>
                        Event ID:
                        <?php
                        echo (int)
                            $event['event_id'];
                        ?>
                    </span>

                    <h2>
                        <?php
                        echo htmlspecialchars(
                            $event['title']
                        );
                        ?>
                    </h2>

                </div>


                <a
                    href="events.php"
                    class="admin-reset-btn">

                    Back to Events

                </a>

            </div>


            <form
                action="actions/update_event.php"
                method="POST"
                enctype="multipart/form-data"
                class="admin-event-form">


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
                    name="event_id"
                    value="<?php
                        echo (int)
                            $event['event_id'];
                    ?>">


                <!-- TITLE -->

                <div class="admin-form-group">

                    <label for="event_title">
                        Event Title *
                    </label>

                    <input
                        type="text"
                        id="event_title"
                        name="title"
                        maxlength="180"
                        value="<?php
                            echo htmlspecialchars(
                                $event['title']
                            );
                        ?>"
                        required>

                </div>


                <!-- DESCRIPTION -->

                <div class="admin-form-group">

                    <label for="event_description">
                        Description
                    </label>

                    <textarea
                        id="event_description"
                        name="description"
                        rows="5"><?php
                            echo htmlspecialchars(
                                $event[
                                    'description'
                                ]
                                ?? ''
                            );
                        ?></textarea>

                </div>


                <!-- DATE + TIME -->

                <div class="admin-event-row">


                    <div class="admin-form-group">

                        <label for="event_date">
                            Event Date *
                        </label>

                        <input
                            type="date"
                            id="event_date"
                            name="event_date"
                            value="<?php
                                echo htmlspecialchars(
                                    $event[
                                        'event_date'
                                    ]
                                );
                            ?>"
                            required>

                    </div>


                    <div class="admin-form-group">

                        <label for="start_time">
                            Start Time
                        </label>

                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                            value="<?php
                                echo htmlspecialchars(
                                    $event[
                                        'start_time'
                                    ]
                                    ?? ''
                                );
                            ?>">

                    </div>


                    <div class="admin-form-group">

                        <label for="end_time">
                            End Time
                        </label>

                        <input
                            type="time"
                            id="end_time"
                            name="end_time"
                            value="<?php
                                echo htmlspecialchars(
                                    $event[
                                        'end_time'
                                    ]
                                    ?? ''
                                );
                            ?>">

                    </div>


                </div>


                <!-- LOCATION + URL -->

                <div class="admin-event-row two">


                    <div class="admin-form-group">

                        <label for="event_location">
                            Location
                        </label>

                        <input
                            type="text"
                            id="event_location"
                            name="location"
                            maxlength="255"
                            value="<?php
                                echo htmlspecialchars(
                                    $event[
                                        'location'
                                    ]
                                    ?? ''
                                );
                            ?>">

                    </div>


                    <div class="admin-form-group">

                        <label for="registration_url">
                            Registration URL
                        </label>

                        <input
                            type="url"
                            id="registration_url"
                            name="registration_url"
                            value="<?php
                                echo htmlspecialchars(
                                    $event[
                                        'registration_url'
                                    ]
                                    ?? ''
                                );
                            ?>"
                            placeholder="https://...">

                    </div>


                </div>


                <!-- CURRENT IMAGE -->

                <?php if (
                    !empty(
                        $event['image_path']
                    )
                ): ?>

                    <div class="admin-current-event-image">

                        <label>
                            Current Image
                        </label>

                        <img
                            src="../<?php
                                echo htmlspecialchars(
                                    ltrim(
                                        $event[
                                            'image_path'
                                        ],
                                        '/'
                                    )
                                );
                            ?>"
                            alt="Current Event Image">

                        <small>
                            Upload a new image only
                            if you want to replace this image.
                        </small>

                    </div>

                <?php endif; ?>


                <!-- NEW IMAGE -->

                <div class="admin-form-group">

                    <label for="event_image">
                        Replace Event Image
                    </label>

                    <input
                        type="file"
                        id="event_image"
                        name="event_image"
                        accept=".jpg,.jpeg,.png,.webp">

                </div>


                <div class="admin-edit-buttons">

                    <button
                        type="submit"
                        class="admin-save-reply-btn">

                        Save Changes

                    </button>


                    <a
                        href="events.php"
                        class="admin-cancel-edit-btn">

                        Cancel

                    </a>

                </div>


            </form>

        </section>


    </main>

</div>

</body>

</html>