<?php

namespace App\Models;

use App\CardImageSize;
use App\Sephira;
use App\Services\MemberDeck;
use App\Suit;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $title
 * @property string|null $essence A drafted meaning in one or two lines, used in a spread's interpretation when the member has no note on the card
 * @property string $arcana
 * @property Suit|null $suit
 * @property string|null $rank
 * @property int $number
 * @property string|null $element
 * @property string|null $sub_element
 * @property string|null $hebrew_letter
 * @property string|null $planet
 * @property string|null $sign
 * @property int|null $decan
 * @property string|null $zodiac_span_from
 * @property string|null $zodiac_span_to
 * @property string|null $quadrant
 * @property Sephira|null $sephira
 * @property int|null $tree_path
 * @property string $thothreadings_url
 */
#[Fillable(['slug', 'name', 'title', 'essence', 'arcana', 'suit', 'rank', 'number', 'element', 'sub_element', 'hebrew_letter', 'planet', 'sign', 'decan', 'zodiac_span_from', 'zodiac_span_to', 'quadrant', 'sephira', 'tree_path', 'thothreadings_url'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    /**
     * The route key used by the card pages, e.g. /cards/the-aeon.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suit' => Suit::class,
            'sephira' => Sephira::class,
        ];
    }

    /**
     * @return HasMany<ReadingCard, $this>
     */
    public function readingCards(): HasMany
    {
        return $this->hasMany(ReadingCard::class);
    }

    public function isMajor(): bool
    {
        return $this->arcana === 'major';
    }

    public function isCourt(): bool
    {
        return in_array($this->rank, ['princess', 'prince', 'queen', 'knight'], true);
    }

    /**
     * The card's number written in Roman numerals, for majors only (e.g. XX for The Aeon).
     */
    public function romanNumeral(): ?string
    {
        if (! $this->isMajor()) {
            return null;
        }

        if ($this->number === 0) {
            return '0';
        }

        $remaining = $this->number;
        $numerals = [
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $roman = '';

        foreach ($numerals as $value => $symbol) {
            while ($remaining >= $value) {
                $roman .= $symbol;
                $remaining -= $value;
            }
        }

        return $roman;
    }

    /**
     * The signed-in member's full-size scan of the card, or the card back while they have none.
     */
    public function imageUrl(): string
    {
        return app(MemberDeck::class)->imageUrl($this, CardImageSize::Full);
    }

    /**
     * The signed-in member's thumbnail of the card, or the card back while they have no scan.
     */
    public function thumbnailUrl(): string
    {
        return app(MemberDeck::class)->imageUrl($this, CardImageSize::Thumbnail);
    }
}
