<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/csrf.php';


// ==========================================
// POST ONLY
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Location: ../index.php');
    exit;
}


// ==========================================
// LOGIN REQUIRED
// ==========================================

if (!isset($_SESSION['user_id'])) {

    header('Location: ../index.php?login=required');
    exit;
}


$current_user_id =
    (int) $_SESSION['user_id'];


// ==========================================
// CSRF CHECK
// ==========================================

$csrf_token =
    $_POST['csrf_token'] ?? '';

if (!verify_csrf_token($csrf_token)) {

    header('Location: ../index.php?follow=csrf_error');
    exit;
}


// ==========================================
// TARGET USER
// ==========================================

$target_user_id =
    filter_input(
        INPUT_POST,
        'target_user_id',
        FILTER_VALIDATE_INT
    );


if (!$target_user_id) {

    header('Location: ../index.php');
    exit;
}


// ==========================================
// CANNOT FOLLOW YOURSELF
// ==========================================

if ($current_user_id === $target_user_id) {

    header(
        'Location: ../user/profile.php?id='
        . $target_user_id
    );

    exit;
}


// ==========================================
// CHECK USER EXISTS
// ==========================================

$user_sql = "
    SELECT user_id
    FROM users
    WHERE user_id = ?
      AND is_active = 1
    LIMIT 1
";

$user_stmt =
    mysqli_prepare(
        $conn,
        $user_sql
    );

mysqli_stmt_bind_param(
    $user_stmt,
    "i",
    $target_user_id
);

mysqli_stmt_execute(
    $user_stmt
);

$user_result =
    mysqli_stmt_get_result(
        $user_stmt
    );

if (mysqli_num_rows($user_result) === 0) {

    mysqli_stmt_close($user_stmt);

    header('Location: ../index.php');
    exit;
}

mysqli_stmt_close($user_stmt);


// ==========================================
// ACTION
// ==========================================

$follow_action =
    $_POST['follow_action'] ?? '';


// ==========================================
// FOLLOW
// ==========================================

if ($follow_action === 'follow') {

    $sql = "
        INSERT IGNORE INTO user_follows
        (
            follower_id,
            following_id
        )
        VALUES (?, ?)
    ";

    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $current_user_id,
        $target_user_id
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header(
        'Location: ../user/profile.php?id='
        . $target_user_id
        . '&follow=success'
    );

    exit;
}


// ==========================================
// UNFOLLOW
// ==========================================

if ($follow_action === 'unfollow') {

    $sql = "
        DELETE FROM user_follows
        WHERE follower_id = ?
          AND following_id = ?
    ";

    $stmt =
        mysqli_prepare(
            $conn,
            $sql
        );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $current_user_id,
        $target_user_id
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header(
        'Location: ../user/profile.php?id='
        . $target_user_id
        . '&follow=removed'
    );

    exit;
}


// ==========================================
// INVALID ACTION
// ==========================================

header(
    'Location: ../user/profile.php?id='
    . $target_user_id
);

exit;