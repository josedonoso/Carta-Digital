<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$productoId = filter_input(INPUT_GET, "producto_id", FILTER_VALIDATE_INT);

if (!$productoId) {
    redireccionar("productos.php");
}

$stmt = $pdo->prepare("
    SELECT id, nombre, precio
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

function volverAPrecios(int $productoId, string $mensaje = ""): void
{
    $url = "producto_precios.php?producto_id=" . $productoId;

    if ($mensaje !== "") {
        $url .= "&mensaje=" . urlencode($mensaje);
    }

    redireccionar($url);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {
    $nombre = trim($_POST["nombre"] ?? "");
    $precio = filter_input(INPUT_POST, "precio", FILTER_VALIDATE_INT);
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($nombre === "" || $precio === false || $precio === null || $precio < 0) {
        $error = "Debes escribir un nombre y un precio válido.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM producto_precios
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
            LIMIT 1
        ");
        $stmt->execute([$productoId, $nombre]);

        if ($stmt->fetch()) {
            $error = "Esa variante ya está registrada para este producto.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO producto_precios
                    (producto_id, nombre, precio, orden, activo)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$productoId, $nombre, $precio, $orden, $activo]);

            volverAPrecios($productoId, "Variante agregada correctamente.");
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["editar"])) {
    $precioId = filter_input(INPUT_POST, "precio_id", FILTER_VALIDATE_INT);
    $nombre = trim($_POST["nombre"] ?? "");
    $precio = filter_input(INPUT_POST, "precio", FILTER_VALIDATE_INT);
    $orden = max(0, (int) ($_POST["orden"] ?? 0));

    if (!$precioId || $nombre === "" || $precio === false || $precio === null || $precio < 0) {
        $error = "Los datos de la variante no son válidos.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM producto_precios
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
              AND id <> ?
            LIMIT 1
        ");
        $stmt->execute([$productoId, $nombre, $precioId]);

        if ($stmt->fetch()) {
            $error = "Esa variante ya está registrada para este producto.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE producto_precios
                SET nombre = ?, precio = ?, orden = ?
                WHERE id = ?
                  AND producto_id = ?
            ");
            $stmt->execute([$nombre, $precio, $orden, $precioId, $productoId]);

            volverAPrecios($productoId, "Variante actualizada correctamente.");
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $precioId = filter_input(INPUT_POST, "precio_id", FILTER_VALIDATE_INT);

    if ($precioId) {
        $stmt = $pdo->prepare("
            UPDATE producto_precios
            SET activo = IF(activo = 1, 0, 1)
            WHERE id = ?
              AND producto_id = ?
        ");
        $stmt->execute([$precioId, $productoId]);
    }

    volverAPrecios($productoId, "Estado actualizado correctamente.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $precioId = filter_input(INPUT_POST, "precio_id", FILTER_VALIDATE_INT);

    if ($precioId) {
        $stmt = $pdo->prepare("
            DELETE FROM producto_precios
            WHERE id = ?
              AND producto_id = ?
        ");
        $stmt->execute([$precioId, $productoId]);
    }

    volverAPrecios($productoId, "Variante eliminada correctamente.");
}

$stmt = $pdo->prepare("
    SELECT id, nombre, precio, orden, activo
    FROM producto_precios
    WHERE producto_id = ?
    ORDER BY orden ASC, nombre ASC
");
$stmt->execute([$productoId]);
$variantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Variantes de <?= limpiarTexto($producto["nombre"]) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/producto_precios.css" rel="stylesheet">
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
                <h1 class="h3 mb-1">Variantes de <?= limpiarTexto($producto["nombre"]) ?></h1>
                <p class="text-muted mb-0">Agrega opciones con precios propios. Si no existen variantes, se utilizará el
                    precio principal del producto.</p>
            </div>
            <a href="productos.php" class="btn btn-secondary align-self-start">Volver a productos</a>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success" role="alert"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger" role="alert"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <div class="alert alert-info">
            Precio principal actual:
            <strong><?= (int) $producto["precio"] > 0 ? "$" . number_format((int) $producto["precio"], 0, ",", ".") : "Sin precio principal" ?></strong>
        </div>

        <section class="card shadow-sm mb-4">
            <div class="card-header fw-semibold">Agregar variante</div>
            <div class="card-body">
                <form method="POST" class="row g-3 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                    <div class="col-12 col-md-5">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100"
                            placeholder="Ej.: Simple, Doble, Pollo" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="precio" class="form-label">Precio</label>
                        <input type="number" name="precio" id="precio" class="form-control" min="0" step="1" required>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= count($variantes) + 1 ?>">
                    </div>
                    <div class="col-6 col-md-1">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                            <label for="activo" class="form-check-label">Activa</label>
                        </div>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" name="agregar" class="btn btn-warning w-100">Agregar</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card shadow-sm">
            <div class="card-header fw-semibold">Variantes registradas</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Variante, precio y orden</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($variantes)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Este producto no tiene variantes. Se
                                        mostrará su precio principal.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($variantes as $variante): ?>
                                <tr>
                                    <td>
                                        <form method="POST" class="row g-2 align-items-center">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="precio_id" value="<?= (int) $variante["id"] ?>">
                                            <div class="col-12 col-sm-5">
                                                <input type="text" name="nombre" class="form-control form-control-sm"
                                                    maxlength="100" value="<?= limpiarTexto($variante["nombre"]) ?>"
                                                    required>
                                            </div>
                                            <div class="col-6 col-sm-3">
                                                <input type="number" name="precio" class="form-control form-control-sm"
                                                    min="0" step="1" value="<?= (int) $variante["precio"] ?>"
                                                    aria-label="Precio" required>
                                            </div>
                                            <div class="col-3 col-sm-2">
                                                <input type="number" name="orden" class="form-control form-control-sm"
                                                    min="0" value="<?= (int) $variante["orden"] ?>" aria-label="Orden">
                                            </div>
                                            <div class="col-3 col-sm-2">
                                                <button type="submit" name="editar"
                                                    class="btn btn-sm btn-outline-success w-100">Guardar</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ((int) $variante["activo"] === 1): ?>
                                            <span class="badge text-bg-success">Activa</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-secondary">Oculta</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="precio_id" value="<?= (int) $variante["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                <?= (int) $variante["activo"] === 1 ? "Ocultar" : "Mostrar" ?>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="precio_id" value="<?= (int) $variante["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('¿Eliminar esta variante?')">Eliminar</button>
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
