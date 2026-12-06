<?php

namespace App\Http\Requests;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Spread;
use App\Models\SpreadCard;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceSpreadCardRequest extends FormRequest
{
    /**
     * The route only finds the signed-in member's own spreads (see MemberScope), so the spread is theirs.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A card from the deck that is neither the significator nor already in another position of the spread.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $spread = $this->spread();
        $position = $this->position();

        /** @var array<int, int> $positionsByCardId */
        $positionsByCardId = $spread->cards()
            ->where('position', '!=', $position->value)
            ->get()
            ->mapWithKeys(fn (SpreadCard $placed): array => [$placed->card_id => $placed->position->value])
            ->all();

        return [
            'card_id' => [
                'required',
                'integer',
                Rule::exists('cards', 'id'),
                function (string $attribute, mixed $value, Closure $fail) use ($spread, $positionsByCardId): void {
                    $cardId = (int) $value;

                    if ($cardId === $spread->significator_card_id) {
                        $fail('That is the card this spread is laid on. Choose another card.');
                    } elseif (isset($positionsByCardId[$cardId])) {
                        $fail("That card is already in position {$positionsByCardId[$cardId]}. Choose another card.");
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'card_id.required' => 'Choose the card you drew.',
            'card_id.exists' => 'Choose a card from the deck.',
        ];
    }

    /**
     * The card to place.
     */
    public function card(): Card
    {
        return Card::query()->findOrFail($this->integer('card_id'));
    }

    private function spread(): Spread
    {
        /** @var Spread $spread */
        $spread = $this->route('spread');

        return $spread;
    }

    private function position(): CelticCrossPosition
    {
        /** @var CelticCrossPosition $position */
        $position = $this->route('position');

        return $position;
    }
}
