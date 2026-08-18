<?php

require_once "../includes/auth.php";

/* ==========================================
   CERRAR SESIÓN
========================================== */

/* Eliminar variables de sesión */
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $parametros = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $parametros["path"],
        "domain" => $parametros["domain"],
        "secure" => $parametros["secure"],
        "httponly" => $parametros["httponly"],
        "samesite" => $parametros["samesite"] ?? "Lax"
    ]);
}

/* Destruir sesión */
session_destroy();

/* Redireccionar al login */
header("Location: login.php");
exit;
