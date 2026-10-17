<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../resources.php"
    );

    exit;
}


// ==========================================
// CSRF
// ==========================================

if (
    !verify_csrf_token(
        $_POST['csrf_token']
        ?? ''
    )
) {

    header(
        "Location: ../resources.php?resource=error"
    );

    exit;
}


// ==========================================
// INPUT
// ==========================================

$section =
    trim($_POST['section'] ?? '');

$resource_id =
    isset($_POST['resource_id'])
    ? (int) $_POST['resource_id']
    : 0;

$resource_type =
    trim($_POST['resource_type'] ?? '');

$topic =
    trim($_POST['topic'] ?? '');

$title =
    trim($_POST['title'] ?? '');

$description =
    trim($_POST['description'] ?? '');

$video_url =
    trim($_POST['video_url'] ?? '');


// ==========================================
// VALIDATION
// ==========================================

if (
    !in_array(
        $section,
        ['culinary', 'educational'],
        true
    ) ||
    $resource_id <= 0 ||
    $title === ''
) {

    header(
        "Location: ../resources.php?resource=error"
    );

    exit;
}


if ($section === 'culinary') {

    $allowed_types = [
        'recipe_card',
        'cooking_tutorial',
        'instructional_video',
        'cooking_technique',
        'kitchen_hack'
    ];

} else {

    $allowed_types = [
        'downloadable_resource',
        'infographic',
        'video'
    ];
}


if (
    !in_array(
        $resource_type,
        $allowed_types,
        true
    )
) {

    header(
        "Location: ../edit_resource.php"
        . "?section="
        . urlencode($section)
        . "&id="
        . $resource_id
        . "&update=error"
    );

    exit;
}


if (
    $section === 'educational' &&
    $topic === ''
) {

    header(
        "Location: ../edit_resource.php"
        . "?section=educational"
        . "&id="
        . $resource_id
        . "&update=error"
    );

    exit;
}


if (
    $video_url !== '' &&
    !filter_var(
        $video_url,
        FILTER_VALIDATE_URL
    )
) {

    header(
        "Location: ../edit_resource.php"
        . "?section="
        . urlencode($section)
        . "&id="
        . $resource_id
        . "&update=error"
    );

    exit;
}


// ==========================================
// GET EXISTING RESOURCE
// ==========================================

if ($section === 'culinary') {

    $old_sql = "
        SELECT
            file_path,
            image_path
        FROM culinary_resources
        WHERE resource_id = ?
        LIMIT 1
    ";

} else {

    $old_sql = "
        SELECT
            file_path,
            image_path
        FROM educational_resources
        WHERE educational_resource_id = ?
        LIMIT 1
    ";
}


$old_stmt =
    mysqli_prepare(
        $conn,
        $old_sql
    );


mysqli_stmt_bind_param(
    $old_stmt,
    "i",
    $resource_id
);


mysqli_stmt_execute($old_stmt);

$old_result =
    mysqli_stmt_get_result($old_stmt);

$old_resource =
    mysqli_fetch_assoc($old_result);

mysqli_stmt_close($old_stmt);


if (!$old_resource) {

    header(
        "Location: ../resources.php"
        . "?section="
        . urlencode($section)
    );

    exit;
}


$old_file_path =
    $old_resource['file_path']
    ?? null;

$old_image_path =
    $old_resource['image_path']
    ?? null;


$new_file_path =
    $old_file_path;

$new_image_path =
    $old_image_path;


$uploaded_new_file = false;
$uploaded_new_image = false;


// ==========================================
// REPLACE PDF
// ==========================================

if (
    isset($_FILES['resource_file']) &&
    $_FILES['resource_file']['error']
        !== UPLOAD_ERR_NO_FILE
) {

    if (
        $_FILES['resource_file']['error']
        !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=file_error"
        );

        exit;
    }


    $extension =
        strtolower(
            pathinfo(
                $_FILES['resource_file']['name'],
                PATHINFO_EXTENSION
            )
        );


    if ($extension !== 'pdf') {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=file_error"
        );

        exit;
    }


    $folder =
        $section === 'culinary'
        ? 'culinary'
        : 'educational';


    $directory =
        '../../assets/resources/'
        . $folder
        . '/';


    if (!is_dir($directory)) {

        mkdir(
            $directory,
            0755,
            true
        );
    }


    $filename =
        'resource_'
        . time()
        . '_'
        . bin2hex(
            random_bytes(4)
        )
        . '.pdf';


    if (
        !move_uploaded_file(
            $_FILES['resource_file']['tmp_name'],
            $directory . $filename
        )
    ) {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=file_error"
        );

        exit;
    }


    $new_file_path =
        'assets/resources/'
        . $folder
        . '/'
        . $filename;


    $uploaded_new_file = true;
}


