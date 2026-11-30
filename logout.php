<?php

session_start();

/*
|--------------------------------------------------------------------------
| Destroy Teacher Session
|--------------------------------------------------------------------------
*/

$_SESSION = [];


// Destroy session cookie if it exists

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}


// Destroy session

session_destroy();


/*
|--------------------------------------------------------------------------
| Redirect to Teacher Login
|--------------------------------------------------------------------------
*/

header("Location: login.php");
exit();
