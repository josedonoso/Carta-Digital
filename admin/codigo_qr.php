<?php

require_once "../includes/auth.php";
require_once "../includes/config.php";
require_once "../includes/helpers.php";

$urlPublica = rtrim(valorConfiguracion("APP_PUBLIC_URL", "") ?? "", "/");

if ($urlPublica !== "") {
    $urlCarta = $urlPublica . BASE_URL . "/carta";
} else {
    $httpsDirecto = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    $httpsProxy = strtolower($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https";
    $protocolo = ($httpsDirecto || $httpsProxy) ? "https" : "http";
    $host = $_SERVER["HTTP_HOST"] ?? "localhost";
    $urlCarta = $protocolo . "://" . $host . BASE_URL . "/carta";
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Código QR de la carta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/admin.css?v=5" rel="stylesheet">
    <link href="../assets/css/codigo_qr.css?v=2" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"
        integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA=="
        crossorigin="anonymous" referrerpolicy="no-referrer" defer></script>
    <script src="../assets/js/codigo_qr.js?v=2" defer></script>
</head>

<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark no-imprimir">
        <div class="container">
            <a href="dashboard.php" class="navbar-brand">← Panel</a>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
        </div>
    </nav>

    <main class="container py-4">
        <section class="qr-panel card shadow-sm">
            <div class="card-body">
                <div class="no-imprimir">
                    <h1 class="h3 mb-2">Código QR de la carta</h1>
                    <p class="text-muted">Escribe la dirección pública que abrirán tus clientes.</p>

                    <label for="url-carta" class="form-label">URL de la carta</label>
                    <div class="input-group mb-2">
                        <input type="url" id="url-carta" class="form-control" value="<?= limpiarTexto($urlCarta) ?>" required>
                        <button type="button" id="generar-qr" class="btn btn-primary">Generar</button>
                    </div>

                    <?php if (str_contains($host, "localhost") || str_contains($host, "127.0.0.1")): ?>
                        <div class="alert alert-warning">
                            Esta dirección usa localhost y solo funciona en este computador. Para imprimir el QR definitivo,
                            reemplázala por el dominio o la IP accesible desde los teléfonos de tus clientes.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="qr-impresion">
                    <img src="../logo.png" alt="El Arriero" class="qr-logo">
                    <h2>Escanea nuestra carta</h2>
                    <p>Restaurante &amp; Cafetería</p>
                    <div id="qr-canvas" aria-label="Código QR de la carta"></div>
                    <strong>El Arriero</strong>
                    <small id="qr-url-texto"></small>
                </div>

                <div class="qr-acciones no-imprimir">
                    <button type="button" id="imprimir-qr" class="btn btn-primary">Imprimir QR</button>
                    <button type="button" id="descargar-qr" class="btn btn-outline-success">Descargar PNG</button>
                </div>
            </div>
        </section>
    </main>
</body>

</html>
