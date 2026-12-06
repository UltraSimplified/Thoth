<?php

namespace App\Http\Requests;

use App\Models\Spread;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReflectOnSpreadRequest extends FormRequest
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
            'reflection' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * The paragraph is written after reading the interpretation, so only on a complete spread.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Spread $spread */
                $spread = $this->route('spread');

                if (! $spread->isComplete()) {
                    $validator->errors()->add('reflection', 'Finish laying the spread before writing about it.');
                }
            },
        ];
    }

    /**
     * The paragraph, or null to clear it.
     */
    public function reflection(): ?string
    {
        $reflection = $this->validated('reflection');

        return filled($reflection) ? (string) $reflection : null;
    }
}
