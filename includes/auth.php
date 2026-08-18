<?php

require_once __DIR__ . "/session.php";

/* ==========================================
   INICIAR SESIÓN
========================================== */
iniciarSesionSegura();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/* ==========================================
   VALIDAR AUTENTICACIÓN
========================================== */
$ultimaActividad = (int) ($_SESSION["ultima_actividad"] ?? 0);
$sesionExpirada = $ultimaActividad > 0
    && (time() - $ultimaActividad) > DURACION_SESION_ADMIN;

if ($sesionExpirada) {
    $_SESSION = [];
    session_destroy();
}

if (!isset($_SESSION["admin_id"]) || $sesionExpirada) {
    $urlLogin = ADMIN_PUBLIC_URL !== ""
        ? ADMIN_PUBLIC_URL . "/"
        : BASE_URL . "/admin/login.php";
    header("Location: " . $urlLogin);
    exit;
}

$_SESSION["ultima_actividad"] = time();
renovarCookieSesion();
