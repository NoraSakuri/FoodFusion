<?php

session_start();

require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/home_functions.php';

function resolveHomeEventImage($imagePath)
{
    $imagePath = trim((string)$imagePath);

    if ($imagePath === '') {
        return '';
    }

    $relativePath = ltrim(
        str_replace('\\', '/', $imagePath),
        '/'
    );

    // Exact path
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
// HOME PAGE DATA
// ==========================================

$home_mission =
    getHomeMission($conn);

$featured_recipes =
    getFeaturedRecipes(
        $conn,
        3
    );

$culinary_trends =
    getCulinaryTrends(
        $conn,
        3
    );

$upcoming_events =
    getUpcomingEvents(
        $conn,
        6
    );

$social_links =
    getSocialLinks($conn);


include 'includes/header.php';
include 'includes/navbar.php';



// ==========================================
// REGISTRATION MESSAGE
// ==========================================

$toast_type = '';
$toast_title = '';
$toast_message = '';

if (isset($_GET['register'])) {

    $register_status = $_GET['register'];

    if ($register_status === 'success') {

        $toast_type = 'success';
        $toast_title = 'Registration Successful';
        $toast_message = 'Your account has been created. You can now log in.';
    } elseif ($register_status === 'email_exists') {

        $toast_type = 'error';
        $toast_title = 'Email Already Exists';
        $toast_message = 'This email is already registered.';
    } elseif ($register_status === 'password_mismatch') {

        $toast_type = 'error';
        $toast_title = 'Password Mismatch';
        $toast_message = 'Passwords do not match.';
    } elseif ($register_status === 'short_password') {

        $toast_type = 'error';
        $toast_title = 'Password Too Short';
        $toast_message = 'Password must be at least 8 characters.';
    } elseif ($register_status === 'invalid_email') {

        $toast_type = 'error';
        $toast_title = 'Invalid Email';
        $toast_message = 'Please enter a valid email address.';
    } elseif ($register_status === 'empty') {

        $toast_type = 'error';
        $toast_title = 'Missing Information';
        $toast_message = 'Please complete all required fields.';
    } else {

        $toast_type = 'error';
        $toast_title = 'Registration Failed';
        $toast_message = 'Please try again.';
    }
}

// ==========================================
// LOGIN MESSAGE
// ==========================================

if (isset($_GET['login'])) {

    $login_status = $_GET['login'];

    if ($login_status === 'success') {

        $toast_type = 'success';
        $toast_title = 'Login Successful';

        $first_name =
            $_SESSION['first_name']
            ?? 'Member';

        $toast_message =
            'Welcome back, '
            . $first_name
            . '!';
    } elseif ($login_status === 'wrong') {

        $toast_type = 'error';
        $toast_title = 'Login Failed';

        $remaining =
            isset($_GET['remaining'])
            ? (int) $_GET['remaining']
            : 0;

        if ($remaining > 0) {

            $toast_message =
                'Incorrect password. '
                . $remaining
                . ' attempt(s) remaining.';
        } else {

            $toast_message =
                'Incorrect email or password.';
        }
    } elseif ($login_status === 'invalid') {

        $toast_type = 'error';
        $toast_title = 'Login Failed';

        $toast_message =
            'Incorrect email or password.';
    } elseif ($login_status === 'empty') {

        $toast_type = 'error';
        $toast_title = 'Login Failed';

        $toast_message =
            'Please enter your email and password.';
    } elseif ($login_status === 'inactive') {

        $toast_type = 'error';
        $toast_title = 'Account Inactive';

        $toast_message =
            'This account is currently inactive.';
    } elseif ($login_status === 'locked') {

        $toast_type = 'error';
        $toast_title = 'Account Locked';

        $minutes =
            isset($_GET['minutes'])
            ? (int) $_GET['minutes']
            : 3;

        $toast_message =
            'Too many failed login attempts. '
            . 'Please try again in about '
            . $minutes
            . ' minute(s).';
    }
}
?>
<?php if (!empty($toast_message)): ?>

    <div
        class="toast toast-<?php echo $toast_type; ?>"
        id="foodfusionToast">

        <div class="toast-text">

            <strong>
                <?php echo htmlspecialchars($toast_title); ?>
            </strong>

            <span>
                <?php echo htmlspecialchars($toast_message); ?>
            </span>

        </div>

        <button
            type="button"
            class="toast-close"
            onclick="closeToast()">
            &times;
        </button>

    </div>

<?php endif; ?>
<section class="hero">

    <div class="hero-content">

        <span class="hero-tag">Welcome to FoodFusion</span>

        <h1>
            Discover, Cook
            <span>& Share</span>
        </h1>

        <p>
            Explore delicious Italian recipes, discover new cooking ideas,
            and connect with a community that loves food as much as you do.
        </p>

        <div class="hero-buttons">

            <a href="recipes.php" class="btn-primary">
                Explore Recipes
            </a>

            <?php if (!isset($_SESSION['user_id'])): ?>

                <button
                    type="button"
                    class="join-us-btn"
                    onclick="openRegisterModal()">
                    Join Us
                </button>

            <?php else: ?>

                <button
                    type="button"
                    class="join-us-disabled"
                    disabled>
                    ✓ Joined
                </button>

            <?php endif; ?>

        </div>

    </div>


    <div class="hero-image">

        <div class="hero-image-circle hero-slider">

            <img
                src="assets/images/recipes/MargheritaPizza.png"
                alt="Margherita Pizza"
                class="hero-slide active">

            <img
                src="assets/images/recipes/SpaghettiCarbonara.png"
                alt="Spaghetti Carbonara"
                class="hero-slide">

            <img
                src="assets/images/recipes/LasagnaBolognese.png"
                alt="Lasagna Bolognese"
                class="hero-slide">

            <img
                src="assets/images/recipes/Tiramisu.png"
                alt="Tiramisu"
                class="hero-slide">

            <img
                src="assets/images/recipes/Bruschetta.png"
                alt="Bruschetta"
                class="hero-slide">

            <div class="hero-slide-dots">

                <button
                    class="hero-dot active"
                    data-slide="0"
                    aria-label="Show slide 1">
                </button>

                <button
                    class="hero-dot"
                    data-slide="1"
                    aria-label="Show slide 2">
                </button>

                <button
                    class="hero-dot"
                    data-slide="2"
                    aria-label="Show slide 3">
                </button>

                <button
                    class="hero-dot"
                    data-slide="3"
                    aria-label="Show slide 4">
                </button>

                <button
                    class="hero-dot"
                    data-slide="4"
                    aria-label="Show slide 5">
                </button>

            </div>

        </div>

    </div>

</section>
<!-- ==========================================
     OUR MISSION
========================================== -->
<?php if (!empty($home_mission)): ?>

    <section class="home-mission">

        <div class="home-mission-shell">

            <!-- Decorative shapes -->
            <div class="mission-decor mission-decor-one"></div>
            <div class="mission-decor mission-decor-two"></div>

            <div class="home-mission-grid">

                <!-- LEFT -->
                <div class="mission-content">

                    <span class="mission-eyebrow">
                        <i class="bi bi-stars"></i>
                        Our Mission
                    </span>

                    <h2>
                        <?php
                        echo htmlspecialchars(
                            $home_mission['title']
                        );
                        ?>
                    </h2>

                    <div class="mission-line">
                        <span></span>
                        <i class="bi bi-flower1"></i>
                        <span></span>
                    </div>

                    <p>
                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $home_mission['content']
                            )
                        );
                        ?>
                    </p>

                    <a
                        href="about.php"
                        class="mission-btn">
                        Discover Our Story

                        <span class="mission-btn-icon">
                            →
                        </span>
                    </a>

                </div>


                <!-- RIGHT -->
                <div class="mission-values">

                    <div class="mission-value-card">

                        <div class="mission-value-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>

                        <div>
                            <h3>Cook With Passion</h3>

                            <p>
                                Inspire people to enjoy
                                meaningful home cooking.
                            </p>
                        </div>

                    </div>


                    <div class="mission-value-card featured">

                        <div class="mission-value-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <div>
                            <h3>Share Together</h3>

                            <p>
                                Bring food lovers together
                                through recipes and ideas.
                            </p>
                        </div>

                    </div>


                    <div class="mission-value-card">

                        <div class="mission-value-icon">
                            <i class="bi bi-lightbulb-fill"></i>
                        </div>

                        <div>
                            <h3>Create & Learn</h3>

                            <p>
                                Discover new skills,
                                flavours and inspiration.
                            </p>
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

