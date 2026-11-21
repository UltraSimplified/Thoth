<?php

namespace App;

/**
 * The two sizes every card scan is stored in.
 */
enum CardImageSize: string
{
    /** About 800px wide, for card pages and full-screen views. */
    case Full = 'full';

    /** About 200px wide, for lists, the calendar and the picker. */
    case Thumbnail = 'thumb';
}
