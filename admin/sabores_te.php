<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$productoId = filter_input(INPUT_GET, "producto_id", FILTER_VALIDATE_INT);

if (!$productoId) {
    redireccionar("productos.php");
}

$stmt = $pdo->prepare("
    SELECT p.id, p.nombre, c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$productoId]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

$error = "";
$url = "sabores_te.php?producto_id=" . $productoId;

function sincronizarDisponibilidadTe(PDO $pdo, int $productoId): void
{
    $stmt = $pdo->prepare("
        UPDATE productos
        SET agotado = NOT EXISTS (
            SELECT 1
            FROM sabores_te
            WHERE producto_id = ? AND activo = 1
        )
        WHERE id = ?
    ");
    $stmt->execute([$productoId, $productoId]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    $accion = $_POST["accion"] ?? "";

    if ($accion === "cambiar_estado" && $saborId) {
        $stmt = $pdo->prepare("UPDATE sabores_te SET activo = IF(activo = 1, 0, 1) WHERE id = ? AND producto_id = ?");
        $stmt->execute([$saborId, $productoId]);
        sincronizarDisponibilidadTe($pdo, $productoId);
        redireccionar($url);
    } elseif ($accion === "eliminar" && $saborId) {
        $stmt = $pdo->prepare("DELETE FROM sabores_te WHERE id = ? AND producto_id = ?");
        $stmt->execute([$saborId, $productoId]);
        sincronizarDisponibilidadTe($pdo, $productoId);
        redireccionar($url);
    } elseif ($nombre === "" || $descripcion === "") {
        $error = "Debes escribir el nombre y la descripción del té o infusión.";
    } else {
        $sqlDuplicado = "
            SELECT id FROM sabores_te
            WHERE producto_id = ? AND LOWER(nombre) = LOWER(?)
        ";
        $parametros = [$productoId, $nombre];

        if (isset($_POST["editar"]) && $saborId) {
            $sqlDuplicado .= " AND id <> ?";
            $parametros[] = $saborId;
        }

        $sqlDuplicado .= " LIMIT 1";
        $stmt = $pdo->prepare($sqlDuplicado);
        $stmt->execute($parametros);

        if ($stmt->fetch()) {
            $error = "Ya existe una opción con ese nombre.";
        } elseif (isset($_POST["agregar"])) {
            $stmt = $pdo->prepare("
                INSERT INTO sabores_te (producto_id, nombre, descripcion, orden, activo)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$productoId, $nombre, $descripcion, $orden, $activo]);
            sincronizarDisponibilidadTe($pdo, $productoId);
            redireccionar($url);
        } elseif (isset($_POST["editar"]) && $saborId) {
            $stmt = $pdo->prepare("
                UPDATE sabores_te
                SET nombre = ?, descripcion = ?, orden = ?, activo = ?
                WHERE id = ? AND producto_id = ?
            ");
            $stmt->execute([$nombre, $descripcion, $orden, $activo, $saborId, $productoId]);
            sincronizarDisponibilidadTe($pdo, $productoId);
            redireccionar($url);
        }
    }
}

$stmt = $pdo->prepare("
    SELECT id, nombre, descripcion, orden, activo
    FROM sabores_te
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
    <title>Tés e infusiones</title>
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
        <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Opciones de <?= limpiarTexto($producto["nombre"]) ?></h1>
                <p class="text-muted mb-0">Administra el nombre y la descripción que aparecerán en la carta.</p>
            </div>
            <a href="productos.php" class="btn btn-secondary">Volver</a>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <section class="card shadow-sm mb-4">
            <div class="card-header fw-semibold">Agregar té o infusión</div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                    <div class="col-md-4">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100" required>
                    </div>
                    <div class="col-md-5">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea name="descripcion" id="descripcion" class="form-control" maxlength="500" rows="2" required></textarea>
                    </div>
                    <div class="col-6 col-md-1">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" name="orden" id="orden" class="form-control" min="0" value="<?= count($sabores) + 1 ?>">
                    </div>
                    <div class="col-6 col-md-2 d-flex align-items-center">
                        <div class="form-check mt-3">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                            <label for="activo" class="form-check-label">Visible</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="agregar" class="btn btn-warning">Agregar opción</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="row g-3">
            <?php foreach ($sabores as $sabor): ?>
                <div class="col-lg-6">
                    <div class="card shadow-sm h-100 <?= (int) $sabor["activo"] === 0 ? "opacity-50" : "" ?>">
                        <div class="card-body">
                            <form method="POST" class="row g-2">
                                <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                <div class="col-md-8">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" name="nombre" class="form-control" maxlength="100" value="<?= limpiarTexto($sabor["nombre"]) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Orden</label>
                                    <input type="number" name="orden" class="form-control" min="0" value="<?= (int) $sabor["orden"] ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Descripción</label>
                                    <textarea name="descripcion" class="form-control" maxlength="500" rows="2" required><?= limpiarTexto($sabor["descripcion"]) ?></textarea>
                                </div>
                                <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                                    <div class="form-check me-auto">
                                        <input type="checkbox" name="activo" id="activo_<?= (int) $sabor["id"] ?>" class="form-check-input" <?= (int) $sabor["activo"] === 1 ? "checked" : "" ?>>
                                        <label for="activo_<?= (int) $sabor["id"] ?>" class="form-check-label">Visible</label>
                                    </div>
                                    <button type="submit" name="editar" class="btn btn-sm btn-success">Guardar</button>
                                    <button type="submit" name="accion" value="cambiar_estado" formnovalidate class="btn btn-sm btn-outline-warning"><?= (int) $sabor["activo"] === 1 ? "Ocultar" : "Mostrar" ?></button>
                                    <button type="submit" name="accion" value="eliminar" formnovalidate class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Eliminar esta opción?')">Eliminar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    </main>
</body>
</html>