<?php endif; ?>
<!-- ==========================================
     FEATURED RECIPES
========================================== -->

<section class="home-featured">

    <div class="home-section-container">

        <div class="home-section-heading">

            <span class="home-section-tag">
                Popular Choices
            </span>

            <h2>
                Featured Recipes
            </h2>

            <p>
                Discover the recipes our FoodFusion community loves most.
            </p>

        </div>


        <div class="home-recipe-grid">

            <?php
            if (
                $featured_recipes &&
                mysqli_num_rows($featured_recipes) > 0
            ):
            ?>

                <?php
                while (
                    $recipe =
                    mysqli_fetch_assoc($featured_recipes)
                ):
                ?>

                    <article class="home-recipe-card">

                        <a
                            href="recipe_details.php?id=<?php
                                                        echo (int) $recipe['recipe_id'];
                                                        ?>"
                            class="home-recipe-image-link">

                            <?php if (!empty($recipe['image_path'])): ?>

                                <img
                                    src="<?php
                                            echo htmlspecialchars(
                                                ltrim(
                                                    $recipe['image_path'],
                                                    '/'
                                                )
                                            );
                                            ?>"
                                    alt="<?php
                                            echo htmlspecialchars(
                                                $recipe['title']
                                            );
                                            ?>">

                            <?php else: ?>

                                <div class="home-recipe-no-image">
                                    No Image
                                </div>

                            <?php endif; ?>

                        </a>


                        <div class="home-recipe-content">

                            <div class="home-recipe-meta">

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

                                <a
                                    href="recipe_details.php?id=<?php
                                                                echo (int) $recipe['recipe_id'];
                                                                ?>">

                                    <?php
                                    echo htmlspecialchars(
                                        $recipe['title']
                                    );
                                    ?>

                                </a>

                            </h3>


                            <?php if (!empty($recipe['description'])): ?>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $recipe['description'],
                                            0,
                                            110,
                                            '...'
                                        )
                                    );
                                    ?>
                                </p>

                            <?php endif; ?>


                            <div class="home-recipe-footer">

                                <span class="home-like-count">

                                    ♥
                                    <?php
                                    echo (int) $recipe['like_count'];
                                    ?>

                                </span>

                                <a
                                    href="recipe_details.php?id=<?php
                                                                echo (int) $recipe['recipe_id'];
                                                                ?>"
                                    class="home-view-recipe">

                                    View Recipe →

                                </a>

                            </div>

                        </div>

                    </article>

                <?php endwhile; ?>


            <?php else: ?>

                <div class="home-empty-message">
                    No featured recipes are available yet.
                </div>

            <?php endif; ?>

        </div>


        <div class="home-section-action">

            <a
                href="recipes.php"
                class="home-view-all-btn">

                View All Recipes

            </a>

        </div>

    </div>

