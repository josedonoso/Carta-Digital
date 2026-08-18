<?php

/* ==========================================
   LIMPIAR TEXTO PARA MOSTRAR EN HTML
========================================== */
function limpiarTexto($texto)
{
    return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8");
}

/* ==========================================
   FORMATO PRECIO CHILENO
========================================== */
function formatoPrecio($precio)
{
    return '$' . number_format((int) $precio, 0, ',', '.');
}

/* ==========================================
   DETECTAR SI UN PRODUCTO ES HELADO
========================================== */
function esHelado($nombre)
{
    $nombre = mb_strtolower($nombre ?? "", "UTF-8");

    return str_contains($nombre, "helado");
}

/* ==========================================
   REDIRECCIONAR
========================================== */
function redireccionar($url)
{
    header("Location: " . $url);
    exit;
}

/* ==========================================
   PROTECCIÓN CSRF PARA FORMULARIOS ADMIN
========================================== */
function tokenCsrf(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function validarCsrf(?string $token): bool
{
    return isset($_SESSION["csrf_token"])
        && is_string($token)
        && hash_equals($_SESSION["csrf_token"], $token);
}

function exigirCsrf(): void
{
    if (!validarCsrf($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("La solicitud no es válida. Recarga la página e inténtalo nuevamente.");
    }
}

/* ==========================================
   VALIDAR EXTENSIÓN DE IMAGEN
========================================== */
function esImagenPermitida($nombreArchivo)
{
    $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
    $permitidas = ["jpg", "jpeg", "png", "webp"];

    return in_array($extension, $permitidas);
}

/* ==========================================
   RECORTAR MÁRGENES TRANSPARENTES
========================================== */
function recortarMargenesTransparentes($imagen): array
{
    $ancho = imagesx($imagen);
    $alto = imagesy($imagen);
    $limiteAlpha = 118;

    $tieneContenido = static function ($imagen, int $x, int $y) use ($limiteAlpha): bool {
        $color = imagecolorat($imagen, $x, $y);
        $alpha = ($color >> 24) & 0x7F;

        return $alpha < $limiteAlpha;
    };

    $arriba = 0;
    for (; $arriba < $alto; $arriba++) {
        for ($x = 0; $x < $ancho; $x++) {
            if ($tieneContenido($imagen, $x, $arriba)) {
                break 2;
            }
        }
    }

    if ($arriba === $alto) {
        return [$imagen, false];
    }

    $abajo = $alto - 1;
    for (; $abajo > $arriba; $abajo--) {
        for ($x = 0; $x < $ancho; $x++) {
            if ($tieneContenido($imagen, $x, $abajo)) {
                break 2;
            }
        }
    }

    $izquierda = 0;
    for (; $izquierda < $ancho; $izquierda++) {
        for ($y = $arriba; $y <= $abajo; $y++) {
            if ($tieneContenido($imagen, $izquierda, $y)) {
                break 2;
            }
        }
    }

    $derecha = $ancho - 1;
    for (; $derecha > $izquierda; $derecha--) {
        for ($y = $arriba; $y <= $abajo; $y++) {
            if ($tieneContenido($imagen, $derecha, $y)) {
                break 2;
            }
        }
    }

    $anchoContenido = $derecha - $izquierda + 1;
    $altoContenido = $abajo - $arriba + 1;
    $margen = max(4, (int) round(max($anchoContenido, $altoContenido) * 0.04));

    $xRecorte = max(0, $izquierda - $margen);
    $yRecorte = max(0, $arriba - $margen);
    $anchoRecorte = min($ancho, $derecha + $margen + 1) - $xRecorte;
    $altoRecorte = min($alto, $abajo + $margen + 1) - $yRecorte;

    // Evitar recomprimir imágenes que prácticamente no tienen margen transparente.
    if ($anchoRecorte >= $ancho * 0.96 && $altoRecorte >= $alto * 0.96) {
        return [$imagen, false];
    }

    if (function_exists("imagecrop")) {
        $recortada = imagecrop($imagen, [
            "x" => $xRecorte,
            "y" => $yRecorte,
            "width" => $anchoRecorte,
            "height" => $altoRecorte
        ]);
    } else {
        $recortada = imagecreatetruecolor($anchoRecorte, $altoRecorte);

        if ($recortada) {
            imagealphablending($recortada, false);
            imagesavealpha($recortada, true);
            $transparente = imagecolorallocatealpha($recortada, 0, 0, 0, 127);
            imagefilledrectangle($recortada, 0, 0, $anchoRecorte, $altoRecorte, $transparente);
            imagecopy(
                $recortada,
                $imagen,
                0,
                0,
                $xRecorte,
                $yRecorte,
                $anchoRecorte,
                $altoRecorte
            );
        }
    }

    return $recortada ? [$recortada, true] : [$imagen, false];
}

/* ==========================================
   SUBIR IMAGEN DE PRODUCTO
========================================== */
function subirImagenProducto($archivo)
{
    if (empty($archivo["name"])) {
        return null;
    }

    if (($archivo["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException("No se pudo recibir la imagen.");
    }

    if (($archivo["size"] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException("La imagen no puede superar los 5 MB.");
    }

    $rutaTemporal = $archivo["tmp_name"] ?? "";
    $infoImagen = @getimagesize($rutaTemporal);
    $tiposPermitidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    if (!$infoImagen || !in_array($infoImagen[2], $tiposPermitidos, true)) {
        throw new RuntimeException("El archivo debe ser una imagen JPG, PNG o WEBP válida.");
    }

    $puedeOptimizar = (
        !function_exists("imagecreatefromstring") ||
        !function_exists("imagecreatetruecolor") ||
        !function_exists("imagecopyresampled") ||
        !function_exists("imagewebp")
    ) === false;

    $carpetaDestino = __DIR__ . "/../uploads/productos/";

    if (!is_dir($carpetaDestino)) {
        if (!mkdir($carpetaDestino, 0755, true) && !is_dir($carpetaDestino)) {
            throw new RuntimeException("No se pudo crear la carpeta de imágenes.");
        }
    }

    if (!$puedeOptimizar) {
        $extensiones = [
            IMAGETYPE_JPEG => "jpg",
            IMAGETYPE_PNG => "png",
            IMAGETYPE_WEBP => "webp"
        ];
        $nombreImagen = bin2hex(random_bytes(16)) . "." . $extensiones[$infoImagen[2]];
        $rutaFinal = $carpetaDestino . $nombreImagen;

        if (!move_uploaded_file($rutaTemporal, $rutaFinal)) {
            throw new RuntimeException("No se pudo guardar la imagen del producto.");
        }

        return $nombreImagen;
    }

    $contenido = file_get_contents($rutaTemporal);
    $imagenOriginal = $contenido !== false ? @imagecreatefromstring($contenido) : false;

    if (!$imagenOriginal) {
        throw new RuntimeException("No se pudo procesar la imagen.");
    }

    [$imagenRecortada, $fueRecortada] = recortarMargenesTransparentes($imagenOriginal);

    if ($fueRecortada) {
        imagedestroy($imagenOriginal);
        $imagenOriginal = $imagenRecortada;
    }

    $ancho = imagesx($imagenOriginal);
    $alto = imagesy($imagenOriginal);
    $maximo = 1600;
    $escala = min(1, $maximo / max($ancho, $alto));
    $nuevoAncho = max(1, (int) round($ancho * $escala));
    $nuevoAlto = max(1, (int) round($alto * $escala));

    if ($escala < 1) {
        $imagenFinal = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        if (!$imagenFinal) {
            imagedestroy($imagenOriginal);
            throw new RuntimeException("No se pudo crear la imagen redimensionada.");
        }

        // Conservar la transparencia de las imágenes PNG y WEBP.
        imagealphablending($imagenFinal, false);
        imagesavealpha($imagenFinal, true);
        $transparente = imagecolorallocatealpha($imagenFinal, 0, 0, 0, 127);
        imagefilledrectangle($imagenFinal, 0, 0, $nuevoAncho, $nuevoAlto, $transparente);

        $redimensionada = imagecopyresampled(
            $imagenFinal,
            $imagenOriginal,
            0,
            0,
            0,
            0,
            $nuevoAncho,
            $nuevoAlto,
            $ancho,
            $alto
        );

        imagedestroy($imagenOriginal);

        if (!$redimensionada) {
            imagedestroy($imagenFinal);
            throw new RuntimeException("No se pudo redimensionar la imagen.");
        }
    } else {
        $imagenFinal = $imagenOriginal;
    }

    $nombreImagen = bin2hex(random_bytes(16)) . ".webp";
    $rutaFinal = $carpetaDestino . $nombreImagen;

    if (!imagewebp($imagenFinal, $rutaFinal, 78)) {
        imagedestroy($imagenFinal);
        throw new RuntimeException("No se pudo guardar la imagen optimizada.");
    }

    imagedestroy($imagenFinal);

    return $nombreImagen;
}

function eliminarImagenProducto(?string $nombreImagen): bool
{
    if (empty($nombreImagen)) {
        return true;
    }

    $nombreSeguro = basename($nombreImagen);

    if ($nombreSeguro !== $nombreImagen) {
        return false;
    }

    $rutaImagen = __DIR__ . "/../uploads/productos/" . $nombreSeguro;

    return !is_file($rutaImagen) || @unlink($rutaImagen);
}

function esJugoNatural($nombre)
{
    $nombre = mb_strtolower($nombre ?? "", "UTF-8");

    return str_contains($nombre, "jugo natural")
        || str_contains($nombre, "jugos naturales")
        || str_contains($nombre, "jugo");
}
