<?php
require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";
require_once "../includes/ajustes.php";

$mensaje = $_SESSION["mensaje_productos"] ?? "";
unset($_SESSION["mensaje_productos"]);
$ajustesCarta = obtenerAjustesCarta($pdo);
$caracteristicasHabilitadas = $ajustesCarta["caracteristicas_habilitadas"];
$alergenosHabilitados = $ajustesCarta["alergenos_habilitados"];

/* ==========================================
   AGREGAR PRODUCTO
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["agregar"])) {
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
    $etiquetasTexto = implode(",", procesarEtiquetasProducto(
        (array) ($_POST["etiquetas"] ?? []),
        [],
        $caracteristicasHabilitadas,
        $alergenosHabilitados
    ));

    if ($categoriaId <= 0 || $nombre === "") {
        $mensaje = "Debes completar el nombre y seleccionar una categoría.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM categorias WHERE id = ? LIMIT 1");
        $stmt->execute([$categoriaId]);

        if (!$stmt->fetch()) {
            $mensaje = "La categoría seleccionada no existe.";
        }

        /*
         * Si se seleccionó una subcategoría, se comprueba que
         * realmente pertenezca a la categoría principal.
         */
        if ($mensaje === "" && $subcategoriaId !== null) {

            $stmt = $pdo->prepare("
                SELECT id
                FROM subcategorias
                WHERE id = ?
                  AND categoria_id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $subcategoriaId,
                $categoriaId
            ]);

            if (!$stmt->fetch()) {
                $mensaje = "La subcategoría no pertenece a la categoría seleccionada.";
            }
        }

        if ($mensaje === "") {
            $imagenNombre = null;

            try {
                $imagenNombre = subirImagenProducto($_FILES["imagen"] ?? []);
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    INSERT INTO productos (
                        categoria_id,
                        subcategoria_id,
                        nombre,
                        descripcion,
                        precio,
                        imagen,
                        orden,
                        destacado,
                        agotado,
                        etiquetas,
                        activo
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
                    )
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
                    $etiquetasTexto
                ]);

                $pdo->commit();

                $_SESSION["mensaje_productos"] = "Producto agregado correctamente.";
                redireccionar("productos.php");
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                eliminarImagenProducto($imagenNombre);
                $mensaje = $e instanceof RuntimeException && !$e instanceof PDOException
                    ? $e->getMessage()
                    : "No se pudo guardar el producto. Inténtalo nuevamente.";
            }
        }
    }
}

