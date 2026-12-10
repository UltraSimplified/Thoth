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

    /**
     * The definition's four seasons, in the order they come round from the start of its year.
     *
     * @return list<Season>
     */
    public function seasons(): array
    {
        return match ($this) {
            self::Meteorological, self::Astronomical => [Season::Spring, Season::Summer, Season::Autumn, Season::Winter],
            self::Celtic => [Season::Samhain, Season::Imbolc, Season::Beltane, Season::Lughnasadh],
        };
    }
}
