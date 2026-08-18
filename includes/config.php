<?php

/*
 * En producción, las credenciales se leen desde un archivo privado ubicado
 * fuera de public_html. También pueden proporcionarse como variables de entorno.
 */
$configPrivada = [];
$rutaConfigForzada = getenv("CARTA_CONFIG_FILE") ?: "";
$documentRoot = rtrim($_SERVER["DOCUMENT_ROOT"] ?? "", DIRECTORY_SEPARATOR);
$rutasConfig = array_filter([
    $rutaConfigForzada,
    $documentRoot !== "" ? dirname($documentRoot) . "/carta_digital_config.php" : "",
    $documentRoot !== "" ? dirname($documentRoot) . "/.carta_digital_config.php" : "",
    dirname(__DIR__, 2) . "/carta_digital_config.php",
    dirname(__DIR__, 2) . "/.carta_digital_config.php"
]);

foreach (array_unique($rutasConfig) as $rutaConfig) {
    if (is_file($rutaConfig)) {
        $datosConfig = require $rutaConfig;
        $configPrivada = is_array($datosConfig) ? $datosConfig : [];
        break;
    }
}

function valorConfiguracion(string $nombre, ?string $predeterminado = null): ?string
{
    global $configPrivada;

    $valorEntorno = getenv($nombre);
    if ($valorEntorno !== false && $valorEntorno !== "") {
        return $valorEntorno;
    }

    if (isset($configPrivada[$nombre]) && $configPrivada[$nombre] !== "") {
        return (string) $configPrivada[$nombre];
    }

    return $predeterminado;
}

/* ==========================================
   ENTORNO: LOCAL O PRODUCCIÓN
========================================== */

$hostActual = strtolower(preg_replace('/:\d+$/', '', $_SERVER["HTTP_HOST"] ?? "localhost"));
$hostsLocales = ["localhost", "127.0.0.1", "::1"];
$entornoConfigurado = strtolower(valorConfiguracion("APP_ENV", "") ?? "");

$esLocal = $entornoConfigurado !== ""
    ? $entornoConfigurado === "local"
    : in_array($hostActual, $hostsLocales, true);

define("APP_ENV", $esLocal ? "local" : "production");
define("APP_DEBUG", $esLocal);

/* ==========================================
   URL BASE
========================================== */

$baseUrlConfigurada = valorConfiguracion("APP_BASE_URL", "");

if ($baseUrlConfigurada !== "") {
    $baseUrl = "/" . trim($baseUrlConfigurada, "/");
    $baseUrl = $baseUrl === "/" ? "" : $baseUrl;
} elseif ($esLocal) {
    $baseUrl = "/Carta_digital";
} else {
    $directorioScript = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/"));

    if (str_ends_with($directorioScript, "/admin")) {
        $directorioScript = dirname($directorioScript);
    }

    $baseUrl = $directorioScript === "/" || $directorioScript === "."
        ? ""
        : rtrim($directorioScript, "/");
}

define("BASE_URL", $baseUrl);

$publicUrl = rtrim(valorConfiguracion("APP_PUBLIC_URL", "") ?? "", "/");
define("PUBLIC_URL", $publicUrl);

$adminPublicUrl = rtrim(valorConfiguracion("APP_ADMIN_URL", "") ?? "", "/");
define("ADMIN_PUBLIC_URL", $adminPublicUrl);

/* ==========================================
   BASE DE DATOS
========================================== */

if ($esLocal) {
    define("DB_HOST", valorConfiguracion("DB_HOST", "localhost"));
    define("DB_PORT", valorConfiguracion("DB_PORT", "3306"));
    define("DB_NAME", valorConfiguracion("DB_NAME", "carta_digital"));
    define("DB_USER", valorConfiguracion("DB_USER", "root"));
    define("DB_PASS", valorConfiguracion("DB_PASS", "123456"));
} else {
    $credenciales = [
        "DB_HOST" => valorConfiguracion("DB_HOST"),
        "DB_PORT" => valorConfiguracion("DB_PORT", "3306"),
        "DB_NAME" => valorConfiguracion("DB_NAME"),
        "DB_USER" => valorConfiguracion("DB_USER"),
        "DB_PASS" => valorConfiguracion("DB_PASS")
    ];

    foreach (["DB_HOST", "DB_NAME", "DB_USER", "DB_PASS"] as $campoRequerido) {
        if (empty($credenciales[$campoRequerido])) {
            http_response_code(500);
            exit("La configuración del servidor está incompleta.");
        }
    }

    define("DB_HOST", $credenciales["DB_HOST"]);
    define("DB_PORT", $credenciales["DB_PORT"]);
    define("DB_NAME", $credenciales["DB_NAME"]);
    define("DB_USER", $credenciales["DB_USER"]);
    define("DB_PASS", $credenciales["DB_PASS"]);
}

/* Zona horaria */
date_default_timezone_set("America/Santiago");
