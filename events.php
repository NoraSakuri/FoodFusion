<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';

function resolveEventImage($imagePath)
{
    $imagePath = trim((string)$imagePath);

    if ($imagePath === '') {
        return '';
    }

    $relativePath = ltrim(
        str_replace('\\', '/', $imagePath),
        '/'
    );

    $fullPath =
        __DIR__ . '/' . $relativePath;


    // Database path exactly exists
    if (is_file($fullPath)) {
        return $relativePath;
    }


    // Remove existing extension
    $basePath = preg_replace(
        '/\.(png|jpg|jpeg|webp)$/i',
        '',
        $relativePath
    );


    // Try supported image types
    $extensions = [
        'png',
        'jpg',
        'jpeg',
        'webp'
    ];


    foreach ($extensions as $extension) {

        $tryPath =
            $basePath . '.' . $extension;

        if (
            is_file(
                __DIR__ . '/' . $tryPath
            )
        ) {

            return $tryPath;
        }
    }


    return '';
}

// ==========================================
// UPCOMING EVENTS
// ==========================================

$upcoming_events = [];

$upcoming_sql = "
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
    WHERE
        status = 'published'
        AND event_date >= CURDATE()
    ORDER BY
        event_date ASC,
        start_time ASC
";

$upcoming_result =
    mysqli_query(
        $conn,
        $upcoming_sql
    );

if ($upcoming_result) {

    while (
        $row =
        mysqli_fetch_assoc(
            $upcoming_result
        )
    ) {

        $upcoming_events[] =
            $row;
    }
}


// ==========================================
// PAST EVENTS
// ==========================================

$past_events = [];

$past_sql = "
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
    WHERE
        status = 'completed'
        OR (
            status = 'published'
            AND event_date < CURDATE()
        )
    ORDER BY
        event_date DESC,
        start_time DESC
";

$past_result =
    mysqli_query(
        $conn,
        $past_sql
    );

if ($past_result) {

    while (
        $row =
        mysqli_fetch_assoc(
            $past_result
        )
    ) {

        $past_events[] =
            $row;
    }
}


// ==========================================
// COUNTS
// ==========================================

$upcoming_count =
    count($upcoming_events);

$past_count =
    count($past_events);


// ==========================================
// NEXT EVENT
// ==========================================

