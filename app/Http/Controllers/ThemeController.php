<?php

namespace App\Http\Controllers;

use App\Http\Requests\MergeThemeRequest;
use App\Http\Requests\RenameThemeRequest;
use App\Models\Theme;
use App\Services\ThemeWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ThemeController extends Controller
{
    /**
     * Every theme the member has used, alphabetically, with how many days carry it and the latest of them.
     * Sorted here because the names are encrypted.
     */
    public function index(): Response
    {
        $themes = Theme::query()
            ->withCount('days')
            ->withMax('days', 'date')
            ->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn (Theme $theme): array => [
                'id' => $theme->id,
                'name' => $theme->name,
                'days' => $theme->days_count,
                'lastUsed' => $theme->days_max_date === null
                    ? null
                    : CarbonImmutable::parse($theme->days_max_date)->translatedFormat('j M Y'),
                'daysUrl' => route('calendar', ['view' => 'list', 'theme' => $theme->name]),
            ])
            ->values();

        return Inertia::render('Themes', [
            'themes' => $themes,
        ]);
    }

    /**
     * Rename a theme on every day it's on, merging it into another theme that already has the name.
     */
    public function update(RenameThemeRequest $request, Theme $theme, ThemeWriter $writer): RedirectResponse
    {
        $writer->rename($theme, $request->string('name')->toString());

        return to_route('themes');
    }

    /**
     * Fold a theme into another, so its days carry the other theme instead.
     */
    public function merge(MergeThemeRequest $request, Theme $theme, ThemeWriter $writer): RedirectResponse
    {
        $writer->merge($theme, $request->target());

        return to_route('themes');
    }

    /**
     * Take a theme off every day and remove it.
     */
    public function destroy(Theme $theme, ThemeWriter $writer): RedirectResponse
    {
        $writer->delete($theme);

        return to_route('themes');
    }
}
