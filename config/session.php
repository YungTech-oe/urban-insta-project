<?php

ini_set("session.use_only_cookies", 1);
ini_set("session.use_strict_mode", 1);

// Get the current domain automatically
// $domain = $_SERVER['HTTP_HOST'];

// session_set_cookie_params([
//     'lifetime' => 900, // 15 minutes
//     'domain' => 'localhost',
//     // 'domain' => $domain,
//     'path' => '/',
//     // 'secure' => true,
//     'secure' => isset($_SERVER['HTTPS']), // true if using HTTPS, false otherwise.
//     'httponly' => true,
//     'samesite' => 'Strict'
// ]);

session_set_cookie_params([
    'lifetime' => 900,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

// Session Regeneration for admins
if (isset($_SESSION['admin_id'])) {
    // Check if admin is logged in the dashboard profile.
    if (!isset($_SESSION['last_regeneration'])) {
        regenerate_session_id_loggedIn();
    } else {
        $interval = 60 * 15;
        if (time() - $_SESSION['last_regeneration'] >= $interval) {
            regenerate_session_id_loggedIn();
        }
    }
} else {
    if (!isset($_SESSION['last_regeneration'])) {
        regenerate_session_id();
    } else {
        $interval = 60 * 15;
        if (time() - $_SESSION['last_regeneration'] >= $interval) {
            regenerate_session_id();
        }
    }
}

function regenerate_session_id_loggedIn()
{
    session_regenerate_id(true);

    $userId = $_SESSION['student_id'];
    $newSessionId = session_create_id();
    $sessionId = $newSessionId . "_" . $userId;
    session_id($sessionId);

    $_SESSION['last_regeneration'] = time();
}

function regenerate_session_id()
{
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
