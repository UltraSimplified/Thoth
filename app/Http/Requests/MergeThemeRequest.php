<?php

namespace App\Http\Requests;

use App\Models\Theme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeThemeRequest extends FormRequest
{
    /**
     * The route only finds the signed-in member's own themes (see MemberScope), so the theme is theirs.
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
        /** @var Theme $theme */
        $theme = $this->route('theme');

        return [
            'into' => [
                'required',
                'integer',
                Rule::exists('themes', 'id')->where('user_id', $this->user()->id),
                Rule::notIn([$theme->id]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'into.required' => 'Choose the theme to merge into.',
            'into.exists' => 'Choose one of your themes to merge into.',
            'into.not_in' => 'Choose a different theme to merge into.',
        ];
    }

    /**
     * The theme the days move to.
     */
    public function target(): Theme
    {
        return Theme::query()->findOrFail($this->integer('into'));
    }
}
