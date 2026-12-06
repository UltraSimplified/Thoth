<?php

namespace App\Http\Requests;

use App\CelticCrossPosition;
use App\Models\Spread;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AnswerSpreadCardRequest extends FormRequest
{
    /**
     * The route only finds the signed-in member's own spreads (see MemberScope), so the spread is theirs.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'rings_true' => ['present', 'nullable', 'boolean'],
        ];
    }

    /**
     * A card can be answered only once the spread is complete and the interpretation has been read.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Spread $spread */
                $spread = $this->route('spread');
                /** @var CelticCrossPosition $position */
                $position = $this->route('position');

                if (! $spread->isComplete() || ! $spread->cards()->where('position', $position->value)->exists()) {
                    $validator->errors()->add('rings_true', 'Finish laying the spread before saying which cards ring true.');
                }
            },
        ];
    }

    /**
     * Whether the card rang true, or null to clear the answer.
     */
    public function ringsTrue(): ?bool
    {
        $answer = $this->validated('rings_true');

        return $answer === null ? null : filter_var($answer, FILTER_VALIDATE_BOOLEAN);
    }
}
