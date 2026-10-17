<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';


// ==========================================
// GET PRIVACY POLICY INTRO
// ==========================================

$privacy_title =
    'Privacy Policy';

$privacy_intro =
    'FoodFusion respects user privacy and takes appropriate measures to protect personal information provided through the website.';


$sql = "
    SELECT
        title,
        content
    FROM site_content
    WHERE content_type = 'privacy_policy'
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

$privacy_content =
    mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if ($privacy_content) {

    $privacy_title =
        $privacy_content['title'];

    $privacy_intro =
        $privacy_content['content'];
}


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="policy-page">


    <!-- HERO -->

    <section class="policy-hero">

        <div class="policy-hero-content">

            <span>
                FoodFusion
            </span>

            <h1>
                <?php
                echo htmlspecialchars(
                    $privacy_title
                );
                ?>
            </h1>

            <p>
                <?php
                echo htmlspecialchars(
                    $privacy_intro
                );
                ?>
            </p>

            <small>
                Last updated: September 2026
            </small>

        </div>

    </section>



    <!-- POLICY CONTENT -->

    <section class="policy-section">

        <div class="policy-container">


            <article class="policy-block">

                <h2>
                    1. Information We Collect
                </h2>

                <p>
                    FoodFusion may collect information
                    provided when users register for an
                    account, update their profile, submit
                    recipes, participate in the community
                    or send a contact message.
                </p>

                <p>
                    This information may include a name,
                    email address, profile information and
                    content submitted through the website.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    2. How Information Is Used
                </h2>

                <p>
                    Information is used to provide website
                    features such as account access,
                    community participation, recipe
                    sharing, profile management and contact
                    enquiries.
                </p>

                <p>
                    Login and account information may also
                    be used to support website security and
                    prevent unauthorised access.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    3. Account Security
                </h2>

                <p>
                    Passwords are not stored as readable
                    plain text. FoodFusion uses secure
                    password hashing when account passwords
                    are stored in the database.
                </p>

                <p>
                    Additional security measures are used
                    for login attempts, password reset
                    requests and authenticated actions.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    4. Community Content
                </h2>

                <p>
                    Recipes, community posts, comments and
                    other content submitted for public
                    sharing may be visible to other
                    FoodFusion users.
                </p>

                <p>
                    Users should avoid including private or
                    sensitive personal information in
                    publicly shared content.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    5. Cookies and Browser Storage
                </h2>

                <p>
                    FoodFusion may use cookies or browser
                    storage to support functions such as
                    sessions, login features and cookie
                    preferences.
                </p>

                <p>
                    More information is available in the
                    FoodFusion Cookie Policy.
                </p>

                <a
                    href="/cookie_policy.php"
                    class="policy-link-btn"
                >
                    View Cookie Policy
                </a>

            </article>



            <article class="policy-block">

                <h2>
                    6. Contact Messages
                </h2>

                <p>
                    Information submitted through the
                    Contact Us form is stored so enquiries,
                    recipe requests and feedback can be
                    reviewed.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    7. User Responsibilities
                </h2>

                <p>
                    Users are responsible for keeping their
                    login information secure and for the
                    information they choose to share
                    publicly through FoodFusion.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    8. Changes to This Policy
                </h2>

                <p>
                    FoodFusion may update this policy when
                    website features or data-handling
                    practices change.
                </p>

            </article>



            <article class="policy-block">

                <h2>
                    9. Contact
                </h2>

                <p>
                    Questions about this privacy policy can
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