</section>
<!-- ==========================================
     CULINARY TRENDS
========================================== -->

<section class="home-trends">

    <div class="home-section-container">

        <div class="home-section-heading">

            <span class="home-section-tag">
                Fresh From FoodFusion
            </span>

            <h2>
                Culinary Trends
            </h2>

            <p>
                Explore the latest recipes and cooking ideas shared on FoodFusion.
            </p>

        </div>


        <div class="home-trends-grid">

            <?php
            if (
                $culinary_trends &&
                mysqli_num_rows($culinary_trends) > 0
            ):
            ?>

                <?php
                while (
                    $trend =
                    mysqli_fetch_assoc($culinary_trends)
                ):
                ?>

                    <article class="home-trend-card">

                        <div class="home-trend-image">

                            <a
                                href="recipe_details.php?id=<?php
                                                            echo (int) $trend['recipe_id'];
                                                            ?>">

                                <?php if (!empty($trend['image_path'])): ?>

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    ltrim(
                                                        $trend['image_path'],
                                                        '/'
                                                    )
                                                );
                                                ?>"
                                        alt="<?php
                                                echo htmlspecialchars(
                                                    $trend['title']
                                                );
                                                ?>">

                                <?php else: ?>

                                    <div class="home-trend-no-image">
                                        No Image
                                    </div>

                                <?php endif; ?>

                            </a>

                        </div>


                        <div class="home-trend-content">

                            <div class="home-trend-top">

                                <span class="home-trend-cuisine">
                                    <?php
                                    echo htmlspecialchars(
                                        $trend['cuisine_type']
                                    );
                                    ?>
                                </span>

                                <span class="home-trend-date">

                                    <?php
                                    echo date(
                                        'M d, Y',
                                        strtotime(
                                            $trend['created_at']
                                        )
                                    );
                                    ?>

                                </span>

                            </div>


                            <h3>

                                <a
                                    href="recipe_details.php?id=<?php
                                                                echo (int) $trend['recipe_id'];
                                                                ?>">

                                    <?php
                                    echo htmlspecialchars(
                                        $trend['title']
                                    );
                                    ?>

                                </a>

                            </h3>


                            <?php if (!empty($trend['description'])): ?>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $trend['description'],
                                            0,
                                            130,
                                            '...'
                                        )
                                    );
                                    ?>
                                </p>

                            <?php endif; ?>


                            <div class="home-trend-bottom">

                                <span>
                                    Difficulty:
                                    <strong>
                                        <?php
                                        echo htmlspecialchars(
                                            $trend['cooking_difficulty']
                                        );
                                        ?>
                                    </strong>
                                </span>


                                <a
                                    href="recipe_details.php?id=<?php
                                                                echo (int) $trend['recipe_id'];
                                                                ?>">

                                    Read More →

                                </a>

                            </div>

                        </div>

                    </article>

                <?php endwhile; ?>


            <?php else: ?>

                <div class="home-empty-message">
                    No culinary trends are available yet.
                </div>

            <?php endif; ?>

        </div>

    </div>

