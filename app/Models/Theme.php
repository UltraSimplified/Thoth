<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMember;
use App\Models\Scopes\MemberScope;
use Database\Factories\ThemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id The member this record belongs to
 * @property string $name Encrypted at rest
 * @property string $name_hash Theme::nameHash() of the owner and name, for finding a theme by name
 * @property-read string|null $days_max_date The latest date the theme was used, when loaded with withMax('days', 'date')
 */
#[Fillable(['name'])]
class Theme extends Model
{
    /** @use HasFactory<ThemeFactory> */
    use BelongsToMember, HasFactory;

    /**
     * Free text is encrypted at rest with the app key (see the member-privacy spec).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
        ];
    }

    /**
     * Keep the name hash in step with the name. Runs after BelongsToMember has given a new theme its owner.
     */
    protected static function booted(): void
    {
        static::creating(fn (Theme $theme) => $theme->name_hash = self::nameHash($theme->user_id, $theme->name));
        static::updating(fn (Theme $theme) => $theme->name_hash = self::nameHash($theme->user_id, $theme->name));
    }

    /**
     * A keyed hash of a member's theme name, used to find a theme without decrypting every name. The name is
     * squished and lower-cased first, so "Money" and " money " match. The member id is part of the input, so
     * two members' identical tags store different hashes and the database doesn't show which tags they share.
     */
    public static function nameHash(int $userId, string $name): string
    {
        return hash_hmac('sha256', $userId."\n".mb_strtolower(Str::squish($name)), self::nameIndexKey());
    }

    /**
     * The key for name hashes, derived from the app key so there is no second secret to keep.
     */
    private static function nameIndexKey(): string
    {
        $appKey = (string) config('app.key');

        if (str_starts_with($appKey, 'base64:')) {
            $appKey = (string) base64_decode(substr($appKey, 7), true);
        }

        return hash_hmac('sha256', 'thoth.theme-name-index', $appKey, true);
    }

    /**
     * The name hash for one of the signed-in member's themes.
     */
    public static function nameHashForCurrentMember(string $name): string
    {
        return self::nameHash(MemberScope::currentMemberId(new self), $name);
    }

    /**
     * Find one of the member's themes by name, ignoring case, or create it. Surrounding spaces are dropped.
     */
    public static function findOrCreateByName(string $name): self
    {
        $name = Str::squish($name);

        return self::query()
            ->where('name_hash', self::nameHashForCurrentMember($name))
            ->first() ?? self::create(['name' => $name]);
    }

    /**
     * The member's theme names, alphabetically, ignoring case. Sorted here because the names are encrypted.
     *
     * @return list<string>
     */
    public static function sortedNames(): array
    {
        $names = self::query()->pluck('name')->all();

        usort($names, strnatcasecmp(...));

        return $names;
    }

    /**
     * @return BelongsToMany<Day, $this>
     */
    public function days(): BelongsToMany
    {
        return $this->belongsToMany(Day::class);
    }
}
