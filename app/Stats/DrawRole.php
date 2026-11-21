<?php

namespace App\Stats;

/**
 * The role a card was drawn in. The main statistics count main cards, with clarifiers as an option. Jumpers
 * never enter them and have their own analysis.
 */
enum DrawRole: string
{
    case Main = 'main';
    case Jumper = 'jumper';
    case Clarifier = 'clarifier';
}
