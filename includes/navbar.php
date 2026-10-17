<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';


$currentPage =
    basename($_SERVER['PHP_SELF']);

$isResourcesActive =
    in_array(
        $currentPage,
        [
            'culinary_resources.php',
            'educational_resources.php'
        ],
        true
    );


$current_page = basename($_SERVER['PHP_SELF']);

function nav_active($pages)
{
    global $current_page;

    return in_array(
        $current_page,
        $pages,
        true
    )
        ? 'active'
        : '';
}

// ==========================================
// NAVBAR USER INFORMATION
// ==========================================

$nav_profile_image = '';
$nav_first_name = $_SESSION['first_name'] ?? 'User';
$nav_role = $_SESSION['role'] ?? 'member';


if (isset($_SESSION['user_id'])) {
    if (empty($_SESSION['event_notification_csrf'])) {
        $_SESSION['event_notification_csrf'] =
            bin2hex(random_bytes(32));
    }

    $nav_user_id = (int) $_SESSION['user_id'];

    $nav_user_sql = "
        SELECT
            first_name,
            profile_image,
            role
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ";

    $nav_user_stmt = mysqli_prepare(
        $conn,
        $nav_user_sql
    );

    mysqli_stmt_bind_param(
        $nav_user_stmt,
        "i",
        $nav_user_id
    );

    mysqli_stmt_execute(
        $nav_user_stmt
    );

    $nav_user_result =
        mysqli_stmt_get_result(
            $nav_user_stmt
        );

    $nav_user =
        mysqli_fetch_assoc(
            $nav_user_result
        );


    if ($nav_user) {

        $nav_first_name =
            $nav_user['first_name'];

        $nav_role =
            $nav_user['role'] ?? 'member';

        $nav_profile_image =
            trim(
                $nav_user['profile_image'] ?? ''
            );


        if ($nav_profile_image !== '') {

            // Remove ../ or ./ from beginning
            $nav_profile_image =
                preg_replace(
                    '#^(\.\./|\./)+#',
                    '',
                    $nav_profile_image
                );

            // Make image path work from every folder
            $nav_profile_image =
                '/' . ltrim(
                    $nav_profile_image,
                    '/'
                );
        }
    }
}

/* ==========================================
   EVENT NOTIFICATIONS
========================================== */

$eventNotifications = [];
$unreadNotificationCount = 0;

if (isset($_SESSION['user_id'])) {

    $notificationUserId =
        (int) $_SESSION['user_id'];


    $notificationSql = "
    SELECT
        notification_id,
        event_id,
        title,
        message,
        is_read,
        created_at
    FROM event_notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, notification_id DESC
    LIMIT 20
";


    $notificationStmt =
        mysqli_prepare($conn, $notificationSql);

    mysqli_stmt_bind_param(
        $notificationStmt,
        "i",
        $notificationUserId
    );

    mysqli_stmt_execute($notificationStmt);

    $notificationResult =
        mysqli_stmt_get_result($notificationStmt);

    while ($notification =
        mysqli_fetch_assoc($notificationResult)
    ) {

        $eventNotifications[] = $notification;
    }

    mysqli_stmt_close($notificationStmt);

    $countSql = "
        SELECT COUNT(*) AS total
        FROM event_notifications
        WHERE user_id = ?
          AND is_read = 0
    ";

    $countStmt = mysqli_prepare($conn, $countSql);

    mysqli_stmt_bind_param(
        $countStmt,
        "i",
        $notificationUserId
    );

    mysqli_stmt_execute($countStmt);

    $countResult = mysqli_stmt_get_result($countStmt);
    $countRow = mysqli_fetch_assoc($countResult);

    $unreadNotificationCount = (int) $countRow['total'];

    mysqli_stmt_close($countStmt);
}

?>


