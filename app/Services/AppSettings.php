<?php

namespace App\Services;

use App\Models\Setting;
use App\SeasonDefinition;
use App\ThemePreference;
use App\TreePlacementStyle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;

/**
 * Typed access to the signed-in member's preferences, stored as key/value rows in the settings table. Each
 * member has their own rows; a member who has set nothing gets the defaults below.
 */
final class AppSettings
{
    public const THEME = 'theme';

    public const BIRTH_DATE = 'birth_date';

    public const SEASON_DEFINITION = 'season_definition';

    public const TREE_PLACEMENT = 'tree_placement';

    public const SHOW_EXCERPTS = 'show_excerpts';

    public const SHOW_SEASON_ON_CALENDAR = 'show_season_on_calendar';

    public const JOURNAL_TIMEZONE_CONFIRMED = 'journal_timezone_confirmed';

    /**
     * Followed by the season's key, as "season_image_samhain": the token of the member's image for that season.
     */
    public const SEASON_IMAGE_PREFIX = 'season_image_';

    public function theme(): ThemePreference
    {
        return ThemePreference::tryFrom(Setting::read(self::THEME, '') ?? '') ?? ThemePreference::System;
    }

    /**
     * The theme for whoever is viewing: the signed-in member's choice, or System for a guest, whose pages read
     * no member's settings.
     */
    public function themeForVisitor(): ThemePreference
    {
        return Auth::check() ? $this->theme() : ThemePreference::System;
    }

    public function birthDate(): ?CarbonImmutable
    {
        $birthDate = Setting::read(self::BIRTH_DATE);

        return $birthDate === null ? null : CarbonImmutable::parse($birthDate)->startOfDay();
    }

    public function seasonDefinition(): SeasonDefinition
    {
        return SeasonDefinition::tryFrom(Setting::read(self::SEASON_DEFINITION, '') ?? '')
            ?? SeasonDefinition::Meteorological;
    }

    public function treePlacement(): TreePlacementStyle
    {
        return TreePlacementStyle::tryFrom(Setting::read(self::TREE_PLACEMENT, '') ?? '')
            ?? TreePlacementStyle::Crowley;
    }

    public function showExcerpts(): bool
    {
        return Setting::read(self::SHOW_EXCERPTS, '0') === '1';
    }

    /**
     * Whether the calendar heads each month with the season it falls in, under the season definition above.
     */
    public function showSeasonOnCalendar(): bool
    {
        return Setting::read(self::SHOW_SEASON_ON_CALENDAR, '0') === '1';
    }

    /**
     * A token for the member's uploaded image of a season, new with each upload, or null while they have none.
     *
     * @param  string  $slot  the name the image is kept under, from SeasonImageStore::slot()
     */
    public function seasonImageToken(string $slot): ?string
    {
        return Setting::read(self::SEASON_IMAGE_PREFIX.$slot);
    }

    /**
     * @param  string  $slot  the name the image is kept under, from SeasonImageStore::slot()
     */
    public function setSeasonImageToken(string $slot, ?string $token): void
    {
        Setting::write(self::SEASON_IMAGE_PREFIX.$slot, $token);
    }

    public function journalTimezoneConfirmed(): bool
    {
        return Setting::read(self::JOURNAL_TIMEZONE_CONFIRMED, '0') === '1';
    }

    public function confirmJournalTimezone(): void
    {
        Setting::write(self::JOURNAL_TIMEZONE_CONFIRMED, '1');
    }

    public function setTheme(ThemePreference $theme): void
    {
        Setting::write(self::THEME, $theme->value);
    }

    public function setBirthDate(?CarbonImmutable $birthDate): void
    {
        Setting::write(self::BIRTH_DATE, $birthDate?->toDateString());
    }

    public function setSeasonDefinition(SeasonDefinition $seasonDefinition): void
    {
        Setting::write(self::SEASON_DEFINITION, $seasonDefinition->value);
    }

    public function setTreePlacement(TreePlacementStyle $treePlacement): void
    {
        Setting::write(self::TREE_PLACEMENT, $treePlacement->value);
    }

    public function setShowExcerpts(bool $showExcerpts): void
    {
        Setting::write(self::SHOW_EXCERPTS, $showExcerpts ? '1' : '0');
    }

    public function setShowSeasonOnCalendar(bool $showSeasonOnCalendar): void
    {
        Setting::write(self::SHOW_SEASON_ON_CALENDAR, $showSeasonOnCalendar ? '1' : '0');
    }
}
