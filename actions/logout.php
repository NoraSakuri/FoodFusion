<?php

session_start();

require_once '../includes/db.php';


// ==========================================
// DELETE REMEMBER TOKEN FROM DATABASE
// ==========================================

if (isset($_COOKIE['foodfusion_remember'])) {

    $cookie_value =
        $_COOKIE['foodfusion_remember'];

    $parts =
        explode(':', $cookie_value, 2);

    if (count($parts) === 2) {

        $selector = $parts[0];

        if (
            preg_match(
                '/^[a-f0-9]{32}$/',
                $selector
            )
        ) {

            $delete_sql = "
                DELETE FROM remember_tokens
                WHERE selector = ?
            ";

            $delete_stmt =
                mysqli_prepare(
                    $conn,
                    $delete_sql
                );

            mysqli_stmt_bind_param(
                $delete_stmt,
                "s",
                $selector
            );

            mysqli_stmt_execute(
                $delete_stmt
            );
        }
    }
}


// ==========================================
// DELETE REMEMBER ME COOKIE
// ==========================================

setcookie(
    'foodfusion_remember',
    '',
    [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' =>
            isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]
);


// ==========================================
// CLEAR SESSION DATA
// ==========================================

$_SESSION = [];


// ==========================================
// DELETE PHP SESSION COOKIE
// ==========================================

if (ini_get("session.use_cookies")) {

    $params =
        session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax'
        ]
    );
}


// ==========================================
// DESTROY SESSION
// ==========================================

session_destroy();


// ==========================================
// REDIRECT HOME
// ==========================================

header(
    "Location: ../index.php?logout=success"
);

exit;