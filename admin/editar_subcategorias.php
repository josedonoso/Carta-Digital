<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    redireccionar("subcategorias.php");
}

$mensaje = "";
$error = "";

/* ==========================================
   CARGAR SUBCATEGORÍA
========================================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM subcategorias
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$subcategoria = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subcategoria) {
    redireccionar("subcategorias.php");
}

/* ==========================================
   ACTUALIZAR SUBCATEGORÍA
========================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();

    $categoriaId = filter_input(
        INPUT_POST,
        "categoria_id",
        FILTER_VALIDATE_INT
    );

    $padreId = !empty($_POST["subcategoria_padre_id"])
        ? (int) $_POST["subcategoria_padre_id"]
        : null;

    $nombre = trim($_POST["nombre"] ?? "");
    $orden = max(0, (int) ($_POST["orden"] ?? 0));
    $activo = isset($_POST["activo"]) ? 1 : 0;

    if (!$categoriaId || $nombre === "") {
        $error = "Debes seleccionar una categoría y escribir el nombre.";
    }

    /*
     * Una subcategoría no puede ser su propio padre.
     */
    if ($error === "" && $padreId === $id) {
        $error = "Una subcategoría no puede depender de sí misma.";
    }

    /*
     * Verificar que la subcategoría padre pertenezca
     * a la misma categoría principal.
     */
    if ($error === "" && $padreId !== null) {
        $stmt = $pdo->prepare("
            SELECT id
            FROM subcategorias
            WHERE id = ?
              AND categoria_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $padreId,
            $categoriaId
        ]);

        if (!$stmt->fetch()) {
            $error = "La subcategoría padre no pertenece a la categoría seleccionada.";
        }
    }

    /*
     * Evitar usar como padre una subcategoría hija directa.
     * Esto previene ciclos simples.
     */
    if ($error === "" && $padreId !== null) {
        $stmt = $pdo->prepare("
            SELECT id
            FROM subcategorias
            WHERE id = ?
              AND subcategoria_padre_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $padreId,
            $id
        ]);

        if ($stmt->fetch()) {
            $error = "No puedes seleccionar una subcategoría hija como categoría padre.";
        }
    }

    if ($error === "") {
        $stmt = $pdo->prepare("
            UPDATE subcategorias
            SET
                categoria_id = ?,
                subcategoria_padre_id = ?,
                nombre = ?,
                orden = ?,
                activo = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $categoriaId,
            $padreId,
            $nombre,
            $orden,
            $activo,
            $id
        ]);

        $mensaje = "Subcategoría actualizada correctamente.";

        $subcategoria["categoria_id"] = $categoriaId;
        $subcategoria["subcategoria_padre_id"] = $padreId;
        $subcategoria["nombre"] = $nombre;
        $subcategoria["orden"] = $orden;
        $subcategoria["activo"] = $activo;
    }
}

/* ==========================================
   CARGAR CATEGORÍAS
========================================== */

$categorias = $pdo->query("
    SELECT
        id,
        nombre,
        tipo,
        orden
    FROM categorias
    ORDER BY
        tipo ASC,
        orden ASC,
        nombre ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* ==========================================
   CARGAR POSIBLES SUBCATEGORÍAS PADRE
========================================== */

$stmt = $pdo->prepare("
    SELECT
        s.id,
        s.categoria_id,
        s.nombre,
        c.nombre AS categoria
    FROM subcategorias s
    INNER JOIN categorias c
        ON c.id = s.categoria_id
    WHERE s.id <> ?
      AND s.subcategoria_padre_id IS NULL
    ORDER BY
        c.tipo ASC,
        c.orden ASC,
        s.orden ASC,
        s.nombre ASC
");

$stmt->execute([$id]);

$subcategoriasPadre = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Editar subcategoría</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <script src="../assets/js/editar-subcategoria.js" defer></script>
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="subcategorias.php" class="navbar-brand">
                ← Subcategorías
            </a>

            <a href="logout.php" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </a>
        </div>
    </nav>

    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">
                    Editar subcategoría
                </h1>

                <p class="text-muted mb-0">
                    Modifica su categoría, agrupador, orden y estado.
                </p>
            </div>

            <a href="subcategorias.php" class="btn btn-secondary">
                Volver
            </a>
        </div>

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

        <div class="card shadow-sm">
            <div class="card-body">

                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="col-md-6">
                        <label for="categoria_id" class="form-label">
                            Categoría principal
                        </label>

                        <select name="categoria_id" id="categoria_id" class="form-select" required>
                            <option value="">
                                Seleccionar categoría
                            </option>

                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?= (int) $categoria["id"] ?>" <?= (int) $subcategoria["categoria_id"] ===
                                                                                    (int) $categoria["id"]
                                                                                    ? "selected"
                                                                                    : ""
                                                                                ?>>
                                    <?= $categoria["tipo"] === "cafeteria"
                                        ? "Cafetería"
                                        : "Restaurante"
                                    ?>

                                    —

                                    <?= limpiarTexto($categoria["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="subcategoria_padre_id" class="form-label">
                            Subcategoría padre
                        </label>

                        <select name="subcategoria_padre_id" id="subcategoria_padre_id" class="form-select"
                            data-seleccionada="<?= (int) (
                                                    $subcategoria["subcategoria_padre_id"] ?? 0
                                                ) ?>">
                            <option value="">
                                Ninguna
                            </option>

                            <?php foreach ($subcategoriasPadre as $padre): ?>
                                <option value="<?= (int) $padre["id"] ?>"
                                    data-categoria="<?= (int) $padre["categoria_id"] ?>" <?= (int) (
                                                                                                $subcategoria["subcategoria_padre_id"] ?? 0
                                                                                            ) === (int) $padre["id"]
                                                                                                ? "selected"
                                                                                                : ""
                                                                                            ?>>
                                    <?= limpiarTexto($padre["categoria"]) ?>
                                    →
                                    <?= limpiarTexto($padre["nombre"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div class="form-text">
                            Ejemplo: Fríos → Con café.
                        </div>
                    </div>

                    <div class="col-md-8">
                        <label for="nombre" class="form-label">
                            Nombre
                        </label>

                        <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100"
                            value="<?= limpiarTexto($subcategoria["nombre"]) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="orden" class="form-label">
                            Orden
                        </label>

                        <input type="number" name="orden" id="orden" class="form-control" min="0"
                            value="<?= (int) $subcategoria["orden"] ?>">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="activo" id="activo" class="form-check-input" <?= (int) $subcategoria["activo"] === 1
                                                                                                            ? "checked"
                                                                                                            : ""
                                                                                                        ?>>

                            <label for="activo" class="form-check-label">
                                Subcategoría activa
                            </label>
                        </div>
                    </div>

                    <div class="col-12 text-end">
                        <a href="subcategorias.php" class="btn btn-outline-secondary">
                            Cancelar
                        </a>

                        <button type="submit" class="btn btn-success">
                            Guardar cambios
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

</body>

</html>
