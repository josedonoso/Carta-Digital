<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$productoId = filter_input(INPUT_GET, "producto_id", FILTER_VALIDATE_INT);

if (!$productoId) {
    redireccionar("productos.php");
}

$error = "";
$mensaje = trim($_GET["mensaje"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
}

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.nombre,
        c.nombre AS categoria,
        c.tipo,
        s.nombre AS subcategoria
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
    WHERE p.id = ?
      AND (
          LOWER(TRIM(c.nombre)) = 'helados artesanales'
          OR LOWER(TRIM(COALESCE(s.nombre, ''))) = 'helados artesanales'
          OR EXISTS (
              SELECT 1
              FROM sabores_helado sh
              WHERE sh.producto_id = p.id
          )
      )
    LIMIT 1
");
$stmt->execute([$productoId]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

/* Todos estos productos compartirán disponibilidad y nombres de sabores. */
$stmt = $pdo->query("
    SELECT p.id, p.nombre
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
    WHERE LOWER(TRIM(c.nombre)) = 'helados artesanales'
       OR LOWER(TRIM(COALESCE(s.nombre, ''))) = 'helados artesanales'
       OR EXISTS (
           SELECT 1
           FROM sabores_helado sh
           WHERE sh.producto_id = p.id
       )
    ORDER BY p.orden, p.nombre
");
$productosHelado = $stmt->fetchAll(PDO::FETCH_ASSOC);
$productosHeladoIds = array_map(
    static fn(array $fila): int => (int) $fila["id"],
    $productosHelado
);

function volverASaboresHelado(int $productoId, string $mensaje = ""): void
{
    $url = "sabores_helado.php?producto_id=" . $productoId;

    if ($mensaje !== "") {
        $url .= "&mensaje=" . urlencode($mensaje);
    }

    redireccionar($url);
}

function cargarSaborHelado(PDO $pdo, int $saborId, int $productoId): ?array
{
    $stmt = $pdo->prepare("
        SELECT id, nombre, orden, activo
        FROM sabores_helado
        WHERE id = ? AND producto_id = ?
        LIMIT 1
    ");
    $stmt->execute([$saborId, $productoId]);
    $sabor = $stmt->fetch(PDO::FETCH_ASSOC);

    return $sabor ?: null;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {
    $nombre = trim($_POST["nombre"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($nombre === "") {
        $error = "Debes escribir el nombre del sabor.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO sabores_helado
                    (producto_id, nombre, orden, activo)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    orden = VALUES(orden),
                    activo = VALUES(activo)
            ");

            foreach ($productosHeladoIds as $idHelado) {
                $stmt->execute([$idHelado, $nombre, $orden, $activo]);
            }

            $pdo->commit();
            volverASaboresHelado($productoId, "Sabor agregado y sincronizado.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "No se pudo sincronizar el sabor.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["editar"])) {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);
    $nombreNuevo = trim($_POST["nombre_editar"] ?? "");
    $orden = max(0, (int) ($_POST["orden_editar"] ?? 0));
    $activo = isset($_POST["activo_editar"]) ? 1 : 0;
    $saborActual = $saborId
        ? cargarSaborHelado($pdo, $saborId, $productoId)
        : null;

    if (!$saborActual || $nombreNuevo === "") {
        $error = "Debes completar correctamente los datos del sabor.";
    } else {
        $nombreAnterior = $saborActual["nombre"];

        if (strcasecmp($nombreNuevo, $nombreAnterior) !== 0) {
            $marcas = implode(",", array_fill(0, count($productosHeladoIds), "?"));
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM sabores_helado
                WHERE producto_id IN ($marcas)
                  AND LOWER(nombre) = LOWER(?)
            ");
            $stmt->execute([...$productosHeladoIds, $nombreNuevo]);

            if ((int) $stmt->fetchColumn() > 0) {
                $error = "Ya existe otro sabor con ese nombre.";
            }
        }

        if ($error === "") {
            try {
                $pdo->beginTransaction();

                $marcas = implode(",", array_fill(0, count($productosHeladoIds), "?"));
                $stmt = $pdo->prepare("
                    UPDATE sabores_helado
                    SET nombre = ?, orden = ?, activo = ?
                    WHERE producto_id IN ($marcas)
                      AND LOWER(nombre) = LOWER(?)
                ");
                $stmt->execute([
                    $nombreNuevo,
                    $orden,
                    $activo,
                    ...$productosHeladoIds,
                    $nombreAnterior
                ]);

                $pdo->commit();
                volverASaboresHelado($productoId, "Sabor actualizado en todos los helados.");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = "No se pudo actualizar el sabor en todos los helados.";
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);
    $sabor = $saborId
        ? cargarSaborHelado($pdo, $saborId, $productoId)
        : null;

    if ($sabor) {
        $nuevoEstado = (int) $sabor["activo"] === 1 ? 0 : 1;
        $marcas = implode(",", array_fill(0, count($productosHeladoIds), "?"));
        $stmt = $pdo->prepare("
            UPDATE sabores_helado
            SET activo = ?
            WHERE producto_id IN ($marcas)
              AND LOWER(nombre) = LOWER(?)
        ");
        $stmt->execute([
            $nuevoEstado,
            ...$productosHeladoIds,
            $sabor["nombre"]
        ]);
    }

    volverASaboresHelado($productoId, "Disponibilidad sincronizada.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);
    $sabor = $saborId
        ? cargarSaborHelado($pdo, $saborId, $productoId)
        : null;

    if ($sabor) {
        $marcas = implode(",", array_fill(0, count($productosHeladoIds), "?"));
        $stmt = $pdo->prepare("
            DELETE FROM sabores_helado
            WHERE producto_id IN ($marcas)
              AND LOWER(nombre) = LOWER(?)
        ");
        $stmt->execute([...$productosHeladoIds, $sabor["nombre"]]);
    }

    volverASaboresHelado($productoId, "Sabor eliminado de todos los helados.");
}

$stmt = $pdo->prepare("
    SELECT id, nombre, orden, activo
    FROM sabores_helado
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
    <title>Sabores de Helado</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sabor-item {
            padding: 12px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
        }

        .sabor-inactivo {
            opacity: .55;
        }

        .acciones-sabor {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
    </style>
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Sabores de <?= limpiarTexto($producto["nombre"]) ?></h1>
                <p class="text-muted mb-1">
                    <?= limpiarTexto($producto["categoria"]) ?>
                    <?php if (!empty($producto["subcategoria"])): ?>
                        → <?= limpiarTexto($producto["subcategoria"]) ?>
                    <?php endif; ?>
                </p>
                <p class="text-info mb-0">
                    Los cambios se aplican automáticamente a
                    <?= count($productosHelado) ?> productos de helado.
                </p>
            </div>
            <a href="productos.php" class="btn btn-secondary align-self-start">Volver</a>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <div class="alert alert-info">
            <strong>Productos sincronizados:</strong>
            <?= limpiarTexto(implode(", ", array_column($productosHelado, "nombre"))) ?>.
        </div>

        <section class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 mb-3">Agregar sabor</h2>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                    <div class="col-md-7">
                        <label for="nombre" class="form-label">Nombre del sabor</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100"
                            placeholder="Ej.: Chocolate" required>
                    </div>
                    <div class="col-md-3">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= count($sabores) + 1 ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>
                            <label for="activo" class="form-check-label">Activo</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="agregar" class="btn btn-warning">Agregar a todos</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Sabores registrados</h2>
                    <span class="badge bg-dark"><?= count($sabores) ?></span>
                </div>

                <?php if (empty($sabores)): ?>
                    <div class="alert alert-light border mb-0">Todavía no hay sabores registrados.</div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($sabores as $sabor): ?>
                            <div class="col-md-6">
                                <div class="sabor-item <?= (int) $sabor["activo"] === 0 ? "sabor-inactivo" : "" ?>">
                                    <form method="POST" class="row g-2">
                                        <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                        <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                        <div class="col-md-6">
                                            <label class="form-label">Sabor</label>
                                            <input type="text" name="nombre_editar" class="form-control" maxlength="100"
                                                value="<?= limpiarTexto($sabor["nombre"]) ?>" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Orden</label>
                                            <input type="number" name="orden_editar" class="form-control" min="0"
                                                value="<?= (int) $sabor["orden"] ?>">
                                        </div>
                                        <div class="col-md-3 d-flex align-items-end">
                                            <div class="form-check mb-2">
                                                <input type="checkbox" name="activo_editar"
                                                    id="activo_<?= (int) $sabor["id"] ?>" class="form-check-input"
                                                    <?= (int) $sabor["activo"] === 1 ? "checked" : "" ?>>
                                                <label for="activo_<?= (int) $sabor["id"] ?>"
                                                    class="form-check-label">Activo</label>
                                            </div>
                                        </div>
                                        <div class="col-12 acciones-sabor">
                                            <button type="submit" name="editar" class="btn btn-sm btn-success">Guardar en
                                                todos</button>
                                            <button type="submit" name="accion" value="cambiar_estado" formnovalidate
                                                class="btn btn-sm btn-outline-warning">
                                                <?= (int) $sabor["activo"] === 1 ? "Ocultar en todos" : "Mostrar en todos" ?>
                                            </button>
                                            <button type="submit" name="accion" value="eliminar" formnovalidate
                                                class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('¿Eliminar este sabor de todos los helados?')">Eliminar de todos</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

</body>

</html>
