<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RenameThemeRequest extends FormRequest
{
    /**
     * The route only finds the signed-in member's own themes (see MemberScope), so the theme is theirs.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Theme names are capped at 60 characters, as when they're added to a day.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
        ];
    }
}
