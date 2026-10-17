<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';


// ==========================================
// CONTACT FORM USER DATA
// ==========================================

$contact_name = '';
$contact_email = '';

if (isset($_SESSION['user_id'])) {

    $contact_user_id =
        (int) $_SESSION['user_id'];

    $user_sql = "
        SELECT
            first_name,
            last_name,
            email
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ";

    $user_stmt =
        mysqli_prepare(
            $conn,
            $user_sql
        );

    mysqli_stmt_bind_param(
        $user_stmt,
        "i",
        $contact_user_id
    );

    mysqli_stmt_execute(
        $user_stmt
    );

    $user_result =
        mysqli_stmt_get_result(
            $user_stmt
        );

    if (
        $contact_user =
        mysqli_fetch_assoc(
            $user_result
        )
    ) {

        $contact_name =
            trim(
                $contact_user['first_name']
                    . ' '
                    . $contact_user['last_name']
            );

        $contact_email =
            $contact_user['email'];
    }

    mysqli_stmt_close(
        $user_stmt
    );
}
// ==========================================
// LOAD CURRENT USER CONTACT MESSAGES
// ==========================================

$my_contact_messages = [];

if (isset($_SESSION['user_id'])) {

    $contact_reply_user_id =
        (int) $_SESSION['user_id'];

    $reply_sql = "
        SELECT
            message_id,
            message_type,
            subject,
            message,
            status,
            admin_reply,
            replied_at,
            created_at
        FROM contact_messages
        WHERE user_id = ?
        ORDER BY created_at DESC
    ";

    $reply_stmt =
        mysqli_prepare(
            $conn,
            $reply_sql
        );

    if ($reply_stmt) {

        mysqli_stmt_bind_param(
            $reply_stmt,
            "i",
            $contact_reply_user_id
        );

        mysqli_stmt_execute(
            $reply_stmt
        );

        $reply_result =
            mysqli_stmt_get_result(
                $reply_stmt
            );

        while (
            $row =
            mysqli_fetch_assoc(
                $reply_result
            )
        ) {

            $my_contact_messages[] =
                $row;
        }

        mysqli_stmt_close(
            $reply_stmt
        );
    }
}



include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="contact-page">

    <!-- =====================================
         HERO
    ====================================== -->

    <section class="contact-hero">

        <div class="contact-hero-content">

            <span class="contact-tag">
                Contact FoodFusion
            </span>

            <h1>
                We Would Love to
                <span>Hear From You.</span>
            </h1>

            <p>
                Send an enquiry, request a recipe or share
                feedback with the FoodFusion team.
            </p>

        </div>

    </section>


    <!-- =====================================
         CONTACT SECTION
    ====================================== -->

    <section class="contact-section">

        <div class="contact-container">

            <!-- CONTACT INFORMATION -->

            <div class="contact-info">

                <span class="contact-section-label">
                    Get In Touch
                </span>

                <h2>
                    Contact FoodFusion
                </h2>

                <p>
                    Use the contact form to ask a question,
                    request a recipe or provide feedback
                    about the FoodFusion website.
                </p>


                <div class="contact-info-card">

                    <strong>
                        Enquiries
                    </strong>

                    <p>
                        Ask questions about recipes,
                        cooking or the FoodFusion platform.
                    </p>

                </div>


                <div class="contact-info-card">

                    <strong>
                        Recipe Requests
                    </strong>

                    <p>
                        Request a recipe that you would
                        like to see on FoodFusion.
                    </p>

                </div>


                <div class="contact-info-card">

                    <strong>
                        Feedback
                    </strong>

                    <p>
                        Share suggestions that could help
                        improve the FoodFusion community.
                    </p>

                </div>

            </div>


            <!-- CONTACT FORM -->

            <div class="contact-form-card">

                <h2>
                    Send a Message
                </h2>

                <p>
                    Complete the form below and submit
                    your message.
                </p>


                <?php if (
                    isset($_GET['contact']) &&
                    $_GET['contact'] === 'success'
                ): ?>

                    <div class="contact-success-message">
                        ✓ Your message was sent successfully.
                    </div>

                <?php endif; ?>


                <?php if (
                    isset($_GET['contact']) &&
                    $_GET['contact'] === 'error'
                ): ?>

                    <div class="contact-error-message">
                        Your message could not be sent.
                        Please try again.
                    </div>

                <?php endif; ?>


                <form
                    action="actions/add_contact_message.php"
                    method="POST"
                    class="contact-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php
                                echo htmlspecialchars(
                                    generate_csrf_token()
                                );
                                ?>">


                    <div class="contact-form-group">

                        <label for="sender_name">
                            Name
                        </label>

                        <input
                            type="text"
                            id="sender_name"
                            name="sender_name"
                            maxlength="160"
                            required
                            value="<?php
                                    echo htmlspecialchars(
                                        $contact_name
                                    );
                                    ?>"
                            placeholder="Enter your name">

                    </div>


                    <div class="contact-form-group">

                        <label for="sender_email">
                            Email
                        </label>

                        <input
                            type="email"
                            id="sender_email"
                            name="sender_email"
                            maxlength="190"
                            required
                            value="<?php
                                    echo htmlspecialchars(
                                        $contact_email
                                    );
                                    ?>"
                            placeholder="Enter your email">

                    </div>


                    <div class="contact-form-group">

                        <label for="message_type">
                            Message Type
                        </label>

                        <select
                            id="message_type"
                            name="message_type"
                            required>

                            <option value="">
                                Select message type
                            </option>

                            <option value="enquiry">
                                Enquiry
                            </option>

                            <option value="recipe_request">
                                Recipe Request
                            </option>

                            <option value="feedback">
                                Feedback
                            </option>

                        </select>

                    </div>


                    <div class="contact-form-group">

                        <label for="subject">
                            Subject
                        </label>

                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            maxlength="180"
                            placeholder="Enter subject">

                    </div>


                    <div class="contact-form-group">

                        <label for="message">
                            Message
                        </label>

                        <textarea
                            id="message"
                            name="message"
                            rows="7"
                            required
                            placeholder="Write your message here..."></textarea>

                    </div>


                    <button
                        type="submit"
                        class="contact-submit-btn">
                        Send Message
                    </button>

                </form>

            </div>

        </div>

    </section>

    <?php if (isset($_SESSION['user_id'])): ?>

        <section id="my-messages" class="my-messages-section">
            <div class="my-messages-container">

                <div class="my-messages-header">
                    <span class="my-messages-subtitle">SUPPORT</span>
                    <h2>My Messages & Replies</h2>
                    <p>
                        View your previous messages and replies from the FoodFusion team.
                    </p>
                </div>

                <?php if (empty($my_contact_messages)): ?>
                    <div class="my-messages-empty-card">
                        <div class="my-messages-empty-icon">💬</div>
                        <h3>No messages yet</h3>
                        <p>
                            You have not sent any messages yet. If you need help, send us a message and
                            our team will reply here.
                        </p>


                    </div>
                <?php else: ?>
                    <div class="my-messages-list">
                        <?php foreach ($my_contact_messages as $message): ?>
                            <div class="message-reply-card">

                                <div class="message-card-top">
                                    <div>
                                        <h3 class="message-subject">
                                            <?php echo htmlspecialchars($message['subject']); ?>
                                        </h3>

                                        <div class="message-meta">
                                            <span>
                                                Sent on
                                                <?php
                                                echo date(
                                                    'M d, Y • h:i A',
                                                    strtotime($message['created_at'])
                                                );
                                                ?>
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <?php if (!empty($message['admin_reply'])): ?>
                                            <span class="message-status-badge replied">
                                                Replied
                                            </span>
                                        <?php else: ?>
                                            <span class="message-status-badge pending">
                                                Pending
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="message-user-box">
                                    <div class="message-box-label">Your Message</div>
                                    <p>
                                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                    </p>
                                </div>

                                <?php if (!empty($message['admin_reply'])): ?>
                                    <div class="message-admin-box">
                                        <div class="message-box-label">
                                            Admin Reply
                                        </div>

                                        <p>
                                            <?php echo nl2br(htmlspecialchars($message['admin_reply'])); ?>
                                        </p>

                                        <?php if (!empty($message['replied_at'])): ?>
                                            <div class="reply-time">
                                                Replied on
                                                <?php
                                                echo date(
                                                    'M d, Y • h:i A',
                                                    strtotime($message['replied_at'])
                                                );
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="message-waiting-box">
                                        <span>⏳</span>
                                        Your message has been received. Please wait for the admin reply.
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
            <div
                id="messagePagination"
                class="message-pagination">
            </div>
        </section>

    <?php endif; ?>
