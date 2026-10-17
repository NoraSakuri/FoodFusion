<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';


/* ==========================================
   EVENT JOIN CSRF
========================================== */

if (
    isset($_SESSION['user_id']) &&
    empty($_SESSION['event_join_csrf'])
) {
    $_SESSION['event_join_csrf'] =
        bin2hex(random_bytes(32));
}


// ==========================================
// IMAGE HELPER
// Supports PNG / JPG / JPEG / WEBP
// ==========================================

function resolveEventDetailImage($imagePath)
{
    $imagePath = trim((string)$imagePath);

    if ($imagePath === '') {
        return '';
    }

    $relativePath = ltrim(
        str_replace('\\', '/', $imagePath),
        '/'
    );

    // Exact path from database
    if (is_file(__DIR__ . '/' . $relativePath)) {
        return $relativePath;
    }

    $filename = pathinfo(
        $relativePath,
        PATHINFO_FILENAME
    );

    $folders = [
        'assets/images/events/',
        'images/events/'
    ];

    $extensions = [
        'png',
        'jpg',
        'jpeg',
        'webp'
    ];

    foreach ($folders as $folder) {

        foreach ($extensions as $extension) {

            $tryPath =
                $folder .
                $filename .
                '.' .
                $extension;

            if (
                is_file(
                    __DIR__ . '/' . $tryPath
                )
            ) {
                return $tryPath;
            }
        }
    }

    return '';
}


// ==========================================
// GET EVENT ID
// ==========================================

$event_id =
    isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($event_id <= 0) {

    header('Location: events.php');
    exit;
}


// ==========================================
// GET EVENT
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
    WHERE
        event_id = ?
        AND status IN (
            'published',
            'completed'
        )
    LIMIT 1
";

$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $event_id
);

mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result(
        $stmt
    );

$event =
    mysqli_fetch_assoc(
        $result
    );

mysqli_stmt_close($stmt);


// Event not found
if (!$event) {

    header('Location: events.php');
    exit;
}


// ==========================================
// EVENT STATUS
// ==========================================

$today =
    date('Y-m-d');

$is_past =
    $event['status'] === 'completed'
    ||
    $event['event_date'] < $today;

$is_upcoming =
    !$is_past;


// ==========================================
// EVENT IMAGE
// ==========================================

$event_image =
    resolveEventDetailImage(
        $event['image_path'] ?? ''
    );


/* ==========================================
   CHECK EVENT JOIN STATUS
========================================== */

$is_joined = false;

if (isset($_SESSION['user_id'])) {

    $join_user_id =
        (int) $_SESSION['user_id'];

    $check_join_sql = "
        SELECT participant_id
        FROM event_participants
        WHERE event_id = ?
          AND user_id = ?
        LIMIT 1
    ";

    $check_join_stmt =
        mysqli_prepare($conn, $check_join_sql);

    mysqli_stmt_bind_param(
        $check_join_stmt,
        "ii",
        $event_id,
        $join_user_id
    );

    mysqli_stmt_execute($check_join_stmt);

    $join_result =
        mysqli_stmt_get_result($check_join_stmt);

    $is_joined =
        mysqli_num_rows($join_result) > 0;

    mysqli_stmt_close($check_join_stmt);
}

/* ==========================================
   EVENT PARTICIPANTS COUNT
========================================== */

$joined_count = 0;

$count_sql = "
    SELECT COUNT(*) AS total
    FROM event_participants
    WHERE event_id = ?
";

$count_stmt = mysqli_prepare($conn, $count_sql);

mysqli_stmt_bind_param(
    $count_stmt,
    "i",
    $event_id
);

mysqli_stmt_execute($count_stmt);

$count_result =
    mysqli_stmt_get_result($count_stmt);

$count_row =
    mysqli_fetch_assoc($count_result);

$joined_count = (int) ($count_row['total'] ?? 0);

