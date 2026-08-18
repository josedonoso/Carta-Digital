<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";
require_once "../includes/ajustes.php";

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();

    try {
        guardarAjustesCarta($pdo, [
            "caracteristicas_habilitadas" => isset($_POST["caracteristicas_habilitadas"]),
            "alergenos_habilitados" => isset($_POST["alergenos_habilitados"])
        ]);
        $mensaje = "Los ajustes se guardaron correctamente.";
    } catch (Throwable $e) {
        error_log("[Carta Digital] Error al guardar ajustes: " . $e->getMessage());
        $error = "No fue posible guardar los ajustes.";
    }
}

$ajustes = obtenerAjustesCarta($pdo);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajustes de la carta</title>
    <link rel="icon" href="/favicon.ico?v=1" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="/favicon-48.png?v=1">
<link rel="icon" type="image/png" sizes="96x96" href="/favicon-96.png?v=1">
<link rel="icon" type="image/png" sizes="512x512" href="/favicon-512.png?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <div class="mb-4">
            <h1 class="h3 mb-1">Ajustes de la carta</h1>
            <p class="text-muted mb-0">
                Activa o desactiva funciones generales sin eliminar los datos guardados.
            </p>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success" role="status"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="card shadow-sm">
            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

            <div class="card-header fw-semibold">Opciones de productos</div>
            <div class="card-body">
                <div class="form-check form-switch border-bottom pb-3 mb-3">
                    <input class="form-check-input" type="checkbox" role="switch"
                        name="caracteristicas_habilitadas" id="caracteristicas_habilitadas"
                        <?= $ajustes["caracteristicas_habilitadas"] ? "checked" : "" ?>>
                    <label class="form-check-label fw-semibold" for="caracteristicas_habilitadas">
                        Características
                    </label>
                    <div class="form-text">
                        Permite administrar y mostrar etiquetas como Vegetariano, Vegano,
                        Sin gluten y Picante.
                    </div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch"
                        name="alergenos_habilitados" id="alergenos_habilitados"
                        <?= $ajustes["alergenos_habilitados"] ? "checked" : "" ?>>
                    <label class="form-check-label fw-semibold" for="alergenos_habilitados">
                        Alérgenos
                    </label>
                    <div class="form-text">
                        Permite administrar y mostrar la información de alérgenos de los productos.
                    </div>
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-success">Guardar ajustes</button>
            </div>
        </form>
    </main>
</body>

</html>
