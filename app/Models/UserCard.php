<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMember;
use App\Services\MemberDeck;
use Database\Factories\UserCardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's own layer on a shared card: their note on it, and which upload of their scan to show.
 *
 * @property int $id
 * @property int $user_id The member this record belongs to
 * @property int $card_id
 * @property string|null $personal_note What the card means to the member, shown wherever the card appears
 * @property string|null $scan_token A new ULID for each scan the member stores; null while they have no scan
 */
#[Fillable(['card_id', 'personal_note', 'scan_token'])]
class UserCard extends Model
{
    /** @use HasFactory<UserCardFactory> */
    use BelongsToMember, HasFactory;

    /**
     * Free text is encrypted at rest with the app key (see the member-privacy spec).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'personal_note' => 'encrypted',
        ];
    }

    /**
     * MemberDeck keeps each member's rows for the request; any change to a row clears that member's copy.
     */
    protected static function booted(): void
    {
        static::saved(fn (UserCard $userCard) => app(MemberDeck::class)->forget($userCard->user_id));
        static::deleted(fn (UserCard $userCard) => app(MemberDeck::class)->forget($userCard->user_id));
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
