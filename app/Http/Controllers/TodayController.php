<?php

namespace App\Http\Controllers;

use App\Services\AppSettings;
use App\Services\DayPage;
use App\Services\SkyToday;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    /**
     * The Today screen: the sky now, the morning form before a card is logged, then the reading and the
     * evening section.
     */
    public function show(DayPage $dayPage, SkyToday $sky, AppSettings $settings): Response
    {
        return Inertia::render('Today', $dayPage->props(today()) + [
            'sky' => $sky->forInstant(now()->toImmutable(), $settings->seasonDefinition()),
        ]);
    }
}
