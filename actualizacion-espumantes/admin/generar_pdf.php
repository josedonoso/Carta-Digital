<?php

require_once "../includes/auth.php";
require_once "../includes/conexion.php";
require_once "../includes/helpers.php";

$consultar = static fn(string $sql): array => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$categorias = $consultar("
    SELECT id, nombre, tipo, orden
    FROM categorias
    WHERE activo = 1
    ORDER BY
        CASE WHEN nombre IN ('Licores', 'Vinos', 'Cervezas') THEN 1 ELSE 0 END,
        CASE nombre WHEN 'Licores' THEN 1 WHEN 'Vinos' THEN 2 WHEN 'Cervezas' THEN 3 ELSE 0 END,
        tipo,
        orden,
        nombre
");

$subcategorias = $consultar("
    SELECT id, categoria_id, subcategoria_padre_id, nombre, orden
    FROM subcategorias
    WHERE activo = 1
    ORDER BY categoria_id, orden, nombre
");

$productos = $consultar("
    SELECT
        p.id,
        p.categoria_id,
        p.subcategoria_id,
        p.nombre,
        p.descripcion,
        p.precio,
        p.agotado,
        p.orden,
        c.nombre AS categoria
    FROM productos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
    WHERE p.activo = 1
      AND c.activo = 1
      AND (p.subcategoria_id IS NULL OR s.activo = 1)
    ORDER BY
        c.tipo,
        c.orden,
        COALESCE(s.orden, 0),
        COALESCE(s.nombre, ''),
        CASE WHEN c.nombre IN ('Licores', 'Vinos', 'Cervezas') THEN p.nombre ELSE NULL END,
        p.orden,
        p.nombre
");

$variantes = $consultar("
    SELECT producto_id, nombre, precio, orden
    FROM producto_precios
    WHERE activo = 1
    ORDER BY producto_id, orden, nombre
");

$sabores = $consultar("
    SELECT producto_id, nombre, NULL AS precio, orden FROM sabores_helado WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_cappuccino WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_jugo WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_limonada WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_bebida WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_postre WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM sabores_te WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, NULL, orden FROM cepas_vino WHERE activo = 1
    UNION ALL
    SELECT producto_id, nombre, precio, orden FROM sabores_licor WHERE activo = 1
    ORDER BY producto_id, orden, nombre
");

$subcategoriasPorId = [];
$productosPorCategoria = [];
$variantesPorProducto = [];
$saboresPorProducto = [];

foreach ($subcategorias as $subcategoria) {
    $subcategoriasPorId[(int) $subcategoria["id"]] = $subcategoria;
}

foreach ($productos as $producto) {
    $productosPorCategoria[(int) $producto["categoria_id"]][] = $producto;
}

foreach ($variantes as $variante) {
    $variantesPorProducto[(int) $variante["producto_id"]][] = $variante;
}

foreach ($sabores as $sabor) {
    $saboresPorProducto[(int) $sabor["producto_id"]][] = $sabor;
}

function rutaSubcategoriaPdf(int $subcategoriaId, array $subcategoriasPorId): array
{
    $ruta = [];
    $actual = $subcategoriasPorId[$subcategoriaId] ?? null;
    $visitadas = [];

    while ($actual && !isset($visitadas[(int) $actual["id"]])) {
        $visitadas[(int) $actual["id"]] = true;
        array_unshift($ruta, $actual["nombre"]);
        $padreId = (int) ($actual["subcategoria_padre_id"] ?? 0);
        $actual = $padreId > 0 ? ($subcategoriasPorId[$padreId] ?? null) : null;
    }

    return $ruta;
}

function precioPdf($precio): string
{
    $valor = (int) ($precio ?? 0);
    return $valor > 0 ? formatoPrecio($valor) : "Consultar";
}

function precioPrincipalPdf(array $producto, array $variantes): string
{
    $precio = (int) ($producto["precio"] ?? 0);

    if ($precio <= 0 && $variantes) {
        $precios = array_values(array_unique(array_filter(
            array_map(static fn(array $variante): int => (int) ($variante["precio"] ?? 0), $variantes),
            static fn(int $valor): bool => $valor > 0
        )));

        if (count($precios) === 1) {
            $precio = $precios[0];
        }
    }

    return precioPdf($precio);
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carta Digital - Tortillas del Arriero</title>
    <link rel="icon" href="../favicon.ico?v=1" sizes="any">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/generar_pdf.css?v=1" rel="stylesheet">
    <script src="../assets/js/generar_pdf.js?v=1" defer></script>
</head>

<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark no-imprimir">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <section class="pdf-acciones card shadow-sm mb-4 no-imprimir">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h1 class="h3 mb-1">Generar PDF de la carta</h1>
                    <p class="text-muted mb-0">La vista usa los productos y precios actuales.</p>
                </div>
                <button type="button" id="guardar-pdf" class="btn btn-primary">
                    Guardar como PDF
                </button>
            </div>
        </section>

        <article class="carta-pdf">
            <header class="pdf-portada">
                <img src="../logo.png" alt="Tortillas del Arriero">
                <h1>Carta Digital</h1>
                <p>Restaurante &amp; Cafetería</p>
            </header>

            <?php foreach ($categorias as $categoria): ?>
                <?php
                    $categoriaId = (int) $categoria["id"];
                    $productosCategoria = $productosPorCategoria[$categoriaId] ?? [];
                    $nombreCategoriaNormalizado = mb_strtolower(trim($categoria["nombre"]), "UTF-8");

                    if (!$productosCategoria || $nombreCategoriaNormalizado === "menú del día") {
                        continue;
                    }

                    $saltoCategoria = in_array(
                        $nombreCategoriaNormalizado,
                        ["té e infusiones", "licores", "vinos"],
                        true
                    );
                    $esAlcohol = str_contains($nombreCategoriaNormalizado, "licor")
                        || str_contains($nombreCategoriaNormalizado, "vino")
                        || str_contains($nombreCategoriaNormalizado, "cerveza")
                        || str_contains($nombreCategoriaNormalizado, "alcohol");
                    $ultimoGrupo = null;
                ?>

                <section class="categoria-pdf <?= $saltoCategoria ? "salto-pagina" : "" ?>">
                    <h2><?= limpiarTexto($categoria["nombre"]) ?></h2>

                    <?php if ($esAlcohol): ?>
                        <img src="../assets/img/advertencia-alcohol-menores.png"
                            alt="Advertencia: consumo de alcohol prohibido para menores de 18 años"
                            class="aviso-alcohol-pdf">
                    <?php endif; ?>

                    <?php foreach ($productosCategoria as $producto): ?>
                        <?php
                            $productoId = (int) $producto["id"];
                            $ruta = rutaSubcategoriaPdf(
                                (int) ($producto["subcategoria_id"] ?? 0),
                                $subcategoriasPorId
                            );

                            if ($nombreCategoriaNormalizado === "cafetería"
                                && isset($ruta[0])
                                && mb_strtolower(trim($ruta[0]), "UTF-8") === "café"
                            ) {
                                array_shift($ruta);
                            }

                            $grupo = implode(" → ", $ruta);
                            $claseGrupo = $nombreCategoriaNormalizado === "licores"
                                && mb_strtolower(trim($grupo), "UTF-8") === "con café"
                                    ? "salto-pagina"
                                    : "";
                        ?>

                        <?php if ($grupo !== "" && $grupo !== $ultimoGrupo): ?>
                            <h3 class="<?= $claseGrupo ?>"><?= limpiarTexto($grupo) ?></h3>
                            <?php $ultimoGrupo = $grupo; ?>
                        <?php endif; ?>

                        <?php
                            $variantesProducto = $variantesPorProducto[$productoId] ?? [];
                            $saboresProducto = $saboresPorProducto[$productoId] ?? [];
                            $esVino = str_contains($nombreCategoriaNormalizado, "vino");
                            $esEspumante = $nombreCategoriaNormalizado === "licores"
                                && in_array(
                                    "espumantes",
                                    array_map(
                                        static fn(string $nombre): string => mb_strtolower(trim($nombre), "UTF-8"),
                                        $ruta
                                    ),
                                    true
                                );
                            $esShot = str_starts_with(
                                mb_strtolower(trim($producto["nombre"]), "UTF-8"),
                                "shot"
                            );
                            $tituloOpciones = $esVino
                                ? "Cepas"
                                : ($esEspumante ? "Cepas o variedades" : ($esShot ? "Variedades" : "Sabores"));
                        ?>

                        <div class="producto-pdf">
                            <div class="producto-contenido-pdf">
                                <h4>
                                    <?= limpiarTexto($producto["nombre"]) ?>
                                    <?php if ((int) $producto["agotado"] === 1): ?>
                                        <span>Agotado</span>
                                    <?php endif; ?>
                                </h4>

                                <?php if (!empty($producto["descripcion"])): ?>
                                    <p><?= limpiarTexto($producto["descripcion"]) ?></p>
                                <?php endif; ?>

                                <?php if ($variantesProducto): ?>
                                    <p class="opciones-pdf">
                                        <?php foreach ($variantesProducto as $indice => $variante): ?>
                                            <?= $indice > 0 ? " · " : "" ?>
                                            <?= limpiarTexto($variante["nombre"]) ?>:
                                            <?= limpiarTexto(precioPdf($variante["precio"])) ?>
                                        <?php endforeach; ?>
                                    </p>
                                <?php endif; ?>

                                <?php if ($saboresProducto): ?>
                                    <p class="opciones-pdf">
                                        <strong><?= limpiarTexto($tituloOpciones) ?>:</strong>
                                        <?php foreach ($saboresProducto as $indice => $sabor): ?>
                                            <?= $indice > 0 ? " · " : "" ?>
                                            <?= limpiarTexto($sabor["nombre"]) ?>
                                            <?php if ($esEspumante && (int) ($sabor["precio"] ?? 0) > 0): ?>
                                                : <?= limpiarTexto(precioPdf($sabor["precio"])) ?>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <?php if (!$esEspumante): ?>
                                <strong class="precio-pdf">
                                    <?= limpiarTexto(precioPrincipalPdf($producto, $variantesProducto)) ?>
                                </strong>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>

            <footer class="pie-pdf">
                Carta Digital - Tortillas del Arriero
            </footer>
        </article>
    </main>
</body>

</html>
