# UIPPEX

Sistema de seguimiento del Programa Anual y evaluación del desempeño para
gobiernos municipales mexicanos, bajo el modelo de Presupuesto basado en
Resultados Municipal (PbRM).

Está en operación en el municipio de **Calimaya, Estado de México**, con 29
dependencias, 544 actividades y más de 3,200 reportes de avance validados en el
ejercicio 2026.

- **Sitio del proyecto:** <https://uippex.com>
- **Consulta pública, sin cuenta:** <https://calimaya.uippex.com/transparencia>
- **Verificación de una constancia por folio:**
  <https://calimaya.uippex.com/auditar/ramt/8ba0fbdb-d12f-42e4-8764-a8c0fcfc6a22>

---

## El problema que resuelve

Cada dependencia municipal se compromete al inicio del ejercicio a un conjunto
de actividades sustantivas con metas trimestrales. Cada mes debe reportar cuánto
avanzó y con qué evidencia; la Unidad de Información, Planeación, Programación y
Evaluación (UIPPE) debe validar ese avance y rendirlo ante el cabildo y el
órgano fiscalizador.

En la mayoría de los municipios ese ciclo vive en hojas de cálculo que van y
vienen por correo o en memoria USB. De ahí salen tres problemas que no son de
software sino de gobierno:

1. **No hay rastro de quién reportó qué y cuándo.** El archivo que llega a
   Planeación no permite distinguir un dato capturado en tiempo de uno
   completado a fin de trimestre.
2. **La evidencia se pierde.** El número viaja en la hoja; el oficio, la lista
   de asistencia o la fotografía se quedan en la computadora de quien capturó.
3. **El ciudadano no puede ver nada.** El avance programático existe, pero no en
   una forma consultable sin solicitud de transparencia de por medio.

UIPPEX cierra el ciclo completo —programar, capturar, validar, acreditar y
publicar— sobre una sola base de datos por municipio.

---

## Qué hace

**Programa anual.** Estructura de dependencia → unidad administrativa → actividad
sustantiva, con metas mensuales o trimestrales y unidad de medida por actividad.

**Captura mensual con evidencia.** El enlace de cada dependencia reporta el valor
alcanzado y adjunta el documento que lo respalda. Un reporte sin validar no suma
al avance.

**Validación en dos pasos.** El enlace reporta, Planeación valida. Sólo los
reportes validados cuentan en los tableros y en la consulta pública, y esa regla
está escrita en la propia consulta para que el ciudadano sepa qué está mirando.

**Constancia trimestral (RAMT) verificable.** Cuando una dependencia completa
todos sus reportes del trimestre, el sistema emite un acuse en PDF con folio
UUID y firma de seguridad. Cualquier persona con el folio puede abrir la página
de verificación y ver el detalle mes por mes, sin cuenta y sin pedir permiso. Es
la diferencia entre un PDF que alguien dice haber emitido y un documento que se
puede comprobar contra la fuente.

**Reconducciones programáticas.** Flujo formal para modificar metas a mitad de
ejercicio: captura, envío a validación, aprobación y dictamen en PDF.

**Consulta pública.** Tablero abierto con el avance de cada dependencia y el
detalle por área. Usa exactamente el mismo motor de cálculo que el tablero
interno: el ciudadano y el director ven el mismo número, no dos versiones.

**Capacitaciones y composición del personal.** Registro de sesiones y asistentes,
con desagregación por sexo y reporte en PDF.

**Multi-municipio.** Una sola instalación atiende a varios ayuntamientos, cada
uno en su propio subdominio y su propia base de datos. Los datos de un municipio
no son alcanzables desde otro ni por error de programación: la separación es de
conexión, no de filtro `WHERE`.

---

## Cómo se ve

**Consulta pública del avance programático.** Sin cuenta, con corte al mes en
curso.

![Consulta pública del avance](docs/capturas/consulta-publica.png)

**Detalle de una dependencia,** con el desglose por área y por actividad.

![Detalle de una dependencia](docs/capturas/consulta-dependencia.png)

**Verificación de una constancia RAMT** a partir de su folio.

![Verificación de constancia RAMT](docs/capturas/verificacion-ramt.png)

---

## Roles

| Rol | Qué puede hacer |
| --- | --- |
| `Enlace-Dependencia` | Captura el avance mensual de su dependencia y adjunta evidencia. Descarga sus constancias RAMT. |
| `PMD-Planeación` | Valida o devuelve reportes, administra el programa anual (dependencias, áreas, actividades, metas), registra capacitaciones y emite reportes. |
| `Super-Admin` | Todo lo anterior, más la configuración municipal (identidad gráfica, periodo administrativo). |

Los permisos se resuelven en las rutas con `spatie/laravel-permission`; no hay
pantalla accesible sin rol declarado.

---

## Arquitectura

| | |
| --- | --- |
| Backend | Laravel 12, PHP 8.2+ |
| Frontend | Inertia.js 2 + React 18, Tailwind CSS 3, Vite 7 |
| Base de datos | PostgreSQL 16 |
| Multi-tenancy | `stancl/tenancy` 3, una base por municipio, identificación por subdominio |
| Permisos | `spatie/laravel-permission` |
| PDF | `barryvdh/laravel-dompdf` |
| Panel de administración central | Filament 5, en `/admin` |

**Sobre la separación por municipio.** El *landlord* (`uippe_landlord`) guarda el
padrón de municipios, sus dominios y los catálogos comunes del Estado de México
—sectores general y auxiliar, proyectos presupuestales del OSFEM—. Cada municipio
tiene su propia base `uippe_municipio_<id>` con sus dependencias, actividades,
reportes y evidencias. Las migraciones de municipio viven en
`database/migrations/tenant/`, separadas de las del landlord.

