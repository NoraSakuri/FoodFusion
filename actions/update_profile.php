<?php

session_start();

require_once '../includes/db.php';
require_once '../includes/csrf.php';

// ==========================================
// CHECK LOGIN
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}


// ==========================================
// CHECK REQUEST
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../user/profile.php");
    exit;
}


$user_id = (int) $_SESSION['user_id'];

$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$phone_number = trim($_POST['phone_number'] ?? '');
$country = trim($_POST['country'] ?? '');
$bio = trim($_POST['bio'] ?? '');

$gender = trim($_POST['gender'] ?? '');
$cooking_level = trim($_POST['cooking_level'] ?? '');

// ==========================================
// PHONE NUMBER VALIDATION
// ==========================================

if (
    $phone_number !== '' &&
    !preg_match('/^[0-9]{11}$/', $phone_number)
) {

    header(
        "Location: ../user/edit_profile.php"
            . "?update=invalid_phone"
    );

    exit;
}

// ==========================================
// VERIFY CSRF TOKEN
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header(
        "Location: ../user/edit_profile.php?update=csrf_error"
    );

    exit;
}
// ==========================================
// COUNTRY VALIDATION
// ==========================================

if (
    $country === '' ||
    !preg_match(
        "/^[A-Za-zÀ-ÖØ-öø-ÿ' -]+$/",
        $country
    )
) {

    header(
        "Location: ../user/edit_profile.php"
            . "?update=invalid_country"
    );

    exit;
}
// ==========================================
// BASIC VALIDATION
// ==========================================

if ($first_name === '' || $last_name === '') {

    header(
        "Location: ../user/edit_profile.php?update=error"
    );

    exit;
}


// ==========================================
// VALID GENDER VALUES
// ==========================================

$allowed_genders = [
    '',
    'Male',
    'Female',
    'Other',
    'Prefer not to say'
];

if (!in_array($gender, $allowed_genders, true)) {
    $gender = '';
}


// ==========================================
// VALID COOKING LEVEL VALUES
// ==========================================

$allowed_levels = [
    '',
    'Beginner',
    'Intermediate',
    'Advanced'
];

if (!in_array($cooking_level, $allowed_levels, true)) {
    $cooking_level = '';
}


// ==========================================
// GET CURRENT PROFILE IMAGE
// ==========================================

$current_sql = "
    SELECT profile_image
    FROM users
    WHERE user_id = ?
    LIMIT 1
";

$current_stmt = mysqli_prepare(
    $conn,
    $current_sql
);

if (!$current_stmt) {

    header(
        "Location: ../user/edit_profile.php?update=error"
    );

    exit;
}


mysqli_stmt_bind_param(
    $current_stmt,
    "i",
    $user_id
);


if (!mysqli_stmt_execute($current_stmt)) {

    mysqli_stmt_close($current_stmt);

    header(
        "Location: ../user/edit_profile.php?update=error"
    );

    exit;
}


$current_result =
    mysqli_stmt_get_result($current_stmt);


$current_user =
    mysqli_fetch_assoc($current_result);
mysqli_stmt_close($current_stmt);


if (!$current_user) {

    header(
        "Location: ../index.php?profile=not_found"
    );

    exit;
}


$old_profile_image =
    $current_user['profile_image'];

$profile_image =
    $old_profile_image;

$new_image_uploaded = false;


// ==========================================
// IMAGE UPLOAD
// ==========================================

