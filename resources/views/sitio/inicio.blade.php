{{--
    Página del dominio central.

    Se escribe en Blade con los estilos incrustados, sin Inertia ni Vite, a
    propósito: el servidor de producción no tiene Node y `public/build` se sube
    a mano. Una portada que dependiera del bundle se rompería en silencio cada
    vez que el build quedara atrasado, y ésta es la primera pantalla que ve
    quien llega al dominio.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UIPPEX · Seguimiento del Programa Anual y evaluación del desempeño municipal</title>
    <meta name="description" content="Sistema de seguimiento del Programa Anual y evaluación del desempeño para gobiernos municipales mexicanos, bajo el modelo de Presupuesto basado en Resultados Municipal (PbRM). Software libre, en operación.">

    <meta property="og:type" content="website">
    <meta property="og:title" content="UIPPEX · Planeación y evaluación municipal">
    <meta property="og:description" content="Programar, capturar, validar, acreditar y publicar el avance del Programa Anual municipal. Software libre bajo AGPL-3.0.">
    <meta property="og:url" content="https://uippex.com/">
    <meta property="og:image" content="https://uippex.com/img/sitio/consulta-publica.png">

    <link rel="canonical" href="https://uippex.com/">

    <style>
        :root {
            --tinta: #111827;
            --tinta-suave: #4b5563;
            --tinta-tenue: #6b7280;
            --linea: #e5e7eb;
            --fondo: #ffffff;
            --fondo-banda: #f7f8fa;
            --acento: #1e3a5f;
            --acento-claro: #2c5384;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--fondo);
            color: var(--tinta);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto,
                         "Helvetica Neue", Arial, sans-serif;
            font-size: 17px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        a { color: var(--acento); }

        .contenedor {
            max-width: 62rem;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Barra superior */
        .barra {
            border-bottom: 1px solid var(--linea);
        }
        .barra .contenedor {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding-top: 1.1rem;
            padding-bottom: 1.1rem;
        }
        .marca {
            font-weight: 700;
            letter-spacing: 0.14em;
            font-size: 1.05rem;
            color: var(--tinta);
            text-decoration: none;
        }
        .barra nav {
            display: flex;
            gap: 1.5rem;
            font-size: 0.9rem;
        }
        .barra nav a {
            color: var(--tinta-suave);
            text-decoration: none;
        }
        .barra nav a:hover { color: var(--acento); }

        /* Portada */
        .portada { padding: 4.5rem 0 3rem; }
        h1 {
            font-size: 2.35rem;
            line-height: 1.22;
            margin: 0 0 1.1rem;
            letter-spacing: -0.015em;
            max-width: 30ch;
        }
        .entrada {
            font-size: 1.13rem;
            color: var(--tinta-suave);
            max-width: 62ch;
            margin: 0 0 2rem;
        }

        .botones { display: flex; flex-wrap: wrap; gap: 0.85rem; }
        .boton {
            display: inline-block;
            padding: 0.7rem 1.4rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.96rem;
            font-weight: 600;
            border: 1px solid var(--acento);
        }
        .boton-lleno { background: var(--acento); color: #fff; }
        .boton-lleno:hover { background: var(--acento-claro); }
        .boton-vacio { background: transparent; color: var(--acento); }
        .boton-vacio:hover { background: var(--fondo-banda); }

        /* Cifras */
        .cifras {
            border-top: 1px solid var(--linea);
            border-bottom: 1px solid var(--linea);
            background: var(--fondo-banda);
            padding: 2.2rem 0;
        }
        .cifras-rejilla {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }
        .cifra strong {
            display: block;
            font-size: 1.85rem;
            line-height: 1.2;
            color: var(--acento);
            font-variant-numeric: tabular-nums;
        }
        .cifra span {
            font-size: 0.9rem;
            color: var(--tinta-suave);
        }
        .cifras-pie {
            margin: 1.6rem 0 0;
            font-size: 0.9rem;
            color: var(--tinta-tenue);
        }

        /* Secciones */
        section { padding: 3.4rem 0; }
        section + section { border-top: 1px solid var(--linea); }
        h2 {
            font-size: 1.45rem;
            margin: 0 0 1.2rem;
            letter-spacing: -0.01em;
        }
        h3 {
            font-size: 1rem;
            margin: 0 0 0.4rem;
        }
        p { max-width: 68ch; }

        .rejilla-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem 2.5rem;
        }
        .rejilla-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        .rejilla-2 p, .rejilla-3 p { max-width: none; }

        .punto p {
            margin: 0;
            color: var(--tinta-suave);
            font-size: 0.96rem;
        }
        .punto-num {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            color: var(--tinta-tenue);
            margin-bottom: 0.5rem;
        }

        /* Ciclo */
        .ciclo {
            list-style: none;
            padding: 0;
            margin: 0;
            counter-reset: paso;
        }
        .ciclo li {
            counter-increment: paso;
            position: relative;
            padding: 0.9rem 0 0.9rem 3rem;
            border-top: 1px solid var(--linea);
            color: var(--tinta-suave);
            font-size: 0.98rem;
        }
        .ciclo li:last-child { border-bottom: 1px solid var(--linea); }
        .ciclo li::before {
            content: counter(paso);
            position: absolute;
            left: 0;
            top: 0.9rem;
            width: 1.85rem;
            height: 1.85rem;
            border: 1px solid var(--linea);
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--acento);
        }
        .ciclo b { color: var(--tinta); font-weight: 600; }

        /* Capturas */
        figure { margin: 0; }
        /*
         * Las tres capturas tienen proporciones muy distintas —una consulta
         * completa es mucho más alta que una constancia—. Recortarlas a una
         * altura común desde arriba deja la fila pareja y conserva el
         * encabezado de cada pantalla, que es lo que se lee.
         */
        figure img {
            display: block;
            width: 100%;
            height: 15rem;
            object-fit: cover;
            object-position: top center;
            border: 1px solid var(--linea);
            border-radius: 4px;
            background: var(--fondo-banda);
        }
        figcaption {
            font-size: 0.85rem;
            color: var(--tinta-tenue);
            margin-top: 0.6rem;
        }

        /* Adopción */
        .via {
            border: 1px solid var(--linea);
            border-radius: 6px;
            padding: 1.6rem;
        }
        .via-destacada { border-color: var(--acento); }
        .via ul {
            margin: 0.9rem 0 0;
            padding-left: 1.1rem;
            color: var(--tinta-suave);
            font-size: 0.95rem;
        }
        .via li { margin-bottom: 0.4rem; }
        .via-etiqueta {
            display: inline-block;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: var(--tinta-tenue);
            margin-bottom: 0.6rem;
        }
        .via-destacada .via-etiqueta { color: var(--acento); }

        /* Contacto */
        .contacto { background: var(--fondo-banda); }
        .contacto-ligas {
            display: flex;
            flex-wrap: wrap;
            gap: 0.85rem;
            margin-top: 1.4rem;
        }

        /* Pie */
        footer {
            border-top: 1px solid var(--linea);
            padding: 2.2rem 0 3rem;
            font-size: 0.87rem;
            color: var(--tinta-tenue);
        }
        footer p { max-width: 72ch; margin: 0 0 0.6rem; }

        @media (max-width: 720px) {
            body { font-size: 16px; }
            h1 { font-size: 1.85rem; }
            .portada { padding: 3rem 0 2.2rem; }
            .cifras-rejilla { grid-template-columns: 1fr; gap: 1.1rem; }
            .rejilla-2, .rejilla-3 { grid-template-columns: 1fr; }
            .barra nav { display: none; }
        }
    </style>
</head>
<body>

@php
    $contacto = config('uippex.contacto');
    $referencia = config('uippex.referencia');
    $repositorio = config('uippex.repositorio');
@endphp

<header class="barra">
    <div class="contenedor">
        <a href="/" class="marca">UIPPEX</a>
        <nav>
            <a href="#sistema">El sistema</a>
            <a href="#adopcion">Cómo se adopta</a>
            <a href="#contacto">Contacto</a>
        </nav>
    </div>
</header>

<div class="portada">
    <div class="contenedor">
        <h1>El Programa Anual municipal, con rastro y a la vista del ciudadano.</h1>
        <p class="entrada">
            UIPPEX es un sistema de seguimiento del Programa Anual y evaluación
            del desempeño para gobiernos municipales mexicanos, construido sobre
            el modelo de Presupuesto basado en Resultados Municipal (PbRM). Cada
            dependencia captura su avance, la Unidad de Planeación lo valida y el
            resultado queda publicado sin necesidad de una solicitud de
            transparencia.
        </p>
        <div class="botones">
            <a class="boton boton-lleno" href="{{ $referencia['consulta'] }}" target="_blank" rel="noreferrer">Ver una instalación en operación</a>
            <a class="boton boton-vacio" href="#contacto">Hablar sobre tu municipio</a>
        </div>
    </div>
</div>

<div class="cifras">
    <div class="contenedor">
        <div class="cifras-rejilla">
            @foreach ($referencia['cifras'] as [$numero, $etiqueta])
                <div class="cifra">
                    <strong>{{ $numero }}</strong>
                    <span>{{ $etiqueta }}</span>
                </div>
            @endforeach
        </div>
        <p class="cifras-pie">
            Cifras del ejercicio {{ $referencia['ejercicio'] }} en
            <strong>{{ $referencia['municipio'] }}</strong>, la instalación de
            referencia. No es una demostración: es el sistema con el que ese
            ayuntamiento rinde su avance programático.
        </p>
    </div>
</div>

<section id="problema">
    <div class="contenedor">
        <h2>El problema que resuelve</h2>
        <p style="color: var(--tinta-suave); margin-bottom: 2rem;">
            En la mayoría de los municipios, el ciclo de programación y
            seguimiento vive en hojas de cálculo que van y vienen por correo o en
            memoria USB. De ahí salen tres problemas que no son de software sino
            de gobierno.
        </p>
        <div class="rejilla-3">
            <div class="punto">
                <span class="punto-num">01</span>
                <h3>No hay rastro</h3>
                <p>
                    El archivo que llega a Planeación no permite distinguir un
                    dato capturado en tiempo de uno completado a fin de
                    trimestre.
                </p>
            </div>
            <div class="punto">
                <span class="punto-num">02</span>
                <h3>La evidencia se pierde</h3>
                <p>
                    El número viaja en la hoja; el oficio, la lista de asistencia
                    o la fotografía se quedan en la computadora de quien capturó.
                </p>
            </div>
            <div class="punto">
                <span class="punto-num">03</span>
                <h3>El ciudadano no ve nada</h3>
                <p>
                    El avance programático existe, pero no en una forma
                    consultable sin una solicitud de transparencia de por medio.
                </p>
            </div>
        </div>
    </div>
</section>

<section id="sistema">
    <div class="contenedor">
        <h2>El ciclo completo, sobre una sola base por municipio</h2>
        <ol class="ciclo">
            <li><b>Programar.</b> Las actividades sustantivas de cada dependencia con sus metas trimestrales, vinculadas al Plan de Desarrollo Municipal.</li>
            <li><b>Capturar.</b> El enlace de cada dependencia reporta su avance mensual y adjunta el soporte documental. Sólo ve lo suyo.</li>
            <li><b>Validar.</b> La Unidad de Planeación revisa, valida o devuelve, y autoriza las reconducciones cuando la meta cambia.</li>
            <li><b>Acreditar.</b> Cada validación genera una constancia con folio y código QR, verificable por cualquiera sin cuenta.</li>
            <li><b>Publicar.</b> El avance por dependencia queda en consulta abierta, en la misma base y sin trabajo extra de captura.</li>
        </ol>
    </div>
</section>

<section id="pantallas">
    <div class="contenedor">
        <h2>Cómo se ve</h2>
        <div class="rejilla-3">
            <figure>
                <img src="/img/sitio/consulta-publica.png" alt="Consulta pública del avance por dependencia" loading="lazy">
                <figcaption>Consulta pública del avance, sin cuenta.</figcaption>
            </figure>
            <figure>
                <img src="/img/sitio/consulta-dependencia.png" alt="Detalle del avance de una dependencia" loading="lazy">
                <figcaption>Detalle por dependencia y actividad.</figcaption>
            </figure>
            <figure>
                <img src="/img/sitio/verificacion-ramt.png" alt="Verificación de una constancia por folio" loading="lazy">
                <figcaption>Verificación de una constancia por folio.</figcaption>
            </figure>
        </div>
        <p style="margin-top: 1.6rem; font-size: 0.93rem;">
            Las tres pantallas son públicas y están en línea. Puedes
            <a href="{{ $referencia['consulta'] }}" target="_blank" rel="noreferrer">recorrer la consulta</a>
            o <a href="{{ $referencia['folio'] }}" target="_blank" rel="noreferrer">verificar una constancia real</a>
            ahora mismo.
        </p>
    </div>
</section>

<section id="adopcion">
    <div class="contenedor">
        <h2>Cómo se adopta</h2>
        <p style="color: var(--tinta-suave); margin-bottom: 2rem;">
            El sistema es software libre bajo licencia AGPL-3.0. Un municipio
            puede instalarlo por su cuenta, sin pagar nada y sin pedir permiso.
            Hay quien prefiere no hacerlo solo.
        </p>
        <div class="rejilla-2">
            <div class="via">
                <span class="via-etiqueta">Por tu cuenta</span>
                <h3>Instalación libre</h3>
                <ul>
                    <li>Código completo y documentado en el repositorio público.</li>
                    <li>Sin costo de licencia, sin límite de dependencias ni de usuarios.</li>
                    <li>Los datos se quedan en la infraestructura del municipio.</li>
                    <li>Requiere un área de sistemas con manejo de Laravel y PostgreSQL.</li>
                </ul>
                <p style="margin-top: 1rem; font-size: 0.93rem;">
                    <a href="{{ $repositorio }}" target="_blank" rel="noreferrer">Ver el repositorio y los pasos de instalación &rarr;</a>
                </p>
            </div>
            <div class="via via-destacada">
                <span class="via-etiqueta">Con acompañamiento</span>
                <h3>Implementación y soporte</h3>
                <ul>
                    <li>Puesta en marcha, carga del programa anual y capacitación a los enlaces.</li>
                    <li><b>Carga masiva desde el archivo TXT del sistema estatal:</b> el programa anual completo se da de alta en una sola operación, en lugar de capturarse actividad por actividad.</li>
                    <li>Operación en servidor administrado, con respaldos y actualizaciones.</li>
                    <li>Acompañamiento durante el cierre trimestral y ante el órgano fiscalizador.</li>
                </ul>
                <p style="margin-top: 1rem; font-size: 0.93rem;">
                    <a href="#contacto">Pedir una propuesta para tu municipio &rarr;</a>
                </p>
            </div>
        </div>
    </div>
</section>

<section id="contacto" class="contacto">
    <div class="contenedor">
        <h2>Contacto</h2>
        <p style="color: var(--tinta-suave);">
            Si en tu ayuntamiento el seguimiento del Programa Anual todavía vive
            en hojas de cálculo, escríbeme. Reviso tu caso sin costo y te digo
            con franqueza si el sistema te sirve o no.
        </p>
        <div class="contacto-ligas">
            @if ($contacto['whatsapp'])
                <a class="boton boton-lleno"
                   href="https://wa.me/{{ $contacto['whatsapp'] }}?text={{ rawurlencode('Hola, vi UIPPEX y me interesa para mi municipio.') }}"
                   target="_blank" rel="noreferrer">
                    WhatsApp{{ $contacto['whatsapp_visible'] ? ' · ' . $contacto['whatsapp_visible'] : '' }}
                </a>
            @endif
            <a class="boton boton-vacio" href="mailto:{{ $contacto['correo'] }}?subject={{ rawurlencode('UIPPEX para mi municipio') }}">
                {{ $contacto['correo'] }}
            </a>
        </div>
    </div>
</section>

<footer>
    <div class="contenedor">
        <p>
            UIPPEX &mdash; Sistema de seguimiento del Programa Anual y evaluación
            del desempeño municipal. &copy; {{ date('Y') }} Germán Guillén.
        </p>
        <p>
            Software libre bajo licencia
            <a href="{{ $repositorio }}/blob/main/LICENSE" target="_blank" rel="noreferrer">GNU AGPL-3.0</a>.
            Código fuente en
            <a href="{{ $repositorio }}" target="_blank" rel="noreferrer">github.com/Goderlive/uippex</a>.
            El módulo de carga masiva descrito arriba se distribuye por separado
            bajo términos comerciales y no forma parte del código publicado.
        </p>
    </div>
</footer>

</body>
</html>
