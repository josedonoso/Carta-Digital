<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

require_once "includes/conexion.php";
require_once "includes/helpers.php";
require_once "includes/ajustes.php";

/**
 * Envía a Meta un ViewContent desde el servidor al abrir la carta.
 * El token permanece fuera de public_html.
 */
function enviarEventoMetaCarta(): void
{
    $configPath = dirname(__DIR__) . "/.meta_capi_config.php";

    if (!is_file($configPath) || !function_exists("curl_init")) {
        return;
    }

    $config = require $configPath;
    $datasetId = (string) ($config["dataset_id"] ?? "");
    $accessToken = (string) ($config["access_token"] ?? "");

    if ($datasetId === "" || $accessToken === "") {
        return;
    }

    try {
        $eventId = "carta_" . bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $eventId = "carta_" . uniqid("", true);
    }

    $userData = [
        "client_ip_address" => $_SERVER["REMOTE_ADDR"] ?? null,
        "client_user_agent" => $_SERVER["HTTP_USER_AGENT"] ?? null,
        "fbp" => $_COOKIE["_fbp"] ?? null,
        "fbc" => $_COOKIE["_fbc"] ?? null,
    ];

    $userData = array_filter($userData, static function ($value): bool {
        return is_string($value) && $value !== "";
    });

    $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
    $host = $_SERVER["HTTP_HOST"] ?? "www.tortillasdelarriero.cl";
    $uri = $_SERVER["REQUEST_URI"] ?? "/carta";

    $payload = [
        "data" => [[
            "event_name" => "ViewContent",
            "event_time" => time(),
            "event_id" => $eventId,
            "action_source" => "website",
            "event_source_url" => $scheme . "://" . $host . $uri,
            "user_data" => $userData,
            "custom_data" => [
                "content_name" => "Carta digital",
            ],
        ]],
    ];

    $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($json === false) {
        return;
    }

    $endpoint = "https://graph.facebook.com/" . rawurlencode($datasetId)
        . "/events?access_token=" . rawurlencode($accessToken);

    $curl = curl_init($endpoint);

    if ($curl === false) {
        return;
    }

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 3,
    ]);

    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log("Meta CAPI ViewContent no pudo enviarse; HTTP " . $status);
    }

    curl_close($curl);
}

enviarEventoMetaCarta();

/**
 * Ejecuta solamente procedimientos de lectura conocidos y libera todos los
 * conjuntos de resultados que MariaDB/MySQL genera al utilizar CALL.
 */
function ejecutarProcedimientoLectura(PDO $pdo, string $procedimiento): array
{
    $permitidos = [
        "sp_listar_categorias_publicas",
        "sp_listar_subcategorias_publicas",
        "sp_listar_productos_publicos",
        "sp_listar_precios_publicos",
        "sp_listar_sabores_publicos"
    ];

    if (!in_array($procedimiento, $permitidos, true)) {
        throw new InvalidArgumentException("Procedimiento no permitido.");
    }

    $stmt = $pdo->query("CALL {$procedimiento}()");

    try {
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

        while ($stmt->nextRowset()) {
            // CALL puede devolver conjuntos vacíos adicionales.
        }

        return $resultado;
    } finally {
        $stmt->closeCursor();
    }
}

$ajustesCarta = obtenerAjustesCarta($pdo);
$caracteristicasHabilitadas = $ajustesCarta["caracteristicas_habilitadas"];
$alergenosHabilitados = $ajustesCarta["alergenos_habilitados"];
$categorias = ejecutarProcedimientoLectura($pdo, "sp_listar_categorias_publicas");
$subcategorias = ejecutarProcedimientoLectura($pdo, "sp_listar_subcategorias_publicas");
$productos = ejecutarProcedimientoLectura($pdo, "sp_listar_productos_publicos");
$precios = ejecutarProcedimientoLectura($pdo, "sp_listar_precios_publicos");
$sabores = ejecutarProcedimientoLectura($pdo, "sp_listar_sabores_publicos");

