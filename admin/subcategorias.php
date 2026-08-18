<?php
require_once '../includes/auth.php';
require_once '../includes/conexion.php';
require_once '../includes/helpers.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
}

/*
|--------------------------------------------------------------------------
| Crear subcategoría
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
    $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
    $padreId = filter_input(INPUT_POST, 'subcategoria_padre_id', FILTER_VALIDATE_INT);
    $nombre = trim($_POST['nombre'] ?? '');
    $orden = filter_input(INPUT_POST, 'orden', FILTER_VALIDATE_INT);
    $activo = isset($_POST['activo']) ? 1 : 0;

    if (!$categoriaId || $nombre === '') {
        $error = 'Debes seleccionar una categoría y escribir el nombre.';
    } else {
        $padreId = $padreId ?: null;
        $orden = $orden !== false && $orden !== null ? $orden : 0;

        /*
         * Si se seleccionó una subcategoría padre, verificamos que pertenezca
         * a la misma categoría principal.
         */
        if ($padreId !== null) {
            $stmt = $pdo->prepare("
                SELECT id
                FROM subcategorias
                WHERE id = :padre_id
                  AND categoria_id = :categoria_id
                LIMIT 1
            ");

            $stmt->execute([
                ':padre_id' => $padreId,
                ':categoria_id' => $categoriaId
            ]);

            if (!$stmt->fetch()) {
                $error = 'La subcategoría padre no pertenece a la categoría seleccionada.';
            }
        }

        if ($error === '') {
            $stmt = $pdo->prepare("
                INSERT INTO subcategorias (
                    categoria_id,
                    subcategoria_padre_id,
                    nombre,
                    orden,
                    activo
                ) VALUES (
                    :categoria_id,
                    :subcategoria_padre_id,
                    :nombre,
                    :orden,
                    :activo
                )
            ");

            $stmt->execute([
                ':categoria_id' => $categoriaId,
                ':subcategoria_padre_id' => $padreId,
                ':nombre' => $nombre,
                ':orden' => $orden,
                ':activo' => $activo
            ]);

            $mensaje = 'Subcategoría creada correctamente.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Activar u ocultar
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cambiar_estado') {
    $id = filter_input(INPUT_POST, 'subcategoria_id', FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $pdo->prepare("
            UPDATE subcategorias
            SET activo = IF(activo = 1, 0, 1)
            WHERE id = :id
        ");

        $stmt->execute([':id' => $id]);

        header('Location: subcategorias.php');
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = filter_input(INPUT_POST, 'subcategoria_id', FILTER_VALIDATE_INT);

    if ($id) {
        try {
            $stmt = $pdo->prepare("
                DELETE FROM subcategorias
                WHERE id = :id
            ");

            $stmt->execute([':id' => $id]);

            header('Location: subcategorias.php');
            exit;
        } catch (PDOException $e) {
            $error = 'No se puede eliminar porque tiene productos o subcategorías asociadas.';
        }
    }
}

/*
|--------------------------------------------------------------------------
| Categorías principales
|--------------------------------------------------------------------------
*/
$categorias = $pdo->query("
    SELECT id, nombre, tipo
    FROM categorias
    ORDER BY tipo, orden, nombre
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Subcategorías disponibles para usar como padre
|--------------------------------------------------------------------------
*/
$subcategoriasPadre = $pdo->query("
    SELECT
        s.id,
        s.categoria_id,
        s.nombre,
        c.nombre AS categoria
    FROM subcategorias s
    INNER JOIN categorias c
        ON c.id = s.categoria_id
    WHERE s.subcategoria_padre_id IS NULL
    ORDER BY c.tipo, c.orden, s.orden, s.nombre
")->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Listado completo
|--------------------------------------------------------------------------
*/
$subcategorias = $pdo->query("
    SELECT
        s.id,
        s.nombre,
        s.orden,
        s.activo,
        c.nombre AS categoria,
        c.tipo,
        padre.nombre AS subcategoria_padre
    FROM subcategorias s
    INNER JOIN categorias c
        ON c.id = s.categoria_id
    LEFT JOIN subcategorias padre
        ON padre.id = s.subcategoria_padre_id
    ORDER BY
        c.tipo,
        c.orden,
        COALESCE(padre.orden, s.orden),
        s.orden,
        s.nombre
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrador de Subcategorías</title>
        <link rel="icon" href="/favicon.ico?v=1" sizes="any">
<link rel="icon" type="image/png" sizes="48x48" href="../favicon-48.png?v=1">
<link rel="icon" type="image/png" sizes="96x96" href="../favicon-96.png?v=1">
<link rel="icon" type="image/png" sizes="512x512" href="../favicon-512.png?v=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/categorias.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <div class="container py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Administrar subcategorías</h1>

            <a href="dashboard.php" class="btn btn-secondary">
                Volver
            </a>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm mb-4">
            <div class="card-header">
                Nueva subcategoría
            </div>

            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label for="categoria_id" class="form-label">
                                Categoría principal
                            </label>

                            <select name="categoria_id" id="categoria_id" class="form-select" required>
                                <option value="">Seleccionar</option>

                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?= (int) $categoria['id'] ?>">
                                        <?= htmlspecialchars($categoria['nombre']) ?>
                                        — <?= htmlspecialchars(ucfirst($categoria['tipo'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="subcategoria_padre_id" class="form-label">
                                Subcategoría padre
                            </label>

                            <select name="subcategoria_padre_id" id="subcategoria_padre_id" class="form-select">
                                <option value="">
                                    Ninguna
                                </option>

                                <?php foreach ($subcategoriasPadre as $padre): ?>
                                    <option value="<?= (int) $padre['id'] ?>"
                                        data-categoria="<?= (int) $padre['categoria_id'] ?>">
                                        <?= htmlspecialchars($padre['categoria']) ?>
                                        →
                                        <?= htmlspecialchars($padre['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <div class="form-text">
                                Úsalo para crear, por ejemplo, Fríos → Con café.
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="nombre" class="form-label">
                                Nombre
                            </label>

                            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-3">
                            <label for="orden" class="form-label">
                                Orden
                            </label>

                            <input type="number" name="orden" id="orden" class="form-control" value="0" min="0">
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="activo" id="activo" checked>

                                <label class="form-check-label" for="activo">
                                    Activa
                                </label>
                            </div>
                        </div>

                        <div class="col-12">
                            <button type="submit" name="crear" class="btn btn-primary">
                                Guardar subcategoría
                            </button>
                        </div>

                    </div>

                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">
                Subcategorías registradas
            </div>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">

                    <thead>
                        <tr>
                            <th>Categoría</th>
                            <th>Subcategoría padre</th>
                            <th>Nombre</th>
                            <th>Orden</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$subcategorias): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    No hay subcategorías.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($subcategorias as $subcategoria): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($subcategoria['categoria']) ?>
                                </td>

                                <td>
                                    <?= $subcategoria['subcategoria_padre']
                                        ? htmlspecialchars($subcategoria['subcategoria_padre'])
                                        : '—'
                                    ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($subcategoria['nombre']) ?>
                                </td>

                                <td>
                                    <?= (int) $subcategoria['orden'] ?>
                                </td>

                                <td>
                                    <?php if ((int) $subcategoria['activo'] === 1): ?>
                                        <span class="badge text-bg-success">
                                            Activa
                                        </span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">
                                            Oculta
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-end">

                                    <a href="editar_subcategorias.php?id=<?= (int) $subcategoria['id'] ?>"
                                        class="btn btn-sm btn-outline-success">
                                        Editar
                                    </a>

                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                        <input type="hidden" name="accion" value="cambiar_estado">
                                        <input type="hidden" name="subcategoria_id" value="<?= (int) $subcategoria['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-warning">Activar/Ocultar</button>
                                    </form>

                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= tokenCsrf() ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="subcategoria_id" value="<?= (int) $subcategoria['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger"
                                            onclick="return confirm('¿Seguro que deseas eliminar esta subcategoría?')">
                                            Eliminar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        const categoriaSelect = document.getElementById('categoria_id');
        const padreSelect = document.getElementById('subcategoria_padre_id');

        function filtrarSubcategoriasPadre() {
            const categoriaId = categoriaSelect.value;

            Array.from(padreSelect.options).forEach((option, index) => {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }

                option.hidden = option.dataset.categoria !== categoriaId;
            });

            padreSelect.value = '';
        }

        categoriaSelect.addEventListener('change', filtrarSubcategoriasPadre);
        filtrarSubcategoriasPadre();
    </script>

</body>

</html>
