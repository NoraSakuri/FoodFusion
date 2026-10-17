<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';


// ==========================================
// REMEMBER ME AUTO LOGIN
// ==========================================

if (
    !isset($_SESSION['user_id']) &&
    isset($_COOKIE['foodfusion_remember'])
) {

    $cookie_value =
        $_COOKIE['foodfusion_remember'];

    $parts =
        explode(':', $cookie_value, 2);


    // Cookie format must be selector:validator
    if (count($parts) === 2) {

        $selector =
            $parts[0];

        $validator =
            $parts[1];


        // ----------------------------------
        // VALIDATE FORMAT
        // ----------------------------------

        if (
            preg_match('/^[a-f0-9]{32}$/', $selector) &&
            preg_match('/^[a-f0-9]{64}$/', $validator)
        ) {

            // ----------------------------------
            // FIND REMEMBER TOKEN
            // ----------------------------------

            $token_sql = "
                SELECT
                    rt.remember_id,
                    rt.user_id,
                    rt.token_hash,
                    rt.expires_at,

                    u.first_name,
                    u.last_name,
                    u.email,
                    u.role,
                    u.is_active

                FROM remember_tokens rt

                INNER JOIN users u
                    ON rt.user_id = u.user_id

                WHERE rt.selector = ?
                  AND rt.expires_at > NOW()
                  AND u.is_active = 1

                LIMIT 1
            ";

            $token_stmt =
                mysqli_prepare(
                    $conn,
                    $token_sql
                );

            mysqli_stmt_bind_param(
                $token_stmt,
                "s",
                $selector
            );

            mysqli_stmt_execute(
                $token_stmt
            );

            $token_result =
                mysqli_stmt_get_result(
                    $token_stmt
                );


            // ----------------------------------
            // TOKEN FOUND
            // ----------------------------------

            if (
                mysqli_num_rows(
                    $token_result
                ) === 1
            ) {

                $remember =
                    mysqli_fetch_assoc(
                        $token_result
                    );


                // Hash validator from cookie
                $validator_hash =
                    hash(
                        'sha256',
                        $validator
                    );


                // Secure comparison
                if (
                    hash_equals(
                        $remember['token_hash'],
                        $validator_hash
                    )
                ) {

                    // ==================================
                    // AUTO LOGIN SUCCESS
                    // ==================================

                    session_regenerate_id(true);

                    $_SESSION['user_id'] =
                        (int) $remember['user_id'];

                    $_SESSION['first_name'] =
                        $remember['first_name'];

                    $_SESSION['last_name'] =
                        $remember['last_name'];

                    $_SESSION['email'] =
                        $remember['email'];

                    $_SESSION['role'] =
                        $remember['role'];


                    // ==================================
                    // ROTATE REMEMBER TOKEN
                    // ==================================

                    $new_validator =
                        bin2hex(
                            random_bytes(32)
                        );

                    $new_validator_hash =
                        hash(
                            'sha256',
                            $new_validator
                        );


                    $rotate_sql = "
                        UPDATE remember_tokens

                        SET token_hash = ?,
                            expires_at =
                                DATE_ADD(
                                    NOW(),
                                    INTERVAL 30 DAY
                                )

                        WHERE remember_id = ?
                    ";

                    $rotate_stmt =
                        mysqli_prepare(
                            $conn,
                            $rotate_sql
                        );

                    mysqli_stmt_bind_param(
                        $rotate_stmt,
                        "si",
                        $new_validator_hash,
                        $remember['remember_id']
                    );

                    mysqli_stmt_execute(
                        $rotate_stmt
                    );


                    // New cookie value
                    $new_cookie_value =
                        $selector
                        . ':'
                        . $new_validator;


                    $secure_cookie =
                        isset($_SERVER['HTTPS']) &&
                        $_SERVER['HTTPS'] === 'on';


                    setcookie(
                        'foodfusion_remember',
                        $new_cookie_value,
                        [
                            'expires' =>
                                time()
                                + (30 * 24 * 60 * 60),

                            'path' => '/',

                            'secure' =>
                                $secure_cookie,

                            'httponly' => true,

                            'samesite' => 'Lax'
                        ]
                    );

                } else {

                    // ==================================
                    // INVALID VALIDATOR
                    // ==================================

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


                    setcookie(
                        'foodfusion_remember',
                        '',
                        [
                            'expires' => time() - 3600,
                            'path' => '/',
                            'httponly' => true,
                            'samesite' => 'Lax'
                        ]
                    );
                }
            }
        }
    }
}