<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Sitio central
|--------------------------------------------------------------------------
|
| Datos de la página pública en el dominio raíz. Van por entorno y no en la
| plantilla, para que cambiar un teléfono no requiera un despliegue.
|
| El número de WhatsApp se escribe con lada internacional y sin signos:
| 52 + diez dígitos, por ejemplo 5217221234567 para un celular de Toluca.
|
*/

return [

    'contacto' => [
        'correo' => env('UIPPEX_CORREO', 'contacto@uippex.com'),
        'whatsapp' => env('UIPPEX_WHATSAPP'),
        'whatsapp_visible' => env('UIPPEX_WHATSAPP_VISIBLE'),
    ],

    'repositorio' => 'https://github.com/Goderlive/uippex',

    /*
     * La instalación de referencia. Es el argumento más fuerte del sitio: no
     * es una maqueta, es un municipio operando. Se dejan como configuración
     * para que las cifras se puedan actualizar sin tocar la plantilla.
     */
    'referencia' => [
        'municipio' => 'Calimaya, Estado de México',
        'consulta' => 'https://calimaya.uippex.com/transparencia',
        'folio' => 'https://calimaya.uippex.com/auditar/ramt/8ba0fbdb-d12f-42e4-8764-a8c0fcfc6a22',
        'cifras' => [
            ['29', 'dependencias'],
            ['544', 'actividades programadas'],
            ['3,200+', 'reportes validados'],
        ],
        'ejercicio' => '2026',
    ],

];
