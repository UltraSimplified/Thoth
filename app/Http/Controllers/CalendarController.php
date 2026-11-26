<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Day;
use App\Models\Theme;
use App\SeasonDefinition;
use App\Services\AppSettings;
use App\Services\CardCatalog;
use App\Stats\SeasonCalendar;
use App\Suit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    private const LIST_PAGE_SIZE = 40;

    private const ELEMENTS = ['fire', 'water', 'air', 'earth'];

    /**
     * The calendar at its current month.
     */
    public function current(Request $request): RedirectResponse
    {
        $today = today();

        return redirect()->route('calendar.month', [
            'year' => $today->year,
            'month' => $today->month,
            ...$request->query(),
        ]);
    }

    /**
     * The month grid, or the filtered list of days when the list view is chosen.
     */
    public function show(
        Request $request,
        int $year,
        int $month,
        CardCatalog $catalog,
        AppSettings $settings,
        SeasonCalendar $seasons,
    ): Response {
        $month = CarbonImmutable::create($year, $month, 1)->startOfDay();

        $navigation = [
            ...$this->monthNavigation($month),
            'season' => $settings->showSeasonOnCalendar()
                ? $this->seasonHeading($month, $seasons, $settings->seasonDefinition())
                : null,
        ];

        if ($request->query('view') === 'list') {
            return Inertia::render('Calendar', $this->listProps($request, $navigation, $catalog));
        }

        return Inertia::render('Calendar', [
            'view' => 'grid',
            'month' => $navigation,
            'weekdays' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'weeks' => $this->weeks($month, $catalog),
            'cardBackUrl' => asset('images/card-back.svg'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function monthNavigation(CarbonImmutable $month): array
    {
        $previous = $month->subMonthNoOverflow();
        $next = $month->addMonthNoOverflow();

        return [
            'label' => $month->translatedFormat('F Y'),
            'prevUrl' => route('calendar.month', ['year' => $previous->year, 'month' => $previous->month]),
            'nextUrl' => route('calendar.month', ['year' => $next->year, 'month' => $next->month]),
            'todayUrl' => route('calendar'),
            'gridUrl' => route('calendar.month', ['year' => $month->year, 'month' => $month->month, 'view' => 'grid']),
            'listUrl' => route('calendar.month', ['year' => $month->year, 'month' => $month->month, 'view' => 'list']),
        ];
    }

    /**
     * The season that holds most of the month's days, with every month it touches, so the heading can read
     * "Samhain (November 2026, December, January)". Astronomical seasons turn late in a month, so that month
     * also names the season that opens before it ends.
     *
     * @return array{name: string, months: list<array{label: string, current: bool}>, turning: array{name: string, date: string}|null}
     */
    private function seasonHeading(CarbonImmutable $month, SeasonCalendar $seasons, SeasonDefinition $definition): array
    {
        $season = $seasons->seasonOn($month->setDay(15), $definition);
        $lastDaySeason = $seasons->seasonOn($month->endOfMonth(), $definition);

        $months = [];

        for ($cursor = $season['start']->startOfMonth(); $cursor->lte($season['end']); $cursor = $cursor->addMonthNoOverflow()) {
            $isCurrent = $cursor->isSameMonth($month);

            $months[] = [
                'label' => $cursor->translatedFormat($isCurrent ? 'F Y' : 'F'),
                'current' => $isCurrent,
            ];
        }

        return [
            'name' => $season['name'],
            'months' => $months,
            'turning' => $lastDaySeason['name'] === $season['name'] ? null : [
                'name' => $lastDaySeason['name'],
                'date' => $lastDaySeason['start']->translatedFormat('j F'),
            ],
        ];
    }

    /**
     * Monday-first weeks covering the month. Each cell links to the day page, or to the form for an empty day.
     *
     * @return list<list<array<string, mixed>>>
     */
    private function weeks(CarbonImmutable $month, CardCatalog $catalog): array
    {
        $birthRoles = $catalog->birthRoles();
        $start = $month->startOfMonth()->startOfWeek(CarbonInterface::MONDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        $days = Day::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->with(['reading.card', 'reading.jumpers', 'reading.clarifiers'])
            ->get()
            ->keyBy(fn (Day $day): string => $day->date->toDateString());

        $today = today()->toDateString();
        $weeks = [];
        $week = [];

        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $key = $cursor->toDateString();
            $day = $days->get($key);
            $reading = $day?->reading;

            $week[] = [
                'date' => $key,
                'dayNumber' => $cursor->day,
                'inMonth' => $cursor->month === $month->month,
                'isToday' => $key === $today,
                'isFuture' => $key > $today,
                'url' => $day === null ? route('days.edit', $key) : route('days.show', $key),
                'noteOnly' => $day !== null && $reading === null,
                'card' => $reading === null ? null : [
                    'name' => $reading->card->name,
                    'thumbnailUrl' => $reading->card->thumbnailUrl(),
                    'suit' => $reading->card->suit?->value,
                    'draws' => $catalog->drawsFor($reading->card_id),
                    'birthRoles' => $birthRoles[$reading->card_id] ?? [],
                ],
                'interpretation' => $reading?->interpretationPreview(),
                'jumpers' => $reading?->jumpers->count() ?? 0,
                'clarifiers' => $reading?->clarifiers->count() ?? 0,
            ];

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return $weeks;
    }

    /**
     * @param  array<string, mixed>  $navigation
     * @return array<string, mixed>
     */
    private function listProps(Request $request, array $navigation, CardCatalog $catalog): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'suit' => ['nullable', Rule::enum(Suit::class)],
            'arcana' => ['nullable', Rule::in(['major', 'minor'])],
            'element' => ['nullable', Rule::in(self::ELEMENTS)],
            'planet' => ['nullable', 'string', 'max:20'],
            'sign' => ['nullable', 'string', 'max:20'],
            'theme' => ['nullable', 'string', 'max:60'],
            'resonance' => ['nullable', Rule::in(['yes', 'no'])],
        ]);

        $page = filled($filters['q'] ?? null)
            ? $this->searchedDays($filters, (string) $filters['q'])
            : $this->filteredDays($filters)->simplePaginate(self::LIST_PAGE_SIZE)->withQueryString();

        $birthRoles = $catalog->birthRoles();

        return [
            'view' => 'list',
            'month' => $navigation,
            'filters' => $filters,
            'options' => [
                'suits' => collect(Suit::cases())->map(fn (Suit $suit): array => ['value' => $suit->value, 'label' => $suit->label()])->values(),
                'elements' => self::ELEMENTS,
                'planets' => Card::query()->whereNotNull('planet')->distinct()->orderBy('planet')->pluck('planet')->values(),
                'signs' => Card::query()->whereNotNull('sign')->distinct()->orderBy('sign')->pluck('sign')->values(),
                'themes' => Theme::sortedNames(),
            ],
            'days' => [
                'data' => $page->getCollection()->map(fn (Day $day): array => $this->listRow($day, $catalog, $birthRoles))->values()->all(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
        ];
    }

    /**
     * The days matching a search, a page at a time. The notes are encrypted, so SQL cannot search them: the other
     * filters run in the database, then the member's decrypted notes are matched here, ignoring case. A member has
     * a few hundred days a year, so matching them in memory stays quick.
     *
     * @param  array<string, mixed>  $filters
     * @return Paginator<int, Day>
     */
    private function searchedDays(array $filters, string $term): Paginator
    {
        $matches = $this->filteredDays($filters)
            ->get()
            ->filter(fn (Day $day): bool => $this->mentions($day, $term))
            ->values();

        $currentPage = Paginator::resolveCurrentPage();

        // One more than a page, so the paginator can tell whether there is a next page.
        $items = $matches->slice(($currentPage - 1) * self::LIST_PAGE_SIZE, self::LIST_PAGE_SIZE + 1)->values();

        return (new Paginator($items, self::LIST_PAGE_SIZE, $currentPage, ['path' => Paginator::resolveCurrentPath()]))
            ->withQueryString();
    }

    /**
     * Whether the term appears, in any case, in the day's event note, outcome, question or interpretation notes.
     */
    private function mentions(Day $day, string $term): bool
    {
        $texts = [$day->event_note, $day->outcome_note, $day->reading?->question, $day->reading?->interpretation_notes];

        foreach ($texts as $text) {
            if ($text !== null && mb_stripos($text, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apply the list filters other than the text search. Card filters look at the main card only, because jumpers
     * never enter the main statistics.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Day>
     */
    private function filteredDays(array $filters): Builder
    {
        $query = Day::query()
            ->with(['reading.card', 'themes'])
            ->orderByDesc('date');

        if (filled($filters['from'] ?? null)) {
            $query->where('date', '>=', $filters['from']);
        }

        if (filled($filters['to'] ?? null)) {
            $query->where('date', '<=', $filters['to']);
        }

        if (($filters['resonance'] ?? null) !== null) {
            $query->where('resonated', $filters['resonance'] === 'yes');
        }

        if (filled($filters['theme'] ?? null)) {
            $query->whereHas('themes', fn ($themes) => $themes->where('name_hash', Theme::nameHashForCurrentMember($filters['theme'])));
        }

        $cardFilters = array_filter(
            [
                'suit' => $filters['suit'] ?? null,
                'arcana' => $filters['arcana'] ?? null,
                'element' => $filters['element'] ?? null,
                'planet' => $filters['planet'] ?? null,
                'sign' => $filters['sign'] ?? null,
            ],
            fn (mixed $value): bool => filled($value),
        );

        if ($cardFilters !== []) {
            $query->whereHas('reading.card', function ($card) use ($cardFilters): void {
                foreach ($cardFilters as $column => $value) {
                    $card->where($column, $value);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<int, array<int, string>>  $birthRoles
     * @return array<string, mixed>
     */
    private function listRow(Day $day, CardCatalog $catalog, array $birthRoles): array
    {
        $reading = $day->reading;

        return [
            'date' => $day->date->toDateString(),
            'dateLabel' => $day->date->translatedFormat('l j F Y'),
            'url' => route('days.show', $day->date->toDateString()),
            'journalUrl' => Day::journalUrlFor($day->date),
            'card' => $reading === null ? null : [
                'name' => $reading->card->name,
                'thumbnailUrl' => $reading->card->thumbnailUrl(),
                'suit' => $reading->card->suit?->value,
                'draws' => $catalog->drawsFor($reading->card_id),
                'birthRoles' => $birthRoles[$reading->card_id] ?? [],
            ],
            'interpretation' => $reading?->interpretationPreview(),
            'question' => $reading?->question,
            'eventNote' => $day->event_note,
            'resonated' => $day->resonated,
            'themes' => $day->themes->pluck('name')->sort()->values(),
        ];
    }
}