<script>
document.addEventListener(
    'DOMContentLoaded',
    function () {

        const cards =
            Array.from(
                document.querySelectorAll(
                    '.message-reply-card'
                )
            );

        const pagination =
            document.getElementById(
                'messagePagination'
            );


        if (
            cards.length === 0 ||
            !pagination
        ) {
            return;
        }


        const perPage = 3;

        const totalPages =
            Math.ceil(
                cards.length / perPage
            );

        let currentPage = 1;


        function showPage(page) {

            currentPage = page;

            const start =
                (page - 1) * perPage;

            const end =
                start + perPage;


            cards.forEach(
                function (card, index) {

                    if (
                        index >= start &&
                        index < end
                    ) {

                        card.style.display =
                            'block';

                    } else {

                        card.style.display =
                            'none';
                    }

                }
            );


            renderPagination();
        }


        function renderPagination() {

            pagination.innerHTML = '';


            if (totalPages <= 1) {
                return;
            }


            // PREVIOUS

            if (currentPage > 1) {

                const previous =
                    document.createElement('button');

                previous.type = 'button';

                previous.innerHTML = '‹';

                previous.addEventListener(
                    'click',
                    function () {

                        showPage(
                            currentPage - 1
                        );

                        scrollToMessages();
                    }
                );

                pagination.appendChild(
                    previous
                );
            }


            // PAGE NUMBERS

            for (
                let i = 1;
                i <= totalPages;
                i++
            ) {

                const button =
                    document.createElement(
                        'button'
                    );

                button.type = 'button';

                button.textContent = i;


                if (i === currentPage) {

                    button.classList.add(
                        'active'
                    );
                }


                button.addEventListener(
                    'click',
                    function () {

                        showPage(i);

                        scrollToMessages();
                    }
                );


                pagination.appendChild(
                    button
                );
            }


            // NEXT

            if (
                currentPage < totalPages
            ) {

                const next =
                    document.createElement(
                        'button'
                    );

                next.type = 'button';

                next.innerHTML = '›';


                next.addEventListener(
                    'click',
                    function () {

                        showPage(
                            currentPage + 1
                        );

                        scrollToMessages();
                    }
                );


                pagination.appendChild(
                    next
                );
            }
        }


        function scrollToMessages() {

            const section =
                document.getElementById(
                    'my-messages'
                );

            if (section) {

                section.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        }


        showPage(1);

    }
);
</script>
</main>


<?php
include 'includes/footer.php';
?>