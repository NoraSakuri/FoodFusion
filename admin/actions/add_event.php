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
// VALUES
// ==========================================

$created_by =
    (int) $_SESSION['user_id'];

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


if (
    $title === '' ||
    $event_date === ''
) {

    header(
        "Location: ../events.php?event=invalid"
    );

    exit;
}


// ==========================================
// OPTIONAL REGISTRATION URL
// ==========================================

if (
    $registration_url !== '' &&
    !filter_var(
        $registration_url,
        FILTER_VALIDATE_URL
    )
) {

    header(
        "Location: ../events.php?event=invalid_url"
    );

    exit;
}


// ==========================================
// EVENT IMAGE
// ==========================================

$image_path = null;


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
            "Location: ../events.php?event=image_error"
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
                $_FILES['event_image']['name'],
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
            "Location: ../events.php?event=image_error"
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
            $_FILES['event_image']['tmp_name'],
            $destination
        )
    ) {

        header(
            "Location: ../events.php?event=image_error"
        );

        exit;
    }


    $image_path =
        'assets/images/events/'
        . $filename;
}


// ==========================================
// INSERT
// ==========================================

$sql = "
    INSERT INTO cooking_events
    (
        created_by,
        title,
        description,
        event_date,
        start_time,
        end_time,
        location,
        image_path,
        registration_url,
        status
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        NULLIF(?, ''),
        NULLIF(?, ''),
        NULLIF(?, ''),
        ?,
        NULLIF(?, ''),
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
    "issssssss",
    $created_by,
    $title,
    $description,
    $event_date,
    $start_time,
    $end_time,
    $location,
    $image_path,
    $registration_url
);


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close(
        $stmt
    );

    header(
        "Location: ../events.php?event=error"
    );

    exit;
}



$event_id = mysqli_insert_id($conn);

mysqli_stmt_close($stmt);

// ==========================================
// NOTIFY ALL REGISTERED USERS
// ==========================================

$notification_title = 'New Cooking Event!';

$notification_message =
    'New event: ' . $title .
    '. Click to view the details.';

$notification_sql = "
    INSERT INTO event_notifications
        (user_id, event_id, title, message)
    SELECT
        u.user_id,
        ?,
        ?,
        ?
    FROM users AS u
";

$notification_stmt = mysqli_prepare(
    $conn,
    $notification_sql
);

if ($notification_stmt) {

    mysqli_stmt_bind_param(
        $notification_stmt,
        "iss",
        $event_id,
        $notification_title,
        $notification_message
    );

    if (!mysqli_stmt_execute($notification_stmt)) {
        error_log(
            'Event notification failed: ' .
            mysqli_stmt_error($notification_stmt)
        );
    }

    mysqli_stmt_close($notification_stmt);

} else {
    error_log(
        'Event notification prepare failed: ' .
        mysqli_error($conn)
    );
}

// ==========================================
// SUCCESS
// ==========================================

header(
    "Location: ../events.php?event=created"
);

exit;