/*
 * Algunas instalaciones conservan una versión anterior del procedimiento de
 * sabores. Los precios de variedades de licores se leen directamente para que
 * los espumantes siempre muestren su valor individual.
 */
$preciosVariedadesLicor = $pdo->query("
    SELECT producto_id, nombre, precio
    FROM sabores_licor
    WHERE activo = 1
      AND precio IS NOT NULL
      AND precio > 0
")->fetchAll(PDO::FETCH_ASSOC);

$precioVariedadPorProductoYNombre = [];

foreach ($preciosVariedadesLicor as $variedadLicor) {
    $claveNombre = mb_strtolower(trim((string) $variedadLicor["nombre"]), "UTF-8");
    $precioVariedadPorProductoYNombre[(int) $variedadLicor["producto_id"]][$claveNombre]
        = (int) $variedadLicor["precio"];
}

foreach ($sabores as &$sabor) {
    $claveNombre = mb_strtolower(trim((string) ($sabor["nombre"] ?? "")), "UTF-8");
    $precioDirecto = $precioVariedadPorProductoYNombre[(int) $sabor["producto_id"]][$claveNombre] ?? null;

    if ($precioDirecto !== null) {
        $sabor["precio"] = $precioDirecto;
    }
}
unset($sabor);

$productosDirectos = [];
$productosPorSubcategoria = [];
$preciosPorProducto = [];
$saboresPorProducto = [];
$subcategoriasPorCategoriaYPadre = [];

/*
 * Solo el Schop Shangri-La se presenta como un producto con tamaños.
 * En administración ambos tamaños continúan siendo productos independientes.
 */
$productosProcesados = [];
$schopShangriLa = null;
$posicionSchopShangriLa = null;

foreach ($productos as $producto) {
    $nombreProducto = trim((string) ($producto["nombre"] ?? ""));

    if (preg_match('/^schop artesanal shangri-la\s*(330|500)\s*cc$/iu', $nombreProducto, $coincidencia)) {
        if ($schopShangriLa === null) {
            $posicionSchopShangriLa = count($productosProcesados);
            $schopShangriLa = $producto;
            $schopShangriLa["nombre"] = "Schop Artesanal Shangri-La";
            $schopShangriLa["variantes_tamano"] = [];
        }

        $schopShangriLa["variantes_tamano"][] = [
            "tamano" => (int) $coincidencia[1],
            "precio" => (int) $producto["precio"],
            "agotado" => (int) $producto["agotado"] === 1
        ];

        if (empty($schopShangriLa["descripcion"]) && !empty($producto["descripcion"])) {
            $schopShangriLa["descripcion"] = $producto["descripcion"];
        }

        continue;
    }

    $productosProcesados[] = $producto;
}

if ($schopShangriLa !== null) {
    usort(
        $schopShangriLa["variantes_tamano"],
        static fn(array $a, array $b): int => $a["tamano"] <=> $b["tamano"]
    );
    array_splice(
        $productosProcesados,
        $posicionSchopShangriLa ?? count($productosProcesados),
        0,
        [$schopShangriLa]
    );
}

foreach ($productosProcesados as $producto) {
    $categoriaId = (int) $producto["categoria_id"];

    if (empty($producto["subcategoria_id"])) {
        $productosDirectos[$categoriaId][] = $producto;
    } else {
        $productosPorSubcategoria[(int) $producto["subcategoria_id"]][] = $producto;
    }
}

foreach ($precios as $precio) {
    $preciosPorProducto[(int) $precio["producto_id"]][] = $precio;
}

foreach ($sabores as $sabor) {
    $saboresPorProducto[(int) $sabor["producto_id"]][] = $sabor;
}

foreach ($subcategorias as $subcategoria) {
    $categoriaId = (int) $subcategoria["categoria_id"];
    $padreId = (int) ($subcategoria["subcategoria_padre_id"] ?? 0);
    $subcategoriasPorCategoriaYPadre[$categoriaId][$padreId][] = $subcategoria;
}

function mostrarProducto(
    array $producto,
    array $preciosPorProducto,
    array $saboresPorProducto,
    bool $caracteristicasHabilitadas,
    bool $alergenosHabilitados
): void {
    $productoId = (int) $producto["id"];
    $variantes = $preciosPorProducto[$productoId] ?? [];
    $saboresProducto = $saboresPorProducto[$productoId] ?? [];
    $variantesTamano = $producto["variantes_tamano"] ?? [];
    $esProductoVino = str_contains(
        mb_strtolower($producto["categoria_nombre"] ?? "", "UTF-8"),
        "vino"
    );
    $esProductoShot = str_starts_with(
        mb_strtolower(trim($producto["nombre"] ?? ""), "UTF-8"),
        "shot"
    );
    $esProductoEspumante = mb_strtolower(
        trim((string) ($producto["categoria_nombre"] ?? "")),
        "UTF-8"
    ) === "licores" && in_array(
        mb_strtolower(trim((string) ($producto["subcategoria_nombre"] ?? "")), "UTF-8"),
        ["espumante", "espumantes"],
        true
    );
    $variedadesEspumante = $esProductoEspumante
        ? array_values(array_filter(
            $saboresProducto,
            static fn(array $opcion): bool => (int) ($opcion["precio"] ?? 0) > 0
        ))
        : [];
    $esProductoTe = $producto["categoria_nombre"] === "Té e Infusiones"
        && $producto["nombre"] === "Té e infusión";
    $requiereSabores = $producto["categoria_nombre"] === "Helados Artesanales"
        || $producto["nombre"] === "Cappuccino";
    $agotado = (!empty($variantesTamano)
            ? count(array_filter($variantesTamano, static fn(array $variante): bool => !$variante["agotado"])) === 0
            : (int) $producto["agotado"] === 1)
        || (($esProductoTe || $requiereSabores) && empty($saboresProducto));
?>
    <div class="col-12">
        <article class="card producto-card shadow-sm<?= (!empty($variantesTamano) || !empty($variedadesEspumante)) ? " producto-card-tamanos" : "" ?>">
            <div class="card-body p-2">
                <div class="producto-horizontal">
                    <div class="producto-foto">
                        <?php if (!empty($producto["imagen"])): ?>
                            <?php
                                $nombreImagen = basename($producto["imagen"]);
                                $rutaImagen = __DIR__ . "/uploads/productos/" . $nombreImagen;
                                $versionImagen = is_file($rutaImagen) ? (string) filemtime($rutaImagen) : "1";
                            ?>
                            <img src="uploads/productos/<?= limpiarTexto(rawurlencode($nombreImagen)) ?>?v=<?= limpiarTexto($versionImagen) ?>"
                                alt="<?= limpiarTexto($producto["nombre"]) ?>" width="115" height="115"
                                loading="lazy" decoding="async">
                        <?php else: ?>
                            <div class="sin-foto">Sin foto</div>
                        <?php endif; ?>
                    </div>

                    <div class="producto-info">
                        <h5 class="card-title mb-1">
                            <?= limpiarTexto($producto["nombre"]) ?>

                            <?php if ((int) $producto["destacado"] === 1): ?>
                                <span class="badge bg-warning text-dark">Destacado</span>
                            <?php endif; ?>

                            <?php if ($agotado): ?>
                                <span class="badge bg-danger">Agotado</span>
                            <?php endif; ?>
                        </h5>

                        <?php if (!empty($producto["descripcion"])): ?>
                            <p class="card-text mb-2"><?= limpiarTexto($producto["descripcion"]) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($producto["etiquetas"])): ?>
                            <?php
                            $etiquetasProducto = array_filter(explode(",", $producto["etiquetas"]));
                            $nombresCaracteristicas = [
                                "vegetariano" => "Vegetariano",
                                "vegano" => "Vegano",
                                "sin-gluten" => "Sin gluten",
                                "picante" => "Picante"
                            ];
                            $nombresAlergenos = [
                                "alergeno-gluten" => "Cereales con gluten",
                                "alergeno-leche" => "Leche y productos lácteos",
                                "alergeno-huevo" => "Huevos",
                                "alergeno-soya" => "Soya",
                                "alergeno-mani" => "Maní",
                                "alergeno-frutos-secos" => "Nueces y frutos secos",
                                "alergeno-pescado" => "Pescados",
                                "alergeno-mariscos" => "Crustáceos y mariscos",
                                "alergeno-sulfitos" => "Sulfitos"
                            ];
                            $caracteristicasProducto = $caracteristicasHabilitadas
                                ? array_intersect_key(
                                    $nombresCaracteristicas,
                                    array_flip($etiquetasProducto)
                                )
                                : [];
                            $alergenosProducto = $alergenosHabilitados
                                ? array_intersect_key(
                                    $nombresAlergenos,
                                    array_flip($etiquetasProducto)
                                )
                                : [];
                            ?>

                            <?php if (!empty($caracteristicasProducto)): ?>
                                <div class="producto-etiquetas" aria-label="Características del producto">
                                    <?php foreach ($caracteristicasProducto as $valor => $texto): ?>
                                        <span class="producto-etiqueta producto-etiqueta-<?= limpiarTexto($valor) ?>">
                                            <?= limpiarTexto($texto) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($alergenosProducto)): ?>
                                <p class="producto-alergenos">
                                    <strong>Alérgenos:</strong>
                                    <?= limpiarTexto(implode(", ", array_values($alergenosProducto))) ?>
                                </p>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($saboresProducto) && empty($variedadesEspumante)): ?>
                            <div class="sabores-producto mb-2">
                                <strong class="sabores-titulo">
                                    <?= $esProductoVino
                                        ? "Cepas disponibles:"
                                        : ($esProductoEspumante
                                            ? "Cepas o variedades disponibles:"
                                            : ($esProductoShot ? "Variedades disponibles:" : "Sabores disponibles:")) ?>
                                </strong>
                                <div class="sabores-lista">
                                    <?php foreach ($saboresProducto as $sabor): ?>
                                        <?php if ($sabor["tipo"] === "te"): ?>
                                            <div class="sabor-te">
                                                <strong><?= limpiarTexto($sabor["nombre"]) ?></strong>
                                                <?php if (!empty($sabor["descripcion"])): ?>
                                                    <span><?= limpiarTexto($sabor["descripcion"]) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="sabor-chip"><?= limpiarTexto($sabor["nombre"]) ?></span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($agotado): ?>
                            <strong class="text-danger fs-5">No disponible</strong>
                        <?php elseif (!empty($variedadesEspumante)): ?>
                            <p class="variedades-precios-titulo">Variedades y precios</p>
                            <div class="precios-tamano" aria-label="Variedades y precios disponibles">
                                <?php foreach ($variedadesEspumante as $variedad): ?>
                                    <div class="precio-tamano">
                                        <span class="precio-tamano-medida"><?= limpiarTexto($variedad["nombre"]) ?></span>
                                        <strong><?= formatoPrecio((int) $variedad["precio"]) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif (!empty($variantesTamano)): ?>
                            <div class="precios-tamano" aria-label="Tamaños y precios disponibles">
                                <?php foreach ($variantesTamano as $varianteTamano): ?>
                                    <div class="precio-tamano<?= $varianteTamano["agotado"] ? " precio-tamano-agotado" : "" ?>">
                                        <span class="precio-tamano-medida">
                                            <?= (int) $varianteTamano["tamano"] ?> cc
                                        </span>
                                        <?php if ($varianteTamano["agotado"]): ?>
                                            <strong>Agotado</strong>
                                        <?php else: ?>
                                            <strong><?= formatoPrecio($varianteTamano["precio"]) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif (!empty($variantes)): ?>
                            <div class="text-success fs-5">
                                <?php foreach ($variantes as $variante): ?>
                                    <div class="precio-variante">
                                        <span><?= limpiarTexto($variante["nombre"]) ?></span>
                                        <strong><?= formatoPrecio($variante["precio"]) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ((int) $producto["precio"] > 0): ?>
                            <strong class="text-success fs-5"><?= formatoPrecio($producto["precio"]) ?></strong>
                        <?php else: ?>
                            <strong class="text-secondary">Consultar precio</strong>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </article>
    </div>
    <?php
}

