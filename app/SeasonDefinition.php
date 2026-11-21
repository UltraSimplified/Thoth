<?php

namespace App;

enum SeasonDefinition: string
{
    case Meteorological = 'meteorological';
    case Astronomical = 'astronomical';
    case Celtic = 'celtic';

    /**
     * The definition's name as shown beside the Season period.
     */
    public function label(): string
    {
        return match ($this) {
            self::Meteorological => 'Meteorological',
            self::Astronomical => 'Astronomical',
            self::Celtic => 'Celtic fire festivals',
        };
    }
}