// ==========================================
// REPLACE IMAGE
// ==========================================

if (
    isset($_FILES['resource_image']) &&
    $_FILES['resource_image']['error']
        !== UPLOAD_ERR_NO_FILE
) {

    if (
        $_FILES['resource_image']['error']
        !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=image_error"
        );

        exit;
    }


    $allowed_images = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $extension =
        strtolower(
            pathinfo(
                $_FILES['resource_image']['name'],
                PATHINFO_EXTENSION
            )
        );


    if (
        !in_array(
            $extension,
            $allowed_images,
            true
        ) ||
        @getimagesize(
            $_FILES['resource_image']['tmp_name']
        ) === false
    ) {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=image_error"
        );

        exit;
    }


    $folder =
        $section === 'culinary'
        ? 'culinary'
        : 'educational';


    $directory =
        '../../assets/images/resources/'
        . $folder
        . '/';


    if (!is_dir($directory)) {

        mkdir(
            $directory,
            0755,
            true
        );
    }


    $filename =
        'resource_'
        . time()
        . '_'
        . bin2hex(
            random_bytes(4)
        )
        . '.'
        . $extension;


    if (
        !move_uploaded_file(
            $_FILES['resource_image']['tmp_name'],
            $directory . $filename
        )
    ) {

        header(
            "Location: ../edit_resource.php"
            . "?section="
            . urlencode($section)
            . "&id="
            . $resource_id
            . "&update=image_error"
        );

        exit;
    }


    $new_image_path =
        'assets/images/resources/'
        . $folder
        . '/'
        . $filename;


    $uploaded_new_image = true;
}


// ==========================================
// UPDATE DATABASE
// ==========================================

if ($section === 'culinary') {

    $sql = "
        UPDATE culinary_resources

        SET
            resource_type = ?,
            title = ?,
            description = ?,
            file_path = ?,
            video_url = NULLIF(?, ''),
            image_path = ?

        WHERE resource_id = ?
    ";


    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );


    mysqli_stmt_bind_param(
        $stmt,
        "ssssssi",
        $resource_type,
        $title,
        $description,
        $new_file_path,
        $video_url,
        $new_image_path,
        $resource_id
    );

} else {

    $sql = "
        UPDATE educational_resources

        SET
            resource_type = ?,
            topic = ?,
            title = ?,
            description = ?,
            file_path = ?,
            video_url = NULLIF(?, ''),
            image_path = ?

        WHERE educational_resource_id = ?
    ";


    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );


    mysqli_stmt_bind_param(
        $stmt,
        "sssssssi",
        $resource_type,
        $topic,
        $title,
        $description,
        $new_file_path,
        $video_url,
        $new_image_path,
        $resource_id
    );
}


if (!mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);


    if ($uploaded_new_file) {

        $failed_file =
            '../../'
            . $new_file_path;

        if (is_file($failed_file)) {
            unlink($failed_file);
        }
    }


    if ($uploaded_new_image) {

        $failed_image =
            '../../'
            . $new_image_path;

        if (is_file($failed_image)) {
            unlink($failed_image);
        }
    }


    header(
        "Location: ../edit_resource.php"
        . "?section="
        . urlencode($section)
        . "&id="
        . $resource_id
        . "&update=error"
    );

    exit;
}


mysqli_stmt_close($stmt);


// ==========================================
// DELETE OLD PDF AFTER SUCCESS
// ==========================================

if (
    $uploaded_new_file &&
    !empty($old_file_path) &&
    $old_file_path !== $new_file_path
) {

    $old_file =
        '../../'
        . $old_file_path;

    if (is_file($old_file)) {
        unlink($old_file);
    }
}


// ==========================================
// DELETE OLD IMAGE AFTER SUCCESS
// ==========================================

if (
    $uploaded_new_image &&
    !empty($old_image_path) &&
    $old_image_path !== $new_image_path
) {

    $old_image =
        '../../'
        . $old_image_path;

    if (is_file($old_image)) {
        unlink($old_image);
    }
}


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../resources.php"
    . "?section="
    . urlencode($section)
    . "&resource=edited"
);

exit;