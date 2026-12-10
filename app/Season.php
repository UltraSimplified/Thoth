<?php

namespace App;

/**
 * Every season the three season definitions name. Meteorological and astronomical seasons share the four
 * quarter names; the Celtic ones are named for the fire festival that opens them.
 */
enum Season: string
{
    case Spring = 'spring';
    case Summer = 'summer';
    case Autumn = 'autumn';
    case Winter = 'winter';
    case Imbolc = 'imbolc';
    case Beltane = 'beltane';
    case Lughnasadh = 'lughnasadh';
    case Samhain = 'samhain';

    /**
     * The season as SeasonCalendar names it, such as "Samhain".
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * The season a SeasonCalendar name stands for.
     */
    public static function named(string $name): self
    {
        return self::from(strtolower($name));
    }
}
