<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";
require_once "../includes/ajustes.php";

$ajustesCarta = obtenerAjustesCarta($pdo);
$caracteristicasHabilitadas = $ajustesCarta["caracteristicas_habilitadas"];
$alergenosHabilitados = $ajustesCarta["alergenos_habilitados"];

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    redireccionar("productos.php");
}

$mensaje = "";
$error = "";

$stmt = $pdo->prepare("
    SELECT
        p.*,
        c.nombre AS categoria_nombre,
        s.nombre AS subcategoria_nombre
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["guardar_producto"])) {
    exigirCsrf();
    $categoriaId = (int) ($_POST["categoria_id"] ?? 0);
    $subcategoriaId = !empty($_POST["subcategoria_id"])
        ? (int) $_POST["subcategoria_id"]
        : null;
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = max(0, (int) ($_POST["precio"] ?? 0));
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $destacado = isset($_POST["destacado"]) ? 1 : 0;
    $agotado = isset($_POST["agotado"]) ? 1 : 0;
    $activo = isset($_POST["activo"]) ? 1 : 0;
    $etiquetasTexto = implode(",", procesarEtiquetasProducto(
        (array) ($_POST["etiquetas"] ?? []),
        array_filter(explode(",", $producto["etiquetas"] ?? "")),
        $caracteristicasHabilitadas,
        $alergenosHabilitados
    ));

    if ($categoriaId <= 0 || $nombre === "") {
        $error = "Debes completar el nombre y seleccionar una categoría.";
    }

    if ($error === "" && $subcategoriaId !== null) {
        $stmt = $pdo->prepare("
            SELECT id
            FROM subcategorias
            WHERE id = ?
              AND categoria_id = ?
            LIMIT 1
        ");
        $stmt->execute([$subcategoriaId, $categoriaId]);

        if (!$stmt->fetch()) {
            $error = "La subcategoría seleccionada no pertenece a la categoría.";
        }
    }

    $imagenNombre = $producto["imagen"];
    $imagenAnterior = $producto["imagen"];
    $nuevaImagen = null;

    if (
        $error === "" &&
        isset($_FILES["imagen"]) &&
        ($_FILES["imagen"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
    ) {
        try {
            $nuevaImagen = subirImagenProducto($_FILES["imagen"]);

            if ($nuevaImagen) {
                $imagenNombre = $nuevaImagen;
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    if ($error === "" && isset($_POST["eliminar_imagen"])) {
        if ($nuevaImagen !== null) {
            eliminarImagenProducto($nuevaImagen);
            $nuevaImagen = null;
        }

        $imagenNombre = null;
    }

    if ($error === "") {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE productos
                SET categoria_id = ?,
                    subcategoria_id = ?,
                    nombre = ?,
                    descripcion = ?,
                    precio = ?,
                    imagen = ?,
                    orden = ?,
                    destacado = ?,
                    agotado = ?,
                    etiquetas = ?,
                    activo = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $categoriaId,
                $subcategoriaId,
                $nombre,
                $descripcion,
                $precio,
                $imagenNombre,
                $orden,
                $destacado,
                $agotado,
                $etiquetasTexto,
                $activo,
                $id
            ]);

            $pdo->commit();

            if (!empty($imagenAnterior) && $imagenAnterior !== $imagenNombre) {
                eliminarImagenProducto($imagenAnterior);
            }

            $_SESSION["mensaje_productos"] = "Producto actualizado correctamente.";
            redireccionar("productos.php");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($nuevaImagen !== null && $nuevaImagen !== $imagenAnterior) {
                eliminarImagenProducto($nuevaImagen);
            }

            $error = "No se pudo actualizar el producto. Inténtalo nuevamente.";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT id, nombre, tipo, orden
    FROM categorias
    WHERE activo = 1 OR id = ?
    ORDER BY tipo ASC, orden ASC, nombre ASC
");
$stmt->execute([(int) $producto["categoria_id"]]);
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT
        s.id,
        s.categoria_id,
        s.subcategoria_padre_id,
        s.nombre,
        s.orden,
        padre.nombre AS subcategoria_padre
    FROM subcategorias s
    LEFT JOIN subcategorias padre
        ON padre.id = s.subcategoria_padre_id
    WHERE s.activo = 1 OR s.id = ?
    ORDER BY
        s.categoria_id,
        COALESCE(padre.orden, s.orden),
        s.orden,
        s.nombre
");
$stmt->execute([(int) ($producto["subcategoria_id"] ?? 0)]);
$subcategorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM producto_precios WHERE producto_id = ?) AS variantes,
        (SELECT COUNT(*) FROM sabores_helado WHERE producto_id = ?) AS sabores_helado,
        (SELECT COUNT(*) FROM sabores_cappuccino WHERE producto_id = ?) AS sabores_cappuccino,
        (SELECT COUNT(*) FROM sabores_jugo WHERE producto_id = ?) AS sabores_jugo,
        (SELECT COUNT(*) FROM sabores_limonada WHERE producto_id = ?) AS sabores_limonada,
        (SELECT COUNT(*) FROM sabores_bebida WHERE producto_id = ?) AS sabores_bebida,
        (SELECT COUNT(*) FROM sabores_postre WHERE producto_id = ?) AS sabores_postre,
        (SELECT COUNT(*) FROM sabores_te WHERE producto_id = ?) AS sabores_te,
        (
            (SELECT COUNT(*) FROM cepas_vino WHERE producto_id = ?)
            +
            (SELECT COUNT(*) FROM sabores_licor WHERE producto_id = ?)
        ) AS sabores_genericos
");
$stmt->execute([$id, $id, $id, $id, $id, $id, $id, $id, $id, $id]);
$opciones = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar producto</title>
        <link rel="icon" href="../logo.png" type="image/png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/productos.css" rel="stylesheet">
    <script src="../assets/js/editar_productos.js?v=<?= filemtime(__DIR__ . "/../assets/js/editar_productos.js") ?>" defer></script>
    <script src="../assets/js/producto_preview.js" defer></script>
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/editar_productos.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="productos.php" class="navbar-brand">← Productos</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Editar producto</h1>
                <p class="text-muted mb-0">Modifica la clasificación y los datos del producto.</p>
            </div>
            <a href="productos.php" class="btn btn-secondary align-self-start">Volver</a>
        </div>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success"><?= limpiarTexto($mensaje) ?></div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger"><?= limpiarTexto($error) ?></div>
        <?php endif; ?>

        <section class="card shadow-sm mb-4">
            <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                    <div class="col-md-6">
                        <label for="categoria_id" class="form-label">Categoría</label>
                        <select name="categoria_id" id="categoria_id" class="form-select" required>
                            <option value="">Seleccione una categoría</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= (int) $categoria["id"] ?>"
                                    <?= (int) $producto["categoria_id"] === (int) $categoria["id"] ? "selected" : "" ?>>
                                    <?= $categoria["tipo"] === "cafeteria" ? "Cafetería" : "Restaurante" ?>
                                    — <?= limpiarTexto($categoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="subcategoria_id" class="form-label">Subcategoría</label>
                        <select name="subcategoria_id" id="subcategoria_id" class="form-select"
                            data-seleccionada="<?= (int) ($producto["subcategoria_id"] ?? 0) ?>">
                            <option value="">Sin subcategoría</option>
                            <?php foreach ($subcategorias as $subcategoria): ?>
                                <option value="<?= (int) $subcategoria["id"] ?>"
                                    data-categoria="<?= (int) $subcategoria["categoria_id"] ?>"
                                    <?= (int) ($producto["subcategoria_id"] ?? 0) === (int) $subcategoria["id"] ? "selected" : "" ?>>
                                    <?php if (!empty($subcategoria["subcategoria_padre"])): ?>
                                        <?= limpiarTexto($subcategoria["subcategoria_padre"]) ?> →
                                    <?php endif; ?>
                                    <?= limpiarTexto($subcategoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Selecciona la clasificación más específica.</div>
                    </div>

                    <div class="col-md-8">
                        <label for="nombre" class="form-label">Nombre del producto</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="150"
                            value="<?= limpiarTexto($producto["nombre"]) ?>" required>
                    </div>

                    <div class="col-md-2">
                        <label for="precio" class="form-label">Precio principal</label>
                        <input type="number" name="precio" id="precio" class="form-control" min="0"
                            value="<?= (int) $producto["precio"] ?>">
                    </div>

                    <div class="col-md-2">
                        <label for="orden" class="form-label">Orden</label>
                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= (int) $producto["orden"] ?>">
                    </div>

                    <div class="col-12">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea name="descripcion" id="descripcion" class="form-control"
                            rows="3"><?= limpiarTexto($producto["descripcion"] ?? "") ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="imagen" class="form-label">Cambiar imagen</label>
                        <input type="file" name="imagen" id="imagen" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">Si no seleccionas una imagen, se conserva la actual.</div>
                        <div id="imagen-error" class="invalid-feedback d-block" aria-live="polite"></div>
                    </div>

                    <div class="col-md-6">
                        <?php if (!empty($producto["imagen"])): ?>
                            <label class="form-label d-block">Imagen actual</label>
                            <img src="../uploads/productos/<?= limpiarTexto($producto["imagen"]) ?>"
                                alt="<?= limpiarTexto($producto["nombre"]) ?>" id="imagen-preview"
                                class="producto-imagen-preview mb-2">
                            <div class="form-check">
                                <input type="checkbox" name="eliminar_imagen" id="eliminar_imagen" class="form-check-input">
                                <label for="eliminar_imagen" class="form-check-label">Eliminar imagen actual</label>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-2" id="sin-imagen">Este producto no tiene imagen.</p>
                            <img src="" alt="Vista previa de la nueva imagen" id="imagen-preview"
                                class="producto-imagen-preview mb-2 d-none">
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" name="destacado" id="destacado" class="form-check-input"
                                <?= (int) $producto["destacado"] === 1 ? "checked" : "" ?>>
                            <label for="destacado" class="form-check-label">Producto destacado</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" name="agotado" id="agotado" class="form-check-input"
                                <?= (int) $producto["agotado"] === 1 ? "checked" : "" ?>>
                            <label for="agotado" class="form-check-label">Producto agotado</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input"
                                <?= (int) $producto["activo"] === 1 ? "checked" : "" ?>>
                            <label for="activo" class="form-check-label">Producto visible</label>
                        </div>
                    </div>

                    <?php $etiquetasActuales = array_filter(explode(",", $producto["etiquetas"] ?? "")); ?>
                    <?php if ($caracteristicasHabilitadas): ?>
                        <div class="col-12">
                            <label class="form-label d-block">Características</label>
                            <div class="etiquetas-selector">
                                <?php foreach (["vegetariano" => "Vegetariano", "vegano" => "Vegano", "sin-gluten" => "Sin gluten", "picante" => "Picante"] as $valor => $texto): ?>
                                    <label><input type="checkbox" name="etiquetas[]" value="<?= $valor ?>"
                                        <?= in_array($valor, $etiquetasActuales, true) ? "checked" : "" ?>> <?= $texto ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($alergenosHabilitados): ?>
                        <div class="col-12">
                            <label class="form-label d-block">Alérgenos</label>
                            <div class="etiquetas-selector">
                                <?php foreach ([
                                    "alergeno-gluten" => "Cereales con gluten",
                                    "alergeno-leche" => "Leche y productos lácteos",
                                    "alergeno-huevo" => "Huevos",
                                    "alergeno-soya" => "Soya",
                                    "alergeno-mani" => "Maní",
                                    "alergeno-frutos-secos" => "Nueces y frutos secos",
                                    "alergeno-pescado" => "Pescados",
                                    "alergeno-mariscos" => "Crustáceos y mariscos",
                                    "alergeno-sulfitos" => "Sulfitos"
                                ] as $valor => $texto): ?>
                                    <label><input type="checkbox" name="etiquetas[]" value="<?= $valor ?>"
                                        <?= in_array($valor, $etiquetasActuales, true) ? "checked" : "" ?>> <?= $texto ?></label>
                                <?php endforeach; ?>
                            </div>
                            <div class="form-text">Seleccione todos los alérgenos que contiene el producto.</div>
                        </div>
                    <?php endif; ?>

                    <div class="col-12 text-end acciones-finales">
                        <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="button" class="btn btn-outline-secondary" id="vista-previa-producto">Vista previa</button>
                        <button type="submit" name="guardar_producto" class="btn btn-success">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card shadow-sm">
            <div class="card-header fw-semibold">Opciones asociadas</div>
            <div class="card-body">
                <p class="text-muted">Las variantes y los sabores se administran en módulos separados.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="producto_precios.php?producto_id=<?= $id ?>" class="btn btn-outline-dark">
                        Variantes <span class="badge text-bg-dark"><?= (int) $opciones["variantes"] ?></span>
                    </a>

                    <?php if ($producto["nombre"] === "Té e infusión"): ?>
                        <a href="sabores_te.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            Tés disponibles <span class="badge text-bg-info"><?= (int) $opciones["sabores_te"] ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if ((int) $opciones["sabores_cappuccino"] > 0): ?>
                        <a href="sabores_cappuccino.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            Sabores de cappuccino <span
                                class="badge text-bg-info"><?= (int) $opciones["sabores_cappuccino"] ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if (
                        mb_strtolower(trim((string) $producto["categoria_nombre"]), "UTF-8") === "helados artesanales"
                        || mb_strtolower(trim((string) ($producto["subcategoria_nombre"] ?? "")), "UTF-8") === "helados artesanales"
                        || (int) $opciones["sabores_helado"] > 0
                    ): ?>
                        <a href="sabores_helado.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            Sabores de helado <span
                                class="badge text-bg-info"><?= (int) $opciones["sabores_helado"] ?></span>
                        </a>
                    <?php endif; ?>

                    <?php
                    $cantidadSaboresBebidas =
                        (int) $opciones["sabores_jugo"]
                        + (int) $opciones["sabores_limonada"]
                        + (int) $opciones["sabores_bebida"];

                    $esProductoJugo = str_starts_with(
                        mb_strtolower(trim((string) $producto["nombre"]), "UTF-8"),
                        "jugo"
                    );
                    ?>

                    <?php if ($esProductoJugo || $cantidadSaboresBebidas > 0): ?>
                        <a href="sabores_jugo.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            Sabores o variedades <span
                                class="badge text-bg-info"><?= $cantidadSaboresBebidas ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if ((int) $opciones["sabores_postre"] > 0): ?>
                        <a href="sabores_postre.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            Sabores de postre <span
                                class="badge text-bg-info"><?= (int) $opciones["sabores_postre"] ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if (
                        stripos($producto["categoria_nombre"] ?? "", "vino") !== false
                        || (
                            mb_strtolower(trim($producto["categoria_nombre"] ?? ""), "UTF-8") === "licores"
                            && in_array(
                                mb_strtolower(trim($producto["subcategoria_nombre"] ?? ""), "UTF-8"),
                                ["espumante", "espumantes"],
                                true
                            )
                        )
                        || (
                            mb_strtolower(trim($producto["categoria_nombre"] ?? ""), "UTF-8") === "licores"
                            && mb_strtolower(trim($producto["subcategoria_nombre"] ?? ""), "UTF-8") === "nacionales"
                        )
                        || str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "shot")
                        || stripos($producto["nombre"], "mojito") !== false
                        || str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "pisco")
                        || (int) $opciones["sabores_genericos"] > 0
                    ): ?>
                        <a href="producto_sabores.php?producto_id=<?= $id ?>" class="btn btn-outline-info">
                            <?= stripos($producto["categoria_nombre"] ?? "", "vino") !== false
                                ? "Cepas"
                                : (in_array(
                                    mb_strtolower(trim($producto["subcategoria_nombre"] ?? ""), "UTF-8"),
                                    ["espumante", "espumantes"],
                                    true
                                )
                                    ? "Cepas o variedades"
                                    : (str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "shot")
                                    ? "Variedades de licores"
                                    : "Sabores")) ?>
                            <span class="badge text-bg-info"><?= (int) $opciones["sabores_genericos"] ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

</body>

</html>