<nav class="navbar">

    <!-- LOGO -->
    <div class="logo-area">

        <a href="/index.php">

            <img
                src="/assets/images/foodfusion-logo.png"
                alt="FoodFusion Logo"
                class="foodfusion-logo">

        </a>

    </div>

    <button
        type="button"
        class="nav-toggle"
        id="navToggle"
        aria-label="Open navigation menu"
        aria-controls="mainNavLinks"
        aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <!-- NAV LINKS -->
    <ul class="nav-links" id="mainNavLinks">

        <li>
            <a
                href="/index.php"
                class="nav-link <?php echo nav_active(['index.php']); ?>">
                Home
            </a>
        </li>

        <li>
            <a
                href="/about.php"
                class="nav-link <?php echo nav_active(['about.php']); ?>">
                About Us
            </a>
        </li>

        <li>
            <a
                href="/recipes.php"
                class="nav-link <?php
                                echo nav_active([
                                    'recipes.php',
                                    'recipe_details.php'
                                ]);
                                ?>">
                Recipes
            </a>
        </li>

        <li>
            <a
                href="/community_cookbook.php"
                class="nav-link <?php
                                echo nav_active([
                                    'community_cookbook.php'
                                ]);
                                ?>">
                Community Cookbook
            </a>
        </li>

        <?php
        $resources_active = in_array(
            $current_page,
            [
                'culinary_resources.php',
                'educational_resources.php'
            ],
            true
        );
        ?>

        <?php
        $resources_active = in_array(
            $current_page,
            [
                'culinary_resources.php',
                'educational_resources.php'
            ],
            true
        );
        ?>

        <li class="resources-nav-item">

            <button
                type="button"
                id="resourcesToggle"
                class="resources-toggle nav-link <?php
                                                    echo $isResourcesActive
                                                        ? 'active'
                                                        : '';
                                                    ?>"
                aria-expanded="false">

                Resources

                <span class="resources-arrow">
                    ▾
                </span>

            </button>


            <div class="resources-menu">

                <a
                    href="culinary_resources.php"
                    class="resources-menu-link <?php
                                                echo $currentPage === 'culinary_resources.php'
                                                    ? 'active'
                                                    : '';
                                                ?>">

                    Culinary Resources

                </a>


                <a
                    href="educational_resources.php"
                    class="resources-menu-link <?php
                                                echo $currentPage === 'educational_resources.php'
                                                    ? 'active'
                                                    : '';
                                                ?>">

                    Educational Resources

                </a>

            </div>

        </li>
        <li>

            <a
                href="/events.php"
                class="nav-link <?php
                                echo nav_active([
                                    'events.php'
                                ]);
                                ?>">

                Events

            </a>

        </li>
        <li>
            <a
                href="/contact.php"
                class="nav-link <?php echo nav_active(['contact.php']); ?>">
                Contact Us
            </a>
        </li>
        <li class="nav-search-item">

            <form
                action="<?php
                        echo str_contains(
                            $_SERVER['PHP_SELF'],
                            '/user/'
                        )
                            ? '../search.php'
                            : 'search.php';
                        ?>"
                method="GET"
                class="nav-global-search">

                <input
                    type="search"
                    name="q"
                    placeholder="Search FoodFusion..."
                    value="<?php
                            echo isset($_GET['q'])
                                ? htmlspecialchars($_GET['q'])
                                : '';
                            ?>"
                    required>

                <button
                    type="submit"
                    class="nav-search-btn"
                    aria-label="Search">

                    🔍

                </button>

            </form>

        </li>


        <!-- =====================================
             LOGGED-IN USER
        ====================================== -->

        <?php if (isset($_SESSION['user_id'])): ?>

            <!-- EVENT NOTIFICATION BELL -->
            <li class="event-notification-nav">

                <button
                    type="button"
                    class="event-notification-toggle"
                    id="eventNotificationToggle"
                    aria-label="Event notifications"
                    aria-expanded="false">

                    <span class="event-bell-icon">🔔</span>

                    <?php if ($unreadNotificationCount > 0): ?>
                        <span class="event-notification-count">
                            <?php echo $unreadNotificationCount > 99
                                ? '99+'
                                : $unreadNotificationCount; ?>
                        </span>
                    <?php endif; ?>

                </button>

                <div
                    class="event-notification-dropdown"
                    id="eventNotificationDropdown">

                    <h4>Event Notifications</h4>

                    <button
                        type="button"
                        id="markAllNotificationsRead"
                        class="mark-all-notifications-btn">

                        <span>✓</span>
                        Mark All as Read

                    </button>


                    <?php if (empty($eventNotifications)): ?>

                        <p class="event-notification-empty">
                            No new notifications.
                        </p>

                    <?php else: ?>

                        <?php foreach ($eventNotifications as $notification): ?>

                            <form
                                action="/actions/mark_event_notification_read.php"
                                method="POST"
                                class="event-notification-form">

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?php echo (int) $notification['notification_id']; ?>">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?php echo htmlspecialchars(
                                                $_SESSION['event_notification_csrf'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>">

                                <button
                                    type="submit"

                                    class="event-notification-item <?php
                                                                    echo (int) $notification['is_read'] === 1
                                                                        ? 'notification-read'
                                                                        : 'notification-unread';
                                                                    ?>">


                                    <strong>
                                        <?php echo htmlspecialchars(
                                            $notification['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </strong>

                                    <span>
                                        <?php echo htmlspecialchars(
                                            $notification['message'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </span>

                                    <small>
                                        <?php echo htmlspecialchars(
                                            $notification['created_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </small>

                                </button>
                            </form>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
            </li>


            <li class="user-nav">

                <a
                    href="/user/profile.php"
                    class="nav-user-profile">

                    <?php if ($nav_profile_image !== ''): ?>

                        <img
                            src="<?php
                                    echo htmlspecialchars(
                                        $nav_profile_image
                                    );
                                    ?>"
                            alt="<?php
                                    echo htmlspecialchars(
                                        $nav_first_name
                                    );
                                    ?> Profile"
                            class="nav-profile-image">

                    <?php else: ?>

                        <span class="nav-profile-placeholder">

                            <?php

                            echo htmlspecialchars(
                                strtoupper(
                                    substr(
                                        $nav_first_name,
                                        0,
                                        1
                                    )
                                )
                            );

                            ?>

                        </span>

                    <?php endif; ?>


                    <span class="nav-user-name">

                        <?php
                        echo htmlspecialchars(
                            $nav_first_name
                        );
                        ?>

                    </span>

                </a>

            </li>

            <?php if ($nav_role === 'admin'): ?>

                <li>

                    <a
                        href="/admin/dashboard.php"
                        class="admin-dashboard-link">

                        Admin Dashboard

                    </a>

                </li>

            <?php endif; ?>


            <li>

                <a
                    href="/actions/logout.php"
                    class="login-btn">
                    Logout
                </a>

            </li>


            <!-- =====================================
             GUEST USER
        ====================================== -->

        <?php else: ?>

            <li>

                <button
                    type="button"
                    class="login-btn"
                    onclick="openLoginModal()">
                    Login
                </button>

            </li>

        <?php endif; ?>


    </ul>

</nav>

<?php if (empty($_SESSION['user_id'])): ?>

<!-- GUEST SIGN UP INVITATION -->
<div
    id="signupInviteOverlay"
    class="ff-signup-invite-overlay"
    role="dialog"
    aria-modal="true"
    aria-labelledby="signupInviteTitle"
    hidden>

    <div class="ff-signup-invite-card">

        <button
            type="button"
            id="signupInviteClose"
            class="ff-signup-invite-close"
            aria-label="Close invitation">
            &times;
        </button>

        <div class="ff-signup-invite-icon">
            <i class="bi bi-people-fill"></i>
        </div>

        <h2 id="signupInviteTitle">
            Join the FoodFusion Community!
        </h2>

        <p>
            Discover delicious recipes, save your
            favourites, share cooking tips and connect
            with food lovers around the world.
        </p>

        <button
            type="button"
            id="signupInviteJoin"
            class="ff-signup-invite-join">
            Sign Up Now
            <i class="bi bi-arrow-right"></i>
        </button>

        <button
            type="button"
            id="signupInviteLater"
            class="ff-signup-invite-later">
            Maybe Later
        </button>

    </div>

</div>

<?php endif; ?>

<!-- =========================================
     GLOBAL LOGIN MODAL
========================================= -->

<div id="loginModal" class="modal">

    <div class="modal-content">

        <button
            type="button"
            class="modal-close"
            onclick="closeLoginModal()">
            &times;
        </button>


        <div class="modal-header">

            <img
                src="/assets/images/foodfusion-logo.png"
                alt="FoodFusion Logo"
                class="modal-logo">

            <h2>Welcome Back</h2>

            <p>
                Login to continue to FoodFusion.
            </p>

        </div>


        <form
            action="/actions/login.php"
            method="POST"
            class="register-form">

            <div class="form-group">

                <label for="login_email">
                    Email Address
                </label>

                <input
                    type="email"
                    id="login_email"
                    name="email"
                    required>

            </div>


            <div class="form-group">

                <label for="login_password">
                    Password
                </label>

                <input
                    type="password"
                    id="login_password"
                    name="password"
                    required>

            </div>


            <label class="remember-me-option">

                <input
                    type="checkbox"
                    name="remember_me"
                    value="1">

                <span>
                    Remember Me
                </span>

            </label>


            <a
                href="/forgot_password.php"
                class="forgot-password-link">

                Forgot Password?

            </a>


            <button
                type="submit"
                class="register-submit">

                Login

            </button>

        </form>

    </div>

</div>


<script>
    function openLoginModal() {

        const modal =
            document.getElementById(
                'loginModal'
            );

        if (modal) {
            modal.classList.add('show');
        }

    }


    function closeLoginModal() {

        const modal =
            document.getElementById(
                'loginModal'
            );

        if (modal) {
            modal.classList.remove('show');
        }

    }


    window.addEventListener(
        'click',
        function(event) {

            const modal =
                document.getElementById(
                    'loginModal'
                );

            if (
                modal &&
                event.target === modal
            ) {
                closeLoginModal();
            }

        }
    );
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const navToggle =
            document.getElementById('navToggle');

        const mainNavLinks =
            document.getElementById('mainNavLinks');

        if (!navToggle || !mainNavLinks) {
            return;
        }

        navToggle.addEventListener('click', function() {

            mainNavLinks.classList.toggle('active');

            const isOpen =
                mainNavLinks.classList.contains('active');

            navToggle.classList.toggle(
                'active',
                isOpen
            );

            navToggle.setAttribute(
                'aria-expanded',
                isOpen ? 'true' : 'false'
            );
        });


        const resourcesToggle =
            document.getElementById(
                'resourcesDropdown'
            );

        const resourcesMenu =
            document.querySelector(
                '.resource-dropdown'
            );


        /* ==========================================
           RESOURCES DROPDOWN
        ========================================== */

        if (
            resourcesToggle &&
            resourcesMenu
        ) {

            resourcesToggle.addEventListener(
                'click',
                function(event) {

                    event.preventDefault();

                    resourcesMenu.classList.toggle(
                        'show'
                    );

                    const isResourcesOpen =
                        resourcesMenu.classList.contains(
                            'show'
                        );

                    resourcesToggle.setAttribute(
                        'aria-expanded',
                        isResourcesOpen ?
                        'true' :
                        'false'
                    );

                }
            );
        }


        /* ==========================================
           CLOSE MOBILE MENU ON REAL PAGE LINK
        ========================================== */

        const navItems =
            mainNavLinks.querySelectorAll(
                'a:not(#resourcesDropdown)'
            );

        navItems.forEach(
            function(link) {

                link.addEventListener(
                    'click',
                    function() {

                        mainNavLinks.classList.remove(
                            'active'
                        );

                        navToggle.classList.remove(
                            'active'
                        );

                        navToggle.setAttribute(
                            'aria-expanded',
                            'false'
                        );

                    }
                );

            }
        );

    });
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const resourceItem =
                document.querySelector(
                    '.resources-nav-item'
                );

            const resourceToggle =
                document.getElementById(
                    'resourcesToggle'
                );


            if (
                !resourceItem ||
                !resourceToggle
            ) {
                return;
            }


            resourceToggle.addEventListener(
                'click',
                function(event) {

                    event.stopPropagation();

                    resourceItem.classList.toggle(
                        'open'
                    );

                    const isOpen =
                        resourceItem.classList.contains(
                            'open'
                        );

                    resourceToggle.setAttribute(
                        'aria-expanded',
                        isOpen ? 'true' : 'false'
                    );
                }
            );


            document.addEventListener(
                'click',
                function(event) {

                    if (
                        !resourceItem.contains(
                            event.target
                        )
                    ) {

                        resourceItem.classList.remove(
                            'open'
                        );

                        resourceToggle.setAttribute(
                            'aria-expanded',
                            'false'
                        );
                    }
                }
            );


            document.addEventListener(
                'keydown',
                function(event) {

                    if (event.key === 'Escape') {

                        resourceItem.classList.remove(
                            'open'
                        );

                        resourceToggle.setAttribute(
                            'aria-expanded',
                            'false'
                        );
                    }
                }
            );

        }
    );
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const bell = document.getElementById(
            'eventNotificationToggle'
        );

        const dropdown = document.getElementById(
            'eventNotificationDropdown'
        );

        if (!bell || !dropdown) return;

        bell.addEventListener('click', function(e) {
            e.stopPropagation();

            const isOpen =
                dropdown.classList.toggle('show');

            bell.setAttribute(
                'aria-expanded',
                isOpen ? 'true' : 'false'
            );
        });

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.event-notification-nav')) {
                dropdown.classList.remove('show');
                bell.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdown.classList.remove('show');
                bell.setAttribute('aria-expanded', 'false');
            }
        });

    });
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const bell = document.getElementById(
            'eventNotificationToggle'
        );

        const dropdown = document.getElementById(
            'eventNotificationDropdown'
        );

        // Guest users do not have a bell
        if (!bell || !dropdown) return;

        const csrfToken = <?php
                            echo json_encode(
                                $_SESSION['event_notification_csrf'] ?? '',
                                JSON_HEX_TAG |
                                    JSON_HEX_AMP |
                                    JSON_HEX_APOS |
                                    JSON_HEX_QUOT
                            );
                            ?>;

        let requestRunning = false;

        // ======================================
        // UPDATE NOTIFICATION BADGE
        // ======================================

        function updateBadge(count) {

            let badge = bell.querySelector(
                '.event-notification-count'
            );

            if (count <= 0) {
                if (badge) badge.remove();
                return;
            }

            if (!badge) {

                badge = document.createElement('span');

                badge.className =
                    'event-notification-count';

                bell.appendChild(badge);
            }

            badge.textContent =
                count > 99 ? '99+' : String(count);
        }

        // ======================================
        // CREATE NOTIFICATION ITEM
        // ======================================

        function createNotificationItem(notification) {

            const form = document.createElement('form');

            form.action =
                '/actions/mark_event_notification_read.php';

            form.method = 'POST';
            form.className = 'event-notification-form';

            const idInput = document.createElement('input');

            idInput.type = 'hidden';
            idInput.name = 'notification_id';
            idInput.value = notification.notification_id;

            const csrfInput = document.createElement('input');

            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = csrfToken;

            const button = document.createElement('button');

            button.type = 'submit';

            button.className =
                'event-notification-item ' +
                (Number(notification.is_read) === 1 ?
                    'notification-read' :
                    'notification-unread');


            const title = document.createElement('strong');
            title.textContent = notification.title;

            const message = document.createElement('span');
            message.textContent = notification.message;

            const time = document.createElement('small');
            time.textContent = notification.created_at;

            button.appendChild(title);
            button.appendChild(message);
            button.appendChild(time);

            form.appendChild(idInput);
            form.appendChild(csrfInput);
            form.appendChild(button);

            return form;
        }

        // ======================================
        // UPDATE DROPDOWN
        // ======================================

        function updateDropdown(notifications) {

            let list = document.getElementById(
                'eventNotificationList'
            );

            if (!list) {

                list = document.createElement('div');

                list.id = 'eventNotificationList';

                // Remove old static notification items
                dropdown.querySelectorAll(
                    '.event-notification-form, .event-notification-empty'
                ).forEach(function(item) {
                    item.remove();
                });

                dropdown.appendChild(list);
            }

            list.replaceChildren();

            if (notifications.length === 0) {

                const empty = document.createElement('p');

                empty.className = 'event-notification-empty';

                empty.textContent = 'No new notifications.';

                list.appendChild(empty);
                return;
            }

            notifications.forEach(function(notification) {

                list.appendChild(
                    createNotificationItem(notification)
                );
            });
        }

        // ======================================
        // AJAX POLLING
        // ======================================

        async function checkNotifications() {

            if (requestRunning) return;

            requestRunning = true;

            try {

                const response = await fetch(
                    '/actions/get_event_notifications.php', {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store'
                    }
                );

                if (!response.ok) return;

                const data = await response.json();

                if (
                    data.success !== true ||
                    !Array.isArray(data.notifications)
                ) {
                    return;
                }

                updateBadge(Number(data.unread_count) || 0);

                updateDropdown(data.notifications);


                const markAllButton = document.getElementById(
                    'markAllNotificationsRead'
                );

                if (markAllButton) {

                    const unreadCount =
                        Number(data.unread_count) || 0;

                    markAllButton.disabled = unreadCount === 0;

                    markAllButton.textContent = unreadCount === 0 ?
                        '✓ All caught up' :
                        '✓ Mark All as Read';
                }


            } catch (error) {

                console.error(
                    'Notification update failed:',
                    error
                );

            } finally {

                requestRunning = false;
            }
        }

        // Check when page loads
        checkNotifications();

        // Check every 15 seconds
        setInterval(checkNotifications, 15000);

        // Check again when user returns to tab
        document.addEventListener(
            'visibilitychange',
            function() {

                if (!document.hidden) {
                    checkNotifications();
                }
            }
        );

    });
