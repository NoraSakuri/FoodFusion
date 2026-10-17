<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../resources.php?section=educational"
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
        "Location: ../resources.php"
        . "?section=educational"
        . "&resource=error"
    );

    exit;
}


// ==========================================
// INPUT
// ==========================================

$created_by =
    (int) $_SESSION['user_id'];


$resource_type =
    trim(
        $_POST['resource_type']
        ?? ''
    );


$topic =
    trim(
        $_POST['topic']
        ?? ''
    );


$title =
    trim(
        $_POST['title']
        ?? ''
    );


$description =
    trim(
        $_POST['description']
        ?? ''
    );


$video_url =
    trim(
        $_POST['video_url']
        ?? ''
    );


$allowed_types = [
    'downloadable_resource',
    'infographic',
    'video'
];


if (
    $title === '' ||
    $topic === '' ||
    !in_array(
        $resource_type,
        $allowed_types,
        true
    )
) {

    header(
        "Location: ../resources.php"
        . "?section=educational"
        . "&resource=error"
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
        "Location: ../resources.php"
        . "?section=educational"
        . "&resource=error"
    );

    exit;
}


// ==========================================
// PDF
// ==========================================

$file_path = null;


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
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $extension =
        strtolower(
            pathinfo(
                $_FILES[
                    'resource_file'
                ]['name'],
                PATHINFO_EXTENSION
            )
        );


    if ($extension !== 'pdf') {

        header(
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $directory =
        '../../assets/resources/educational/';


    if (!is_dir($directory)) {

        mkdir(
            $directory,
            0755,
            true
        );
    }


    $filename =
        'education_'
        . time()
        . '_'
        . bin2hex(
            random_bytes(4)
        )
        . '.pdf';


    $destination =
        $directory
        . $filename;


    if (
        !move_uploaded_file(
            $_FILES[
                'resource_file'
            ]['tmp_name'],
            $destination
        )
    ) {

        header(
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $file_path =
        'assets/resources/educational/'
        . $filename;
}


// ==========================================
// IMAGE
// ==========================================

$image_path = null;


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
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $allowed_images = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $image_extension =
        strtolower(
            pathinfo(
                $_FILES[
                    'resource_image'
                ]['name'],
                PATHINFO_EXTENSION
            )
        );


    if (
        !in_array(
            $image_extension,
            $allowed_images,
            true
        )
    ) {

        header(
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    if (
        @getimagesize(
            $_FILES[
                'resource_image'
            ]['tmp_name']
        ) === false
    ) {

        header(
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $image_directory =
        '../../assets/images/resources/educational/';


    if (!is_dir($image_directory)) {

        mkdir(
            $image_directory,
            0755,
            true
        );
    }


    $image_filename =
        'educational_'
        . time()
        . '_'
        . bin2hex(
            random_bytes(4)
        )
        . '.'
        . $image_extension;


    $image_destination =
        $image_directory
        . $image_filename;


    if (
        !move_uploaded_file(
            $_FILES[
                'resource_image'
            ]['tmp_name'],
            $image_destination
        )
    ) {

        header(
            "Location: ../resources.php"
            . "?section=educational"
            . "&resource=error"
        );

        exit;
    }


    $image_path =
        'assets/images/resources/educational/'
        . $image_filename;
}


// ==========================================
// INSERT DATABASE
// ==========================================

$sql = "
    INSERT INTO educational_resources
    (
        created_by,
        resource_type,
        topic,
        title,
        description,
        file_path,
        video_url,
        image_path,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        NULLIF(?, ''),
        ?,
        'published'
    )
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "isssssss",
    $created_by,
    $resource_type,
    $topic,
    $title,
    $description,
    $file_path,
    $video_url,
    $image_path
);


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close($stmt);

    header(
        "Location: ../resources.php"
        . "?section=educational"
        . "&resource=error"
    );

    exit;
}


mysqli_stmt_close($stmt);


header(
    "Location: ../resources.php"
    . "?section=educational"
    . "&resource=created"
);

exit;