Una consecuencia práctica que conviene saber al extender el sistema: dentro de un
municipio, `stancl/tenancy` etiqueta toda llamada al caché, y el store `database`
no soporta etiquetas. Para proteger un endpoint público se usa `throttle` en la
ruta, no caché.

---

## Instalación

Requisitos: PHP 8.2 o superior, Composer 2, PostgreSQL 16, Node 20 (sólo para
compilar la interfaz).

```bash
git clone https://github.com/Goderlive/uippex.git
cd uippex

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Ajusta en `.env` la conexión a PostgreSQL y el dominio central. `APP_URL` debe
ser el dominio raíz; los municipios cuelgan de él como subdominios.

Registra el dominio raíz en `config/tenancy.php`, bajo `central_domains`. Si
sirves en `uippex.com`, ahí va `uippex.com`; en desarrollo, `localhost`.

Crea la base del landlord y migra:

```bash
createdb uippe_landlord
php artisan migrate
```

Da de alta un municipio. Cada uno crea su propia base al momento:

```bash
php artisan tinker
```

```php
$t = App\Models\Tenant::create(['id' => 'calimaya']);
$t->domains()->create(['domain' => 'calimaya.uippex.com']);
```

Migra y siembra los roles dentro del municipio:

```bash
php artisan tenants:migrate
php artisan tenants:seed --class=RolesSeeder
```

Compila la interfaz:

```bash
npm run build
```

El municipio queda en `https://calimaya.uippex.com`, con su consulta pública en
`/transparencia`.

### Comandos propios

| Comando | Para qué |
| --- | --- |
| `php artisan datos:reparar-acentos --tenant=<id>` | Reconstruye los acentos que un origen en TXT convirtió en espacio (`organizaci n` → `organización`). Simula por omisión; escribe con `--aplicar` y deja los valores anteriores en `storage`. |
| `php artisan cat:migrate-legacy` | Importa los catálogos del OSFEM desde una base MySQL heredada. |

---

## Dónde está la raya entre lo publicado y lo comercial

El sistema completo que opera un municipio está en este repositorio. Hay una
excepción, y conviene decirla de frente en lugar de que se descubra leyendo el
código.

**El módulo de carga masiva desde archivo TXT no está aquí.** Toma el layout del
programa anual tal como lo entrega el sistema estatal y da de alta todas las
actividades con sus metas trimestrales en una sola operación, en lugar de
capturarlas una por una. Es el componente comercial del proyecto y se distribuye
por separado.

**Su ausencia no rompe nada.** El repositorio está construido para funcionar sin
él, no para funcionar a medias:

- `routes/tenant.php` y `bootstrap/app.php` cargan las rutas del módulo dentro
  de un `file_exists`.
- `HandleInertiaRequests` decide con `class_exists` si el botón de importación
  siquiera aparece en la interfaz.

Una instalación limpia arranca, migra y opera. Simplemente no muestra esa
opción. Las actividades se dan de alta desde la interfaz de administración del
programa anual, y la captura, la validación, las constancias, las
reconducciones, la consulta pública y los reportes son idénticos con módulo o
sin él.

Si te sirve tener la carga masiva, o quieres acompañamiento para poner el
sistema en marcha en tu municipio, está en <https://uippex.com>.

---

## Limitaciones conocidas

Se enumeran aquí para que quien evalúe el sistema no tenga que descubrirlas por
su cuenta:

- **La batería de pruebas es la que trae Laravel de fábrica** y no cubre el
  dominio del PbRM. Es deuda reconocida, no cobertura real.
- **El cumplimiento no se limita al 100%** a propósito: si una dependencia
  reporta más de lo programado, el número lo refleja. Eso deja a la vista los
  casos donde la meta y el reporte no comparten unidad de medida —una meta de
  «1 apoyo» contra 100 apoyos entregados— que es un problema de programación, no
  de cálculo, y conviene que se vea en lugar de quedar oculto tras un tope.
- **La vinculación con el Plan de Desarrollo Municipal está modelada pero
  depende de que el municipio capture sus ejes y temas.** Si se cargan las
  actividades desde un origen que no los trae, quedan colgando de un tema
  genérico.
- **El estado de un reporte distingue validado de no validado, pero no separa
  «en revisión» de «devuelto».**

---

## Licencia

Copyright © 2026 Germán Guillén.

Este programa es software libre bajo la **GNU Affero General Public License,
versión 3 o posterior**. El texto completo está en [`LICENSE`](LICENSE).

En corto, lo que eso significa para un municipio y para quien quiera construir
sobre esto:

- **Puedes usarlo, estudiarlo, modificarlo y compartirlo**, sin pagar nada y sin
  pedir permiso.
- **Si lo modificas y lo ofreces como servicio a través de la red** —que es la
  forma normal de usar este sistema—, tienes que poner las modificaciones a
  disposición de quienes lo usan, bajo esta misma licencia. Es lo que distingue
  a la AGPL de otras licencias libres, y está aquí a propósito: lo que se
  construya sobre una herramienta pública debe volver a ser público.
- **No hay garantía.** Lo dice la licencia y conviene leerlo antes de instalarlo
  en un ayuntamiento.

El módulo de carga masiva descrito arriba no forma parte de este repositorio y
por lo tanto no está cubierto por esta licencia; se distribuye por separado bajo
términos comerciales.
