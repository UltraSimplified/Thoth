<?php

namespace App\Services;

use App\BirthCardRole;
use App\Models\Card;
use Carbon\CarbonImmutable;

/**
 * What the sky is doing now, for the small card on the Today screen: the Moon's phase and sign, the Sun's sign,
 * when the next new and full moons fall, and the Thoth cards the date's zodiac position calls up.
 */
final class SkyToday
{
    public function __construct(private readonly BirthCards $dateCards) {}

    /**
     * @return array{
     *     sun: array{sign: string, degree: int, enters: array{sign: string, date: string, label: string, days: int}},
     *     moon: array{sign: string, degree: int},
     *     phase: array{key: string, name: string, waxing: bool, illumination: int, age: float, elongation: float},
     *     next: array{newMoon: array{date: string, label: string, days: int}, fullMoon: array{date: string, label: string, days: int}},
     *     cards: list<array{role: string, name: string, title: string|null, url: string}>
     * }
     */
    public function forInstant(CarbonImmutable $now): array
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
            'cards' => $this->cardsFor($today),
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
