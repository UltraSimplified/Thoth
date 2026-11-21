<?php

namespace App\Services;

use App\CardImageSize;
use App\Models\Card;
use App\Models\Scopes\MemberScope;
use App\Models\UserCard;
use Illuminate\Support\Str;

/**
 * The signed-in member's own layer on the shared deck: their note on each card and which scan of it to show.
 * Loads the member's rows (at most 78) once and keeps them by member id, so a page that shows many cards
 * makes one query, and an instance reused across requests never serves one member another's rows.
 */
final class MemberDeck
{
    /**
     * Rows by member id, then by card id.
     *
     * @var array<int, array<int, UserCard>>
     */
    private array $rowsByMember = [];

    /**
     * The member's note on a card, or null when they have written none.
     */
    public function note(Card $card): ?string
    {
        return $this->rowFor($card)?->personal_note;
    }

    /**
     * The token of the member's current scan of a card, or null when they have none.
     */
    public function scanToken(Card $card): ?string
    {
        return $this->rowFor($card)?->scan_token;
    }

    /**
     * Where the member's scan of a card is served from, or the card back while they have none. The token is in
     * the URL, so a replaced scan gets a new URL and a browser never shows a cached copy of someone else's.
     */
    public function imageUrl(Card $card, CardImageSize $size): string
    {
        $token = $this->scanToken($card);

        if ($token === null) {
            return asset('images/card-back.svg');
        }

        return route('cards.scan', ['card' => $card, 'size' => $size->value, 'v' => $token]);
    }

    /**
     * Every card the member has written a note on, with the note, ordered by card slug.
     *
     * @return list<array{card: Card, note: string}>
     */
    public function notes(): array
    {
        $notesByCardId = [];

        foreach (UserCard::query()->whereNotNull('personal_note')->get() as $row) {
            if ($row->personal_note !== null && $row->personal_note !== '') {
                $notesByCardId[$row->card_id] = $row->personal_note;
            }
        }

        $notes = [];

        foreach (Card::query()->whereKey(array_keys($notesByCardId))->orderBy('slug')->get() as $card) {
            $notes[] = ['card' => $card, 'note' => $notesByCardId[$card->id]];
        }

        return $notes;
    }

    /**
     * Save the member's note on a card. Null clears it.
     */
    public function saveNote(Card $card, ?string $note): void
    {
        UserCard::query()->updateOrCreate(['card_id' => $card->id], ['personal_note' => $note]);
    }

    /**
     * Record that the member has stored a new scan of a card, and return its token.
     */
    public function recordScan(Card $card): string
    {
        $token = (string) Str::ulid();

        UserCard::query()->updateOrCreate(['card_id' => $card->id], ['scan_token' => $token]);

        return $token;
    }

    /**
     * Drop the kept rows for a member, so the next read loads them again. UserCard calls this on every change.
     */
    public function forget(int $memberId): void
    {
        unset($this->rowsByMember[$memberId]);
    }

    private function rowFor(Card $card): ?UserCard
    {
        $memberId = MemberScope::currentMemberId($card);

        $this->rowsByMember[$memberId] ??= UserCard::query()->get()->keyBy('card_id')->all();

        return $this->rowsByMember[$memberId][$card->id] ?? null;
    }
}
