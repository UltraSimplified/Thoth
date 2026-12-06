<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartSpreadRequest extends FormRequest
{
    /**
     * Only the signed-in member reaches this request (the auth middleware guards the route).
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
            'question' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The question the spread is laid on, or null when there is none.
     */
    public function question(): ?string
    {
        $question = $this->validated('question');

        return filled($question) ? (string) $question : null;
    }
}
