<?php

$current_admin_page =
    basename($_SERVER['PHP_SELF']);

?>

<aside class="admin-sidebar">

    <div class="admin-brand">

        <img
            src="../assets/images/foodfusion-logo.png"
            alt="FoodFusion">

        <div>
            <strong>FoodFusion</strong>
            <span>Administration</span>
        </div>

    </div>


    <nav class="admin-nav">

        <a
            href="dashboard.php"
            class="<?php
                    echo $current_admin_page === 'dashboard.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>⌂</span>
            Dashboard
        </a>


        <a
            href="users.php"
            class="<?php
                    echo $current_admin_page === 'users.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>♙</span>
            Users
        </a>


        <a
            href="recipes.php"
            class="<?php
                    echo $current_admin_page === 'recipes.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>☷</span>
            Recipes
        </a>


        <a
            href="community_posts.php"
            class="<?php
                    echo $current_admin_page ===
                        'community_posts.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>✎</span>
            Community Posts
        </a>


        <a
            href="messages.php"
            class="<?php
                    echo $current_admin_page === 'messages.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>✉</span>
            Messages
        </a>


        <a
            href="events.php"
            class="<?php
                    echo $current_admin_page === 'events.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>◇</span>
            Events
        </a>


        <a
            href="resources.php"
            class="<?php
                    echo $current_admin_page === 'resources.php'
                        ? 'active'
                        : '';
                    ?>">
            <span>▣</span>
            Resources
        </a>

    </nav>


    <div class="admin-sidebar-bottom">

        <a href="/index.php" class="premium-view-site-btn">
            <span class="premium-view-site-icon">←</span>
            <span>View Website</span>
        </a>

        <a href="/actions/logout.php" class="premium-admin-logout">
            <span class="premium-admin-logout-icon">
                ↪
            </span>

            <span>
                Logout
            </span>
        </a>

    </div>

</aside>