</section>
<!-- ==========================================
     UPCOMING EVENTS
========================================== -->

<section class="home-events">

    <div class="home-section-container">

        <div class="home-events-heading">

            <div>

                <span class="home-section-tag">
                    Join The Community
                </span>

                <h2>
                    Upcoming Cooking Events
                </h2>

                <p>
                    Discover upcoming cooking activities and FoodFusion events.
                </p>

            </div>


            <div class="home-event-controls">

                <button
                    type="button"
                    id="eventPrev"
                    aria-label="Previous events">

                    &#8592;

                </button>

                <button
                    type="button"
                    id="eventNext"
                    aria-label="Next events">

                    &#8594;

                </button>

            </div>

        </div>


        <?php
        if (
            $upcoming_events &&
            mysqli_num_rows($upcoming_events) > 0
        ):
        ?>

            <div
                class="home-events-slider"
                id="homeEventsSlider">

                <div class="home-events-track">

                    <?php
                    while (
                        $event =
                        mysqli_fetch_assoc(
                            $upcoming_events
                        )
                    ):
                    ?>

                        <article class="home-event-card">

                            <!-- IMAGE -->
                            <div class="home-event-image">

                                <?php

                                $home_event_image =
                                    resolveHomeEventImage(
                                        $event['image_path'] ?? ''
                                    );

                                ?>

                                <?php if ($home_event_image !== ''): ?>

                                    <img
                                        src="<?php
                                                echo htmlspecialchars(
                                                    $home_event_image
                                                );
                                                ?>"
                                        alt="<?php
                                                echo htmlspecialchars(
                                                    $event['title']
                                                );
                                                ?>">

                                <?php else: ?>

                                    <div class="home-event-no-image">
                                        🍳
                                    </div>

                                <?php endif; ?>


                                <!-- DATE BOX -->
                                <div class="home-event-date-box">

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


                                <!-- UPCOMING BADGE -->
                                <span class="home-event-status">
                                    Upcoming
                                </span>

                            </div>


                            <!-- CONTENT -->
                            <div class="home-event-content">

                                <span class="home-event-full-date">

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


                                <?php if (
                                    !empty($event['description'])
                                ): ?>

                                    <p class="home-event-description">

                                        <?php
                                        echo htmlspecialchars(
                                            mb_strimwidth(
                                                $event['description'],
                                                0,
                                                135,
                                                '...'
                                            )
                                        );
                                        ?>

                                    </p>

                                <?php endif; ?>


                                <!-- INFO -->
                                <div class="home-event-info">

                                    <?php if (
                                        !empty($event['start_time'])
                                    ): ?>

                                        <div>

                                            <span>
                                                🕒 TIME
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

                                            </strong>

                                        </div>

                                    <?php endif; ?>


                                    <div>

                                        <span>
                                            📍 LOCATION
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


                                <!-- VIEW DETAILS -->
                                <a
                                    href="event_details.php?id=<?php
                                                                echo (int)$event['event_id'];
                                                                ?>"
                                    class="home-event-button">

                                    <span>
                                        View Details
                                    </span>

                                    <strong>
                                        →
                                    </strong>

                                </a>

                            </div>

                        </article>

                    <?php endwhile; ?>

                </div>

            </div>


        <?php else: ?>

            <div class="home-empty-message">
                No upcoming events are available at the moment.
            </div>

        <?php endif; ?>

        <div class="home-events-action">

            <a
                href="events.php"
                class="home-view-events-btn">

                View All Events
                <span>→</span>

            </a>

        </div>

    </div>

