<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$productoId = filter_input(
    INPUT_GET,
    "producto_id",
    FILTER_VALIDATE_INT
);

if (!$productoId) {
    redireccionar("productos.php");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
}

/* ==========================================
   CARGAR PRODUCTO
========================================== */

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.nombre,
        c.nombre AS categoria,
        s.nombre AS subcategoria
    FROM productos p
    INNER JOIN categorias c
        ON c.id = p.categoria_id
    LEFT JOIN subcategorias s
        ON s.id = p.subcategoria_id
    WHERE p.id = ?
    LIMIT 1
");

$stmt->execute([$productoId]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

/*
 * Cada familia de productos conserva sus opciones en una tabla independiente.
 * El nombre de la tabla nunca proviene directamente de la petición: se escoge
 * únicamente entre estas tres opciones conocidas.
 */
$nombreProductoNormalizado = mb_strtolower(
    trim((string) $producto["nombre"]),
    "UTF-8"
);

if (str_contains($nombreProductoNormalizado, "limonada")) {
    $tablaSabores = "sabores_limonada";
    $tituloSabores = "Sabores de limonada";
} elseif (str_starts_with($nombreProductoNormalizado, "bebida")) {
    $tablaSabores = "sabores_bebida";
    $tituloSabores = "Variedades de bebida";
} else {
    $tablaSabores = "sabores_jugo";
    $tituloSabores = "Sabores de jugo";
}

/* ==========================================
   AGREGAR SABOR
========================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["agregar"])
) {
    $nombre = trim($_POST["nombre"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($nombre === "") {
        $error = "Debes escribir el nombre del sabor.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM {$tablaSabores}
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
            LIMIT 1
        ");

        $stmt->execute([
            $productoId,
            $nombre
        ]);

        if ($stmt->fetch()) {
            $error = "Ese sabor ya está registrado para este producto.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO {$tablaSabores} (
                    producto_id,
                    nombre,
                    orden,
                    activo
                ) VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $productoId,
                $nombre,
                $orden,
                $activo
            ]);

            redireccionar(
                "sabores_jugo.php?producto_id=" . $productoId
            );
        }
    }
}

/* ==========================================
   EDITAR SABOR
========================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["editar"])
) {
    $saborId = filter_input(
        INPUT_POST,
        "sabor_id",
        FILTER_VALIDATE_INT
    );

    $nombre = trim($_POST["nombre_editar"] ?? "");
    $orden = max(0, (int) ($_POST["orden_editar"] ?? 0));
    $activo = isset($_POST["activo_editar"]) ? 1 : 0;

    if (!$saborId || $nombre === "") {
        $error = "Debes completar correctamente los datos del sabor.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM {$tablaSabores}
            WHERE producto_id = ?
              AND LOWER(nombre) = LOWER(?)
              AND id <> ?
            LIMIT 1
        ");

        $stmt->execute([
            $productoId,
            $nombre,
            $saborId
        ]);

        if ($stmt->fetch()) {
            $error = "Ya existe otro sabor con ese nombre.";
        } else {
            $stmt = $pdo->prepare("
                UPDATE {$tablaSabores}
                SET
                    nombre = ?,
                    orden = ?,
                    activo = ?
                WHERE id = ?
                  AND producto_id = ?
            ");

            $stmt->execute([
                $nombre,
                $orden,
                $activo,
                $saborId,
                $productoId
            ]);

            redireccionar(
                "sabores_jugo.php?producto_id=" . $productoId
            );
        }
    }
}

/* ==========================================
   ACTIVAR / OCULTAR
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $saborId = filter_input(
        INPUT_POST,
        "sabor_id",
        FILTER_VALIDATE_INT
    );

    if ($saborId) {
        $stmt = $pdo->prepare("
            UPDATE {$tablaSabores}
            SET activo = IF(activo = 1, 0, 1)
            WHERE id = ?
              AND producto_id = ?
        ");

        $stmt->execute([
            $saborId,
            $productoId
        ]);
    }

    redireccionar(
        "sabores_jugo.php?producto_id=" . $productoId
    );
}

/* ==========================================
   ELIMINAR
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $saborId = filter_input(
        INPUT_POST,
        "sabor_id",
        FILTER_VALIDATE_INT
    );

    if ($saborId) {
        $stmt = $pdo->prepare("
            DELETE FROM {$tablaSabores}
            WHERE id = ?
              AND producto_id = ?
        ");

        $stmt->execute([
            $saborId,
            $productoId
        ]);
    }

    redireccionar(
        "sabores_jugo.php?producto_id=" . $productoId
    );
}

/* ==========================================
   CARGAR SABORES
========================================== */

$stmt = $pdo->prepare("
    SELECT
        id,
        nombre,
        orden,
        activo
    FROM {$tablaSabores}
    WHERE producto_id = ?
    ORDER BY
        orden ASC,
        nombre ASC
");

$stmt->execute([$productoId]);
$sabores = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= limpiarTexto($tituloSabores) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .sabor-item {
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 12px;
            background: #fff;
        }

        .sabor-inactivo {
            opacity: 0.55;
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

            <a href="productos.php" class="navbar-brand">
                ← Productos
            </a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>

        </div>
    </nav>

    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h1 class="h3 mb-1">
                    <?= limpiarTexto($tituloSabores) ?>:
                    <?= limpiarTexto($producto["nombre"]) ?>
                </h1>

                <p class="text-muted mb-0">
                    <?= limpiarTexto($producto["categoria"]) ?>

                    <?php if (!empty($producto["subcategoria"])): ?>
                        →
                        <?= limpiarTexto($producto["subcategoria"]) ?>
                    <?php endif; ?>
                </p>
            </div>

            <a href="productos.php" class="btn btn-secondary">
                Volver
            </a>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?= limpiarTexto($error) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h2 class="h5 mb-3">
                    Agregar sabor
                </h2>

                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="col-md-7">
                        <label for="nombre" class="form-label">
                            Nombre del sabor
                        </label>

                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100"
                            placeholder="Ej.: Mango, Menta, Coca-Cola" required>
                    </div>

                    <div class="col-md-3">
                        <label for="orden" class="form-label">
                            Orden
                        </label>

                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= count($sabores) + 1 ?>">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>

                            <label for="activo" class="form-check-label">
                                Activo
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" name="agregar" class="btn btn-warning">
                            Agregar sabor
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">
                        Sabores registrados
                    </h2>

                    <span class="badge bg-dark">
                        <?= count($sabores) ?>
                    </span>
                </div>

                <?php if (empty($sabores)): ?>

                    <div class="alert alert-light border mb-0">
                        Este producto todavía no tiene sabores registrados.
                    </div>

                <?php else: ?>

                    <div class="row g-3">

                        <?php foreach ($sabores as $sabor): ?>

                            <div class="col-md-6">

                                <div class="sabor-item <?= (int) $sabor["activo"] === 0
                                                            ? "sabor-inactivo"
                                                            : ""
                                                        ?>">

                                    <form method="POST" class="row g-2">
                                        <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                                        <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">

                                        <div class="col-md-6">
                                            <label class="form-label">
                                                Sabor
                                            </label>

                                            <input type="text" name="nombre_editar" class="form-control" maxlength="100"
                                                value="<?= limpiarTexto($sabor["nombre"]) ?>" required>
                                        </div>

                                        <div class="col-md-3">
                                            <label class="form-label">
                                                Orden
                                            </label>

                                            <input type="number" name="orden_editar" class="form-control" min="0"
                                                value="<?= (int) $sabor["orden"] ?>">
                                        </div>

                                        <div class="col-md-3 d-flex align-items-end">
                                            <div class="form-check mb-2">
                                                <input type="checkbox" name="activo_editar"
                                                    id="activo_<?= (int) $sabor["id"] ?>" class="form-check-input" <?= (int) $sabor["activo"] === 1
                                                                                                                        ? "checked"
                                                                                                                        : ""
                                                                                                                    ?>>

                                                <label for="activo_<?= (int) $sabor["id"] ?>" class="form-check-label">
                                                    Activo
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-12 acciones-sabor">

                                            <button type="submit" name="editar" class="btn btn-sm btn-success">
                                                Guardar
                                            </button>

                                            <button type="submit" name="accion" value="cambiar_estado" formnovalidate class="btn btn-sm btn-outline-warning">
                                                <?= (int) $sabor["activo"] === 1
                                                    ? "Ocultar"
                                                    : "Mostrar"
                                                ?>
                                            </button>

                                            <button type="submit" name="accion" value="eliminar" formnovalidate class="btn btn-sm btn-outline-danger"
                                                onclick="return confirm('¿Seguro que deseas eliminar este sabor?')">
                                                Eliminar
                                            </button>

                                        </div>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    </div>

</body>

</html>