$next_event =
    !empty($upcoming_events)
    ? $upcoming_events[0]
    : null;


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="events-page">


    <!-- ======================================
         HERO
    ======================================= -->

    <section class="events-hero">

        <div class="events-hero-glow"></div>

        <div class="events-container">

            <div class="events-hero-content">

                <span class="events-eyebrow">
                    FOODFUSION EXPERIENCES
                </span>

                <h1>
                    Cook, Learn &
                    <span>Celebrate Together.</span>
                </h1>

                <p>
                    Discover upcoming FoodFusion cooking
                    workshops, culinary activities and
                    memorable events from our community.
                </p>


                <div class="events-hero-actions">

                    <a
                        href="#upcomingEvents"
                        class="events-primary-btn">

                        Explore Upcoming Events
                        

                    </a>

                    <a
                        href="#pastEvents"
                        class="events-secondary-btn">

                        View Past Events

                    </a>

                </div>

            </div>


            <div class="events-hero-stats">

                <div>

                    <strong>
                        <?php
                        echo $upcoming_count;
                        ?>
                    </strong>

                    <span>
                        Upcoming Events
                    </span>

                </div>


                <div>

                    <strong>
                        <?php
                        echo $past_count;
                        ?>
                    </strong>

                    <span>
                        Past Events
                    </span>

                </div>

            </div>

        </div>

    </section>



    <!-- ======================================
         NEXT EVENT SPOTLIGHT
    ======================================= -->

    <?php if ($next_event): ?>

        <section class="event-spotlight-section">

            <div class="events-container">

                <div class="event-spotlight">


                    <div class="event-spotlight-image">

                        <?php

                        $next_event_image =
                            resolveEventImage(
                                $next_event['image_path'] ?? ''
                            );

                        ?>

                        <?php if ($next_event_image !== ''): ?>

                            <img
                                src="<?php echo htmlspecialchars($next_event_image); ?>"
                                alt="<?php echo htmlspecialchars($next_event['title']); ?>">

                        <?php else: ?>

                            <div class="event-image-placeholder">
                                <span>👨‍🍳</span>
                            </div>

                        <?php endif; ?>


                        <span class="next-event-badge">
                            NEXT EVENT
                        </span>

                    </div>


                    <div class="event-spotlight-content">

                        <span class="events-section-label">
                            FEATURED EXPERIENCE
                        </span>


                        <h2>

                            <?php
                            echo htmlspecialchars(
                                $next_event['title']
                            );
                            ?>

                        </h2>


                        <p>

                            <?php
                            echo htmlspecialchars(
                                $next_event['description']
                                    ??
                                    ''
                            );
                            ?>

                        </p>


                        <div class="event-spotlight-meta">


                            <div>

                                <span class="event-meta-icon">
                                    📅
                                </span>

                                <div>

                                    <small>
                                        DATE
                                    </small>

                                    <strong>

                                        <?php
                                        echo date(
                                            'l, d F Y',
                                            strtotime(
                                                $next_event['event_date']
                                            )
                                        );
                                        ?>

                                    </strong>

                                </div>

                            </div>


                            <?php if (
                                !empty($next_event['start_time'])
                            ): ?>

                                <div>

                                    <span class="event-meta-icon">
                                        🕒
                                    </span>

                                    <div>

                                        <small>
                                            TIME
                                        </small>

                                        <strong>

                                            <?php
                                            echo date(
                                                'g:i A',
                                                strtotime(
                                                    $next_event['start_time']
                                                )
                                            );
                                            ?>

                                            <?php if (
                                                !empty($next_event['end_time'])
                                            ): ?>

                                                –
                                                <?php
                                                echo date(
                                                    'g:i A',
                                                    strtotime(
                                                        $next_event['end_time']
                                                    )
                                                );
                                                ?>

                                            <?php endif; ?>

                                        </strong>

                                    </div>

                                </div>

                            <?php endif; ?>


                            <div>

                                <span class="event-meta-icon">
                                    📍
                                </span>

                                <div>

                                    <small>
                                        LOCATION
                                    </small>

                                    <strong>

                                        <?php
                                        echo htmlspecialchars(
                                            $next_event['location']
                                                ?:
                                                'FoodFusion'
                                        );
                                        ?>

                                    </strong>

                                </div>

                            </div>


                        </div>


                        <div class="event-spotlight-actions">

                            <?php if (
                                !empty($next_event['registration_url'])
                            ): ?>

                                <a
                                    href="<?php
                                            echo htmlspecialchars(
                                                $next_event['registration_url']
                                            );
                                            ?>"
                                    class="event-register-btn"
                                    target="_blank"
                                    rel="noopener noreferrer">

                                    Reserve Your Place →

                                </a>

                            <?php else: ?>

                                <a
                                    href="contact.php"
                                    class="event-register-btn">

                                    Event Enquiry →

                                </a>

                            <?php endif; ?>


                        </div>

                    </div>

                </div>

            </div>

        </section>

    <?php endif; ?>



    <!-- ======================================
         UPCOMING EVENTS
    ======================================= -->

    <section
        class="events-list-section"
        id="upcomingEvents">

        <div class="events-container">


            <div class="events-section-heading">

                <div>

                    <span class="events-section-label">
                        WHAT'S COMING NEXT
                    </span>

                    <h2>
                        Upcoming Events
                    </h2>

                    <p>
                        Join our upcoming cooking classes,
                        workshops and community experiences.
                    </p>

                </div>


                <span class="event-count-badge">

                    <?php
                    echo $upcoming_count;
                    ?>

                    Upcoming

                </span>

            </div>



            <?php if (
                !empty($upcoming_events)
            ): ?>


                <div class="events-card-grid">


                    <?php foreach (
                        $upcoming_events
                        as $event
                    ): ?>


                        <article class="event-card upcoming">


                            <div class="event-card-image">


                                <?php

                                $event_image =
                                    resolveEventImage(
                                        $event['image_path'] ?? ''
                                    );

                                ?>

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

                                    <div class="event-image-placeholder">

                                        <span>
                                            🍳
                                        </span>

                                    </div>

                                <?php endif; ?>


                                <div class="event-date-box">

                                    <strong>

                                        <?php
                                        echo date(
                                            'd',
                                            strtotime(
                                                $event['event_date']
                                            )
                                        );
                                        ?>

                                    </strong>

                                    <span>

                                        <?php
                                        echo strtoupper(
                                            date(
                                                'M',
                                                strtotime(
                                                    $event['event_date']
                                                )
                                            )
                                        );
                                        ?>

                                    </span>

                                </div>


                                <span class="event-status upcoming-status">

                                    Upcoming

                                </span>

                            </div>


                            <div class="event-card-content">


                                <span class="event-card-date">

                                    <?php
                                    echo date(
                                        'l, d F Y',
                                        strtotime(
                                            $event['event_date']
                                        )
                                    );
                                    ?>

                                </span>


                                <h3>

                                    <?php
                                    echo htmlspecialchars(
                                        $event['title']
                                    );
                                    ?>

                                </h3>


                                <p>

                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $event['description']
                                                ??
                                                '',
                                            0,
                                            145,
                                            '...'
                                        )
                                    );
                                    ?>

                                </p>


                                <div class="event-card-details">


                                    <?php if (
                                        !empty($event['start_time'])
                                    ): ?>

                                        <span>

                                            🕒

                                            <?php
                                            echo date(
                                                'g:i A',
                                                strtotime(
                                                    $event['start_time']
                                                )
                                            );
                                            ?>

                                        </span>

                                    <?php endif; ?>


                                    <span>

                                        📍

                                        <?php
                                        echo htmlspecialchars(
                                            $event['location']
                                                ?:
                                                'FoodFusion'
                                        );
                                        ?>

                                    </span>


                                </div>


                                <div class="event-card-footer">


                                    <div class="event-card-footer">

                                        <a
                                            href="event_details.php?id=<?php
                                                                        echo (int)$event['event_id'];
                                                                        ?>">

                                            View Details
                                            <span>→</span>

                                        </a>

                                    </div>


                                </div>

                            </div>

                        </article>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <div class="events-empty-state">

                    <div>
                        📅
                    </div>

                    <h3>
                        No Upcoming Events Yet
                    </h3>

                    <p>
                        New FoodFusion events will appear
                        here when they are announced.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </section>



    <!-- ======================================
         PAST EVENTS
    ======================================= -->

    <section
        class="past-events-section"
        id="pastEvents">


        <div class="events-container">


            <div class="events-section-heading">

                <div>

                    <span class="events-section-label">
                        FOODFUSION MEMORIES
                    </span>

                    <h2>
                        Past Events
                    </h2>

                    <p>
                        Take a look back at previous
                        FoodFusion cooking experiences
                        and community activities.
                    </p>

                </div>


                <span class="event-count-badge past">

                    <?php
                    echo $past_count;
                    ?>

                    Completed

                </span>

            </div>


            <?php if (
                !empty($past_events)
            ): ?>


                <div class="past-events-grid">


                    <?php foreach (
                        $past_events
                        as $event
                    ): ?>


                        <article class="past-event-card">


                            <div class="past-event-image">


                                <?php

                                $past_event_image =
                                    resolveEventImage(
                                        $event['image_path'] ?? ''
                                    );

                                ?>

                                <?php if ($past_event_image !== ''): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($past_event_image); ?>"
                                        alt="<?php echo htmlspecialchars($event['title']); ?>">

                                <?php else: ?>

                                    <div class="event-image-placeholder">
                                        <span>🍝</span>
                                    </div>

                                <?php endif; ?>


                                <span class="event-status completed-status">

                                    Completed

                                </span>

                            </div>


                            <div class="past-event-content">


                                <span class="past-event-date">

                                    <?php
                                    echo date(
                                        'd M Y',
                                        strtotime(
                                            $event['event_date']
                                        )
                                    );
                                    ?>

                                </span>


                                <h3>

                                    <?php
                                    echo htmlspecialchars(
                                        $event['title']
                                    );
                                    ?>

                                </h3>


                                <p>

                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $event['description']
                                                ??
                                                '',
                                            0,
                                            120,
                                            '...'
                                        )
                                    );
                                    ?>

                                </p>


                                <div class="past-event-location">

                                    📍

                                    <?php
                                    echo htmlspecialchars(
                                        $event['location']
                                            ?:
                                            'FoodFusion'
                                    );
                                    ?>

                                </div>

                                <a
                                    href="event_details.php?id=<?php
                                                                echo (int)$event['event_id'];
                                                                ?>"
                                    class="past-event-view-btn">

                                    View Details →

                                </a>

                            </div>

                        </article>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>


                <div class="events-empty-state">

                    <div>
                        ✨
                    </div>

                    <h3>
                        No Past Events Yet
                    </h3>

                    <p>
                        Completed FoodFusion events
                        will be shown here.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </section>


</main>


<?php
include 'includes/footer.php';
?>