<?php

session_start();

require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../forgot_password.php");
    exit;
}

$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../forgot_password.php?status=invalid");
    exit;
}


// ==========================================
// FIND USER
// ==========================================

$user_sql = "
    SELECT user_id, email
    FROM users
    WHERE email = ?
      AND is_active = 1
    LIMIT 1
";

$user_stmt = mysqli_prepare(
    $conn,
    $user_sql
);

mysqli_stmt_bind_param(
    $user_stmt,
    "s",
    $email
);

mysqli_stmt_execute(
    $user_stmt
);

$user_result =
    mysqli_stmt_get_result(
        $user_stmt
    );


// ==========================================
// IF ACCOUNT EXISTS
// ==========================================

if (mysqli_num_rows($user_result) === 1) {

    $user =
        mysqli_fetch_assoc(
            $user_result
        );

    $user_id =
        (int) $user['user_id'];


    // ======================================
    // REMOVE OLD RESET TOKENS
    // ======================================

    $delete_sql = "
        DELETE FROM password_reset_tokens
        WHERE user_id = ?
    ";

    $delete_stmt =
        mysqli_prepare(
            $conn,
            $delete_sql
        );

    mysqli_stmt_bind_param(
        $delete_stmt,
        "i",
        $user_id
    );

    mysqli_stmt_execute(
        $delete_stmt
    );


    // ======================================
    // CREATE SECURE TOKEN
    // ======================================

    $token = bin2hex(
        random_bytes(32)
    );


    // ======================================
    // STORE ONLY TOKEN HASH
    // ======================================

    $token_hash =
        hash(
            'sha256',
            $token
        );


    // ======================================
    // SAVE TOKEN
    // VALID FOR 30 MINUTES
    // ======================================

    $insert_sql = "
        INSERT INTO password_reset_tokens
        (
            user_id,
            token_hash,
            expires_at
        )
        VALUES
        (
            ?,
            ?,
            DATE_ADD(NOW(), INTERVAL 30 MINUTE)
        )
    ";

    $insert_stmt =
        mysqli_prepare(
            $conn,
            $insert_sql
        );

    mysqli_stmt_bind_param(
        $insert_stmt,
        "is",
        $user_id,
        $token_hash
    );

    if (!mysqli_stmt_execute($insert_stmt)) {

        die(
            "Reset token error: "
            . mysqli_stmt_error($insert_stmt)
        );
    }


    // ======================================
    // LOCAL DEVELOPMENT RESET LINK
    // ======================================

    $_SESSION['dev_reset_link'] =
        "reset_password.php?token="
        . urlencode($token);
}


// ==========================================
// SAME MESSAGE FOR EXISTING / NON-EXISTING EMAIL
// ==========================================

header(
    "Location: ../forgot_password.php?status=sent"
);

exit;