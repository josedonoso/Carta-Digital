<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";
require_once "../includes/horarios.php";

$mensaje = "";
$error = "";
$horario = obtenerHorarioLocal($pdo);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();

    $horarioEnviado = [
        "hora_por_abrir" => $_POST["hora_por_abrir"] ?? "",
        "hora_apertura" => $_POST["hora_apertura"] ?? "",
        "hora_por_cerrar" => $_POST["hora_por_cerrar"] ?? "",
        "hora_cierre" => $_POST["hora_cierre"] ?? ""
    ];

    try {
        $horario = guardarHorarioLocal($pdo, $horarioEnviado);
        $mensaje = "El horario del local se guardó correctamente.";
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
        $horario = array_merge($horario, $horarioEnviado);
    } catch (Throwable $e) {
        error_log("[Carta Digital] Error al guardar el horario: " . $e->getMessage());
        $error = "No fue posible guardar el horario.";
        $horario = array_merge($horario, $horarioEnviado);
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Horario del local</title>
        <link rel="icon" href="/favicon.ico?v=1" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="../favicon-48.png?v=1">
<link rel="icon" type="image/png" sizes="96x96" href="../favicon-96.png?v=1">
<link rel="icon" type="image/png" sizes="512x512" href="../favicon-512.png?v=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/horarios.css?v=<?= filemtime(__DIR__ . "/../assets/css/horarios.css") ?>" rel="stylesheet">
    <script src="../assets/js/horarios.js?v=<?= filemtime(__DIR__ . "/../assets/js/horarios.js") ?>" defer></script>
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
            <h1 class="h3 mb-1">Horario del local</h1>
            <p class="text-muted mb-0">
                Define las horas de atención y cuándo cambia el aviso de la portada.
            </p>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success" role="status"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="card shadow-sm horario-formulario" data-formulario-horario>
            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

            <div class="card-header fw-semibold">Configuración diaria</div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <section class="grupo-horario">
                            <h2>Apertura</h2>
                            <p>Indica desde cuándo avisar que falta poco y la hora exacta de apertura.</p>

                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="hora_por_abrir" class="form-label fw-semibold">Por abrir desde</label>
                                    <input type="time" class="form-control" id="hora_por_abrir"
                                        name="hora_por_abrir" required
                                        value="<?= limpiarTexto($horario["hora_por_abrir"] ?? "") ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label for="hora_apertura" class="form-label fw-semibold">Hora de apertura</label>
                                    <input type="time" class="form-control" id="hora_apertura"
                                        name="hora_apertura" required
                                        value="<?= limpiarTexto($horario["hora_apertura"] ?? "") ?>">
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="col-md-6">
                        <section class="grupo-horario">
                            <h2>Cierre</h2>
                            <p>Indica desde cuándo avisar que falta poco y la hora exacta de cierre.</p>

                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label for="hora_por_cerrar" class="form-label fw-semibold">Por cerrar desde</label>
                                    <input type="time" class="form-control" id="hora_por_cerrar"
                                        name="hora_por_cerrar" required
                                        value="<?= limpiarTexto($horario["hora_por_cerrar"] ?? "") ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label for="hora_cierre" class="form-label fw-semibold">Hora de cierre</label>
                                    <input type="time" class="form-control" id="hora_cierre"
                                        name="hora_cierre" required
                                        value="<?= limpiarTexto($horario["hora_cierre"] ?? "") ?>">
                                </div>
                            </div>
                        </section>
                    </div>
                </div>

                <section class="mt-4" aria-labelledby="resumen-horario">
                    <h2 id="resumen-horario" class="h5 mb-1">Vista previa de los rangos</h2>
                    <p class="text-muted mb-0">Se actualiza mientras modificas las horas.</p>

                    <div class="resumen-horario">
                        <div class="resumen-estado" data-tipo="por-abrir">
                            <strong>Por abrir</strong>
                            <span data-rango="por-abrir"></span>
                        </div>
                        <div class="resumen-estado" data-tipo="abierto">
                            <strong>Abierto</strong>
                            <span data-rango="abierto"></span>
                        </div>
                        <div class="resumen-estado" data-tipo="por-cerrar">
                            <strong>Por cerrar</strong>
                            <span data-rango="por-cerrar"></span>
                        </div>
                        <div class="resumen-estado" data-tipo="cerrado">
                            <strong>Cerrado</strong>
                            <span data-rango="cerrado"></span>
                        </div>
                    </div>
                </section>

                <div class="alert alert-info mt-4 mb-0">
                    Las horas deben mantener este orden: Por abrir, Apertura, Por cerrar y Cierre.
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
                <button type="submit" class="btn btn-success">Guardar horario</button>
            </div>
        </form>
    </main>
</body>

</html>
