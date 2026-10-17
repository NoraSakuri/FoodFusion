<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header(
        "Location: ../resources.php?section=culinary"
    );

    exit;
}


if (
    !verify_csrf_token(
        $_POST['csrf_token'] ?? ''
    )
) {

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


$resource_id =
    isset($_POST['resource_id'])
    ? (int) $_POST['resource_id']
    : 0;


if ($resource_id <= 0) {

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


// GET FILE PATHS

$sql = "
    SELECT
        file_path,
        image_path

    FROM culinary_resources

    WHERE resource_id = ?

    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $resource_id
);


mysqli_stmt_execute($stmt);


$result =
    mysqli_stmt_get_result($stmt);


$resource =
    mysqli_fetch_assoc($result);


mysqli_stmt_close($stmt);


if (!$resource) {

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


// DELETE DB RECORD

$delete_sql = "
    DELETE FROM culinary_resources
    WHERE resource_id = ?
";


$delete_stmt =
    mysqli_prepare(
        $conn,
        $delete_sql
    );


mysqli_stmt_bind_param(
    $delete_stmt,
    "i",
    $resource_id
);


if (
    !mysqli_stmt_execute(
        $delete_stmt
    )
) {

    mysqli_stmt_close(
        $delete_stmt
    );

    header(
        "Location: ../resources.php"
        . "?section=culinary"
        . "&resource=error"
    );

    exit;
}


mysqli_stmt_close(
    $delete_stmt
);


// DELETE LOCAL PDF

$file_path =
    $resource['file_path']
    ?? '';


if (
    $file_path !== '' &&
    str_starts_with(
        $file_path,
        'assets/resources/culinary/'
    )
) {

    $full_file =
        '../../'
        . $file_path;


    if (is_file($full_file)) {

        unlink($full_file);
    }
}


// DELETE LOCAL IMAGE

$image_path =
    $resource['image_path']
    ?? '';


if (
    $image_path !== '' &&
    str_starts_with(
        $image_path,
        'assets/images/resources/culinary/'
    )
) {

    $full_image =
        '../../'
        . $image_path;


    if (is_file($full_image)) {

        unlink($full_image);
    }
}


header(
    "Location: ../resources.php"
    . "?section=culinary"
    . "&resource=deleted"
);

exit;