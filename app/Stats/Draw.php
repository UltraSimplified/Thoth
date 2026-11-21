<?php

namespace App\Stats;

use App\Models\Card;
use Carbon\CarbonImmutable;

/**
 * One card drawn on one day in one role, the unit every analysis counts.
 */
final readonly class Draw
{
    public function __construct(
        public CarbonImmutable $date,
        public Card $card,
        public DrawRole $role,
    ) {}
}
