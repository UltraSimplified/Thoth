<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Season;
use App\SeasonDefinition;
use App\Services\AppSettings;
use App\Services\CardCatalog;
use App\Services\SeasonImageStore;
use App\ThemePreference;
use App\TreePlacementStyle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * The settings page: theme, birth date and the birth cards it produces, season and whether the calendar shows it,
     * an image for each of the season definition's four seasons (each definition keeps its own), Tree placement and excerpts.
     */
    public function show(AppSettings $settings, CardCatalog $catalog, SeasonImageStore $seasonImages): Response
    {
        return Inertia::render('Settings', [
            'status' => session('status'),
            'settings' => [
                'theme' => $settings->theme()->value,
                'birthDate' => $settings->birthDate()?->toDateString(),
                'seasonDefinition' => $settings->seasonDefinition()->value,
                'treePlacement' => $settings->treePlacement()->value,
                'showExcerpts' => $settings->showExcerpts(),
                'showSeasonOnCalendar' => $settings->showSeasonOnCalendar(),
            ],
            'seasonImages' => array_map(fn (Season $season): array => [
                'definition' => $settings->seasonDefinition()->value,
                'key' => $season->value,
                'name' => $season->label(),
                'image' => $seasonImages->url($settings->seasonDefinition(), $season),
                'uploaded' => $seasonImages->uploadedUrl($settings->seasonDefinition(), $season) !== null,
            ], $settings->seasonDefinition()->seasons()),
            'birthCards' => collect($catalog->birthEntries())
                ->map(fn (array $entry): array => [
                    'role' => $entry['role']->label(),
                    'name' => $entry['card']->name,
                    'slug' => $entry['card']->slug,
                ])
                ->values(),
        ]);
    }

    /**
     * Save any of the settings sent. The theme switcher sends the theme alone.
     */
    public function update(UpdateSettingsRequest $request, AppSettings $settings): RedirectResponse
    {
        $validated = $request->validated();

        if (array_key_exists('theme', $validated)) {
            $settings->setTheme(ThemePreference::from($validated['theme']));
        }

        if (array_key_exists('birth_date', $validated)) {
            $settings->setBirthDate(
                $validated['birth_date'] === null ? null : CarbonImmutable::parse($validated['birth_date'])->startOfDay(),
            );
        }

        if (array_key_exists('season_definition', $validated)) {
            $settings->setSeasonDefinition(SeasonDefinition::from($validated['season_definition']));
        }

        if (array_key_exists('tree_placement', $validated)) {
            $settings->setTreePlacement(TreePlacementStyle::from($validated['tree_placement']));
        }

        if (array_key_exists('show_excerpts', $validated)) {
            $settings->setShowExcerpts((bool) $validated['show_excerpts']);
        }

        if (array_key_exists('show_season_on_calendar', $validated)) {
            $settings->setShowSeasonOnCalendar((bool) $validated['show_season_on_calendar']);
        }

        if (array_key_exists('journal_timezone_confirmed', $validated) && $validated['journal_timezone_confirmed']) {
            $settings->confirmJournalTimezone();
        }

        return back();
    }
}
