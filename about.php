<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db.php';
require_once 'includes/auth.php';

// ==========================================
// LOAD COMMUNITY MEMBERS
// ==========================================

$community_members = [];

$member_sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        role,
        profile_image,
        country,
        cooking_level,
        created_at
    FROM users
    WHERE is_active = 1
    ORDER BY 
    CASE
        WHEN role = 'admin' THEN 0
        ELSE 1
    END,
    created_at DESC
";

$member_result =
    mysqli_query(
        $conn,
        $member_sql
    );

if ($member_result) {

    while (
        $member =
        mysqli_fetch_assoc(
            $member_result
        )
    ) {

        $community_members[] =
            $member;
    }
}


// ==========================================
// TOTAL MEMBER COUNT
// ==========================================

$total_members = 0;

$total_member_sql = "
    SELECT COUNT(*) AS total
    FROM users
    WHERE is_active = 1
";

$total_member_result =
    mysqli_query(
        $conn,
        $total_member_sql
    );

if ($total_member_result) {

    $total_member_row =
        mysqli_fetch_assoc(
            $total_member_result
        );

    $total_members =
        (int) (
            $total_member_row['total']
            ?? 0
        );
}

include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="about-page">

    <!-- =====================================
         HERO
    ====================================== -->

    <section class="about-hero">

        <div class="about-hero-inner">

            <div class="about-hero-content">

                <span class="about-tag">
                    ABOUT FOODFUSION
                </span>

                <h1>
                    Bringing People Together
                    <span>Through Food.</span>
                </h1>

                <p>
                    FoodFusion is a culinary community where food lovers
                    can discover recipes, improve their cooking skills
                    and share their own food experiences with others.
                </p>

            </div>


            <div class="about-hero-image">

                <img
                    src="assets/images/about/about-hero.png"
                    alt="FoodFusion cooking community">

            </div>

        </div>

    </section>


    <!-- =====================================
         ABOUT
    ====================================== -->

    <section class="about-section">

        <div class="about-container">

            <div class="about-text">

                <span class="about-section-label">
                    Who We Are
                </span>

                <h2>
                    A Community for Food Lovers
                </h2>

                <p>
                    FoodFusion was created to connect people
                    who enjoy cooking and learning about food.
                    The platform provides a simple place to
                    explore recipes, exchange cooking ideas
                    and communicate with other members.
                </p>

                <p>
                    The website focuses mainly on Italian
                    cuisine while also encouraging members
                    to share their own cooking knowledge,
                    questions and experiences.
                </p>

            </div>


            <div class="about-highlight-card">

                <span class="about-highlight-icon">
                    🍝
                </span>

                <h3>
                    Taste. Cook. Share.
                </h3>

                <p>
                    Discover useful recipes, learn new
                    techniques and become part of a friendly
                    cooking community.
                </p>

            </div>

        </div>

    </section>


    <!-- =====================================
         MISSION
    ====================================== -->

    <section class="about-mission-section">

        <div class="about-mission-container">

            <div class="about-section-heading">

                <span>
                    Our Mission
                </span>

                <h2>
                    Making Cooking More Enjoyable
                </h2>

                <p>
                    FoodFusion aims to make cooking more
                    accessible, enjoyable and social for
                    everyone.
                </p>

            </div>


            <div class="about-mission-grid">

                <article class="about-info-card">

                    <div class="about-info-icon">
                        📖
                    </div>

                    <h3>
                        Discover
                    </h3>

                    <p>
                        Explore a collection of recipes with
                        ingredients and clear cooking
                        instructions.
                    </p>

                </article>


                <article class="about-info-card">

                    <div class="about-info-icon">
                        👨‍🍳
                    </div>

                    <h3>
                        Learn
                    </h3>

                    <p>
                        Build cooking knowledge through
                        culinary resources, tutorials and
                        educational materials.
                    </p>

                </article>


                <article class="about-info-card">

                    <div class="about-info-icon">
                        🤝
                    </div>

                    <h3>
                        Connect
                    </h3>

                    <p>
                        Ask questions, share recipes and
                        communicate with other FoodFusion
                        community members.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- =====================================
         VALUES
    ====================================== -->

    <section class="about-values-section">

        <div class="about-values-container">

            <div class="about-section-heading">

                <span>
                    Our Values
                </span>

                <h2>
                    What FoodFusion Stands For
                </h2>

            </div>


            <div class="about-values-grid">

                <div class="about-value">

                    <strong>
                        Community
                    </strong>

                    <p>
                        Creating a welcoming space where
                        people can share their passion for
                        cooking.
                    </p>

                </div>


                <div class="about-value">

                    <strong>
                        Creativity
                    </strong>

                    <p>
                        Encouraging members to explore new
                        ideas and share their own recipes.
                    </p>

                </div>


                <div class="about-value">

                    <strong>
                        Learning
                    </strong>

                    <p>
                        Providing useful resources that help
                        users develop their cooking skills.
                    </p>

                </div>


                <div class="about-value">

                    <strong>
                        Sharing
                    </strong>

                    <p>
                        Bringing people together through
                        recipes, knowledge and food
                        experiences.
                    </p>

                </div>

            </div>

        </div>

    </section>
    <!-- =====================================
         COMMUNITY MEMBERS
    ====================================== -->

    <section class="about-members-section">

        <div class="about-members-container">

            <div class="about-members-heading">

                <div>

                    <span class="about-section-label">
                        Our Community
                    </span>

                    <h2>
                        Meet FoodFusion Members
                    </h2>

                    <p>
                        Meet some of the food lovers who make
                        FoodFusion a friendly place to discover,
                        learn and share cooking experiences.
                    </p>

                </div>


                <div class="about-members-heading-right">

                    <div class="about-members-count">

                        <strong>
                            <?php echo $total_members; ?>
                        </strong>

                        <span>
                            Members
                        </span>

                    </div>


                    <?php if ($total_members > 6): ?>

                        <div class="about-member-controls">

                            <button
                                type="button"
                                id="memberPrev"
                                aria-label="Previous members">
                                ←
                            </button>

                            <button
                                type="button"
                                id="memberNext"
                                aria-label="Next members">
                                →
                            </button>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <?php if (!empty($community_members)): ?>

                <div
                    class="about-members-slider"
                    id="aboutMembersSlider">

                    <?php

                    $member_pages =
                        array_chunk(
                            $community_members,
                            6
                        );

                    ?>

                    <div class="about-members-track">

                        <?php foreach (
                            $member_pages
                            as $page_members
                        ): ?>

                            <div class="about-members-page">

                                <?php foreach (
                                    $page_members
                                    as $member
                                ): ?>

                                    <article class="about-member-card">

                                        <div class="about-member-avatar">

                                            <?php if (
                                                !empty($member['profile_image'])
                                            ): ?>

                                                <img
                                                    src="<?php
                                                            echo htmlspecialchars(
                                                                ltrim(
                                                                    $member['profile_image'],
                                                                    '/'
                                                                )
                                                            );
                                                            ?>"
                                                    alt="<?php
                                                            echo htmlspecialchars(
                                                                $member['first_name']
                                                                    . ' '
                                                                    . $member['last_name']
                                                            );
                                                            ?>">

                                            <?php else: ?>

                                                <span>
                                                    <?php
                                                    echo htmlspecialchars(
                                                        strtoupper(
                                                            substr(
                                                                $member['first_name'],
                                                                0,
                                                                1
                                                            )
                                                        )
                                                    );
                                                    ?>
                                                </span>

                                            <?php endif; ?>

                                        </div>


                                        <div class="about-member-info">

                                            <span
                                                class="about-member-label <?php
                                                                            echo
                                                                            $member['role'] === 'admin'
                                                                                ? 'admin'
                                                                                : '';
                                                                            ?>">

                                                <?php
                                                echo
                                                $member['role'] === 'admin'
                                                    ? 'FOODFUSION ADMIN'
                                                    : 'FOODFUSION MEMBER';
                                                ?>

                                            </span>


                                            <h3>
                                                <?php
                                                echo htmlspecialchars(
                                                    $member['first_name']
                                                        . ' '
                                                        . $member['last_name']
                                                );
                                                ?>
                                            </h3>


                                            <div class="about-member-meta">

                                                <?php if (
                                                    !empty($member['country'])
                                                ): ?>

                                                    <span>
                                                        📍
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $member['country']
                                                        );
                                                        ?>
                                                    </span>

                                                <?php endif; ?>


                                                <?php if (
                                                    !empty($member['cooking_level'])
                                                ): ?>

                                                    <span>
                                                        👨‍🍳
                                                        <?php
                                                        echo htmlspecialchars(
                                                            $member['cooking_level']
                                                        );
                                                        ?>
                                                        Cook
                                                    </span>

                                                <?php endif; ?>

                                            </div>


                                            <p class="about-member-date">

                                                Joined

                                                <?php
                                                echo date(
                                                    'M Y',
                                                    strtotime(
                                                        $member['created_at']
                                                    )
                                                );
                                                ?>

                                            </p>


                                            <a
                                                href="user/profile.php?id=<?php
                                                                            echo (int)$member['user_id'];
                                                                            ?>"
                                                class="about-member-btn">

                                                View Profile
                                                <span>→</span>

                                            </a>

                                        </div>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>


            <?php else: ?>

                <div class="about-members-empty">

                    <span>👥</span>

                    <h3>
                        Our community is growing.
                    </h3>

                    <p>
                        Registered FoodFusion members
                        will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- =====================================
         CTA
    ====================================== -->

    <section class="about-cta">

        <div class="about-cta-content">

            <span>
                Join Our Community
            </span>

            <h2>
                Start Your FoodFusion Journey
            </h2>

            <p>
                Discover Italian recipes and connect with
                other people who enjoy cooking.
            </p>

            <div class="about-cta-actions">

                <a
                    href="/recipes.php"
                    class="about-primary-btn">
                    Explore Recipes
                </a>

                <a
                    href="/community_cookbook.php"
                    class="about-secondary-btn">
                    Visit Community
                </a>

            </div>

        </div>

    </section>

</main>

<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {

        const track =
            document.querySelector(
                '.about-members-track'
            );

        const pages =
            document.querySelectorAll(
                '.about-members-page'
            );

        const prev =
            document.getElementById(
                'memberPrev'
            );

        const next =
            document.getElementById(
                'memberNext'
            );


        if (
            !track ||
            pages.length <= 1
        ) {
            return;
        }


        let currentPage = 0;


        function updateMemberSlider() {

            track.style.transform =
                `translateX(-${
                    currentPage * 100
                }%)`;


            if (prev) {
                prev.disabled =
                    currentPage === 0;
            }


            if (next) {
                next.disabled =
                    currentPage ===
                    pages.length - 1;
            }

        }


        if (prev) {

            prev.addEventListener(
                'click',
                function () {

                    if (
                        currentPage > 0
                    ) {

                        currentPage--;

                        updateMemberSlider();

                    }

                }
            );

        }


        if (next) {

            next.addEventListener(
                'click',
                function () {

                    if (
                        currentPage <
                        pages.length - 1
                    ) {

                        currentPage++;

                        updateMemberSlider();

                    }

                }
            );

        }


        updateMemberSlider();

    }
);
</script>
<?php

include 'includes/footer.php';

?>