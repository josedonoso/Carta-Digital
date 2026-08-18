<?php
// La portada siempre se valida con el servidor, pero puede usar la caché de
// navegación del navegador para volver atrás sin recargar todos los recursos.
header("Cache-Control: no-cache, must-revalidate");

require_once __DIR__ . "/includes/conexion.php";
require_once __DIR__ . "/includes/horarios.php";

$horarioLocal = obtenerHorarioLocal($pdo);
$ahoraSantiago = new DateTimeImmutable("now", new DateTimeZone("America/Santiago"));
$estadoHorarioLocal = calcularEstadoHorarioLocal($ahoraSantiago->format("H:i"), $horarioLocal);
$estadoLocal = $estadoHorarioLocal["clave"];
$textoEstadoLocal = $estadoHorarioLocal["texto"];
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
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1549830276005839&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
    <meta charset="UTF-8">
    <title>Tortillas del Arriero en Pinto | Restaurante y Cafetería</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Tortillas del Arriero, restaurante y cafetería en Pinto, Ñuble, conocido por sus tortillas al rescoldo. Revisa nuestra carta digital actualizada.">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="https://www.tortillasdelarriero.cl/">

    <meta property="og:locale" content="es_CL">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tortillas del Arriero">
    <meta property="og:title" content="Tortillas del Arriero en Pinto | Restaurante y Cafetería">
    <meta property="og:description" content="Restaurante y cafetería en Pinto, Ñuble, conocido por sus tortillas al rescoldo. Revisa nuestra carta digital.">
    <meta property="og:url" content="https://www.tortillasdelarriero.cl/">
    <meta property="og:image" content="https://www.tortillasdelarriero.cl/imagen-redes-v2.jpg">
    <meta property="og:image:secure_url" content="https://www.tortillasdelarriero.cl/imagen-redes-v2.jpg">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Tortillas del Arriero">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Tortillas del Arriero en Pinto | Restaurante y Cafetería">
    <meta name="twitter:description" content="Restaurante y cafetería en Pinto, Ñuble, conocido por sus tortillas al rescoldo. Revisa nuestra carta digital.">
    <meta name="twitter:image" content="https://www.tortillasdelarriero.cl/imagen-redes-v2.jpg">
    <meta name="twitter:image:alt" content="Tortillas del Arriero">

    <link rel="icon" href="/favicon.ico?v=1" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48.png?v=1">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96.png?v=1">
    <link rel="icon" type="image/png" sizes="512x512" href="/favicon-512.png?v=1">
    <link href="assets/css/index.css?v=<?= filemtime(__DIR__ . "/assets/css/index.css") ?>" rel="stylesheet">
    <script src="assets/js/analytics.js?v=<?= filemtime(__DIR__ . "/assets/js/analytics.js") ?>" defer></script>
    <script src="assets/js/index.js?v=<?= filemtime(__DIR__ . "/assets/js/index.js") ?>" defer></script>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [
            {
                "@type": "WebSite",
                "@id": "https://www.tortillasdelarriero.cl/#website",
                "url": "https://www.tortillasdelarriero.cl/",
                "name": "Tortillas del Arriero",
                "alternateName": "El Arriero",
                "inLanguage": "es-CL"
            },
            {
                "@type": "Restaurant",
                "@id": "https://www.tortillasdelarriero.cl/#restaurant",
                "name": "Tortillas del Arriero",
                "alternateName": "El Arriero",
                "url": "https://www.tortillasdelarriero.cl/",
                "logo": "https://www.tortillasdelarriero.cl/logo.png",
                "image": "https://www.tortillasdelarriero.cl/imagen-redes-v2.jpg",
                "description": "Restaurante y cafetería en Pinto, Ñuble, conocido por sus tortillas al rescoldo y cocina chilena.",
                "menu": "https://www.tortillasdelarriero.cl/carta",
                "telephone": "+56940651683",
                "address": {
                    "@type": "PostalAddress",
                    "streetAddress": "Ruta N-55 km 42",
                    "addressLocality": "Pinto",
                    "addressRegion": "Ñuble",
                    "addressCountry": "CL"
                },
                "hasMap": "https://maps.apple/p/_~NoV-AQ8gyNLc",
                "geo": {
                    "@type": "GeoCoordinates",
                    "latitude": -36.816234,
                    "longitude": -71.721771
                },
                "openingHoursSpecification": {
                    "@type": "OpeningHoursSpecification",
                    "dayOfWeek": [
                        "Monday", "Tuesday", "Wednesday", "Thursday",
                        "Friday", "Saturday", "Sunday"
                    ],
                    "opens": <?= json_encode($horarioLocal["hora_apertura"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
                    "closes": <?= json_encode($horarioLocal["hora_cierre"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
                },
                "sameAs": [
                    "https://www.instagram.com/tortillas_del_arriero/",
                    "https://www.facebook.com/tortillas.delarriero"
                ],
                "servesCuisine": ["Chilena", "Cafetería"],
                "priceRange": "$$"
            }
        ]
    }
    </script>

</head>

<body class="inicio">

    <main class="inicio-wrapper">
        <section class="inicio-card" aria-labelledby="titulo-principal">
            <div class="inicio-presentacion">
                <p class="inicio-etiqueta">Pinto · Ñuble</p>

                <h1 id="titulo-principal">Restaurant & Cafetería</h1>

                <img src="assets/img/logo-arriero-360.webp" class="logo" alt="Logo El Arriero"
                    width="360" height="179"
                    loading="eager" fetchpriority="high">

                <p class="inicio-instruccion">
                    Escanea, revisa la carta y pide al garzón.
                </p>

                <a href="carta" class="btn-ver-carta" onclick="if (typeof fbq === 'function') { fbq('track', 'ViewContent', {content_name: 'Carta digital'}); }">
                    <span>Ver carta</span>
                    <svg aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </a>
            </div>

            <div class="inicio-datos">
                <section class="ubicacion-card" aria-labelledby="titulo-ubicacion">
                    <div class="seccion-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="2.5"/>
                        </svg>
                    </div>

                    <div class="ubicacion-contenido">
                        <p class="seccion-etiqueta">Encuéntranos</p>
                        <h2 id="titulo-ubicacion">Camino a las Termas de Chillán</h2>

                        <address>
                            Ruta N-55 km 42<br>
                            Pinto, Región de Ñuble
                        </address>

                        <dl class="datos-local">
                            <div>
                                <dt>Horario</dt>
                                <dd class="horario-detalle">
                                    <span>
                                        Todos los días ·
                                        <?= htmlspecialchars($horarioLocal["hora_apertura"], ENT_QUOTES, "UTF-8") ?>
                                        a
                                        <?= htmlspecialchars($horarioLocal["hora_cierre"], ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                    <span class="estado-local estado-<?= htmlspecialchars($estadoLocal, ENT_QUOTES, "UTF-8") ?>"
                                        data-estado-local
                                        data-hora-por-abrir="<?= htmlspecialchars($horarioLocal["hora_por_abrir"], ENT_QUOTES, "UTF-8") ?>"
                                        data-hora-apertura="<?= htmlspecialchars($horarioLocal["hora_apertura"], ENT_QUOTES, "UTF-8") ?>"
                                        data-hora-por-cerrar="<?= htmlspecialchars($horarioLocal["hora_por_cerrar"], ENT_QUOTES, "UTF-8") ?>"
                                        data-hora-cierre="<?= htmlspecialchars($horarioLocal["hora_cierre"], ENT_QUOTES, "UTF-8") ?>"
                                        aria-live="polite">
                                        <?= htmlspecialchars($textoEstadoLocal, ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt>Teléfono</dt>
                                <dd><a href="tel:+56940651683">+56 9 4065 1683</a></dd>
                            </div>
                        </dl>

                        <div class="mapas-enlaces" aria-label="Aplicaciones de mapas">
                            <a class="btn-mapa google-maps"
                                href="https://www.google.com/maps/search/?api=1&amp;query=-36.816234%2C-71.721771"
                                target="_blank"
                                rel="noopener noreferrer"
                                data-mapa="google_maps">
                                <span class="mapa-icono" aria-hidden="true">
                                    <svg viewBox="0 0 24 24">
                                        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/>
                                        <circle cx="12" cy="10" r="2.5"/>
                                    </svg>
                                </span>
                                <span>Google Maps</span>
                            </a>

                            <a class="btn-mapa waze"
                                href="https://www.waze.com/ul?ll=-36.816234%2C-71.721771&amp;z=17"
                                target="_blank"
                                rel="noopener noreferrer"
                                data-mapa="waze">
                                <span class="mapa-icono" aria-hidden="true">
                                    <svg viewBox="0 0 24 24">
                                        <path d="M20.5 11a8.5 8.5 0 0 1-8.5 8.5H8.5L5 22v-3.7A8.5 8.5 0 1 1 20.5 11Z"/>
                                        <circle cx="9" cy="11" r=".8"/>
                                        <circle cx="15" cy="11" r=".8"/>
                                        <path d="M9 15c1.8 1.2 4.2 1.2 6 0"/>
                                    </svg>
                                </span>
                                <span>Waze</span>
                            </a>

                            <a class="btn-mapa apple-maps"
                                href="https://maps.apple/p/_~NoV-AQ8gyNLc"
                                target="_blank"
                                rel="noopener noreferrer"
                                data-mapa="apple_maps">
                                <span class="mapa-icono" aria-hidden="true">
                                    <svg viewBox="0 0 24 24">
                                        <path d="m9 18-6 3V6l6-3 6 3 6-3v15l-6 3-6-3Z"/>
                                        <path d="M9 3v15M15 6v15"/>
                                    </svg>
                                </span>
                                <span>Mapas Apple</span>
                            </a>
                        </div>
                    </div>
                </section>

                <section class="redes-card" aria-labelledby="titulo-redes">
                    <div>
                        <p class="seccion-etiqueta">Síguenos</p>
                        <h2 id="titulo-redes">Novedades de El Arriero</h2>
                        <p>Conoce nuestros productos y novedades en redes sociales.</p>
                    </div>

                    <div class="redes-enlaces">
                        <a class="red-social instagram"
                            href="https://www.instagram.com/tortillas_del_arriero/"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-red="instagram"
                            aria-label="Visitar Instagram de Tortillas del Arriero">
                            <span class="red-icono" aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <rect x="3" y="3" width="18" height="18" rx="5"/>
                                    <circle cx="12" cy="12" r="4"/>
                                    <circle cx="17.5" cy="6.5" r="1"/>
                                </svg>
                            </span>
                            <span class="red-texto">
                                <strong>Instagram</strong>
                                <small>@tortillas_del_arriero</small>
                            </span>
                            <span class="red-flecha" aria-hidden="true">↗</span>
                        </a>

                        <a class="red-social facebook"
                            href="https://www.facebook.com/tortillas.delarriero"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-red="facebook"
                            aria-label="Visitar Facebook de Tortillas del Arriero">
                            <span class="red-icono" aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <path d="M14 8h3V4h-3c-3 0-5 2-5 5v3H6v4h3v5h4v-5h3l1-4h-4V9c0-.6.4-1 1-1Z"/>
                                </svg>
                            </span>
                            <span class="red-texto">
                                <strong>Facebook</strong>
                                <small>Tortillas del Arriero</small>
                            </span>
                            <span class="red-flecha" aria-hidden="true">↗</span>
                        </a>

                        <a class="red-social whatsapp"
                            href="https://wa.me/56940651683"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-red="whatsapp"
                            aria-label="Contactar por WhatsApp a Tortillas del Arriero">
                            <span class="red-icono" aria-hidden="true">
                                <svg viewBox="0 0 24 24">
                                    <path d="M20 11.6a8 8 0 0 1-11.8 7L4 20l1.4-4A8 8 0 1 1 20 11.6Z"/>
                                    <path d="M8.6 8.2c.2-.5.5-.5.8-.5h.4c.2 0 .4.1.5.4l.7 1.7c.1.3 0 .5-.1.7l-.5.6c-.2.2-.1.4 0 .6.6 1 1.4 1.8 2.5 2.3.2.1.4.1.6-.1l.8-1c.2-.2.4-.2.7-.1l1.6.8c.3.1.5.3.5.5 0 .3-.2 1.4-.8 1.9-.5.5-1.3.8-2.1.7-1.1-.1-2.5-.6-4.1-2-1.9-1.7-2.8-3.7-2.9-4.9 0-.6.2-1.2.4-1.6Z"/>
                                </svg>
                            </span>
                            <span class="red-texto">
                                <strong>WhatsApp</strong>
                                <small>Escríbenos al +56 9 4065 1683</small>
                            </span>
                            <span class="red-flecha" aria-hidden="true">↗</span>
                        </a>
                    </div>
                </section>
            </div>
        </section>
    </main>


    <script>
        document.addEventListener("click", function (event) {
            var link = event.target.closest("a[href]");

            if (!link || typeof fbq !== "function") {
                return;
            }

            var href = link.getAttribute("href") || "";
            var network = link.getAttribute("data-red") || "";

            if (href.indexOf("tel:") === 0) {
                fbq("track", "Contact", { contact_method: "phone" });
                return;
            }

            if (href.indexOf("wa.me/") !== -1 || network === "whatsapp") {
                fbq("track", "Contact", { contact_method: "whatsapp" });
                return;
            }

            if (
                href.indexOf("google.com/maps") !== -1 ||
                href.indexOf("waze.com/") !== -1 ||
                href.indexOf("maps.apple") !== -1
            ) {
                var mapProvider = href.indexOf("waze.com/") !== -1
                    ? "waze"
                    : (href.indexOf("maps.apple") !== -1 ? "apple_maps" : "google_maps");

                fbq("track", "FindLocation", { map_provider: mapProvider });
                return;
            }

            if (network === "instagram" || network === "facebook") {
                fbq("trackCustom", "ClicRedSocial", { social_network: network });
            }
        });
    </script>

</body>

</html>