/* ==========================================
   ACTIVAR / OCULTAR PRODUCTO
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    exigirCsrf();
    $id = (int) ($_POST["producto_id"] ?? 0);

    $stmt = $pdo->prepare("
        UPDATE productos
        SET activo = IF(activo = 1, 0, 1)
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    if (($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "XMLHttpRequest") {
        $stmt = $pdo->prepare("SELECT activo FROM productos WHERE id = ?");
        $stmt->execute([$id]);
        $activo = (int) $stmt->fetchColumn();

        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["ok" => true, "activo" => $activo]);
        exit;
    }

    redireccionar("productos.php#producto-" . $id);
}

/* ==========================================
   CAMBIAR AGOTADO
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_agotado") {
    exigirCsrf();
    $id = (int) ($_POST["producto_id"] ?? 0);

    $stmt = $pdo->prepare("
        UPDATE productos
        SET agotado = IF(agotado = 1, 0, 1)
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    redireccionar("productos.php");
}

/* ==========================================
   ELIMINAR PRODUCTO
========================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    exigirCsrf();
    $id = (int) ($_POST["producto_id"] ?? 0);
    $imagenNombre = null;
    $eliminarArchivo = false;

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT imagen FROM productos WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $imagenNombre = $stmt->fetchColumn() ?: null;

        if ($imagenNombre !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM productos WHERE imagen = ? AND id <> ?");
            $stmt->execute([$imagenNombre, $id]);
            $eliminarArchivo = (int) $stmt->fetchColumn() === 0;
        }

        $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();

        if ($eliminarArchivo && !eliminarImagenProducto($imagenNombre)) {
            $_SESSION["mensaje_productos"] = "Producto eliminado, pero no se pudo borrar su imagen del servidor.";
        } else {
            $_SESSION["mensaje_productos"] = "Producto eliminado correctamente.";
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION["mensaje_productos"] = "No se pudo eliminar el producto.";
    }

    redireccionar("productos.php");
}

/* ==========================================
   CARGAR CATEGORÍAS
========================================== */
$categorias = $pdo->query("
    SELECT *
    FROM categorias
    WHERE activo = 1
    ORDER BY tipo ASC, orden ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================
   CARGAR SUB-CATEGORÍAS
========================================== */

$subcategorias = $pdo->query("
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
    WHERE s.activo = 1
    ORDER BY
        s.categoria_id,
        COALESCE(padre.orden, s.orden),
        s.orden,
        s.nombre
")->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================
   CARGAR PRODUCTOS
========================================== */
$productos = $pdo->query(
    "
    SELECT
        p.*,
        c.nombre AS categoria,
        c.tipo,
        s.nombre AS subcategoria,
        s.subcategoria_padre_id,
        padre.nombre AS subcategoria_padre,

        (
            SELECT COUNT(*)
            FROM producto_precios pp
            WHERE pp.producto_id = p.id
        ) AS cantidad_variantes,

        (
            SELECT COUNT(*)
            FROM sabores_helado sh
            WHERE sh.producto_id = p.id
        ) AS cantidad_sabores_helado,

        (
            SELECT COUNT(*)
            FROM sabores_cappuccino sc
            WHERE sc.producto_id = p.id
        ) AS cantidad_sabores_cappuccino,

        (
            SELECT COUNT(*)
            FROM sabores_jugo sj
            WHERE sj.producto_id = p.id
        ) AS cantidad_sabores_jugo,

        (
            SELECT COUNT(*)
            FROM sabores_limonada slm
            WHERE slm.producto_id = p.id
        ) AS cantidad_sabores_limonada,

        (
            SELECT COUNT(*)
            FROM sabores_bebida sb
            WHERE sb.producto_id = p.id
        ) AS cantidad_sabores_bebida,

        (
            SELECT COUNT(*)
            FROM sabores_postre sp
            WHERE sp.producto_id = p.id
        ) AS cantidad_sabores_postre,

        (
            SELECT COUNT(*)
            FROM sabores_te st
            WHERE st.producto_id = p.id
        ) AS cantidad_sabores_te,

        (
            (SELECT COUNT(*) FROM cepas_vino cv WHERE cv.producto_id = p.id)
            +
            (SELECT COUNT(*) FROM sabores_licor sl WHERE sl.producto_id = p.id)
        ) AS cantidad_sabores_genericos

    FROM productos p

    INNER JOIN categorias c
        ON c.id = p.categoria_id

    LEFT JOIN subcategorias s
        ON s.id = p.subcategoria_id

    LEFT JOIN subcategorias padre
        ON padre.id = s.subcategoria_padre_id

    ORDER BY
        c.tipo ASC,
        c.orden ASC,
        COALESCE(padre.orden, s.orden, 0) ASC,
        COALESCE(s.orden, 0) ASC,
        CASE WHEN c.nombre = 'Licores' THEN p.nombre ELSE NULL END ASC,
        p.orden ASC,
        p.nombre ASC"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Productos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.ico?v=1" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="../favicon-48.png?v=1">
<link rel="icon" type="image/png" sizes="96x96" href="../favicon-96.png?v=1">
<link rel="icon" type="image/png" sizes="512x512" href="../favicon-512.png?v=1">

    <script src="../assets/js/productos.js?v=<?= filemtime(__DIR__ . "/../assets/js/productos.js") ?>" defer></script>
    <script src="../assets/js/producto_preview.js" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/categorias.css" rel="stylesheet">
    <link href="../assets/css/productos.css?v=5" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>
        </div>
    </nav>

    <div class="container py-4">

        <h2>Productos</h2>
        <p class="text-muted">Administra platos, cafés, pasteles y precios.</p>

        <?php if ($mensaje): ?>
            <div class="alert alert-info" id="mensaje-productos">
                <?= limpiarTexto($mensaje) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5>Agregar producto</h5>

                <form method="POST" enctype="multipart/form-data" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="col-md-4">
                        <label class="form-label">Categoría</label>

                        <select name="categoria_id" class="form-select" required>
                            <option value="">Seleccione...</option>

                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= (int) $categoria["id"] ?>">
                                    <?= $categoria["tipo"] === "cafeteria" ? "Cafetería" : "Restaurante" ?>
                                    -
                                    <?= limpiarTexto($categoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>


                    </div>
                    <div class="col-md-4">
                        <label for="subcategoria_id" class="form-label">
                            Subcategoría
                        </label>

                        <select name="subcategoria_id" id="subcategoria_id" class="form-select">
                            <option value="">
                                Sin subcategoría
                            </option>

                            <?php foreach ($subcategorias as $subcategoria): ?>

                                <option value="<?= (int) $subcategoria["id"] ?>"
                                    data-categoria="<?= (int) $subcategoria["categoria_id"] ?>">
                                    <?php if (!empty($subcategoria["subcategoria_padre"])): ?>
                                        <?= limpiarTexto($subcategoria["subcategoria_padre"]) ?>
                                        →
                                    <?php endif; ?>

                                    <?= limpiarTexto($subcategoria["nombre"]) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>

                        <div class="form-text">
                            Selecciona la clasificación más específica.
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nombre producto</label>

                        <input type="text" name="nombre" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Precio</label>

                        <input type="number" name="precio" class="form-control" value="0" min="0">
                    </div>

                    <div class="col-md-4">
                        <label for="orden" class="form-label">
                            Orden
                        </label>

                        <input type="number" name="orden" id="orden" class="form-control" value="0" min="0">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descripción</label>

                        <textarea name="descripcion" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Imagen del producto</label>

                        <input type="file" name="imagen" id="imagen-producto" class="form-control"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div id="imagen-producto-error" class="invalid-feedback d-block" aria-live="polite"></div>
                        <img id="imagen-producto-preview" class="nueva-imagen-preview d-none"
                            alt="Vista previa de la imagen seleccionada">
                    </div>

                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="checkbox" name="destacado" class="form-check-input" id="destacado">

                            <label class="form-check-label" for="destacado">
                                Destacado
                            </label>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="checkbox" name="agotado" class="form-check-input" id="agotado">

                            <label class="form-check-label" for="agotado">
                                Agotado
                            </label>
                        </div>
                    </div>

                    <?php if ($caracteristicasHabilitadas): ?>
                        <div class="col-12">
                            <label class="form-label d-block">Características</label>
                            <div class="etiquetas-selector">
                                <label><input type="checkbox" name="etiquetas[]" value="vegetariano"> Vegetariano</label>
                                <label><input type="checkbox" name="etiquetas[]" value="vegano"> Vegano</label>
                                <label><input type="checkbox" name="etiquetas[]" value="sin-gluten"> Sin gluten</label>
                                <label><input type="checkbox" name="etiquetas[]" value="picante"> Picante</label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($alergenosHabilitados): ?>
                        <div class="col-12">
                            <label class="form-label d-block">Alérgenos</label>
                            <div class="etiquetas-selector">
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-gluten"> Cereales con gluten</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-leche"> Leche y productos lácteos</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-huevo"> Huevos</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-soya"> Soya</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-mani"> Maní</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-frutos-secos"> Nueces y frutos secos</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-pescado"> Pescados</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-mariscos"> Crustáceos y mariscos</label>
                                <label><input type="checkbox" name="etiquetas[]" value="alergeno-sulfitos"> Sulfitos</label>
                            </div>
                            <div class="form-text">Seleccione todos los alérgenos que contiene el producto.</div>
                        </div>
                    <?php endif; ?>

                    <div class="col-12 text-end">
                        <button type="button" class="btn btn-outline-secondary" id="vista-previa-producto">Vista previa</button>
                        <button type="submit" name="agregar" class="btn btn-warning">
                            Agregar producto
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5>Listado de productos</h5>

                <div class="producto-filtros" aria-label="Filtros de productos">
                    <div class="producto-busqueda">
                        <label for="buscar-producto" class="form-label">Buscar producto</label>
                        <input type="search" id="buscar-producto" class="form-control"
                            placeholder="Escribe un nombre o descripción..." autocomplete="off">
                    </div>
                    <div>
                        <label for="filtrar-categoria" class="form-label">Categoría</label>
                        <select id="filtrar-categoria" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= (int) $categoria["id"] ?>">
                                    <?= limpiarTexto($categoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filtrar-subcategoria" class="form-label">Subcategoría</label>
                        <select id="filtrar-subcategoria" class="form-select">
                            <option value="">Todas</option>
                            <?php foreach ($subcategorias as $subcategoria): ?>
                                <option value="<?= (int) $subcategoria["id"] ?>"
                                    data-categoria="<?= (int) $subcategoria["categoria_id"] ?>">
                                    <?php if (!empty($subcategoria["subcategoria_padre"])): ?>
                                        <?= limpiarTexto($subcategoria["subcategoria_padre"]) ?> →
                                    <?php endif; ?>
                                    <?= limpiarTexto($subcategoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filtrar-visibilidad" class="form-label">Visibilidad</label>
                        <select id="filtrar-visibilidad" class="form-select">
                            <option value="">Todas</option>
                            <option value="1">Visible</option>
                            <option value="0">Oculto</option>
                        </select>
                    </div>
                    <div>
                        <label for="filtrar-disponibilidad" class="form-label">Disponibilidad</label>
                        <select id="filtrar-disponibilidad" class="form-select">
                            <option value="">Todas</option>
                            <option value="0">Disponible</option>
                            <option value="1">Agotado</option>
                        </select>
                    </div>
                    <div class="producto-limpiar-filtros">
                        <button type="button" id="limpiar-filtros" class="btn btn-outline-secondary">
                            Limpiar todos los filtros
                        </button>
                    </div>
                </div>

                <p id="resultado-filtros" class="resultado-filtros" aria-live="polite"></p>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Visible / Oculto</th>
                                <th>Disponible / Agotado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($productos as $producto): ?>
                                <tr class="producto-fila" id="producto-<?= (int) $producto["id"] ?>"
                                    data-busqueda="<?= limpiarTexto(implode(" ", [
                                        $producto["nombre"],
                                        $producto["descripcion"] ?? "",
                                        $producto["categoria"] ?? "",
                                        $producto["subcategoria_padre"] ?? "",
                                        $producto["subcategoria"] ?? ""
                                    ])) ?>"
                                    data-categoria="<?= (int) $producto["categoria_id"] ?>"
                                    data-subcategorias="<?= (int) ($producto["subcategoria_id"] ?? 0) ?> <?= (int) ($producto["subcategoria_padre_id"] ?? 0) ?>"
                                    data-visible="<?= (int) $producto["activo"] ?>"
                                    data-agotado="<?= (int) $producto["agotado"] ?>">
                                    <td>
                                        <?php if (!empty($producto["imagen"])): ?>
                                            <img src="../uploads/productos/<?= limpiarTexto($producto["imagen"]) ?>"
                                                class="producto-img-tabla" alt="Imagen del producto">
                                        <?php else: ?>
                                            <span class="text-muted">Sin imagen</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= limpiarTexto($producto["nombre"]) ?></strong>

                                        <?php if (!empty($producto["descripcion"])): ?>
                                            <br>
                                            <small class="text-muted">
                                                <?= limpiarTexto($producto["descripcion"]) ?>
                                            </small>
                                        <?php endif; ?>

                                        <?php if ($producto["destacado"] == 1): ?>
                                            <br>
                                            <span class="badge bg-warning text-dark">
                                                Destacado
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= limpiarTexto($producto["categoria"]) ?>
                                        </strong>

                                        <?php if (!empty($producto["subcategoria_padre"])): ?>
                                            <br>

                                            <small class="text-muted">
                                                <?= limpiarTexto($producto["subcategoria_padre"]) ?>
                                                →
                                                <?= limpiarTexto($producto["subcategoria"]) ?>
                                            </small>

                                        <?php elseif (!empty($producto["subcategoria"])): ?>
                                            <br>

                                            <small class="text-muted">
                                                <?= limpiarTexto($producto["subcategoria"]) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($producto["precio"] > 0): ?>
                                            <?= formatoPrecio($producto["precio"]) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Consultar</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="estado-visibilidad">
                                        <?php if ($producto["activo"] == 1): ?>
                                            <span class="badge bg-success etiqueta-visibilidad">Visible</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger etiqueta-visibilidad">Oculto</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($producto["agotado"] == 1): ?>
                                            <span class="badge bg-danger">Agotado</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Disponible</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-end">

                                        <a href="editar_productos.php?id=<?= (int) $producto["id"] ?>"
                                            class="btn btn-sm btn-outline-success">
                                            Editar
                                        </a>
                                        <?php
                                        $cantidadVariantes =
                                            (int) $producto["cantidad_variantes"];

                                        $cantidadSaboresHelado =
                                            (int) $producto["cantidad_sabores_helado"];

                                        $cantidadSaboresCappuccino =
                                            (int) $producto["cantidad_sabores_cappuccino"];

                                        $cantidadSaboresJugo =
                                            (int) $producto["cantidad_sabores_jugo"]
                                            + (int) $producto["cantidad_sabores_limonada"]
                                            + (int) $producto["cantidad_sabores_bebida"];

                                        $cantidadSaboresPostre =
                                            (int) $producto["cantidad_sabores_postre"];

                                        $cantidadSaboresTe =
                                            (int) $producto["cantidad_sabores_te"];

                                        $cantidadSaboresGenericos =
                                            (int) $producto["cantidad_sabores_genericos"];

                                        $esCategoriaHelados =
                                            mb_strtolower(
                                                trim((string) $producto["categoria"]),
                                                "UTF-8"
                                            ) === "helados artesanales"
                                            || mb_strtolower(
                                                trim((string) ($producto["subcategoria"] ?? "")),
                                                "UTF-8"
                                            ) === "helados artesanales"
                                            || mb_strtolower(
                                                trim((string) ($producto["subcategoria_padre"] ?? "")),
                                                "UTF-8"
                                            ) === "helados artesanales";

                                        $esProductoJugo = str_starts_with(
                                            mb_strtolower(
                                                trim((string) $producto["nombre"]),
                                                "UTF-8"
                                            ),
                                            "jugo"
                                        );

                                        $esEspumante =
                                            mb_strtolower(trim((string) $producto["categoria"]), "UTF-8") === "licores"
                                            && (
                                                in_array(
                                                    mb_strtolower(trim((string) ($producto["subcategoria"] ?? "")), "UTF-8"),
                                                    ["espumante", "espumantes"],
                                                    true
                                                )
                                                || in_array(
                                                    mb_strtolower(trim((string) ($producto["subcategoria_padre"] ?? "")), "UTF-8"),
                                                    ["espumante", "espumantes"],
                                                    true
                                                )
                                            );
                                        ?>

                                        <?php if ($cantidadVariantes > 0): ?>
                                            <a href="producto_precios.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-dark">
                                                Sabores
                                                <span class="badge bg-dark">
                                                    <?= $cantidadVariantes ?>
                                                </span>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($cantidadSaboresCappuccino > 0): ?>
                                            <a href="sabores_cappuccino.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                Sabores
                                                <span class="badge bg-info text-dark">
                                                    <?= $cantidadSaboresCappuccino ?>
                                                </span>
                                            </a>

                                        <?php elseif ($esCategoriaHelados || $cantidadSaboresHelado > 0): ?>
                                            <a href="sabores_helado.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                Sabores
                                                <span class="badge bg-info text-dark">
                                                    <?= $cantidadSaboresHelado ?>
                                                </span>
                                            </a>

                                        <?php elseif ($esProductoJugo || $cantidadSaboresJugo > 0): ?>
                                            <a href="sabores_jugo.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                Sabores
                                                <span class="badge bg-info text-dark">
                                                    <?= $cantidadSaboresJugo ?>
                                                </span>
                                            </a>

                                        <?php elseif ($cantidadSaboresPostre > 0): ?>
                                            <a href="sabores_postre.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                Sabores
                                                <span class="badge bg-info text-dark">
                                                    <?= $cantidadSaboresPostre ?>
                                                </span>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($producto["categoria"] === "Té e Infusiones" && $producto["nombre"] === "Té e infusión"): ?>
                                            <a href="sabores_te.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                Tés disponibles
                                                <span class="badge bg-info text-dark"><?= $cantidadSaboresTe ?></span>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (
                                            stripos($producto["categoria"], "vino") !== false
                                            || $esEspumante
                                            || (
                                                mb_strtolower(trim($producto["categoria"]), "UTF-8") === "licores"
                                                && mb_strtolower(trim($producto["subcategoria"] ?? ""), "UTF-8") === "nacionales"
                                            )
                                            || stripos($producto["nombre"], "mojito") !== false
                                            || str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "pisco")
                                            || str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "shot")
                                            || $cantidadSaboresGenericos > 0
                                        ): ?>
                                            <a href="producto_sabores.php?producto_id=<?= (int) $producto["id"] ?>"
                                                class="btn btn-sm btn-outline-info">
                                                <?= stripos($producto["categoria"], "vino") !== false
                                                    ? "Cepas"
                                                    : ($esEspumante
                                                        ? "Cepas o variedades"
                                                        : (str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "shot") ? "Variedades" : "Sabores")) ?>
                                                <span class="badge bg-info text-dark"><?= $cantidadSaboresGenericos ?></span>
                                            </a>
                                        <?php endif; ?>
                                        <form method="POST" class="accion-producto">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="cambiar_agotado">
                                            <input type="hidden" name="producto_id" value="<?= (int) $producto["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                            <?= (int) $producto["agotado"] === 1
                                                ? "Marcar disponible"
                                                : "Marcar agotado"
                                            ?>
                                            </button>
                                        </form>

                                        <form method="POST" class="accion-producto formulario-visibilidad">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="producto_id" value="<?= (int) $producto["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-primary boton-visibilidad">
                                            <?= (int) $producto["activo"] === 1
                                                ? "Ocultar"
                                                : "Mostrar"
                                            ?>
                                            </button>
                                        </form>

                                        <form method="POST" class="accion-producto"
                                            onsubmit="return confirm('¿Seguro que deseas eliminar este producto?')">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="producto_id" value="<?= (int) $producto["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($productos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        No hay productos registrados.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php if (!empty($productos)): ?>
                                <tr id="sin-resultados-filtros" class="d-none">
                                    <td colspan="7" class="text-center text-muted py-4">
                                        No se encontraron productos con esos filtros.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>

                    </table>
                </div>
            </div>
        </div>

    </div>

</body>

</html>
