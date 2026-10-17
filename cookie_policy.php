<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';


// ==========================================
// GET COOKIE POLICY INTRO
// ==========================================

$cookie_title =
    'Cookie Policy';

$cookie_intro =
    'FoodFusion uses browser cookies or local storage to support website functionality and improve the user experience.';


$sql = "
    SELECT
        title,
        content
    FROM site_content
    WHERE content_type = 'cookie_policy'
      AND is_published = 1
    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_execute($stmt);


$result =
    mysqli_stmt_get_result($stmt);


$cookie_content =
    mysqli_fetch_assoc($result);


mysqli_stmt_close($stmt);


if ($cookie_content) {

    $cookie_title =
        $cookie_content['title'];

    $cookie_intro =
        $cookie_content['content'];
}


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="policy-page">


    <!-- =====================================
         HERO
    ====================================== -->

    <section class="policy-hero">

        <div class="policy-hero-content">

            <span>
                FoodFusion
            </span>

            <h1>
                <?php
                echo htmlspecialchars(
                    $cookie_title
                );
                ?>
            </h1>

            <p>
                <?php
                echo htmlspecialchars(
                    $cookie_intro
                );
                ?>
            </p>

            <small>
                Last updated: September 2026
            </small>

        </div>

    </section>



    <!-- =====================================
         POLICY CONTENT
    ====================================== -->

    <section class="policy-section">

        <div class="policy-container">


            <!-- 1 -->

            <article class="policy-block">

                <h2>
                    1. What Are Cookies?
                </h2>

                <p>
                    Cookies are small pieces of information
                    stored by a web browser when a website
                    is used.
                </p>

                <p>
                    They can help a website remember
                    information needed for functions such
                    as login sessions and user preferences.
                </p>

            </article>



            <!-- 2 -->

            <article class="policy-block">

                <h2>
                    2. How FoodFusion Uses Cookies
                </h2>

                <p>
                    FoodFusion uses cookies and browser
                    storage where they are needed to
                    provide important website functions.
                </p>

                <p>
                    These functions may include maintaining
                    a user session, supporting login
                    features and remembering cookie
                    preferences.
                </p>

            </article>



            <!-- 3 -->

            <article class="policy-block">

                <h2>
                    3. Session Cookies
                </h2>

                <p>
                    Session cookies help FoodFusion
                    recognise a user while moving between
                    different pages of the website.
                </p>

                <p>
                    They are important for features that
                    require authentication, such as
                    profile management, recipe sharing and
                    community participation.
                </p>

            </article>



            <!-- 4 -->

            <article class="policy-block">

                <h2>
                    4. Remember Me
                </h2>

                <p>
                    When a user chooses the Remember Me
                    option during login, FoodFusion may
                    store a secure browser cookie so the
                    user can remain signed in for a longer
                    period.
                </p>

                <p>
                    This feature is optional and is only
                    used when selected by the user.
                </p>

            </article>



            <!-- 5 -->

            <article class="policy-block">

                <h2>
                    5. Cookie Preference
                </h2>

                <p>
                    FoodFusion may remember whether the
                    cookie notification has already been
                    accepted so that the same message does
                    not need to appear every time the
                    website is visited.
                </p>

                <p>
                    This preference may be stored using a
                    browser cookie or local storage.
                </p>

            </article>



            <!-- 6 -->

            <article class="policy-block">

                <h2>
                    6. Essential Cookies
                </h2>

                <p>
                    Some cookies are necessary for the
                    basic operation and security of the
                    website.
                </p>

                <p>
                    Disabling essential cookies may prevent
                    certain FoodFusion features from
                    working correctly.
                </p>

            </article>



            <!-- 7 -->

            <article class="policy-block">

                <h2>
                    7. Managing Cookies
                </h2>

                <p>
                    Most modern browsers allow users to
                    view, block or delete cookies through
                    browser settings.
                </p>

                <p>
                    Removing cookies may sign a user out
                    of FoodFusion or reset website
                    preferences.
                </p>

            </article>



            <!-- 8 -->

            <article class="policy-block">

                <h2>
                    8. Third-Party Content
                </h2>

                <p>
                    Some FoodFusion pages may contain
                    embedded content from external
                    services, such as YouTube videos.
                </p>

                <p>
                    External services may have their own
                    privacy and cookie practices. These
                    practices are controlled by the
                    relevant external provider.
                </p>

            </article>



            <!-- 9 -->

            <article class="policy-block">

                <h2>
                    9. Privacy
                </h2>

                <p>
                    More information about how FoodFusion
                    handles user information is available
                    in the Privacy Policy.
                </p>

                <a
                    href="/privacy_policy.php"
                    class="policy-link-btn"
                >
                    View Privacy Policy
                </a>

            </article>



            <!-- 10 -->

            <article class="policy-block">

                <h2>
                    10. Contact
                </h2>

                <p>
                    Questions about cookies or privacy can
                    be submitted through the FoodFusion
                    Contact Us page.
                </p>

                <a
                    href="/contact.php"
                    class="policy-link-btn"
                >
                    Contact FoodFusion
                </a>

            </article>


        </div>

    </section>


</main>


<?php

include 'includes/footer.php';

?>