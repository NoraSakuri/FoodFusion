<?php

session_start();

require_once '../includes/db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php");
    exit;
}

$email = trim($_POST['email']);
$password = $_POST['password'];
$remember_me =
    isset($_POST['remember_me']) &&
    $_POST['remember_me'] === '1';
if (empty($email) || empty($password)) {
    header("Location: ../index.php?login=empty");
    exit;
}


// =============================================
// FIND USER
// =============================================

$sql = "
    SELECT
        user_id,
        first_name,
        last_name,
        email,
        password_hash,
        role,
        is_active,
        failed_login_attempts,
        lock_until
    FROM users
    WHERE email = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "s",
    $email
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


// =============================================
// USER NOT FOUND
// =============================================

if (mysqli_num_rows($result) !== 1) {

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    $attempt_sql = "
        INSERT INTO login_attempts
        (
            user_id,
            email_attempted,
            was_successful,
            failure_reason,
            ip_address
        )
        VALUES
        (
            NULL,
            ?,
            FALSE,
            'Email not found',
            ?
        )
    ";

    $attempt_stmt =
        mysqli_prepare($conn, $attempt_sql);

    mysqli_stmt_bind_param(
        $attempt_stmt,
        "ss",
        $email,
        $ip_address
    );

    mysqli_stmt_execute($attempt_stmt);

    header("Location: ../index.php?login=invalid");
    exit;
}


$user = mysqli_fetch_assoc($result);


// =============================================
// CHECK ACTIVE ACCOUNT
// =============================================

if (!$user['is_active']) {

    header("Location: ../index.php?login=inactive");
    exit;
}


// =============================================
// CHECK ACCOUNT LOCK
// =============================================

if (!empty($user['lock_until'])) {

    $current_time = new DateTime();
    $lock_until = new DateTime($user['lock_until']);

    if ($current_time < $lock_until) {

        $seconds_remaining =
            $lock_until->getTimestamp()
            -
            $current_time->getTimestamp();

        $minutes_remaining =
            ceil($seconds_remaining / 60);

        header(
            "Location: ../index.php?login=locked&minutes="
                . $minutes_remaining
        );

        exit;
    } else {

        // Lock time finished
        $reset_sql = "
            UPDATE users
            SET
                failed_login_attempts = 0,
                lock_until = NULL
            WHERE user_id = ?
        ";

        $reset_stmt =
            mysqli_prepare($conn, $reset_sql);

        mysqli_stmt_bind_param(
            $reset_stmt,
            "i",
            $user['user_id']
        );

        mysqli_stmt_execute($reset_stmt);

        $user['failed_login_attempts'] = 0;
        $user['lock_until'] = null;
    }
}


// =============================================
// CORRECT PASSWORD
// =============================================

