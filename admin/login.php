<?php
require_once "../includes/session.php";
iniciarSesionSegura();

require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$error = "";
$maxIntentos = 5;
$duracionBloqueo = 15 * 60;

if (isset($_SESSION["admin_id"])) {
    redireccionar("dashboard.php");
}

/* ==========================================
   PROCESAR LOGIN
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();

    $ahora = time();
    $bloqueadoHasta = (int) ($_SESSION["login_bloqueado_hasta"] ?? 0);

    if ($bloqueadoHasta > $ahora) {
        $minutosRestantes = (int) ceil(($bloqueadoHasta - $ahora) / 60);
        $error = "Demasiados intentos fallidos. Inténtalo nuevamente en {$minutosRestantes} minuto(s).";
    } else {
        if ($bloqueadoHasta > 0) {
            unset($_SESSION["login_bloqueado_hasta"], $_SESSION["login_intentos"]);
        }

        $usuario = trim($_POST["usuario"] ?? "");
        $password = (string) ($_POST["password"] ?? "");

        if ($usuario === "" || $password === "") {

            $error = "Debes ingresar usuario y contraseña.";

        } else {

        $stmt = $pdo->prepare("
            SELECT *
            FROM usuarios
            WHERE usuario = ?
            AND activo = 1
        ");

        $stmt->execute([$usuario]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user["password"])) {

                session_regenerate_id(true);
                unset($_SESSION["login_intentos"], $_SESSION["login_bloqueado_hasta"]);

                $_SESSION["admin_id"] = $user["id"];
                $_SESSION["admin_nombre"] = $user["nombre"];
                $_SESSION["ultima_actividad"] = time();
                renovarCookieSesion();

                redireccionar("dashboard.php");
            }

            $intentos = (int) ($_SESSION["login_intentos"] ?? 0) + 1;
            $_SESSION["login_intentos"] = $intentos;

            if ($intentos >= $maxIntentos) {
                $_SESSION["login_bloqueado_hasta"] = $ahora + $duracionBloqueo;
                $error = "Demasiados intentos fallidos. El acceso quedó bloqueado durante 15 minutos.";
            } else {
                $restantes = $maxIntentos - $intentos;
                $error = "Usuario o contraseña incorrectos. Quedan {$restantes} intento(s).";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Administrador</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/login.css" rel="stylesheet">

<script src="../assets/js/login.js" defer></script>

    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body>

<div class="login-container">

    <div class="login-card shadow">

        <div class="login-marca">
            <img src="../logo-blanco.png" alt="El Arriero" class="login-logo">
        </div>

        <h2 class="mb-2">
            Carta Digital
        </h2>

        <p class="text-muted mb-4">
            Panel de Administración
        </p>

        <?php if($error): ?>

            <div class="alert alert-danger">
                <?= limpiarTexto($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

            <div class="mb-3">

                <label class="form-label">
                    Usuario
                </label>

                <input
                    type="text"
                    name="usuario"
                    id="usuario"
                    class="form-control"
                    placeholder="Ingrese su usuario"
                    autocomplete="username"
                    required>

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Contraseña
                </label>

                <div class="password-control">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Ingrese su contraseña"
                        autocomplete="current-password"
                        required>
                    <button type="button" class="password-toggle" aria-label="Mostrar contraseña"
                        aria-pressed="false" aria-controls="password">
                        <svg class="icono-ojo" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>

            </div>

            <button class="btn btn-warning w-100 btn-lg">

                Ingresar

            </button>

        </form>

        <hr>

        <a href="<?= htmlspecialchars(PUBLIC_URL !== "" ? PUBLIC_URL . "/carta" : BASE_URL . "/carta.php", ENT_QUOTES, "UTF-8") ?>" class="btn btn-outline-light w-100">

            Ver Carta Digital

        </a>

    </div>

</div>

</body>

</html>
