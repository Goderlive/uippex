<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Sexo autodeclarado de las personas registradas en el sistema.
 *
 * El dato es opcional y autodeclarado. Un valor nulo en base de datos significa
 * "sin capturar", que no es lo mismo que NoDeclarado ("la persona prefirió no
 * declararlo"): el reporte de composición distingue ambos casos.
 */
enum Sex: string
{
    case Mujer = 'mujer';
    case Hombre = 'hombre';
    case NoBinario = 'no_binario';
    case NoDeclarado = 'no_declarado';

    public function label(): string
    {
        return match ($this) {
            self::Mujer => 'Mujer',
            self::Hombre => 'Hombre',
            self::NoBinario => 'No binario',
            self::NoDeclarado => 'Prefiero no declararlo',
        };
    }

    /**
     * Opciones para los <select> del frontend.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case) => ['value' => $case->value, 'label' => $case->label()],
            self::cases(),
        );
    }

    /**
     * Valores aceptados por las reglas de validación.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
