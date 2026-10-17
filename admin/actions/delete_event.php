
<?php

session_start();

require_once '../../includes/db.php';
require_once '../../includes/admin_auth.php';
require_once '../../includes/csrf.php';

// ==========================================
// POST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../events.php");
    exit;
}

// ==========================================
// CSRF VERIFICATION
// ==========================================

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header("Location: ../events.php?event=csrf_error");
    exit;
}

// ==========================================
// EVENT ID
// ==========================================

$event_id = filter_var(
    $_POST['event_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$event_id) {
    header("Location: ../events.php?event=invalid");
    exit;
}

// ==========================================
// DATABASE TRANSACTION
// ==========================================

$image_path = '';

try {

    mysqli_begin_transaction($conn);

    // Lock event during deletion
    $image_sql = "
        SELECT image_path
        FROM cooking_events
        WHERE event_id = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $image_sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $event_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $event = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$event) {
        mysqli_rollback($conn);
        header("Location: ../events.php?event=not_found");
        exit;
    }

    $image_path = $event['image_path'] ?? '';

    // ======================================
    // DELETE EVENT NOTIFICATIONS
    // ======================================

    $sql = "
        DELETE FROM event_notifications
        WHERE event_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $event_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ======================================
    // DELETE EVENT PARTICIPANTS
    // ======================================

    $sql = "
        DELETE FROM event_participants
        WHERE event_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $event_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ======================================
    // DELETE MAIN EVENT
    // ======================================

    $sql = "
        DELETE FROM cooking_events
        WHERE event_id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $event_id
    );

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new RuntimeException(
            'Event deletion was not completed.'
        );
    }

    mysqli_stmt_close($stmt);

    // All database operations succeeded
    mysqli_commit($conn);

} catch (Throwable $error) {

    mysqli_rollback($conn);

    error_log(
        'Event deletion failed: ' .
        $error->getMessage()
    );

    header("Location: ../events.php?event=error");
    exit;
}

// ==========================================
// DELETE EVENT IMAGE AFTER COMMIT
// ==========================================

if (
    $image_path !== '' &&
    str_starts_with(
        $image_path,
        'assets/images/events/'
    )
) {

    $event_image_dir = realpath(
        __DIR__ . '/../../assets/images/events'
    );

    $full_image_path = realpath(
        __DIR__ . '/../../' . $image_path
    );

    if (
        $event_image_dir !== false &&
        $full_image_path !== false &&
        dirname($full_image_path) === $event_image_dir &&
        is_file($full_image_path)
    ) {

        if (!unlink($full_image_path)) {
            error_log(
                'Unable to delete event image: ' .
                $full_image_path
            );
        }
    }
}

// ==========================================
// SUCCESS
// ==========================================

header("Location: ../events.php?event=deleted");
exit;
