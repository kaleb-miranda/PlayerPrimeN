<?php
session_start();

// Limpiar sesión
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

// Limpiar cookie de respaldo
setcookie('ppn_auth', '', time() - 3600, '/');

header("Location: index.php?logout=true");
exit;
