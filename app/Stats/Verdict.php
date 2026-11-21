<?php

namespace App\Stats;

/**
 * The plain-English reading of an expected-versus-observed comparison (spec 6.4).
 */
enum Verdict: string
{
    case TooFew = 'too_few';
    case Consistent = 'consistent';
    case Unusual = 'unusual';
}
