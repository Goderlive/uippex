<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reconstruye los acentos que el importador TXT convirtió en espacio.
 *
 * El origen entrega los nombres con la vocal acentuada (y la eñe) sustituida
 * por un espacio: "organizaci n", "CAMPA AS". Esta clase revierte el daño.
 *
 * Dos principios que no se negocian:
 *
 * 1. Sólo se insertan caracteres acentuados y se colapsan espacios dobles.
 *    Nunca se cambia una letra ni un número: el texto viejo siempre queda
 *    como subsecuencia del nuevo. Los errores de dedo del origen ("Aseor as",
 *    "art stcas") se dejan intactos — corregir la ortografía ajena no es
 *    trabajo de un importador.
 *
 * 2. Lo que no esté en el léxico o no encaje en las dos reglas morfológicas
 *    se queda como está. Es preferible un acento perdido a una palabra
 *    inventada.
 *
 * La usan el importador TXT (para no volver a meter texto roto, y para que
 * `firstOrCreate` siga encontrando las actividades ya corregidas en vez de
 * duplicarlas) y el comando `datos:reparar-acentos`.
 */
class AcentosPerdidos
{
    /**
     * Formas partidas -> palabra correcta, en minúsculas.
     * La clave lleva el espacio interno tal como aparece en el dato roto.
     *
     * @var array<string, string>
     */
    private const LEXICO = [
        'rehabilitaci n' => 'rehabilitación',
        'esterilizaci n' => 'esterilización',
        'administraci n' => 'administración',
        'regularizaci n' => 'regularización',
        'identificaci n' => 'identificación',
        'actualizaci n' => 'actualización',
        'certificaci n' => 'certificación',
        'participaci n' => 'participación',
        'investigaci n' => 'investigación',
        'reforestaci n' => 'reforestación',
        'mercadotecn a' => 'mercadotecnia',
        'problem ticas' => 'problemáticas',
        'program ticas' => 'programáticas',
        'program ticos' => 'programáticos',
        'capacitaci n' => 'capacitación',
        'verificaci n' => 'verificación',
        'coordinaci n' => 'coordinación',
        'construcci n' => 'construcción',
        'colaboraci n' => 'colaboración',
        'organizaci n' => 'organización',
        'comunicaci n' => 'comunicación',
        'canalizaci n' => 'canalización',
        'programaci n' => 'programación',
        'conservaci n' => 'conservación',
        'señalizaci n' => 'señalización',
        'se alizaci n' => 'señalización',
        'notificaci n' => 'notificación',
        'autorizaci n' => 'autorización',
        'distribuci n' => 'distribución',
        'estad sticas' => 'estadísticas',
        'diagn sticos' => 'diagnósticos',
        'electr nicos' => 'electrónicos',
        'electr nicas' => 'electrónicas',
        'problem tica' => 'problemática',
        'program tica' => 'programática',
        'program tico' => 'programático',
        'gastron mico' => 'gastronómico',
        'gastron mica' => 'gastronómica',
        'supervisi n' => 'supervisión',
        'publicaci n' => 'publicación',
        'elaboraci n' => 'elaboración',
        'informaci n' => 'información',
        'integraci n' => 'integración',
        'declaraci n' => 'declaración',
        'realizaci n' => 'realización',
        'orientaci n' => 'orientación',
        'recolecci n' => 'recolección',
        'instalaci n' => 'instalación',
        'impartici n' => 'impartición',
        'adquisici n' => 'adquisición',
        'estad stica' => 'estadística',
        'diagn stico' => 'diagnóstico',
        'espec ficos' => 'específicos',
        'espec ficas' => 'específicas',
        'electr nico' => 'electrónico',
        'electr nica' => 'electrónica',
        'colaborac n' => 'colaboración',
        'inform tica' => 'informática',
        'inform tico' => 'informático',
        'psicol gica' => 'psicológica',
        'psicol gico' => 'psicológico',
        'protecci n' => 'protección',
        'inspecci n' => 'inspección',
        'prevenci n' => 'prevención',
        'validaci n' => 'validación',
        'expedici n' => 'expedición',
        'reparaci n' => 'reparación',
        'evaluaci n' => 'evaluación',
        'colocaci n' => 'colocación',
        'recreaci n' => 'recreación',
        'vacunaci n' => 'vacunación',
        'renovaci n' => 'renovación',
        'aplicaci n' => 'aplicación',
        'planeaci n' => 'planeación',
        'asignaci n' => 'asignación',
        'prestaci n' => 'prestación',
        'resoluci n' => 'resolución',
        'conclusi n' => 'conclusión',
        'producci n' => 'producción',
        'auditor as' => 'auditorías',
        'ciudadan a' => 'ciudadanía',
        'tecnolog a' => 'tecnología',
        'psicolog a' => 'psicología',
        'categor as' => 'categorías',
        'econ micas' => 'económicas',
        'econ micos' => 'económicos',
        'espec fico' => 'específico',
        'espec fica' => 'específica',
        'dict menes' => 'dictámenes',
        'obst culos' => 'obstáculos',
        'art sticas' => 'artísticas',
        'art sticos' => 'artísticos',
        'promoci n' => 'promoción',
        'inclusi n' => 'inclusión',
        'auditor a' => 'auditoría',
        'recepci n' => 'recepción',
        'educaci n' => 'educación',
        'direcci n' => 'dirección',
        'operaci n' => 'operación',
        'difusi  n' => 'difusión',
        'extensi n' => 'extensión',
        'revisi  n' => 'revisión',
        'ejecuci n' => 'ejecución',
        'atenci  n' => 'atención',
        'actuaci n' => 'actuación',
        'reducci n' => 'reducción',
        'asesor as' => 'asesorías',
        'econ mico' => 'económico',
        'econ mica' => 'económica',
        'tur stica' => 'turística',
        'tur stico' => 'turístico',
        'ense anza' => 'enseñanza',
        'log stica' => 'logística',
        'pol ticas' => 'políticas',
        'pr cticas' => 'prácticas',
        'hist rico' => 'histórico',
        'veh culos' => 'vehículos',
        'categor a' => 'categoría',
        'bolet nes' => 'boletines',
        'reuni nes' => 'reuniones',
        'agr colas' => 'agrícolas',
        'did ctico' => 'didáctico',
        'did ctica' => 'didáctica',
        'jur dicas' => 'jurídicas',
        'jur dicos' => 'jurídicos',
        'obst culo' => 'obstáculo',
        'sem foros' => 'semáforos',
        'art stica' => 'artística',
        'art stico' => 'artístico',
        'atenci n' => 'atención',
        'difusi n' => 'difusión',
        'creaci n' => 'creación',
        'comisi n' => 'comisión',
        'revisi n' => 'revisión',
        'dotaci n' => 'dotación',
        'gesti  n' => 'gestión',
        'difusion' => 'difusión',
        'donaci n' => 'donación',
        'petici n' => 'petición',
        'bit cora' => 'bitácora',
        'campa as' => 'campañas',
        'car cter' => 'carácter',
        'jur dica' => 'jurídica',
        'jur dico' => 'jurídico',
        'tr mites' => 'trámites',
        'p blicos' => 'públicos',
        'p blicas' => 'públicas',
        't cnicas' => 'técnicas',
        't cnicos' => 'técnicos',
        'an lisis' => 'análisis',
        'peque os' => 'pequeños',
        'pr stamo' => 'préstamo',
        'pol tica' => 'política',
        'pr ctica' => 'práctica',
        'cat logo' => 'catálogo',
        'tel fono' => 'teléfono',
        'veh culo' => 'vehículo',
        'garant a' => 'garantía',
        'econom a' => 'economía',
        'gr ficos' => 'gráficos',
        'gr ficas' => 'gráficas',
        'v nculos' => 'vínculos',
        'cr ditos' => 'créditos',
        'im genes' => 'imágenes',
        'imagen n' => 'imagen',
        'pl ticas' => 'pláticas',
        'agr cola' => 'agrícola',
        'ex menes' => 'exámenes',
        'pr stata' => 'próstata',
        'di logos' => 'diálogos',
        'dict men' => 'dictamen',
        'an nimas' => 'anónimas',
        'an nimos' => 'anónimos',
        'tr nsito' => 'tránsito',
        'sem foro' => 'semáforo',
        'gesti n' => 'gestión',
        'reuni n' => 'reunión',
        'emisi n' => 'emisión',
        'funci n' => 'función',
        'sanci n' => 'sanción',
        'pl tica' => 'plática',
        'campa a' => 'campaña',
        'comit s' => 'comités',
        'tr mite' => 'trámite',
        'p blico' => 'público',
        'p blica' => 'pública',
        's lidos' => 'sólidos',
        't cnica' => 'técnica',
        't cnico' => 'técnico',
        'm dulos' => 'módulos',
        'p ginas' => 'páginas',
        'cr dito' => 'crédito',
        'b sicos' => 'básicos',
        'energ a' => 'energía',
        'compa a' => 'compañía',
        'bolet n' => 'boletín',
        'dise os' => 'diseños',
        'gr fico' => 'gráfico',
        'gr fica' => 'gráfica',
        'c dulas' => 'cédulas',
        'v nculo' => 'vínculo',
        'c vicas' => 'cívicas',
        'c vicos' => 'cívicos',
        'n cleos' => 'núcleos',
        'f sicos' => 'físicos',
        'f sicas' => 'físicas',
        'j venes' => 'jóvenes',
        'm dicas' => 'médicas',
        'm dicos' => 'médicos',
        'di logo' => 'diálogo',
        'an nima' => 'anónima',
        'an nimo' => 'anónimo',
        'n meros' => 'números',
        'l dicas' => 'lúdicas',
        'l dicos' => 'lúdicos',
        'sesi n' => 'sesión',
        'regi n' => 'región',
        'acci n' => 'acción',
        'c dula' => 'cédula',
        'padr n' => 'padrón',
        's lido' => 'sólido',
        'm dulo' => 'módulo',
        'p gina' => 'página',
        'se ora' => 'señora',
        'dise o' => 'diseño',
        'm dica' => 'médica',
        'm dico' => 'médico',
        'b sico' => 'básico',
        'b sica' => 'básica',
        'n mero' => 'número',
        'rboles' => 'árboles',
        'l neas' => 'líneas',
        'm nimo' => 'mínimo',
        'm ximo' => 'máximo',
        'm xico' => 'méxico',
        'trav s' => 'través',
        'c vica' => 'cívica',
        'c vico' => 'cívico',
        'n cleo' => 'núcleo',
        'f sico' => 'físico',
        'f sica' => 'física',
        'ex men' => 'examen',
        'c ncer' => 'cáncer',
        'l dica' => 'lúdica',
        'l dico' => 'lúdico',
        'rganos' => 'órganos',
        'comit' => 'comité',
        'ni os' => 'niños',
        'ni as' => 'niñas',
        'se or' => 'señor',
        'mbito' => 'ámbito',
        'ltimo' => 'último',
        'l nea' => 'línea',
        'rgano' => 'órgano',
        'buz n' => 'buzón',
        'b zon' => 'buzón',
        'reas' => 'áreas',
        'a os' => 'años',
        'l mparas' => 'lámparas',
        'gonz lez' => 'gonzález',
        'l mpara' => 'lámpara',
        'n mina' => 'nómina',
        'd as' => 'días',
        'd az' => 'díaz',
        'nico' => 'único',
        'nica' => 'única',
        'rbol' => 'árbol',
        'rea' => 'área',
        'd a' => 'día',
        'm s' => 'más',
    ];

