<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT
            first_name,
            last_name,
            email,
            phone_number,
            profile_image,
            bio,
            country,
            gender,
            cooking_level
        FROM users
        WHERE user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);

if (!$user) {
    session_destroy();
    header("Location: ../index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | FoodFusion</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link
        rel="stylesheet"
        href="../assets/css/style.css">

</head>

<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="edit-profile-page">

        <div class="edit-profile-card">

            <?php if (isset($_GET['update']) && $_GET['update'] === 'error'): ?>

                <div class="profile-message error">
                    Unable to update profile. Please try again.
                </div>

            <?php endif; ?>


            <?php if (isset($_GET['update']) && $_GET['update'] === 'image_error'): ?>

                <div class="profile-message error">
                    Please upload a valid JPG, JPEG, PNG or WEBP image.
                </div>

            <?php endif; ?>
            <?php if (
                isset($_GET['update']) &&
                $_GET['update'] === 'invalid_phone'
            ): ?>

                <div class="profile-message error">
                    Please enter a valid 11-digit phone number.
                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['update']) &&
                $_GET['update'] === 'invalid_country'
            ): ?>

                <div class="profile-message error">
                    Please enter a valid country name.
                </div>

            <?php endif; ?>


            <?php if (
                isset($_GET['update']) &&
                $_GET['update'] === 'csrf_error'
            ): ?>

                <div class="profile-message error">
                    Your session has expired. Please refresh the page and try again.
                </div>

            <?php endif; ?>


            <form
                action="../actions/update_profile.php"
                method="POST"
                enctype="multipart/form-data"
                class="edit-profile-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">

                <div class="profile-upload-box">

                    <?php if (!empty($user['profile_image'])): ?>

                        <img
                            src="../<?php
                                    echo htmlspecialchars(
                                        $user['profile_image']
                                    );
                                    ?>"
                            alt="Profile"
                            class="profile-preview-image"
                            id="profilePreview">

                    <?php else: ?>

                        <div
                            class="profile-preview-placeholder"
                            id="profilePlaceholder">
                            <?php
                            echo strtoupper(
                                substr(
                                    $user['first_name'],
                                    0,
                                    1
                                )
                            );
                            ?>
                        </div>

                        <img
                            src=""
                            alt="Profile Preview"
                            class="profile-preview-image"
                            id="profilePreview"
                            style="display:none;">

                    <?php endif; ?>


                    <input
                        type="file"
                        id="profile_image"
                        name="profile_image"
                        accept=".jpg,.jpeg,.png,.webp"
                        class="profile-file-input-hidden"
                        onchange="previewProfileImage(this)">


                    <label
                        for="profile_image"
                        class="custom-upload-btn">
                        Choose New Photo
                    </label>


                    <p
                        class="selected-file-name"
                        id="selectedFileName">

                    </p>

                </div>


                <div class="form-row">

                    <div class="form-group">

                        <label for="first_name">
                            First Name
                        </label>

                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            value="<?php
                                    echo htmlspecialchars(
                                        $user['first_name']
                                    );
                                    ?>"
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
                            value="<?php
                                    echo htmlspecialchars(
                                        $user['last_name']
                                    );
                                    ?>"
                            required>

                    </div>

                </div>


                <div class="form-group">

                    <label>
                        Email Address
                    </label>

                    <input
                        type="email"
                        value="<?php
                                echo htmlspecialchars(
                                    $user['email']
                                );
                                ?>"
                        disabled>

                    <small>
                        Email cannot be changed here.
                    </small>

                </div>

                <div class="form-group">

                    <label for="phone_number">
                        Phone Number
                    </label>

                    <input
                        type="text"
                        id="phone_number"
                        name="phone_number"

                        value="<?php
                                echo htmlspecialchars(
                                    $user['phone_number'] ?? ''
                                );
                                ?>"

                        placeholder="09xxxxxxxxx"

                        inputmode="numeric"

                        minlength="11"
                        maxlength="11"

                        pattern="[0-9]{11}"

                        title="Phone number must contain exactly 11 digits."

                        required

                        oninput="
            this.value =
            this.value
                .replace(/[^0-9]/g, '')
                .slice(0, 11);
        ">

                    <small class="field-help-text">
                        Enter exactly 11 digits using numbers 0–9 only.
                    </small>

                </div>


                <div class="form-group">

                    <label for="country">
                        Country
                    </label>

                    <input
                        type="text"
                        id="country"
                        name="country"

                        list="country_list"

                        value="<?php
                                echo htmlspecialchars(
                                    $user['country'] ?? ''
                                );
                                ?>"

                        placeholder="Start typing a country..."

                        autocomplete="off"

                        pattern="[A-Za-zÀ-ÖØ-öø-ÿ' -]+"

                        title="Country name can contain letters only."

                        required

                        oninput="
            this.value =
            this.value.replace(
                /[^A-Za-zÀ-ÖØ-öø-ÿ' -]/g,
                ''
            );
        ">


                    <datalist id="country_list">

                        <option value="Argentina">
                        <option value="Australia">
                        <option value="Austria">

                        <option value="Bangladesh">
                        <option value="Belgium">
                        <option value="Brazil">
                        <option value="Brunei">

                        <option value="Cambodia">
                        <option value="Canada">
                        <option value="China">
                        <option value="Colombia">
                        <option value="Croatia">

                        <option value="Denmark">

                        <option value="Egypt">

                        <option value="Finland">
                        <option value="France">

                        <option value="Germany">
                        <option value="Greece">

                        <option value="Hungary">

                        <option value="Iceland">
                        <option value="India">
                        <option value="Indonesia">
                        <option value="Ireland">
                        <option value="Italy">

                        <option value="Japan">

                        <option value="Laos">

                        <option value="Malaysia">
                        <option value="Maldives">
                        <option value="Mexico">
                        <option value="Myanmar">

                        <option value="Nepal">
                        <option value="Netherlands">
                        <option value="New Zealand">
                        <option value="Norway">

                        <option value="Pakistan">
                        <option value="Philippines">
                        <option value="Poland">
                        <option value="Portugal">

                        <option value="Russia">

                        <option value="Saudi Arabia">
                        <option value="Singapore">
                        <option value="South Africa">
                        <option value="South Korea">
                        <option value="Spain">
                        <option value="Sri Lanka">
                        <option value="Sweden">
                        <option value="Switzerland">

                        <option value="Thailand">
                        <option value="Turkey">

                        <option value="United Arab Emirates">
                        <option value="United Kingdom">
                        <option value="United States">

                        <option value="Vietnam">

                    </datalist>

                    <small class="field-help-text">
                        Start typing to see country suggestions.
                    </small>

                </div>


                <div class="form-row">

                    <div class="form-group">

                        <label for="gender">
                            Gender
                        </label>

                        <select
                            id="gender"
                            name="gender">

                            <option value="">
                                Select Gender
                            </option>

                            <option
                                value="Male"
                                <?php
                                if ($user['gender'] === 'Male') {
                                    echo 'selected';
                                }
                                ?>>
                                Male
                            </option>

                            <option
                                value="Female"
                                <?php
                                if ($user['gender'] === 'Female') {
                                    echo 'selected';
                                }
                                ?>>
                                Female
                            </option>

                            <option
                                value="Other"
                                <?php
                                if ($user['gender'] === 'Other') {
                                    echo 'selected';
                                }
                                ?>>
                                Other
                            </option>

                            <option
                                value="Prefer not to say"
                                <?php
                                if (
                                    $user['gender']
                                    ===
                                    'Prefer not to say'
                                ) {
                                    echo 'selected';
                                }
                                ?>>
                                Prefer not to say
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="cooking_level">
                            Cooking Level
                        </label>

                        <select
                            id="cooking_level"
                            name="cooking_level">

                            <option value="">
                                Select Level
                            </option>

                            <option
                                value="Beginner"
                                <?php
                                if (
                                    $user['cooking_level']
                                    ===
                                    'Beginner'
                                ) {
                                    echo 'selected';
                                }
                                ?>>
                                Beginner
                            </option>

                            <option
                                value="Intermediate"
                                <?php
                                if (
                                    $user['cooking_level']
                                    ===
                                    'Intermediate'
                                ) {
                                    echo 'selected';
                                }
                                ?>>
                                Intermediate
                            </option>

                            <option
                                value="Advanced"
                                <?php
                                if (
                                    $user['cooking_level']
                                    ===
                                    'Advanced'
                                ) {
                                    echo 'selected';
                                }
                                ?>>
                                Advanced
                            </option>

                        </select>

                    </div>

                </div>


                <div class="form-group">

                    <label for="bio">
                        About Me
                    </label>

                    <textarea
                        id="bio"
                        name="bio"
                        rows="5"
                        maxlength="500"
                        placeholder="Tell the FoodFusion community about yourself..."><?php
                                                                                        echo htmlspecialchars(
                                                                                            $user['bio'] ?? ''
                                                                                        );
                                                                                        ?></textarea>

                </div>


                <div class="edit-profile-buttons">

                    <button
                        type="submit"
                        class="save-profile-btn">
                        Save Changes
                    </button>

                    <a
                        href="profile.php"
                        class="cancel-profile-btn">
                        Cancel
                    </a>

                </div>

            </form>
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(generate_csrf_token()); ?>">
        </div>

    </div>
    <script>
        function previewProfileImage(input) {

            const preview =
                document.getElementById('profilePreview');

            const placeholder =
                document.getElementById('profilePlaceholder');

            const fileName =
                document.getElementById('selectedFileName');

            if (input.files && input.files[0]) {

                const file = input.files[0];

                fileName.textContent = file.name;

                const reader = new FileReader();

                reader.onload = function(e) {

                    preview.src = e.target.result;
                    preview.style.display = 'block';

                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                };

                reader.readAsDataURL(file);
            }
        }
    </script>
    <?php if (
        isset($_GET['update']) &&
        $_GET['update'] === 'invalid_phone'
    ): ?>

        <div class="profile-message error">
            Phone number must contain exactly 11 digits.
        </div>

    <?php endif; ?>


    <?php if (
        isset($_GET['update']) &&
        $_GET['update'] === 'invalid_country'
    ): ?>

        <div class="profile-message error">
            Please enter a valid country name using letters only.
        </div>

    <?php endif; ?>
    <?php if (
        isset($_GET['update']) &&
        $_GET['update'] === 'csrf_error'
    ): ?>

        <div class="profile-error-message">
            Security verification failed.
            Please refresh the page and try again.
        </div>

    <?php endif; ?>
    <?php include '../includes/footer.php'; ?>
</body>

</html>