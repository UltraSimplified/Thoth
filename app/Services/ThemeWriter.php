<?php

namespace App\Services;

use App\Models\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tidies the signed-in member's themes: renaming, merging and deleting them across every day they're on.
 */
final class ThemeWriter
{
    /**
     * Give a theme a new name on every day it's on. If another of the member's themes already has the name,
     * ignoring case and spacing, the theme is merged into that one rather than leaving the same tag twice.
     *
     * @return Theme The theme that carries the name afterwards
     */
    public function rename(Theme $theme, string $name): Theme
    {
        $name = Str::squish($name);

        $namesake = Theme::query()
            ->where('name_hash', Theme::nameHashForCurrentMember($name))
            ->whereKeyNot($theme->getKey())
            ->first();

        if ($namesake !== null) {
            $this->merge($theme, $namesake);

            return $namesake;
        }

        $theme->update(['name' => $name]);

        return $theme;
    }

    /**
     * Put every day tagged with one theme under another, then remove the first. A day that had both keeps one.
     */
    public function merge(Theme $from, Theme $into): void
    {
        if ($from->is($into)) {
            return;
        }

        DB::transaction(function () use ($from, $into): void {
            $into->days()->syncWithoutDetaching($from->days()->pluck('days.id')->all());

            $this->delete($from);
        });
    }

    /**
     * Take a theme off every day it's on and remove it.
     */
    public function delete(Theme $theme): void
    {
        DB::transaction(function () use ($theme): void {
            $theme->days()->detach();
            $theme->delete();
        });
    }
}