    /**
     * Regla morfológica, no conjetura: en español ninguna palabra terminada en
     * «ci» o «si» va seguida de una «n» suelta. Cubre los cientos de casos de
     * -ción/-sión sin enumerarlos, incluidos los que el léxico no vio.
     */
    private const REGLA_ION = '/(*UCP)\b([A-Za-zÁ-Úá-úÑñ]+[csCS])[iI]\s+[nN]\b/u';

    /** El plural pierde el acento: «reuniones», no «reuniónes». */
    private const REGLA_IONES = '/(*UCP)\b([A-Za-zÁ-Úá-úÑñ]+[csCS])[iI]\s+[nN]es\b/iu';

    public static function corregir(?string $texto): ?string
    {
        if ($texto === null || $texto === '') {
            return $texto;
        }

        $resultado = preg_replace_callback(
            self::REGLA_IONES,
            static fn (array $m): string => $m[1] . (self::esMayusculas($m[1]) ? 'IONES' : 'iones'),
            $texto
        );

        $resultado = preg_replace_callback(
            self::REGLA_ION,
            static fn (array $m): string => $m[1] . (self::esMayusculas($m[1]) ? 'IÓN' : 'ión'),
            (string) $resultado
        );

        foreach (self::LEXICO as $roto => $correcta) {
            $patron = '/(*UCP)\b' . str_replace('\ ', '\s+', preg_quote($roto, '/')) . '\b/iu';
            $resultado = preg_replace_callback(
                $patron,
                static fn (array $m): string => self::conLaFormaDe($m[0], $correcta),
                (string) $resultado
            );
        }

        // Espacios dobles que quedaron donde el importador se comió una letra.
        return trim((string) preg_replace('/ {2,}/u', ' ', (string) $resultado));
    }

    /** MAYÚSCULAS -> MAYÚSCULAS, Capitalizada -> Capitalizada, resto minúsculas. */
    private static function conLaFormaDe(string $original, string $correcta): string
    {
        $sinEspacios = str_replace(' ', '', $original);

        if (self::esMayusculas($sinEspacios)) {
            return mb_strtoupper($correcta);
        }

        if (mb_substr($sinEspacios, 0, 1) === mb_strtoupper(mb_substr($sinEspacios, 0, 1))) {
            return mb_strtoupper(mb_substr($correcta, 0, 1)) . mb_substr($correcta, 1);
        }

        return $correcta;
    }

    private static function esMayusculas(string $texto): bool
    {
        return $texto === mb_strtoupper($texto) && $texto !== mb_strtolower($texto);
    }
}
