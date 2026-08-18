<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$productoId = filter_input(INPUT_GET, "producto_id", FILTER_VALIDATE_INT);

if (!$productoId) {
    redireccionar("productos.php");
}

$stmt = $pdo->prepare("
    SELECT id, nombre
    FROM productos
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$productoId]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

$mensaje = trim($_GET["mensaje"] ?? "");
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
}

function volverASaboresPostre(int $productoId, string $mensaje = ""): void
{
    $url = "sabores_postre.php?producto_id=" . $productoId;

    if ($mensaje !== "") {
        $url .= "&mensaje=" . urlencode($mensaje);
    }

    redireccionar($url);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {
    $nombre = trim($_POST["nombre"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($nombre === "") {
        $error = "Debes escribir el nombre del sabor.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM sabores_postre
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
            LIMIT 1
        ");
        $stmt->execute([$productoId, $nombre]);

        if ($stmt->fetch()) {
            $error = "Ese sabor ya está registrado para este producto.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO sabores_postre
                    (producto_id, nombre, orden, activo)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$productoId, $nombre, $orden, $activo]);

            volverASaboresPostre($productoId, "Sabor agregado correctamente.");
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["editar"])) {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);
    $nombre = trim($_POST["nombre"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));

    if (!$saborId || $nombre === "") {
        $error = "Los datos del sabor no son válidos.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM sabores_postre
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
              AND id <> ?
            LIMIT 1
        ");
        $stmt->execute([$productoId, $nombre, $saborId]);

        if ($stmt->fetch()) {
            $error = "Ese sabor ya está registrado para este producto.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE sabores_postre
                SET nombre = ?, orden = ?
                WHERE id = ?
                  AND producto_id = ?
            ");
            $stmt->execute([$nombre, $orden, $saborId, $productoId]);

            volverASaboresPostre($productoId, "Sabor actualizado correctamente.");
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);

    if ($saborId) {
        $stmt = $pdo->prepare("
            UPDATE sabores_postre
            SET activo = IF(activo = 1, 0, 1)
            WHERE id = ?
              AND producto_id = ?
        ");
        $stmt->execute([$saborId, $productoId]);
    }

    volverASaboresPostre($productoId, "Estado actualizado correctamente.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);

    if ($saborId) {
        $stmt = $pdo->prepare("
            DELETE FROM sabores_postre
            WHERE id = ?
              AND producto_id = ?
        ");
        $stmt->execute([$saborId, $productoId]);
    }

    volverASaboresPostre($productoId, "Sabor eliminado correctamente.");
}

$stmt = $pdo->prepare("
    SELECT id, nombre, orden, activo
    FROM sabores_postre
    WHERE producto_id = ?
    ORDER BY orden ASC, nombre ASC
");
$stmt->execute([$productoId]);
$sabores = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sabores de <?= limpiarTexto($producto["nombre"]) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="productos.php" class="navbar-brand">← Productos</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Sabores de <?= limpiarTexto($producto["nombre"]) ?></h1>
                <p class="text-muted mb-0">Administra los sabores disponibles para este postre.</p>
            </div>
            <a href="productos.php" class="btn btn-secondary align-self-start">Volver a productos</a>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success" role="alert"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <section class="card shadow-sm mb-4">
            <div class="card-header fw-semibold">Agregar sabor</div>
            <div class="card-body">
                <form method="POST" class="row g-3 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                    <div class="col-12 col-md-6">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= count($sabores) + 1 ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                            <label for="activo" class="form-check-label">Activo</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" name="agregar" class="btn btn-warning w-100">Agregar</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card shadow-sm">
            <div class="card-header fw-semibold">Sabores registrados</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Sabor</th>
                                <th style="width: 110px;">Orden</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sabores)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Este producto no tiene sabores
                                        registrados.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($sabores as $sabor): ?>
                                <tr>
                                    <td colspan="2">
                                        <form method="POST" class="row g-2 align-items-center">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <div class="col-sm-8">
                                                <input type="text" name="nombre" class="form-control form-control-sm"
                                                    maxlength="100" value="<?= limpiarTexto($sabor["nombre"]) ?>" required>
                                            </div>
                                            <div class="col-sm-2">
                                                <input type="number" name="orden" class="form-control form-control-sm"
                                                    min="0" value="<?= (int) $sabor["orden"] ?>" aria-label="Orden">
                                            </div>
                                            <div class="col-sm-2">
                                                <button type="submit" name="editar"
                                                    class="btn btn-sm btn-outline-success w-100">Guardar</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ((int) $sabor["activo"] === 1): ?>
                                            <span class="badge text-bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-secondary">Oculto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning"><?= (int) $sabor["activo"] === 1 ? "Ocultar" : "Mostrar" ?></button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar este sabor?')">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

</body>

</html>