function subcategoriaTieneContenido(
    int $categoriaId,
    int $subcategoriaId,
    array $productosPorSubcategoria,
    array $arbol
): bool {
    if (!empty($productosPorSubcategoria[$subcategoriaId])) {
        return true;
    }

    foreach ($arbol[$categoriaId][$subcategoriaId] ?? [] as $hija) {
        if (subcategoriaTieneContenido(
            $categoriaId,
            (int) $hija["id"],
            $productosPorSubcategoria,
            $arbol
        )) {
            return true;
        }
    }

    return false;
}

function mostrarSubcategorias(
    int $categoriaId,
    int $padreId,
    int $nivel,
    array $arbol,
    array $productosPorSubcategoria,
    array $preciosPorProducto,
    array $saboresPorProducto,
    bool $caracteristicasHabilitadas,
    bool $alergenosHabilitados
): void {
    foreach ($arbol[$categoriaId][$padreId] ?? [] as $subcategoria) {
        $subcategoriaId = (int) $subcategoria["id"];

        if (!subcategoriaTieneContenido(
            $categoriaId,
            $subcategoriaId,
            $productosPorSubcategoria,
            $arbol
        )) {
            continue;
        }

        /*
         * "Café" se usa solamente como agrupador interno en Cafetería.
         * No mostramos ese título y promovemos sus subcategorías al mismo nivel.
         */
        $esAgrupadorCafe = $nivel === 0
            && mb_strtolower(trim($subcategoria["nombre"]), "UTF-8") === "café"
            && empty($productosPorSubcategoria[$subcategoriaId]);

        if ($esAgrupadorCafe) {
            mostrarSubcategorias(
                $categoriaId,
                $subcategoriaId,
                $nivel,
                $arbol,
                $productosPorSubcategoria,
                $preciosPorProducto,
                $saboresPorProducto,
                $caracteristicasHabilitadas,
                $alergenosHabilitados
            );
            continue;
        }

        $claseBloque = $nivel === 0
            ? "bloque-subcategoria mb-4"
            : "bloque-subcategoria-hija mt-4";
        $etiqueta = $nivel === 0 ? "h3" : "h4";
        $claseTitulo = $nivel === 0
            ? "subcategoria-titulo"
            : "subcategoria-hija-titulo";
    ?>
        <div class="<?= $claseBloque ?>" data-nivel="<?= $nivel ?>">
            <<?= $etiqueta ?> class="<?= $claseTitulo ?>">
                <?= limpiarTexto($subcategoria["nombre"]) ?>
            </<?= $etiqueta ?>>

            <?php if (!empty($productosPorSubcategoria[$subcategoriaId])): ?>
                <div class="row g-3">
                    <?php foreach ($productosPorSubcategoria[$subcategoriaId] as $producto): ?>
                        <?php mostrarProducto(
                            $producto,
                            $preciosPorProducto,
                            $saboresPorProducto,
                            $caracteristicasHabilitadas,
                            $alergenosHabilitados
                        ); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php mostrarSubcategorias(
                $categoriaId,
                $subcategoriaId,
                $nivel + 1,
                $arbol,
                $productosPorSubcategoria,
                $preciosPorProducto,
                $saboresPorProducto,
                $caracteristicasHabilitadas,
                $alergenosHabilitados
            ); ?>
        </div>
<?php
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <!-- Meta Pixel Code -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1549830276005839');
    fbq('track', 'PageView');
    </script>
    <!-- End Meta Pixel Code -->
    <meta charset="UTF-8">
    <title>Carta Digital | Tortillas del Arriero</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Revisa la carta y precios de Tortillas del Arriero en Pinto, Ñuble: restaurante, cafetería, vinos, cervezas, licores, postres y más.">
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="https://www.tortillasdelarriero.cl/carta">

    <meta property="og:locale" content="es_CL">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tortillas del Arriero">
    <meta property="og:title" content="Carta y precios | Tortillas del Arriero">
    <meta property="og:description" content="Consulta nuestra carta digital actualizada de restaurante y cafetería.">
    <meta property="og:url" content="https://www.tortillasdelarriero.cl/carta">
    <meta property="og:image" content="https://www.tortillasdelarriero.cl/logo-blanco-498.png">
    <meta property="og:image:alt" content="Carta digital de El Arriero">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Carta y precios | Tortillas del Arriero">
    <meta name="twitter:description" content="Consulta nuestra carta digital actualizada de restaurante y cafetería.">
    <meta name="twitter:image" content="https://www.tortillasdelarriero.cl/logo-blanco-498.png">

    <meta name="theme-color" content="#263c32">
    <link rel="icon" href="/favicon.ico?v=1" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48.png?v=1">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96.png?v=1">
    <link rel="icon" type="image/png" sizes="512x512" href="/favicon-512.png?v=1">
    <script src="assets/js/analytics.js?v=<?= filemtime(__DIR__ . "/assets/js/analytics.js") ?>" defer></script>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Restaurant",
        "@id": "https://www.tortillasdelarriero.cl/#restaurant",
        "name": "Tortillas del Arriero",
        "alternateName": "El Arriero",
        "url": "https://www.tortillasdelarriero.cl/",
        "logo": "https://www.tortillasdelarriero.cl/logo.png",
        "image": "https://www.tortillasdelarriero.cl/logo-blanco-498.png",
        "menu": "https://www.tortillasdelarriero.cl/carta",
        "telephone": "+56940651683",
        "address": {
            "@type": "PostalAddress",
            "streetAddress": "Ruta N-55 km 42",
            "addressLocality": "Pinto",
            "addressRegion": "Ñuble",
            "addressCountry": "CL"
        },
        "hasMap": "https://share.google/gs457P7f5vqoELAuf",
        "openingHoursSpecification": {
            "@type": "OpeningHoursSpecification",
            "dayOfWeek": [
                "Monday", "Tuesday", "Wednesday", "Thursday",
                "Friday", "Saturday", "Sunday"
            ],
            "opens": "09:00",
            "closes": "20:00"
        },
        "sameAs": [
            "https://www.instagram.com/tortillas_del_arriero/",
            "https://www.facebook.com/tortillas.delarriero"
        ],
        "servesCuisine": ["Chilena", "Cafetería"],
        "priceRange": "$$"
    }
    </script>
    <style><?= file_get_contents(__DIR__ . "/assets/css/carta.css") ?></style>
</head>

<body>

    <main class="container py-4">
        <header class="text-center mb-4">
            <button class="tema-switch" type="button" aria-label="Cambiar a modo oscuro" aria-pressed="false">
                <span class="tema-switch-icono" aria-hidden="true">☾</span>
                <span class="tema-switch-texto">Oscuro</span>
            </button>
            <img src="logo-blanco-498.png"
                width="497" height="203"
                fetchpriority="high"
                alt="Restaurante & Cafetería - El Arriero"
                class="logo mb-3">
            <div class="header-contenido">
                <h1 class="fw-bold text-warning">Carta Digital</h1>
                <p class="text-light mb-1">Restaurante &amp; Cafetería</p>
                <p class="text-secondary mb-0">Pide al garzón y paga presencial con Klap.</p>
            </div>
        </header>

        <nav class="categoria-nav mb-4" aria-label="Categorías de la carta">
            <button class="btn btn-warning btn-sm filtro-categoria" data-categoria="todas">Todas</button>

            <?php foreach ($categorias as $categoria): ?>
                <button class="btn btn-outline-warning btn-sm filtro-categoria"
                    data-categoria="<?= (int) $categoria["id"] ?>">
                    <?= limpiarTexto($categoria["nombre"]) ?>
                </button>
            <?php endforeach; ?>
        </nav>

        <?php foreach ($categorias as $categoria): ?>
            <?php
            $categoriaId = (int) $categoria["id"];
            $nombreCategoriaNormalizado = mb_strtolower($categoria["nombre"], "UTF-8");
            $esCategoriaAlcohol = str_contains($nombreCategoriaNormalizado, "alcohol")
                || str_contains($nombreCategoriaNormalizado, "licor")
                || str_contains($nombreCategoriaNormalizado, "vino")
                || str_contains($nombreCategoriaNormalizado, "cerveza");
            $tieneDirectos = !empty($productosDirectos[$categoriaId]);
            $tieneJerarquia = false;

            foreach ($subcategoriasPorCategoriaYPadre[$categoriaId][0] ?? [] as $raiz) {
                if (subcategoriaTieneContenido(
                    $categoriaId,
                    (int) $raiz["id"],
                    $productosPorSubcategoria,
                    $subcategoriasPorCategoriaYPadre
                )) {
                    $tieneJerarquia = true;
                    break;
                }
            }
            ?>

            <section class="bloque-categoria" data-categoria="<?= $categoriaId ?>">
                <h2 class="mt-4 mb-3 categoria-titulo"><?= limpiarTexto($categoria["nombre"]) ?></h2>

                <?php if ($esCategoriaAlcohol): ?>
                    <aside class="aviso-alcohol" aria-label="Advertencia sobre consumo de alcohol">
                        <img src="assets/img/advertencia-alcohol-menores.png"
                            width="738" height="237" loading="lazy"
                            alt="Advertencia: el consumo de alcohol en menores de 18 años se encuentra prohibido">
                    </aside>
                <?php endif; ?>

                <?php if ($tieneDirectos): ?>
                    <div class="row g-3 mb-4">
                        <?php foreach ($productosDirectos[$categoriaId] as $producto): ?>
                            <?php mostrarProducto(
                                $producto,
                                $preciosPorProducto,
                                $saboresPorProducto,
                                $caracteristicasHabilitadas,
                                $alergenosHabilitados
                            ); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php mostrarSubcategorias(
                    $categoriaId,
                    0,
                    0,
                    $subcategoriasPorCategoriaYPadre,
                    $productosPorSubcategoria,
                    $preciosPorProducto,
                    $saboresPorProducto,
                    $caracteristicasHabilitadas,
                    $alergenosHabilitados
                ); ?>

                <?php if (!$tieneDirectos && !$tieneJerarquia): ?>
                    <p class="text-secondary">Próximamente.</p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <div class="text-center mt-5 mb-3">
        </div>
    </main>

    <footer class="text-center py-3 bg-dark text-light">
        <p class="mb-0">© <?= date("Y") ?> Restaurante &amp; Cafetería - El Arriero. Todos los derechos reservados.</p>
    </footer>

    <a href="#" class="volver-arriba" aria-label="Volver arriba">↑</a>
    <script src="assets/js/carta.js?v=<?= filemtime(__DIR__ . "/assets/js/carta.js") ?>" defer></script>

    <script>
        document.addEventListener("click", function (event) {
            var categoryButton = event.target.closest(".filtro-categoria");

            if (!categoryButton || typeof fbq !== "function") {
                return;
            }

            fbq("trackCustom", "CategoriaCarta", {
                category_name: categoryButton.textContent.trim(),
                category_id: categoryButton.getAttribute("data-categoria") || "all"
            });
        });
    </script>

</body>

</html>
