<?php

session_start();

require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../forgot_password.php");
    exit;
}

$token = trim($_POST['token'] ?? '');

$new_password =
    $_POST['new_password'] ?? '';

$confirm_password =
    $_POST['confirm_password'] ?? '';


// ==========================================
// BASIC CHECK
// ==========================================

if ($token === '') {
    header("Location: ../forgot_password.php");
    exit;
}


// ==========================================
// PASSWORD MATCH CHECK
// ==========================================

if ($new_password !== $confirm_password) {

    header(
        "Location: ../reset_password.php?token="
        . urlencode($token)
        . "&status=mismatch"
    );

    exit;
}


// ==========================================
// PASSWORD STRENGTH CHECK
// ==========================================

$strong_password =
    strlen($new_password) >= 8 &&
    preg_match('/[A-Z]/', $new_password) &&
    preg_match('/[a-z]/', $new_password) &&
    preg_match('/[0-9]/', $new_password) &&
    preg_match('/[!@#$%^&*()_+]/', $new_password);

if (!$strong_password) {

    header(
        "Location: ../reset_password.php?token="
        . urlencode($token)
        . "&status=weak"
    );

    exit;
}


// ==========================================
// HASH RESET TOKEN
// ==========================================

$token_hash =
    hash('sha256', $token);


// ==========================================
// FIND VALID RESET TOKEN
// ==========================================

$sql = "
    SELECT
        prt.reset_id,
        prt.user_id,
        u.password_hash

    FROM password_reset_tokens prt

    INNER JOIN users u
        ON prt.user_id = u.user_id

    WHERE prt.token_hash = ?
      AND prt.used_at IS NULL
      AND prt.expires_at > NOW()
      AND u.is_active = 1

    LIMIT 1
";

$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );

mysqli_stmt_bind_param(
    $stmt,
    "s",
    $token_hash
);

mysqli_stmt_execute($stmt);

$result =
    mysqli_stmt_get_result($stmt);


// ==========================================
// INVALID OR EXPIRED TOKEN
// ==========================================

if (mysqli_num_rows($result) !== 1) {

    header(
        "Location: ../reset_password.php?token="
        . urlencode($token)
        . "&status=invalid"
    );

    exit;
}


$reset =
    mysqli_fetch_assoc($result);

$reset_id =
    (int) $reset['reset_id'];

$user_id =
    (int) $reset['user_id'];

$current_password_hash =
    $reset['password_hash'];


// ==========================================
// PREVENT USING OLD PASSWORD
// ==========================================

if (
    password_verify(
        $new_password,
        $current_password_hash
    )
) {

    header(
        "Location: ../reset_password.php?token="
        . urlencode($token)
        . "&status=same_password"
    );

    exit;
}


// ==========================================
// CREATE NEW PASSWORD HASH
// ==========================================

$new_password_hash =
    password_hash(
        $new_password,
        PASSWORD_DEFAULT
    );


// ==========================================
// UPDATE PASSWORD
// ==========================================

$update_sql = "
    UPDATE users

    SET password_hash = ?,
        failed_login_attempts = 0,
        lock_until = NULL

    WHERE user_id = ?
";

$update_stmt =
    mysqli_prepare(
        $conn,
        $update_sql
    );

mysqli_stmt_bind_param(
    $update_stmt,
    "si",
    $new_password_hash,
    $user_id
);

if (!mysqli_stmt_execute($update_stmt)) {

    die(
        "Password update failed: "
        . mysqli_stmt_error($update_stmt)
    );
}


// ==========================================
// MARK RESET TOKEN AS USED
// ==========================================

$used_sql = "
    UPDATE password_reset_tokens

    SET used_at = NOW()

    WHERE reset_id = ?
";

$used_stmt =
    mysqli_prepare(
        $conn,
        $used_sql
    );

mysqli_stmt_bind_param(
    $used_stmt,
    "i",
    $reset_id
);

mysqli_stmt_execute($used_stmt);


// ==========================================
// DELETE OTHER RESET TOKENS
// ==========================================

$delete_sql = "
    DELETE FROM password_reset_tokens

    WHERE user_id = ?
      AND reset_id != ?
";

$delete_stmt =
    mysqli_prepare(
        $conn,
        $delete_sql
    );

mysqli_stmt_bind_param(
    $delete_stmt,
    "ii",
    $user_id,
    $reset_id
);

mysqli_stmt_execute($delete_stmt);


// ==========================================
// DELETE REMEMBER-ME TOKENS
// ==========================================

$remember_sql = "
    DELETE FROM remember_tokens
    WHERE user_id = ?
";

$remember_stmt =
    mysqli_prepare(
        $conn,
        $remember_sql
    );

mysqli_stmt_bind_param(
    $remember_stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($remember_stmt);


// ==========================================
// CLEAR CURRENT SESSION
// ==========================================

unset($_SESSION['dev_reset_link']);

$_SESSION = [];

session_regenerate_id(true);


// ==========================================
// REDIRECT
// ==========================================

header(
    "Location: ../index.php?password_reset=success"
);

exit;