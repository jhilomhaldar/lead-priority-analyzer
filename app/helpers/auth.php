<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdminLoggedIn()
{
    return !empty($_SESSION['admin_user_id']);
}

function requireAdminLogin()
{
    if (!isAdminLoggedIn()) {
        header('Location: index.php?action=login');
        exit;
    }
}

function getAdminUser()
{
    if (!isAdminLoggedIn()) {
        return null;
    }

    return array(
        'id' => isset($_SESSION['admin_user_id']) ? $_SESSION['admin_user_id'] : null,
        'name' => isset($_SESSION['admin_full_name']) ? $_SESSION['admin_full_name'] : '',
        'email' => isset($_SESSION['admin_email']) ? $_SESSION['admin_email'] : ''
    );
}

function adminLogout()
{
    $_SESSION = array();

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}