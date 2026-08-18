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

$mensaje = "";
$error = "";

/* ==========================================
   CARGAR PRODUCTO
========================================== */

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.nombre,
        c.nombre AS categoria,
        s.nombre AS subcategoria,
        padre.nombre AS subcategoria_padre
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
    LEFT JOIN subcategorias padre ON padre.id = s.subcategoria_padre_id
    WHERE p.id = ?
    LIMIT 1
");

$stmt->execute([$productoId]);

$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    redireccionar("productos.php");
}

$esVino = stripos($producto["categoria"], "vino") !== false;
$esLicor = stripos($producto["categoria"], "licor") !== false;
$esEspumante = $esLicor && (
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

if (!$esVino && !$esLicor) {
    redireccionar("productos.php");
}

// El nombre de la tabla se elige únicamente desde esta lista interna.
$tablaOpciones = $esVino ? "cepas_vino" : "sabores_licor";
$esShot = str_starts_with(mb_strtolower(trim($producto["nombre"]), "UTF-8"), "shot");
$terminoSingular = $esVino
    ? "cepa"
    : ($esEspumante ? "cepa o variedad" : ($esShot ? "variedad" : "sabor"));
$terminoPlural = $esVino
    ? "cepas"
    : ($esEspumante ? "cepas o variedades" : ($esShot ? "variedades de licores" : "sabores"));

/* ==========================================
   AGREGAR SABOR
========================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["agregar"])
) {
    exigirCsrf();
    $nombre = trim($_POST["nombre"] ?? "");
    $precio = $esEspumante ? max(0, (int) ($_POST["precio"] ?? 0)) : null;
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if ($nombre === "") {
        $error = "Debes escribir el nombre de la {$terminoSingular}.";
    } elseif ($esEspumante && $precio <= 0) {
        $error = "Debes ingresar un precio válido para la {$terminoSingular}.";
    } else {
        if ($esEspumante) {
            $stmt = $pdo->prepare("
                INSERT INTO sabores_licor (producto_id, nombre, precio, orden, activo)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$productoId, $nombre, $precio, $orden, $activo]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO {$tablaOpciones} (producto_id, nombre, orden, activo)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$productoId, $nombre, $orden, $activo]);
        }

        $mensaje = ucfirst($terminoSingular) . " agregada correctamente.";
    }
}

/* ==========================================
   EDITAR NOMBRE
========================================== */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && ($_POST["accion"] ?? "") === "editar_nombre"
) {
    exigirCsrf();
    $saborId = (int) ($_POST["sabor_id"] ?? 0);
    $nombre = trim($_POST["nombre"] ?? "");
    $precio = $esEspumante ? max(0, (int) ($_POST["precio"] ?? 0)) : null;

    if ($saborId <= 0 || $nombre === "") {
        $error = "Debes escribir el nombre de la {$terminoSingular}.";
    } elseif ($esEspumante && $precio <= 0) {
        $error = "Debes ingresar un precio válido para la {$terminoSingular}.";
    } else {
        $asignacionPrecio = $esEspumante ? ", precio = ?" : "";
        $stmt = $pdo->prepare("
            UPDATE {$tablaOpciones}
            SET nombre = ?{$asignacionPrecio}
            WHERE id = ? AND producto_id = ?
        ");
        $parametros = $esEspumante
            ? [$nombre, $precio, $saborId, $productoId]
            : [$nombre, $saborId, $productoId];
        $stmt->execute($parametros);
        $mensaje = ucfirst($terminoSingular) . " actualizada correctamente.";
    }
}

/* ==========================================
   ACTIVAR / OCULTAR Y ELIMINAR
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if (in_array($accion, ["cambiar_estado", "eliminar"], true)) {
        exigirCsrf();
        $saborId = filter_input(INPUT_POST, "sabor_id", FILTER_VALIDATE_INT);

        if (!$saborId) {
            http_response_code(400);
            exit("La opción seleccionada no es válida.");
        }

        if ($accion === "cambiar_estado") {
            $stmt = $pdo->prepare("
                UPDATE {$tablaOpciones}
                SET activo = IF(activo = 1, 0, 1)
                WHERE id = ?
                  AND producto_id = ?
            ");

            $stmt->execute([$saborId, $productoId]);
        }

        if ($accion === "eliminar") {
            $stmt = $pdo->prepare("
                DELETE FROM {$tablaOpciones}
                WHERE id = ?
                  AND producto_id = ?
            ");

            $stmt->execute([$saborId, $productoId]);
        }

        redireccionar(
            "producto_sabores.php?producto_id=" . $productoId
        );
    }
}

/* ==========================================
   CARGAR SABORES
========================================== */

$columnaPrecio = $esEspumante ? "precio" : "NULL AS precio";

$stmt = $pdo->prepare("
    SELECT
        id,
        nombre,
        {$columnaPrecio},
        orden,
        activo
    FROM {$tablaOpciones}
    WHERE producto_id = ?
    ORDER BY orden, nombre
");

$stmt->execute([$productoId]);

$sabores = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= limpiarTexto(ucfirst($terminoPlural)) ?> del producto</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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

        <h1 class="h3">
            <?= limpiarTexto(ucfirst($terminoPlural)) ?> de <?= limpiarTexto($producto["nombre"]) ?>
        </h1>

        <p class="text-muted">
            Administra las opciones que aparecerán en la carta.
        </p>

        <?php if ($mensaje !== ""): ?>
            <div class="alert alert-success">
                <?= limpiarTexto($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert alert-danger">
                <?= limpiarTexto($error) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="<?= $esEspumante ? "col-md-4" : "col-md-6" ?>">
                        <label for="nombre" class="form-label">
                            <?= limpiarTexto(ucfirst($terminoSingular)) ?>
                        </label>

                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100" required>
                    </div>

                    <?php if ($esEspumante): ?>
                        <div class="col-md-3">
                            <label for="precio" class="form-label">Precio</label>
                            <input type="number" name="precio" id="precio" class="form-control"
                                min="1" step="1" required placeholder="14500">
                        </div>
                    <?php endif; ?>

                    <div class="<?= $esEspumante ? "col-md-2" : "col-md-3" ?>">
                        <label for="orden" class="form-label">
                            Orden
                        </label>

                        <input type="number" name="orden" id="orden" class="form-control" min="0" value="0">
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-2">

                            <input type="checkbox" name="activo" id="activo" class="form-check-input" checked>

                            <label for="activo" class="form-check-label">
                                Activo
                            </label>

                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" name="agregar" class="btn btn-warning">
                            Agregar <?= limpiarTexto($terminoSingular) ?>
                        </button>
                    </div>

                </form>

            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">

                <h2 class="h5">
                    <?= limpiarTexto(ucfirst($terminoPlural)) ?> <?= ($esVino || $esEspumante) ? "registradas" : "registrados" ?>
                </h2>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">

                        <thead>
                            <tr>
                                <th><?= limpiarTexto(ucfirst($terminoSingular)) ?></th>
                                <?php if ($esEspumante): ?>
                                    <th>Precio</th>
                                <?php endif; ?>
                                <th>Orden</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($sabores as $sabor): ?>
                                <tr>
                                    <td>
                                        <form method="POST" id="editar-<?= (int) $sabor["id"] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="editar_nombre">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <span class="nombre-opcion"><?= limpiarTexto($sabor["nombre"]) ?></span>
                                            <input type="text" name="nombre" class="form-control form-control-sm d-none"
                                                value="<?= limpiarTexto($sabor["nombre"]) ?>" maxlength="100" required>
                                        </form>
                                    </td>

                                    <?php if ($esEspumante): ?>
                                        <td>
                                            <span class="precio-opcion fw-semibold">
                                                <?= formatoPrecio((int) $sabor["precio"]) ?>
                                            </span>
                                            <input type="number" name="precio"
                                                form="editar-<?= (int) $sabor["id"] ?>"
                                                class="form-control form-control-sm d-none"
                                                value="<?= (int) $sabor["precio"] ?>" min="1" step="1" required>
                                        </td>
                                    <?php endif; ?>

                                    <td>
                                        <?= (int) $sabor["orden"] ?>
                                    </td>

                                    <td>
                                        <?php if ((int) $sabor["activo"] === 1): ?>
                                            <span class="badge bg-success">
                                                Activo
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                Oculto
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="text-end">

                                        <button type="button" data-formulario="editar-<?= (int) $sabor["id"] ?>"
                                            class="btn btn-sm btn-outline-success editar-opcion">
                                            Editar
                                        </button>

                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="cambiar_estado">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                                Activar/Ocultar
                                            </button>
                                        </form>

                                        <form method="POST" class="d-inline"
                                            onsubmit="return confirm('¿Eliminar esta opción?');">
                                            <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="sabor_id" value="<?= (int) $sabor["id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Eliminar
                                            </button>
                                        </form>

                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($sabores)): ?>
                                <tr>
                                    <td colspan="<?= $esEspumante ? 5 : 4 ?>" class="text-center text-muted">
                                        Este producto no tiene <?= limpiarTexto($terminoPlural) ?>.
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>

    <script>
        document.querySelectorAll(".editar-opcion").forEach((boton) => {
            boton.addEventListener("click", () => {
                const formulario = document.getElementById(boton.dataset.formulario);
                const campoNombre = formulario?.querySelector('input[name="nombre"]');
                const textoNombre = formulario?.querySelector(".nombre-opcion");
                const campoPrecio = document.querySelector(`input[name="precio"][form="${formulario?.id}"]`);
                const textoPrecio = campoPrecio?.closest("td")?.querySelector(".precio-opcion");

                if (!formulario || !campoNombre || !textoNombre) return;

                if (campoNombre.classList.contains("d-none")) {
                    campoNombre.classList.remove("d-none");
                    textoNombre.classList.add("d-none");
                    campoPrecio?.classList.remove("d-none");
                    textoPrecio?.classList.add("d-none");
                    campoNombre.focus({ preventScroll: true });
                    campoNombre.select();
                    boton.textContent = "Guardar";
                    return;
                }

                formulario.requestSubmit();
            });
        });
    </script>

</body>

</html>
