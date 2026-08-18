<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$error = "";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();

    $passwordActual = $_POST["password_actual"] ?? "";
    $passwordNueva = $_POST["password_nueva"] ?? "";
    $passwordConfirmacion = $_POST["password_confirmacion"] ?? "";

    if ($passwordActual === "" || $passwordNueva === "" || $passwordConfirmacion === "") {
        $error = "Debes completar todos los campos.";
    } elseif (strlen($passwordNueva) < 8) {
        $error = "La nueva contraseña debe tener al menos 8 caracteres.";
    } elseif ($passwordNueva !== $passwordConfirmacion) {
        $error = "La confirmación no coincide con la nueva contraseña.";
    } elseif ($passwordActual === $passwordNueva) {
        $error = "La nueva contraseña debe ser diferente de la actual.";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ? AND activo = 1 LIMIT 1");
        $stmt->execute([(int) $_SESSION["admin_id"]]);
        $hashActual = $stmt->fetchColumn();

        if (!$hashActual || !password_verify($passwordActual, $hashActual)) {
            $error = "La contraseña actual no es correcta.";
        } else {
            $nuevoHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt->execute([$nuevoHash, (int) $_SESSION["admin_id"]]);

            session_regenerate_id(true);
            $mensaje = "Contraseña actualizada correctamente.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambiar contraseña</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/cambiar_password.css" rel="stylesheet">
    <script src="../assets/js/cambiar_password.js" defer></script>
</head>

<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <div class="password-card card shadow-sm">
            <div class="card-body">
                <h1 class="h3 mb-2">Cambiar contraseña</h1>
                <p class="text-muted mb-4">Usa una contraseña única de al menos 8 caracteres.</p>

                <?php if ($mensaje !== ""): ?>
                    <div class="alert alert-success" role="alert"><?= limpiarTexto($mensaje) ?></div>
                <?php endif; ?>

                <?php if ($error !== ""): ?>
                    <div class="alert alert-danger" role="alert"><?= limpiarTexto($error) ?></div>
                <?php endif; ?>

                <form method="POST" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="mb-3">
                        <label for="password_actual" class="form-label">Contraseña actual</label>
                        <div class="password-control">
                            <input type="password" name="password_actual" id="password_actual" class="form-control"
                                autocomplete="current-password" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar contraseña actual"
                                aria-pressed="false" data-password-target="password_actual">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password_nueva" class="form-label">Nueva contraseña</label>
                        <div class="password-control">
                            <input type="password" name="password_nueva" id="password_nueva" class="form-control"
                                minlength="8" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar nueva contraseña"
                                aria-pressed="false" data-password-target="password_nueva">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                        <div class="form-text">Mínimo 8 caracteres.</div>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmacion" class="form-label">Confirmar nueva contraseña</label>
                        <div class="password-control">
                            <input type="password" name="password_confirmacion" id="password_confirmacion"
                                class="form-control" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar confirmación"
                                aria-pressed="false" data-password-target="password_confirmacion">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </button>
                        </div>
                        <div id="password-coincidencia" class="form-text" aria-live="polite"></div>
                    </div>

                    <div class="password-acciones">
                        <a href="dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Actualizar contraseña</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>

</html>