</script>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const markAllButton = document.getElementById(
            'markAllNotificationsRead'
        );

        const bell = document.getElementById(
            'eventNotificationToggle'
        );

        const dropdown = document.getElementById(
            'eventNotificationDropdown'
        );

        if (!markAllButton || !bell || !dropdown) return;

        const csrfToken = <?php
                            echo json_encode(
                                $_SESSION['event_notification_csrf'] ?? ''
                            );
                            ?>;

        markAllButton.addEventListener('click', async function() {

            markAllButton.disabled = true;

            const formData = new FormData();
            formData.append('csrf_token', csrfToken);

            try {

                const response = await fetch(
                    '/actions/mark_all_event_notifications_read.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: formData
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message || 'Request failed'
                    );
                }

                // Remove unread badge only
                const badge = bell.querySelector(
                    '.event-notification-count'
                );

                if (badge) {
                    badge.remove();
                }

                // Keep notification history
                dropdown.querySelectorAll(
                    '.event-notification-item'
                ).forEach(function(item) {

                    item.classList.remove(
                        'notification-unread'
                    );

                    item.classList.add(
                        'notification-read'
                    );

                });

                // Button state
                markAllButton.textContent = '✓ All caught up';
                markAllButton.disabled = true;

            } catch (error) {

                console.error(error);
                alert('Unable to update notifications.');

                markAllButton.disabled = false;
            }

        });

    });
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const overlay = document.getElementById(
        'signupInviteOverlay'
    );

    if (!overlay) return;

    const closeBtn = document.getElementById(
        'signupInviteClose'
    );

    const laterBtn = document.getElementById(
        'signupInviteLater'
    );

    const joinBtn = document.getElementById(
        'signupInviteJoin'
    );

    const storageKey = 'foodfusion_signup_invite_seen';

    let previousFocus = null;

    function markSeen() {
        try {
            sessionStorage.setItem(storageKey, '1');
        } catch (error) {
            // Still allow popup to work
        }
    }

    function hasBeenSeen() {
        try {
            return sessionStorage.getItem(storageKey) === '1';
        } catch (error) {
            return false;
        }
    }

    function openInvite() {
        if (!overlay.hidden) return;

        // Do not interrupt another modal
        if (document.querySelector('.modal.show')) {
            return;
        }

        previousFocus = document.activeElement;

        overlay.hidden = false;
        markSeen();

        closeBtn.focus();
    }

    function closeInvite() {
        overlay.hidden = true;

        if (previousFocus &&
            typeof previousFocus.focus === 'function') {
            previousFocus.focus();
        }
    }

    closeBtn.addEventListener('click', closeInvite);
    laterBtn.addEventListener('click', closeInvite);

    overlay.addEventListener('click', function (event) {
        if (event.target === overlay) {
            closeInvite();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (overlay.hidden) return;

        if (event.key === 'Escape') {
            closeInvite();
        }

        if (event.key === 'Tab') {
            const buttons = [
                closeBtn,
                joinBtn,
                laterBtn
            ];

            const first = buttons[0];
            const last = buttons[buttons.length - 1];

            if (event.shiftKey &&
                document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey &&
                document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    joinBtn.addEventListener('click', function () {
        closeInvite();

        // Use existing registration modal if available
        if (typeof window.openRegisterModal === 'function') {
            window.openRegisterModal();
            return;
        }

        const registerModal = document.getElementById(
            'registerModal'
        );

        if (registerModal) {
            registerModal.classList.add('show');
            return;
        }

        // Register modal is on the homepage
        window.location.href = '/index.php?signup=1';
    });

    // Open registration modal after redirect to homepage
    const params = new URLSearchParams(window.location.search);

    if (params.get('signup') === '1') {
        const registerModal = document.getElementById(
            'registerModal'
        );

        if (typeof window.openRegisterModal === 'function') {
            window.openRegisterModal();
        } else if (registerModal) {
            registerModal.classList.add('show');
        }

        return;
    }

    // Show once per browser tab session
    if (!hasBeenSeen()) {
        setTimeout(openInvite, 5000);
    }

});
</script>
