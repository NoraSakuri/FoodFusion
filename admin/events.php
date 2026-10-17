<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/admin_auth.php';
require_once '../includes/csrf.php';


/* ==========================================
   ADMIN EVENT PARTICIPANTS
========================================== */

$eventParticipants = [];

$participantsSql = "
    SELECT
        ep.event_id,
        ep.user_id,
        u.first_name,
        ep.joined_at
    FROM event_participants AS ep
    INNER JOIN users AS u
        ON ep.user_id = u.user_id
    ORDER BY ep.joined_at DESC
";

$participantsResult = mysqli_query(
    $conn,
    $participantsSql
);

if ($participantsResult) {

    while (
        $participant = mysqli_fetch_assoc(
            $participantsResult
        )
    ) {
        $id = (int) $participant['event_id'];

        if (!isset($eventParticipants[$id])) {
            $eventParticipants[$id] = [];
        }

        $eventParticipants[$id][] = [
            'name' => $participant['first_name'],
            'joined_at' => $participant['joined_at']
        ];
    }

    mysqli_free_result($participantsResult);
}


// ==========================================
// LOAD EVENTS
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
        status,
        created_at
    FROM cooking_events
    ORDER BY event_date ASC, start_time ASC
";


$result =
    mysqli_query(
        $conn,
        $sql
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
        Events | FoodFusion Admin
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
                        Cooking Events
                    </h1>

                    <p>
                        Create and manage upcoming
                        FoodFusion cooking events.
                    </p>

                </div>

            </header>


            <!-- SUCCESS MESSAGE -->

            <?php if (
                isset($_GET['event']) &&
                $_GET['event'] === 'created'
            ): ?>

                <div class="admin-alert success">
                    Event created successfully.
                </div>

            <?php endif; ?>
            <?php if (
                isset($_GET['event']) &&
                $_GET['event'] === 'status_updated'
            ): ?>

                <div class="admin-alert success">

                    Event status updated successfully.

                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['event']) &&
                $_GET['event'] === 'deleted'
            ): ?>

                <div class="admin-alert success">

                    Event deleted successfully.

                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['event']) &&
                $_GET['event'] === 'error'
            ): ?>

                <div class="admin-alert error">
                    Unable to create event.
                </div>

            <?php endif; ?>
            <?php if (
                isset($_GET['event']) &&
                $_GET['event'] === 'updated'
            ): ?>

                <div class="admin-alert success">

                    Event updated successfully.

                </div>

            <?php endif; ?>


            <!-- =====================================
             ADD EVENT
        ====================================== -->

            <section class="admin-panel">

                <div class="admin-panel-heading">

                    <div>

                        <span>
                            New Event
                        </span>

                        <h2>
                            Add Cooking Event
                        </h2>

                    </div>

                </div>


                <form
                    action="actions/add_event.php"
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


                    <div class="admin-form-group">

                        <label for="event_title">
                            Event Title *
                        </label>

                        <input
                            type="text"
                            id="event_title"
                            name="title"
                            maxlength="180"
                            required>

                    </div>


                    <div class="admin-form-group">

                        <label for="event_description">
                            Description
                        </label>

                        <textarea
                            id="event_description"
                            name="description"
                            rows="4"></textarea>

                    </div>


                    <div class="admin-event-row">


                        <div class="admin-form-group">

                            <label for="event_date">
                                Event Date *
                            </label>

                            <input
                                type="date"
                                id="event_date"
                                name="event_date"
                                required>

                        </div>


                        <div class="admin-form-group">

                            <label for="start_time">
                                Start Time
                            </label>

                            <input
                                type="time"
                                id="start_time"
                                name="start_time">

                        </div>


                        <div class="admin-form-group">

                            <label for="end_time">
                                End Time
                            </label>

                            <input
                                type="time"
                                id="end_time"
                                name="end_time">

                        </div>


                    </div>


                    <div class="admin-event-row two">


                        <div class="admin-form-group">

                            <label for="event_location">
                                Location
                            </label>

                            <input
                                type="text"
                                id="event_location"
                                name="location"
                                maxlength="255">

                        </div>


                        <div class="admin-form-group">

                            <label for="registration_url">
                                Registration URL
                            </label>

                            <input
                                type="url"
                                id="registration_url"
                                name="registration_url"
                                placeholder="https://...">

                        </div>


                    </div>


                    <div class="admin-form-group">

                        <label for="event_image">
                            Event Image
                        </label>

                        <input
                            type="file"
                            id="event_image"
                            name="event_image"
                            accept=".jpg,.jpeg,.png,.webp">

                    </div>


                    <button
                        type="submit"
                        class="admin-save-reply-btn">

                        Add Event

                    </button>


                </form>

            </section>


            <!-- =====================================
             EVENT LIST
        ====================================== -->

            <section
                class="admin-panel"
                style="margin-top:20px;">

                <div class="admin-panel-heading">

                    <div>

                        <span>
                            Events
                        </span>

                        <h2>
                            Event List
                        </h2>

                    </div>

                    <strong class="admin-result-count">

                        <?php
                        echo mysqli_num_rows(
                            $result
                        );
                        ?>

                        event(s)

                    </strong>

                </div>


                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>

                            <tr>

                                <th>Event</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Location</th>
                                <th>Status</th>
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
                                    $event =
                                    mysqli_fetch_assoc(
                                        $result
                                    )
                                ): ?>


                                    <tr>


                                        <td>

                                            <div class="admin-event-cell">


                                                <?php if (
                                                    !empty($event['image_path'])
                                                ): ?>

                                                    <img
                                                        src="../<?php
                                                                echo htmlspecialchars(
                                                                    ltrim(
                                                                        $event['image_path'],
                                                                        '/'
                                                                    )
                                                                );
                                                                ?>"
                                                        alt="Event">

                                                <?php else: ?>

                                                    <div
                                                        class="admin-event-placeholder">
                                                        📅
                                                    </div>

                                                <?php endif; ?>


                                                <div>

                                                    <strong>

                                                        <?php
                                                        echo htmlspecialchars(
                                                            $event['title']
                                                        );
                                                        ?>

                                                    </strong>

                                                    <small>
                                                        Event ID:
                                                        <?php
                                                        echo (int)
                                                        $event['event_id'];
                                                        ?>
                                                    </small>

                                                </div>

                                            </div>

                                        </td>


                                        <td>

                                            <?php
                                            echo date(
                                                'd M Y',
                                                strtotime(
                                                    $event['event_date']
                                                )
                                            );
                                            ?>

                                        </td>


                                        <td>

                                            <?php

                                            if (
                                                !empty($event['start_time'])
                                            ) {

                                                echo date(
                                                    'h:i A',
                                                    strtotime(
                                                        $event['start_time']
                                                    )
                                                );

                                                if (
                                                    !empty($event['end_time'])
                                                ) {

                                                    echo ' - ';

                                                    echo date(
                                                        'h:i A',
                                                        strtotime(
                                                            $event['end_time']
                                                        )
                                                    );
                                                }
                                            } else {

                                                echo '-';
                                            }

                                            ?>

                                        </td>


                                        <td>

                                            <?php
                                            echo htmlspecialchars(
                                                $event['location']
                                                    ?: '-'
                                            );
                                            ?>

                                        </td>


                                        <td>

                                            <span
                                                class="admin-event-status <?php
                                                                            echo htmlspecialchars(
                                                                                $event['status']
                                                                            );
                                                                            ?>">

                                                <?php
                                                echo ucfirst(
                                                    htmlspecialchars(
                                                        $event['status']
                                                    )
                                                );
                                                ?>

                                            </span>

                                        </td>
                                        <td>

                                            <div class="admin-event-actions">


                                                <?php
                                                $participantEventId = (int) $event['event_id'];

                                                $joinedCount = count(
                                                    $eventParticipants[$participantEventId] ?? []
                                                );
                                                ?>

                                                <button
                                                    type="button"
                                                    class="admin-joined-users-btn"
                                                    data-event-id="<?php echo $participantEventId; ?>"
                                                    data-event-title="<?php echo htmlspecialchars(
                                                                            $event['title'],
                                                                            ENT_QUOTES,
                                                                            'UTF-8'
                                                                        ); ?>">


                                                    <?php
                                                    if (
                                                        $event['status'] === 'completed' &&
                                                        $joinedCount === 0
                                                    ) {
                                                        echo '👥 No Records';
                                                    } else {
                                                        echo '👥 Joined Users (' . $joinedCount . ')';
                                                    }
                                                    ?>


                                                </button>


                                                <?php if (
                                                    $event['status'] === 'draft'
                                                ): ?>


                                                    <form
                                                        action="actions/update_event_status.php"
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
                                                            name="event_id"
                                                            value="<?php
                                                                    echo (int)
                                                                    $event['event_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="published">

                                                        <button
                                                            type="submit"
                                                            class="admin-event-publish-btn">

                                                            Publish

                                                        </button>

                                                    </form>

                                                <?php endif; ?>
                                                <a
                                                    href="edit_event.php?id=<?php
                                                                            echo (int) $event['event_id'];
                                                                            ?>"
                                                    class="admin-event-edit-btn">

                                                    Edit

                                                </a>

                                                <?php if (
                                                    $event['status'] !== 'cancelled'
                                                ): ?>

                                                    <form
                                                        action="actions/update_event_status.php"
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
                                                            name="event_id"
                                                            value="<?php
                                                                    echo (int)
                                                                    $event['event_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="cancelled">

                                                        <button
                                                            type="submit"
                                                            class="admin-event-cancel-btn">

                                                            Cancel

                                                        </button>

                                                    </form>

                                                <?php endif; ?>


                                                <?php if (
                                                    $event['status'] !== 'completed'
                                                ): ?>

                                                    <form
                                                        action="actions/update_event_status.php"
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
                                                            name="event_id"
                                                            value="<?php
                                                                    echo (int)
                                                                    $event['event_id'];
                                                                    ?>">

                                                        <input
                                                            type="hidden"
                                                            name="status"
                                                            value="completed">

                                                        <button
                                                            type="submit"
                                                            class="admin-event-complete-btn">

                                                            Complete

                                                        </button>

                                                    </form>

                                                <?php endif; ?>


                                                <form
                                                    action="actions/delete_event.php"
                                                    method="POST"
                                                    onsubmit="
                return confirm(
                    'Delete this event permanently?'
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
                                                        name="event_id"
                                                        value="<?php
                                                                echo (int)
                                                                $event['event_id'];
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

                                        No events found.

                                    </td>

                                </tr>


                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </section>


        </main>

    </div>

    <!-- ADMIN JOINED USERS MODAL -->
    <div
        id="adminJoinedModal"
        class="admin-joined-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="joinedModalTitle"
        hidden>

        <div class="admin-joined-modal-content">

            <button
                type="button"
                id="closeJoinedModal"
                class="admin-joined-close"
                aria-label="Close">
                &times;
            </button>

            <h2 id="joinedModalTitle">
                Joined Users
            </h2>

            <p id="joinedEventTitle"></p>

            <div id="joinedUsersList"></div>

        </div>
    </div>

    <script type="application/json" id="eventParticipantsData">
        <?php
        echo json_encode(
            $eventParticipants,
            JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_INVALID_UTF8_SUBSTITUTE
        );
        ?>
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const modal =
                document.getElementById('adminJoinedModal');

            const closeButton =
                document.getElementById('closeJoinedModal');

            const title =
                document.getElementById('joinedEventTitle');

            const list =
                document.getElementById('joinedUsersList');

            const dataElement =
                document.getElementById('eventParticipantsData');

            const participants = JSON.parse(
                dataElement.textContent
            );

            let lastButton = null;

            function closeModal() {
                modal.hidden = true;

                if (lastButton) {
                    lastButton.focus();
                }
            }

            document.querySelectorAll(
                '.admin-joined-users-btn'
            ).forEach(function(button) {

                button.addEventListener('click', function() {

                    const eventId = button.dataset.eventId;
                    const eventTitle = button.dataset.eventTitle;

                    const users = participants[eventId] || [];

                    lastButton = button;
                    title.textContent = eventTitle;
                    list.replaceChildren();

                    if (users.length === 0) {
                        const empty = document.createElement('p');

                        empty.className = 'admin-joined-empty';
                        empty.textContent = 'No users joined yet.';

                        list.appendChild(empty);
                    }

                    users.forEach(function(user) {

                        const row = document.createElement('div');
                        row.className = 'admin-joined-person';

                        const avatar = document.createElement('div');
                        avatar.className = 'admin-joined-avatar';
                        avatar.textContent =
                            (user.name || '?').charAt(0).toUpperCase();

                        const info = document.createElement('div');
                        info.className = 'admin-joined-person-info';

                        const name = document.createElement('strong');
                        name.textContent = user.name;

                        const time = document.createElement('small');
                        time.textContent = 'Joined: ' + user.joined_at;

                        info.appendChild(name);
                        info.appendChild(time);

                        row.appendChild(avatar);
                        row.appendChild(info);

                        list.appendChild(row);
                    });

                    modal.hidden = false;
                    closeButton.focus();
                });
            });

            closeButton.addEventListener('click', closeModal);

            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && !modal.hidden) {
                    closeModal();
                }
            });

        });
    </script>

</body>

</html>