if (
    isset($_FILES['profile_image']) &&
    $_FILES['profile_image']['error']
    !== UPLOAD_ERR_NO_FILE
) {

    if (
        $_FILES['profile_image']['error']
        !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../user/edit_profile.php?update=image_error"
        );

        exit;
    }


    $temporary_name =
        $_FILES['profile_image']['tmp_name'];

    $file_size =
        $_FILES['profile_image']['size'];


    // ======================================
    // MAXIMUM 2 MB
    // ======================================

    if (
        $file_size <= 0 ||
        $file_size > 2 * 1024 * 1024
    ) {

        header(
            "Location: ../user/edit_profile.php?update=image_error"
        );

        exit;
    }


    // ======================================
    // CHECK REAL MIME TYPE
    // ======================================

    $finfo =
        finfo_open(
            FILEINFO_MIME_TYPE
        );

    if (!$finfo) {

        header(
            "Location: ../user/edit_profile.php?update=image_error"
        );

        exit;
    }


    $mime_type =
        finfo_file(
            $finfo,
            $temporary_name
        );

    finfo_close($finfo);


    $allowed_mime_types = [

        'image/jpeg' => 'jpg',

        'image/png' => 'png',

        'image/webp' => 'webp'

    ];


    if (
        !isset(
            $allowed_mime_types[$mime_type]
        )
    ) {

        header(
            "Location: ../user/edit_profile.php?update=image_error"
        );

        exit;
    }


    // ======================================
    // VERIFY ACTUAL IMAGE
    // ======================================

    if (
        getimagesize(
            $temporary_name
        ) === false
    ) {

        header(
            "Location: ../user/edit_profile.php?update=image_error"
        );

        exit;
    }


    // Extension comes from real MIME type
    $extension =
        $allowed_mime_types[$mime_type];


    $upload_directory =
        '../assets/images/profiles/';


    if (!is_dir($upload_directory)) {

        if (
            !mkdir(
                $upload_directory,
                0755,
                true
            )
        ) {

            die("Unable to create profiles folder.");
        }
    }


    $new_filename =
        'profile_'
        . $user_id
        . '_'
        . bin2hex(
            random_bytes(12)
        )
        . '.'
        . $extension;


    $destination =
        $upload_directory
        . $new_filename;


    if (
        !move_uploaded_file(
            $temporary_name,
            $destination
        )
    ) {

        die("Unable to save profile image.");
    }


    $profile_image =
        'assets/images/profiles/'
        . $new_filename;
    $new_image_uploaded = true;
}


// ==========================================
// UPDATE USER
// ==========================================

$update_sql = "
    UPDATE users

    SET
        first_name = ?,
        last_name = ?,
        phone_number = ?,
        profile_image = ?,
        bio = ?,
        country = ?,
        gender = NULLIF(?, ''),
        cooking_level = NULLIF(?, '')

    WHERE user_id = ?
";

$update_stmt =
    mysqli_prepare(
        $conn,
        $update_sql
    );


if (!$update_stmt) {

    if (
        $new_image_uploaded &&
        !empty($profile_image)
    ) {

        $new_image_file =
            '../' . $profile_image;

        if (is_file($new_image_file)) {
            unlink($new_image_file);
        }
    }

    header(
        "Location: ../user/edit_profile.php?update=error"
    );

    exit;
}


mysqli_stmt_bind_param(
    $update_stmt,
    "ssssssssi",
    $first_name,
    $last_name,
    $phone_number,
    $profile_image,
    $bio,
    $country,
    $gender,
    $cooking_level,
    $user_id
);


if (!mysqli_stmt_execute($update_stmt)) {

    mysqli_stmt_close($update_stmt);

    if (
        $new_image_uploaded &&
        !empty($profile_image)
    ) {

        $new_image_file =
            '../' . $profile_image;

        if (is_file($new_image_file)) {
            unlink($new_image_file);
        }
    }

    header(
        "Location: ../user/edit_profile.php?update=error"
    );

    exit;

    mysqli_stmt_close($update_stmt);
}

// ==========================================
// DELETE OLD PROFILE IMAGE
// ONLY AFTER DATABASE UPDATE SUCCEEDS
// ==========================================

if (
    $new_image_uploaded &&
    !empty($old_profile_image) &&
    $old_profile_image !== $profile_image
) {

    $allowed_prefix =
        'assets/images/profiles/';

    if (
        str_starts_with(
            $old_profile_image,
            $allowed_prefix
        )
    ) {

        $old_image_file =
            '../'
            . $old_profile_image;

        if (
            is_file($old_image_file)
        ) {

            unlink(
                $old_image_file
            );
        }
    }
}

// ==========================================
// UPDATE SESSION NAME
// ==========================================

$_SESSION['first_name'] = $first_name;
$_SESSION['last_name'] = $last_name;


// ==========================================
// REDIRECT
// ==========================================

header(
    "Location: ../user/profile.php?update=success"
);

exit;
