<?php

require_once __DIR__ . "/config.php";

const DURACION_SESION_ADMIN = 7200; // 2 horas

function iniciarSesionSegura(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");

    session_set_cookie_params([
        "lifetime" => DURACION_SESION_ADMIN,
        "path" => "/",
        "secure" => APP_ENV === "production",
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

function renovarCookieSesion(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }

    $parametros = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        "expires" => time() + DURACION_SESION_ADMIN,
        "path" => $parametros["path"],
        "domain" => $parametros["domain"],
        "secure" => $parametros["secure"],
        "httponly" => $parametros["httponly"],
        "samesite" => $parametros["samesite"] ?? "Lax"
    ]);
}
