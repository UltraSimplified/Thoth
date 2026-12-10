<?php

namespace App\Services;

use App\BirthCardRole;
use App\Models\Card;
use App\Season;
use App\SeasonDefinition;
use App\Stats\SeasonCalendar;
use Carbon\CarbonImmutable;

/**
 * What the sky is doing now, for the small card on the Today screen: the Moon's phase and sign, the Sun's sign,
 * when the next new and full moons fall, the season under the member's chosen definition, and the Thoth cards
 * the date's zodiac position calls up.
 */
final class SkyToday
{
    public function __construct(
        private readonly BirthCards $dateCards,
        private readonly SeasonCalendar $seasons,
        private readonly SeasonImageStore $seasonImages,
    ) {}

    /**
     * @return array{
     *     sun: array{sign: string, degree: int, enters: array{sign: string, date: string, label: string, days: int}},
     *     moon: array{sign: string, degree: int},
     *     phase: array{key: string, name: string, waxing: bool, illumination: int, age: float, elongation: float},
     *     next: array{newMoon: array{date: string, label: string, days: int}, fullMoon: array{date: string, label: string, days: int}},
     *     season: array{key: string, name: string, label: string, definition: string, image: string, start: array{date: string, label: string}, end: array{date: string, label: string}, day: int, length: int, next: array{name: string, date: string, label: string, days: int}},
     *     cards: list<array{role: string, name: string, title: string|null, url: string}>
     * }
     */
    public function forInstant(CarbonImmutable $now, SeasonDefinition $seasonDefinition): array
    {
        $today = $now->setTimezone((string) config('app.timezone'))->startOfDay();

        $sunLongitude = Zodiac::sunLongitudeAt($now);
        $moonLongitude = Sky::moonLongitudeAt($now);
        $elongation = Sky::elongationAt($now);
        $phase = Sky::phaseFor($elongation);

        return [
            'sun' => [
                'sign' => Zodiac::signOf($sunLongitude),
                'degree' => (int) floor(fmod($sunLongitude, 30)),
                'enters' => ['sign' => Zodiac::signOf($sunLongitude + 30)] + $this->day(Sky::nextSunSignEntry($now), $today),
            ],
            'moon' => [
                'sign' => Zodiac::signOf($moonLongitude),
                'degree' => (int) floor(fmod($moonLongitude, 30)),
            ],
            'phase' => $phase + [
                'illumination' => (int) round(Sky::illuminationAt($now) * 100),
                'age' => round(Sky::ageFor($elongation), 1),
                'elongation' => round($elongation, 1),
            ],
            'next' => [
                'newMoon' => $this->day(Sky::nextElongation($now, 0), $today),
                'fullMoon' => $this->day(Sky::nextElongation($now, 180), $today),
            ],
            'season' => $this->seasonOn($today, $seasonDefinition),
            'cards' => $this->cardsFor($today),
        ];
    }

    /**
     * The season a day falls in, with how far into it the day is, when the next one begins, and its image: the
     * member's own, or the standard one.
     *
     * @return array{key: string, name: string, label: string, definition: string, image: string, start: array{date: string, label: string}, end: array{date: string, label: string}, day: int, length: int, next: array{name: string, date: string, label: string, days: int}}
     */
    private function seasonOn(CarbonImmutable $today, SeasonDefinition $definition): array
    {
        $season = $this->seasons->seasonOn($today, $definition);
        $next = $this->seasons->seasonOn($season['end']->addDay(), $definition);
        $key = Season::named($season['name']);

        return [
            'key' => $key->value,
            'name' => $season['name'],
            'label' => $season['label'],
            'definition' => $definition->label(),
            'image' => $this->seasonImages->url($definition, $key),
            'start' => ['date' => $season['start']->toDateString(), 'label' => $season['start']->translatedFormat('j M Y')],
            'end' => ['date' => $season['end']->toDateString(), 'label' => $season['end']->translatedFormat('j M Y')],
            'day' => (int) $season['start']->diffInDays($today) + 1,
            'length' => (int) $season['start']->diffInDays($season['end']) + 1,
            'next' => ['name' => $next['name']] + $this->day($next['start'], $today),
        ];
    }

    /**
     * The Sun-sign Atu, the decan card and the court card for a date, which are the birth-card rules applied
     * to the day. The birth Atus come from the digits of a birth date, which says nothing about the sky.
     * An install that has not been seeded with the deck yet has none.
     *
     * @return list<array{role: string, name: string, title: string|null, url: string}>
     */
    private function cardsFor(CarbonImmutable $day): array
    {
        if (! Card::query()->exists()) {
            return [];
        }

        $cards = [];

        foreach ($this->dateCards->forBirthDate($day) as $entry) {
            if ($entry['role'] === BirthCardRole::BirthAtu) {
                continue;
            }

            $cards[] = [
                'role' => $entry['role']->label(),
                'name' => $entry['card']->name,
                'title' => $entry['card']->title,
                'url' => route('cards.show', $entry['card']->slug),
            ];
        }

        return $cards;
    }

    /**
     * An instant as the local calendar day it falls on, and how many days away that is.
     *
     * @return array{date: string, label: string, days: int}
     */
    private function day(CarbonImmutable $instant, CarbonImmutable $today): array
    {
        $local = $instant->setTimezone((string) config('app.timezone'))->startOfDay();

        return [
            'date' => $local->toDateString(),
            'label' => $local->translatedFormat('j M'),
            'days' => (int) $today->diffInDays($local),
        ];
    }
}
