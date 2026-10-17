<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../events.php"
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
        "Location: ../events.php?event=csrf_error"
    );

    exit;
}


// ==========================================
// INPUTS
// ==========================================

$event_id =
    isset($_POST['event_id'])
    ? (int) $_POST['event_id']
    : 0;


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


$event_date =
    trim(
        $_POST['event_date']
        ?? ''
    );


$start_time =
    trim(
        $_POST['start_time']
        ?? ''
    );


$end_time =
    trim(
        $_POST['end_time']
        ?? ''
    );


$location =
    trim(
        $_POST['location']
        ?? ''
    );


$registration_url =
    trim(
        $_POST['registration_url']
        ?? ''
    );


// ==========================================
// VALIDATION
// ==========================================

if (
    $event_id <= 0 ||
    $title === '' ||
    $event_date === ''
) {

    header(
        "Location: ../events.php?event=invalid"
    );

    exit;
}


if (
    $registration_url !== '' &&
    !filter_var(
        $registration_url,
        FILTER_VALIDATE_URL
    )
) {

    header(
        "Location: ../edit_event.php"
        . "?id="
        . $event_id
        . "&update=error"
    );

    exit;
}


// ==========================================
// GET OLD EVENT
// ==========================================

$old_sql = "
    SELECT image_path

    FROM cooking_events

    WHERE event_id = ?

    LIMIT 1
";


$old_stmt =
    mysqli_prepare(
        $conn,
        $old_sql
    );


mysqli_stmt_bind_param(
    $old_stmt,
    "i",
    $event_id
);


mysqli_stmt_execute(
    $old_stmt
);


$old_result =
    mysqli_stmt_get_result(
        $old_stmt
    );


$old_event =
    mysqli_fetch_assoc(
        $old_result
    );


mysqli_stmt_close(
    $old_stmt
);


if (!$old_event) {

    header(
        "Location: ../events.php?event=not_found"
    );

    exit;
}


$old_image_path =
    $old_event['image_path']
    ?? null;


$new_image_path =
    $old_image_path;


$uploaded_new_image = false;


// ==========================================
// NEW IMAGE
// ==========================================

if (
    isset($_FILES['event_image']) &&
    $_FILES['event_image']['error']
        !== UPLOAD_ERR_NO_FILE
) {


    if (
        $_FILES['event_image']['error']
        !== UPLOAD_ERR_OK
    ) {

        header(
            "Location: ../edit_event.php"
            . "?id="
            . $event_id
            . "&update=image_error"
        );

        exit;
    }


    $allowed_extensions = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $extension =
        strtolower(
            pathinfo(
                $_FILES[
                    'event_image'
                ]['name'],
                PATHINFO_EXTENSION
            )
        );


    if (
        !in_array(
            $extension,
            $allowed_extensions,
            true
        )
    ) {

        header(
            "Location: ../edit_event.php"
            . "?id="
            . $event_id
            . "&update=image_error"
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK THAT FILE IS ACTUALLY AN IMAGE
    |--------------------------------------------------------------------------
    */

    if (
        @getimagesize(
            $_FILES[
                'event_image'
            ]['tmp_name']
        ) === false
    ) {

        header(
            "Location: ../edit_event.php"
            . "?id="
            . $event_id
            . "&update=image_error"
        );

        exit;
    }


    $upload_directory =
        '../../assets/images/events/';


    if (
        !is_dir(
            $upload_directory
        )
    ) {

        mkdir(
            $upload_directory,
            0755,
            true
        );
    }


    $filename =
        'event_'
        . time()
        . '_'
        . bin2hex(
            random_bytes(4)
        )
        . '.'
        . $extension;


    $destination =
        $upload_directory
        . $filename;


    if (
        !move_uploaded_file(
            $_FILES[
                'event_image'
            ]['tmp_name'],
            $destination
        )
    ) {

        header(
            "Location: ../edit_event.php"
            . "?id="
            . $event_id
            . "&update=image_error"
        );

        exit;
    }


    $new_image_path =
        'assets/images/events/'
        . $filename;


    $uploaded_new_image = true;
}


// ==========================================
// UPDATE EVENT
// ==========================================

$sql = "
    UPDATE cooking_events

    SET
        title = ?,
        description = ?,
        event_date = ?,
        start_time = NULLIF(?, ''),
        end_time = NULLIF(?, ''),
        location = NULLIF(?, ''),
        registration_url = NULLIF(?, ''),
        image_path = ?,
        updated_at = CURRENT_TIMESTAMP

    WHERE event_id = ?
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "ssssssssi",
    $title,
    $description,
    $event_date,
    $start_time,
    $end_time,
    $location,
    $registration_url,
    $new_image_path,
    $event_id
);


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close(
        $stmt
    );


    /*
    If database update fails,
    remove newly uploaded image.
    */

    if (
        $uploaded_new_image &&
        !empty($new_image_path)
    ) {

        $failed_image =
            '../../'
            . $new_image_path;


        if (
            is_file(
                $failed_image
            )
        ) {

            unlink(
                $failed_image
            );
        }
    }


    header(
        "Location: ../edit_event.php"
        . "?id="
        . $event_id
        . "&update=error"
    );

    exit;
}


mysqli_stmt_close(
    $stmt
);


// ==========================================
// DELETE OLD IMAGE AFTER SUCCESS
// ==========================================

if (
    $uploaded_new_image &&
    !empty($old_image_path) &&
    $old_image_path !==
        $new_image_path &&
    str_starts_with(
        $old_image_path,
        'assets/images/events/'
    )
) {

    $old_file =
        '../../'
        . $old_image_path;


    if (
        is_file(
            $old_file
        )
    ) {

        unlink(
            $old_file
        );
    }
}


// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../events.php?event=updated"
);

exit;