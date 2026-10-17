<footer class="site-footer">

    <div class="footer-container">

        <!-- BRAND -->
        <div class="footer-brand">

            <a href="/index.php" class="footer-logo-link">
                <img
                    src="/assets/images/foodfusion-logo.png"
                    alt="FoodFusion Logo"
                    class="footer-logo">
            </a>

            <p>
                Bringing food lovers together through
                recipes, creativity and the joy of home cooking.
            </p>

        </div>


        <!-- QUICK LINKS -->
        <div class="footer-column">

            <h3>Quick Links</h3>

            <ul>
                <li>
                    <a href="/index.php">Home</a>
                </li>

                <li>
                    <a href="/about.php">About Us</a>
                </li>

                <li>
                    <a href="/recipes.php">Recipes</a>
                </li>

                <li>
                    <a href="/community_cookbook.php">
                        Community
                    </a>
                </li>
            </ul>

        </div>


        <!-- RESOURCES -->
        <div class="footer-column">

            <h3>Resources</h3>

            <ul>
                <li>
                    <a href="/culinary_resources.php">
                        Culinary Resources
                    </a>
                </li>

                <li>
                    <a href="/educational_resources.php">
                        Educational Resources
                    </a>
                </li>

                <li>
                    <a href="/contact.php">
                        Contact Us
                    </a>
                </li>

                <li>
                    <a href="/saved_recipes.php">
                        Saved Recipes
                    </a>
                </li>
            </ul>

        </div>


        <!-- CONNECT -->
        <div class="footer-column footer-connect">

            <h3>Connect With Us</h3>

            <p>
                Follow FoodFusion for recipes,
                cooking inspiration and community updates.
            </p>

            <div class="footer-social-links">

                <!-- Facebook -->
                <a href="https://www.facebook.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook"
                    title="Facebook">
                    <i class="fa-brands fa-facebook-f"></i>
                </a>

                <!-- Instagram -->
                <a href="https://www.instagram.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram"
                    title="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>

                <!-- YouTube -->
                <a href="https://www.youtube.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="YouTube"
                    title="YouTube">
                    <i class="fa-brands fa-youtube"></i>
                </a>

                <!-- Telegram -->
                <a href="https://t.me/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Telegram"
                    title="Telegram">
                    <i class="fa-brands fa-telegram"></i>
                </a>

                <!-- TikTok -->
                <a href="https://www.tiktok.com/"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="TikTok"
                    title="TikTok">
                    <i class="fa-brands fa-tiktok"></i>
                </a>

            </div>

        </div>

    </div>


    <div class="footer-bottom">

        <p>
            &copy;
            <?php echo date('Y'); ?>
            FoodFusion. All rights reserved.
        </p>

        <div class="footer-bottom-links">

            <a href="/privacy_policy.php">
                Privacy Policy
            </a>

            <span>•</span>

            <a href="/cookie_policy.php">
                Cookie Policy
            </a>

        </div>

    </div>

</footer>
<!-- =========================================
     COOKIE NOTIFICATION
========================================== -->

<div
    id="cookieBanner"
    class="cookie-banner"
    role="region"
    aria-label="Cookie notification"
    aria-live="polite">

    <div class="cookie-banner-content">

        <div class="cookie-banner-text">

            <h3>
                🍪 We Use Cookies
            </h3>

            <p>
                FoodFusion uses essential cookies for
                website functions such as login and
                sessions. We also remember your cookie
                preference.

                <a href="/cookie_policy.php">
                    Read our Cookie Policy
                </a>.
            </p>

        </div>


        <div class="cookie-banner-actions">

            <button
                type="button"
                id="acceptCookies"
                class="cookie-accept-btn">
                Accept
            </button>

            <button
                type="button"
                id="declineCookies"
                class="cookie-decline-btn">
                Decline
            </button>

        </div>

    </div>

</div>
<!-- Back To Top Button -->
<button
    type="button"
    id="backToTopBtn"
    class="back-to-top-btn"
    aria-label="Back to top"
    title="Back to top">
    ↑
</button>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const backToTopBtn =
            document.getElementById('backToTopBtn');

        if (!backToTopBtn) {
            return;
        }

        window.addEventListener('scroll', function() {

            if (window.scrollY > 300) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }

        });


        backToTopBtn.addEventListener('click', function() {

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });

        });

    });
</script>
<script>
    document.addEventListener(
        'DOMContentLoaded',
        function() {

            const cookieBanner =
                document.getElementById(
                    'cookieBanner'
                );

            const acceptCookies =
                document.getElementById(
                    'acceptCookies'
                );

            const declineCookies =
                document.getElementById(
                    'declineCookies'
                );


            if (
                !cookieBanner ||
                !acceptCookies ||
                !declineCookies
            ) {
                return;
            }


            // Check if the user already made a choice
            const cookieChoice =
                localStorage.getItem(
                    'foodfusion_cookie_choice'
                );


            // Show banner only if no choice exists
            if (
                cookieChoice === 'accepted' ||
                cookieChoice === 'declined'
            ) {

                cookieBanner.style.display =
                    'none';

            } else {

                cookieBanner.style.display =
                    'block';
            }


            // ACCEPT
            acceptCookies.addEventListener(
                'click',
                function() {

                    localStorage.setItem(
                        'foodfusion_cookie_choice',
                        'accepted'
                    );

                    cookieBanner.style.display =
                        'none';
                }
            );


            // DECLINE
            declineCookies.addEventListener(
                'click',
                function() {

                    localStorage.setItem(
                        'foodfusion_cookie_choice',
                        'declined'
                    );

                    cookieBanner.style.display =
                        'none';
                }
            );

        }
    );
</script>