mysqli_stmt_close($count_stmt);


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="event-detail-page">


    <?php
    $join_message = [
        'success' => 'You have joined this event!',
        'cancelled' => 'You have cancelled your join.',
        'closed' => 'Registration is closed.'
    ];

    $join_status = $_GET['join'] ?? '';
    ?>

    <?php if (isset($join_message[$join_status])): ?>

        <div class="event-join-message">
            <?php echo htmlspecialchars(
                $join_message[$join_status],
                ENT_QUOTES,
                'UTF-8'
            ); ?>
        </div>

    <?php endif; ?>

    <!-- ======================================
         EVENT HERO
    ======================================= -->

    <section class="event-detail-hero">

        <div class="event-detail-container">

            <a
                href="events.php"
                class="event-detail-back">

                ← All Events

            </a>


            <div class="event-detail-layout">


                <!-- IMAGE -->
                <div class="event-detail-image">


                    <?php if ($event_image !== ''): ?>

                        <img
                            src="<?php
                                    echo htmlspecialchars(
                                        $event_image
                                    );
                                    ?>"
                            alt="<?php
                                    echo htmlspecialchars(
                                        $event['title']
                                    );
                                    ?>">

                    <?php else: ?>

                        <div class="event-detail-placeholder">

                            <span>👨‍🍳</span>

                            <p>
                                FoodFusion Event
                            </p>

                        </div>

                    <?php endif; ?>


                    <?php if ($is_upcoming): ?>

                        <span class="event-detail-status upcoming">

                            Upcoming Event

                        </span>

                    <?php else: ?>

                        <span class="event-detail-status completed">

                            Completed Event

                        </span>

                    <?php endif; ?>


                </div>



                <!-- CONTENT -->
                <div class="event-detail-content">


                    <span class="event-detail-eyebrow">

                        FOODFUSION EXPERIENCE

                    </span>


                    <h1>

                        <?php
                        echo htmlspecialchars(
                            $event['title']
                        );
                        ?>

                    </h1>


                    <?php if (
                        !empty($event['description'])
                    ): ?>

                        <p class="event-detail-description">

                            <?php
                            echo nl2br(
                                htmlspecialchars(
                                    $event['description']
                                )
                            );
                            ?>

                        </p>

                    <?php endif; ?>



                    <!-- EVENT INFO -->

                    <div class="event-detail-info-grid">


                        <!-- DATE -->
                        <div class="event-detail-info-card">

                            <div class="event-detail-info-icon">
                                📅
                            </div>

                            <div>

                                <span>
                                    DATE
                                </span>

                                <strong>

                                    <?php
                                    echo date(
                                        'l, d F Y',
                                        strtotime(
                                            $event['event_date']
                                        )
                                    );
                                    ?>

                                </strong>

                            </div>

                        </div>



                        <!-- TIME -->
                        <?php if (
                            !empty($event['start_time'])
                        ): ?>

                            <div class="event-detail-info-card">

                                <div class="event-detail-info-icon">
                                    🕒
                                </div>

                                <div>

                                    <span>
                                        TIME
                                    </span>

                                    <strong>

                                        <?php
                                        echo date(
                                            'g:i A',
                                            strtotime(
                                                $event['start_time']
                                            )
                                        );
                                        ?>

                                        <?php if (
                                            !empty($event['end_time'])
                                        ): ?>

                                            –

                                            <?php
                                            echo date(
                                                'g:i A',
                                                strtotime(
                                                    $event['end_time']
                                                )
                                            );
                                            ?>

                                        <?php endif; ?>

                                    </strong>

                                </div>

                            </div>

                        <?php endif; ?>



                        <!-- LOCATION -->
                        <div class="event-detail-info-card">

                            <div class="event-detail-info-icon">
                                📍
                            </div>

                            <div>

                                <span>
                                    LOCATION
                                </span>

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $event['location']
                                            ?:
                                            'FoodFusion'
                                    );
                                    ?>

                                </strong>

                            </div>

                        </div>



                        <!-- STATUS -->
                        <div class="event-detail-info-card">

                            <div class="event-detail-info-icon">

                                <?php
                                echo $is_upcoming
                                    ? '✨'
                                    : '✓';
                                ?>

                            </div>

                            <div>

                                <span>
                                    EVENT STATUS
                                </span>

                                <strong>

                                    <?php
                                    echo $is_upcoming
                                        ? 'Registration Open'
                                        : 'Event Completed';
                                    ?>

                                </strong>

                            </div>

                        </div>


                    </div>


                    <!-- EVENT PARTICIPANTS COUNT -->

                    <div class="event-joined-count">

                        <span class="event-joined-icon">
                            👥
                        </span>

                        <div class="event-joined-info">

                            <strong>
                                <?php echo $joined_count; ?>
                                <?php echo $joined_count === 1
                                    ? 'Person Joined'
                                    : 'People Joined'; ?>
                            </strong>

                            <span>
                                <?php if ($is_upcoming): ?>
                                    Join other food lovers at this event!
                                <?php else: ?>
                                    Total registered participants
                                <?php endif; ?>
                            </span>

                        </div>

                    </div>


                    <!-- ACTIONS -->

                    <div class="event-detail-actions">

                        <?php if ($is_upcoming): ?>

                            <?php if (!isset($_SESSION['user_id'])): ?>

                                <button
                                    type="button"
                                    class="event-detail-primary-btn"
                                    onclick="openLoginModal()">

                                    Login to Join Event →

                                </button>

                            <?php else: ?>

                                <form
                                    action="/actions/join_event.php"
                                    method="POST">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars(
                                                    $_SESSION['event_join_csrf'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>">

                                    <input
                                        type="hidden"
                                        name="event_id"
                                        value="<?php echo (int) $event_id; ?>">

                                    <input
                                        type="hidden"
                                        name="join_action"
                                        value="<?php echo $is_joined
                                                    ? 'cancel'
                                                    : 'join'; ?>">

                                    <button
                                        type="submit"
                                        class="event-detail-primary-btn">

                                        <?php echo $is_joined
                                            ? '✓ Joined — Cancel Join'
                                            : 'Join Event →'; ?>

                                    </button>

                                </form>

                            <?php endif; ?>

                        <?php endif; ?>


                        <?php if ($is_upcoming): ?>


                            <?php if (
                                !empty($event['registration_url'])
                            ): ?>

                                <a
                                    href="<?php
                                            echo htmlspecialchars(
                                                $event['registration_url']
                                            );
                                            ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="event-detail-primary-btn">

                                    Reserve Your Place
                                    <span>→</span>

                                </a>


                            <?php else: ?>


                                <a
                                    href="contact.php"
                                    class="event-detail-primary-btn">

                                    Event Enquiry
                                    <span>→</span>

                                </a>


                            <?php endif; ?>


                        <?php endif; ?>


                        <a
                            href="events.php"
                            class="event-detail-secondary-btn">

                            Browse All Events

                        </a>


                    </div>


                    <?php if ($is_past): ?>

                        <div class="event-completed-note">

                            <span>✓</span>

                            <div>

                                <strong>
                                    This event has been completed.
                                </strong>

                                <p>
                                    Explore our upcoming events
                                    to discover your next
                                    FoodFusion experience.
                                </p>

                            </div>

                        </div>

                    <?php endif; ?>


                </div>

            </div>

        </div>

    </section>


</main>


<?php
include 'includes/footer.php';
?>