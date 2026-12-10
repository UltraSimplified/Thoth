<?php

namespace App\Http\Requests;

use App\CelticCrossPosition;
use App\Services\BackupExporter;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RestoreBackupRequest extends FormRequest
{
    /**
     * Only the signed-in owner reaches this request (the auth middleware guards the route).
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
            'backup' => ['required', 'file', 'max:20480', 'mimetypes:application/json,text/plain'],
        ];
    }

    /**
     * The backup versions this build restores: version 1, from before spreads, and the current one.
     */
    public const RESTORABLE_VERSIONS = [1, BackupExporter::VERSION];

    /**
     * The uploaded backup, decoded and checked, with every optional key filled in.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function backup(): array
    {
        $decoded = json_decode((string) file_get_contents($this->file('backup')->getRealPath()), true);

        if (! is_array($decoded)) {
            throw ValidationException::withMessages(['backup' => 'This file is not a Thoth backup.']);
        }

        $validated = Validator::make($decoded, [
            'version' => ['required', Rule::in(self::RESTORABLE_VERSIONS)],
            'days' => ['present', 'array'],
            'days.*.date' => ['required', 'date_format:Y-m-d'],
            'days.*.event_note' => ['nullable', 'string', 'max:255'],
            'days.*.outcome_note' => ['nullable', 'string', 'max:255'],
            'days.*.resonated' => ['nullable', 'boolean'],
            'days.*.themes' => ['nullable', 'array'],
            'days.*.themes.*' => ['string', 'max:60'],
            'days.*.reading' => ['nullable', 'array'],
            'days.*.reading.card' => ['required_with:days.*.reading', 'string'],
            'days.*.reading.question' => ['nullable', 'string', 'max:500'],
            'days.*.reading.interpretation_notes' => ['nullable', 'string', 'max:5000'],
            'days.*.reading.jumpers' => ['nullable', 'array'],
            'days.*.reading.jumpers.*' => ['string'],
            'days.*.reading.clarifiers' => ['nullable', 'array'],
            'days.*.reading.clarifiers.*' => ['string'],
            'card_notes' => ['nullable', 'array'],
            'card_notes.*.card' => ['required', 'string'],
            'card_notes.*.note' => ['nullable', 'string', 'max:5000'],
            'spreads' => ['nullable', 'array'],
            'spreads.*' => ['array', $this->eachCardOnce(...)],
            'spreads.*.date' => ['required', 'date_format:Y-m-d'],
            'spreads.*.started_at' => ['required', 'date_format:'.DATE_ATOM],
            'spreads.*.significator' => ['nullable', 'string'],
            'spreads.*.question' => ['nullable', 'string', 'max:255'],
            'spreads.*.reflection' => ['nullable', 'string', 'max:5000'],
            'spreads.*.cards' => ['present', 'array', 'max:'.count(CelticCrossPosition::cases())],
            'spreads.*.cards.*.position' => ['required', 'integer', Rule::enum(CelticCrossPosition::class)],
            'spreads.*.cards.*.card' => ['required', 'string'],
            'spreads.*.cards.*.rings_true' => ['nullable', 'boolean'],
        ])->validate();

        return [
            'days' => array_map(fn (array $day): array => [
                'date' => $day['date'],
                'event_note' => $day['event_note'] ?? null,
                'outcome_note' => $day['outcome_note'] ?? null,
                'resonated' => $day['resonated'] ?? null,
                'themes' => $day['themes'] ?? [],
                'reading' => isset($day['reading']) ? [
                    'card' => $day['reading']['card'],
                    'question' => $day['reading']['question'] ?? null,
                    'interpretation_notes' => $day['reading']['interpretation_notes'] ?? null,
                    'jumpers' => $day['reading']['jumpers'] ?? [],
                    'clarifiers' => $day['reading']['clarifiers'] ?? [],
                ] : null,
            ], $validated['days']),
            'card_notes' => array_map(fn (array $note): array => [
                'card' => $note['card'],
                'note' => $note['note'] ?? null,
            ], $validated['card_notes'] ?? []),
            'spreads' => array_map(fn (array $spread): array => [
                'date' => $spread['date'],
                'started_at' => $spread['started_at'],
                'significator' => $spread['significator'] ?? null,
                'question' => $spread['question'] ?? null,
                'reflection' => $spread['reflection'] ?? null,
                'cards' => array_map(fn (array $placed): array => [
                    'position' => (int) $placed['position'],
                    'card' => $placed['card'],
                    'rings_true' => isset($placed['rings_true']) ? (bool) $placed['rings_true'] : null,
                ], $spread['cards']),
            ], $validated['spreads'] ?? []),
        ];
    }

    /**
     * A spread holds each position and each card at most once, and never the card it is laid on. Laravel's
     * `distinct` rule would compare cards across every spread in the file, so the check is made per spread.
     */
    private function eachCardOnce(string $attribute, mixed $spread, Closure $fail): void
    {
        if (! is_array($spread) || ! is_array($spread['cards'] ?? null)) {
            return;
        }

        $cards = array_filter($spread['cards'], is_array(...));
        $positions = array_filter(array_column($cards, 'position'), is_scalar(...));
        $slugs = array_filter(array_column($cards, 'card'), is_string(...));

        if (count($positions) !== count(array_unique($positions))) {
            $fail('A spread in this backup fills the same position twice.');
        }

        if (count($slugs) !== count(array_unique($slugs))) {
            $fail('A spread in this backup holds the same card twice.');
        }

        if (in_array($spread['significator'] ?? null, $slugs, true)) {
            $fail('A spread in this backup holds the card it is laid on.');
        }
    }
}