</section>


<!-- JOIN US MODAL -->

<div id="registerModal" class="modal">

    <div class="modal-content">

        <button
            type="button"
            class="modal-close"
            onclick="closeRegisterModal()">
            &times;
        </button>

        <div class="modal-header">

            <img
                src="assets/images/foodfusion-logo.png"
                alt="FoodFusion Logo"
                class="modal-logo">

            <h2>Join FoodFusion</h2>

            <p>
                Create your account and become part of our cooking community.
            </p>

        </div>


        <form
            action="actions/register.php"
            method="POST"
            class="register-form">

            <div class="form-row">

                <div class="form-group">
                    <label for="first_name">
                        First Name
                    </label>

                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        required>
                </div>


                <div class="form-group">
                    <label for="last_name">
                        Last Name
                    </label>

                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        required>
                </div>

            </div>


            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    required>

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    minlength="8">

            </div>


            <div class="form-group">

                <label for="confirm_password">
                    Confirm Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    required
                    minlength="8">

            </div>


            <button
                type="submit"
                class="register-submit">
                Create Account
            </button>

        </form>

    </div>

</div>


<script>
    function openRegisterModal() {

        document.getElementById(
            'registerModal'
        ).classList.add('show');

    }


    function closeRegisterModal() {

        document.getElementById(
            'registerModal'
        ).classList.remove('show');

    }

    function closeToast() {

        const toast = document.getElementById('foodfusionToast');

        if (toast) {
            toast.remove();
        }
    }
    <?php if (
        isset($_GET['login']) &&
        in_array(
            $_GET['login'],
            ['wrong', 'invalid', 'empty'],
            true
        )
    ): ?>

        document.addEventListener(
            'DOMContentLoaded',
            function() {

                if (
                    typeof openLoginModal ===
                    'function'
                ) {
                    openLoginModal();
                }

            }
        );

    <?php endif; ?>

    setTimeout(function() {
        closeToast();
    }, 5000);

    window.addEventListener('click', function(event) {

        const registerModal =
            document.getElementById('registerModal');

        const loginModal =
            document.getElementById('loginModal');

        if (event.target === registerModal) {
            closeRegisterModal();
        }

        if (event.target === loginModal) {
            closeLoginModal();
        }
    });
    // ==========================================
    // HOME EVENTS CAROUSEL
    // ==========================================

    const homeEventsSlider =
        document.getElementById(
            'homeEventsSlider'
        );

    const eventPrev =
        document.getElementById(
            'eventPrev'
        );

    const eventNext =
        document.getElementById(
            'eventNext'
        );


    if (
        homeEventsSlider &&
        eventPrev &&
        eventNext
    ) {

        eventPrev.addEventListener(
            'click',
            function() {

                homeEventsSlider.scrollBy({
                    left: -homeEventsSlider.clientWidth *
                        0.8,

                    behavior: 'smooth'
                });

            }
        );


        eventNext.addEventListener(
            'click',
            function() {

                homeEventsSlider.scrollBy({
                    left: homeEventsSlider.clientWidth *
                        0.8,

                    behavior: 'smooth'
                });

            }
        );

    }
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const slides =
                document.querySelectorAll(
                    '.hero-slide'
                );

            const dots =
                document.querySelectorAll(
                    '.hero-dot'
                );

            if (!slides.length) {
                return;
            }

            let currentSlide = 0;

            let slideTimer;


            function showSlide(index) {

                slides.forEach(
                    function(slide) {
                        slide.classList.remove(
                            'active'
                        );
                    }
                );


                dots.forEach(
                    function(dot) {
                        dot.classList.remove(
                            'active'
                        );
                    }
                );


                slides[index]
                    .classList
                    .add('active');


                if (dots[index]) {

                    dots[index]
                        .classList
                        .add('active');

                }


                currentSlide = index;
            }


            function nextSlide() {

                const next =
                    (currentSlide + 1) %
                    slides.length;

                showSlide(next);
            }


            function startSlider() {

                slideTimer =
                    setInterval(
                        nextSlide,
                        3500
                    );
            }


            dots.forEach(
                function(dot) {

                    dot.addEventListener(
                        'click',
                        function() {

                            clearInterval(
                                slideTimer
                            );

                            const index =
                                parseInt(
                                    this.dataset.slide
                                );

                            showSlide(index);

                            startSlider();
                        }
                    );

                }
            );


            startSlider();

        }
    );
</script>

<?php

include 'includes/footer.php';

?>