if (
    password_verify(
        $password,
        $user['password_hash']
    )
) {
    session_regenerate_id(true);
    // Reset failed attempts
    $reset_sql = "
        UPDATE users
        SET
            failed_login_attempts = 0,
            lock_until = NULL
        WHERE user_id = ?
    ";

    $reset_stmt =
        mysqli_prepare($conn, $reset_sql);

    mysqli_stmt_bind_param(
        $reset_stmt,
        "i",
        $user['user_id']
    );

    mysqli_stmt_execute($reset_stmt);


    // Store successful login
    $ip_address =
        $_SERVER['REMOTE_ADDR'] ?? null;

    $attempt_sql = "
        INSERT INTO login_attempts
        (
            user_id,
            email_attempted,
            was_successful,
            failure_reason,
            ip_address
        )
        VALUES
        (
            ?,
            ?,
            TRUE,
            NULL,
            ?
        )
    ";

    $attempt_stmt =
        mysqli_prepare($conn, $attempt_sql);

    mysqli_stmt_bind_param(
        $attempt_stmt,
        "iss",
        $user['user_id'],
        $email,
        $ip_address
    );

    mysqli_stmt_execute($attempt_stmt);


    // Create session
    $_SESSION['user_id'] =
        $user['user_id'];

    $_SESSION['first_name'] =
        $user['first_name'];

    $_SESSION['last_name'] =
        $user['last_name'];

    $_SESSION['email'] =
        $user['email'];

    $_SESSION['role'] =
        $user['role'];
    // =============================================
    // REMEMBER ME
    // =============================================

    if ($remember_me) {

        // Remove old remember tokens for this user
        $delete_remember_sql = "
        DELETE FROM remember_tokens
        WHERE user_id = ?
    ";

        $delete_remember_stmt =
            mysqli_prepare(
                $conn,
                $delete_remember_sql
            );

        mysqli_stmt_bind_param(
            $delete_remember_stmt,
            "i",
            $user['user_id']
        );

        mysqli_stmt_execute(
            $delete_remember_stmt
        );


        // Create selector + validator
        $selector =
            bin2hex(
                random_bytes(16)
            );

        $validator =
            bin2hex(
                random_bytes(32)
            );


        // Store only validator hash in database
        $validator_hash =
            hash(
                'sha256',
                $validator
            );


        // Save token for 30 days
        $remember_sql = "
        INSERT INTO remember_tokens
        (
            user_id,
            selector,
            token_hash,
            expires_at
        )
        VALUES
        (
            ?,
            ?,
            ?,
            DATE_ADD(NOW(), INTERVAL 30 DAY)
        )
    ";

        $remember_stmt =
            mysqli_prepare(
                $conn,
                $remember_sql
            );

        mysqli_stmt_bind_param(
            $remember_stmt,
            "iss",
            $user['user_id'],
            $selector,
            $validator_hash
        );

        mysqli_stmt_execute(
            $remember_stmt
        );


        // Cookie value
        $cookie_value =
            $selector . ':' . $validator;


        // Secure flag:
        // true on HTTPS, false on localhost HTTP
        $secure_cookie =
            isset($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] === 'on';


        setcookie(
            'foodfusion_remember',
            $cookie_value,
            [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                'secure' => $secure_cookie,
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
    }

    // Admin redirect
    if ($user['role'] === 'admin') {

    header(
        "Location: ../index.php?login=success"
    );

    exit;
 }


    // Normal member redirect
    header(
        "Location: ../index.php?login=success"
    );

    exit;
}


// =============================================
// WRONG PASSWORD
// =============================================

else {

    $new_attempts =
        $user['failed_login_attempts'] + 1;

    $ip_address =
        $_SERVER['REMOTE_ADDR'] ?? null;


    // -----------------------------------------
    // THIRD FAILED ATTEMPT
    // -----------------------------------------

    if ($new_attempts >= 3) {

        $lock_until =
            date(
                'Y-m-d H:i:s',
                strtotime('+3 minutes')
            );

        $update_sql = "
            UPDATE users
            SET
                failed_login_attempts = 3,
                lock_until = ?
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
            $lock_until,
            $user['user_id']
        );

        mysqli_stmt_execute($update_stmt);


        // Save failed login record
        $attempt_sql = "
            INSERT INTO login_attempts
            (
                user_id,
                email_attempted,
                was_successful,
                failure_reason,
                ip_address
            )
            VALUES
            (
                ?,
                ?,
                FALSE,
                'Account locked after 3 failed attempts',
                ?
            )
        ";

        $attempt_stmt =
            mysqli_prepare(
                $conn,
                $attempt_sql
            );

        mysqli_stmt_bind_param(
            $attempt_stmt,
            "iss",
            $user['user_id'],
            $email,
            $ip_address
        );

        mysqli_stmt_execute($attempt_stmt);


        header(
            "Location: ../index.php?login=locked&minutes=3"
        );

        exit;
    }


    // -----------------------------------------
    // FIRST OR SECOND FAILED ATTEMPT
    // -----------------------------------------

    $update_sql = "
        UPDATE users
        SET failed_login_attempts = ?
        WHERE user_id = ?
    ";

    $update_stmt =
        mysqli_prepare(
            $conn,
            $update_sql
        );

    mysqli_stmt_bind_param(
        $update_stmt,
        "ii",
        $new_attempts,
        $user['user_id']
    );

    mysqli_stmt_execute($update_stmt);


    // Save failed login record
    $attempt_sql = "
        INSERT INTO login_attempts
        (
            user_id,
            email_attempted,
            was_successful,
            failure_reason,
            ip_address
        )
        VALUES
        (
            ?,
            ?,
            FALSE,
            'Incorrect password',
            ?
        )
    ";

    $attempt_stmt =
        mysqli_prepare(
            $conn,
            $attempt_sql
        );

    mysqli_stmt_bind_param(
        $attempt_stmt,
        "iss",
        $user['user_id'],
        $email,
        $ip_address
    );

    mysqli_stmt_execute($attempt_stmt);


    $remaining_attempts =
        3 - $new_attempts;

    header(
        "Location: ../index.php?login=wrong&remaining="
            . $remaining_attempts
    );

    exit;
}
