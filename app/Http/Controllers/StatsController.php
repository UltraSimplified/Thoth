<?php

namespace App\Http\Controllers;

use App\Services\AppSettings;
use App\Stats\DrawLoader;
use App\Stats\DrawRole;
use App\Stats\Period;
use App\Stats\PeriodKind;
use App\Stats\Periods;
use App\Stats\SuitCounts;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    /**
     * The statistics page: one period selector, the main-card or with-clarifiers switch and the previous-period
     * comparison scope every analysis on the page, so the numbers always agree.
     */
    public function show(Request $request, Periods $periods, DrawLoader $loader, SuitCounts $suitCounts, AppSettings $settings): Response
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::enum(PeriodKind::class)],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'clarifiers' => ['nullable', 'boolean'],
            'compare' => ['nullable', 'boolean'],
        ]);

        $today = CarbonImmutable::parse(today()->toDateString())->startOfDay();
        $kind = PeriodKind::tryFrom($validated['period'] ?? '') ?? PeriodKind::Season;
        $includeClarifiers = $request->boolean('clarifiers');
        $compare = $request->boolean('compare', true);

        $period = $periods->resolve(
            $kind,
            $this->date($validated['date'] ?? null) ?? $today,
            $this->date($validated['from'] ?? null),
            $this->date($validated['to'] ?? null),
        );

        $previous = $periods->previous($period);
        $next = $periods->next($period);
        $roles = $includeClarifiers ? [DrawRole::Main, DrawRole::Clarifier] : [DrawRole::Main];

        $current = $suitCounts->analyse($period, $loader->load($period, $roles));
        $comparison = null;

        if ($compare && $previous !== null) {
            $before = $suitCounts->analyse($previous, $loader->load($previous, $roles));

            $comparison = [
                'period' => $previous->toArray(),
                'total' => $before['totals']['total'],
                'rows' => $suitCounts->compare($current['totals']['counts'], $before['totals']['counts']),
            ];
        }

        $query = fn (?Period $target): string => route('stats', [
            'period' => $kind->value,
            'date' => $target?->start->toDateString(),
            'clarifiers' => (int) $includeClarifiers,
            'compare' => (int) $compare,
        ]);

        return Inertia::render('Stats', [
            'period' => $period->toArray(),
            'controls' => [
                'kinds' => collect(PeriodKind::cases())
                    ->map(fn (PeriodKind $option): array => ['value' => $option->value, 'label' => $option->label()])
                    ->values(),
                'kind' => $kind->value,
                'clarifiers' => $includeClarifiers,
                'compare' => $compare,
                'canCompare' => $previous !== null,
                'from' => $period->start->toDateString(),
                'to' => $period->end->toDateString(),
                'previousUrl' => $previous !== null && $kind->isSteppable() ? $query($previous) : null,
                'nextUrl' => $next !== null && $next->start->lte($today) ? $query($next) : null,
                'currentUrl' => $kind->isSteppable() ? $query($periods->resolve($kind, $today)) : null,
            ],
            'season' => [
                'definition' => $settings->seasonDefinition()->label(),
                'current' => $periods->seasonLabelOn($today),
            ],
            'mode' => $includeClarifiers ? 'Main cards and clarifiers' : 'Main cards only',
            'suitCounts' => $current,
            'comparison' => $comparison,
        ]);
    }

    private function date(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::createFromFormat('Y-m-d', $value)->startOfDay();
    }
}
