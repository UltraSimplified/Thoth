<?php

namespace App\Services;

use App\CelticCrossPosition;
use App\Models\Card;
use App\Models\Spread;
use App\Models\SpreadCard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Restores a backup made by BackupExporter into the signed-in member's data, whoever exported it. Days in the
 * backup replace the member's days with the same dates, and spreads replace the member's spreads started at the
 * same time; everything else is left alone. Every card slug is checked before anything is written.
 */
final class BackupRestorer
{
    public function __construct(
        private readonly DayWriter $writer,
        private readonly MemberDeck $deck,
        private readonly SpreadWriter $spreads,
    ) {}

    /**
     * @param  array<string, mixed>  $backup  A validated backup (see RestoreBackupRequest)
     * @return array{days: int, card_notes: int, spreads: int}
     */
    public function restore(array $backup): array
    {
        $cards = Card::query()->get()->keyBy('slug');
        $cardIds = $cards->map(fn (Card $card): int => $card->id)->all();
        $this->ensureEveryCardExists($backup, $cardIds);

        return DB::transaction(function () use ($backup, $cards, $cardIds): array {
            $days = 0;

            foreach ($backup['days'] as $entry) {
                $this->restoreDay($entry, $cardIds);
                $days++;
            }

            foreach ($backup['card_notes'] as $entry) {
                $this->deck->saveNote($cards[$entry['card']], $entry['note']);
            }

            foreach ($backup['spreads'] as $entry) {
                $this->restoreSpread($entry, $cardIds);
            }

            return [
                'days' => $days,
                'card_notes' => count($backup['card_notes']),
                'spreads' => count($backup['spreads']),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, int>  $cardIds
     */
    private function restoreDay(array $entry, array $cardIds): void
    {
        $date = CarbonImmutable::parse($entry['date'])->startOfDay();
        $reading = $entry['reading'] ?? null;

        $this->writer->saveMorning($date, [
            'event_note' => $entry['event_note'] ?? null,
            'card_id' => $reading === null ? null : $cardIds[$reading['card']],
            'question' => $reading['question'] ?? null,
            'interpretation_notes' => $reading['interpretation_notes'] ?? null,
            'jumper_ids' => $reading === null ? [] : array_map(fn (string $slug): int => $cardIds[$slug], $reading['jumpers']),
            'clarifier_ids' => $reading === null ? [] : array_map(fn (string $slug): int => $cardIds[$slug], $reading['clarifiers']),
        ]);

        $this->writer->saveEvening($date, [
            'outcome_note' => $entry['outcome_note'] ?? null,
            'resonated' => $entry['resonated'] ?? null,
            'themes' => $entry['themes'],
        ]);
    }

    /**
     * Replace the member's spread started at the same time, if any, with the one in the backup. A spread with all
     * ten cards is complete, counted from when it was started (the backup does not hold when it was finished),
     * and its interpretation is rebuilt from the card notes as they are now, after the backup's notes are restored.
     *
     * @param  array{date: string, started_at: string, significator: ?string, question: ?string, reflection: ?string, cards: list<array{position: int, card: string, rings_true: ?bool}>}  $entry
     * @param  array<string, int>  $cardIds
     */
    private function restoreSpread(array $entry, array $cardIds): void
    {
        $startedAt = CarbonImmutable::parse($entry['started_at'])->setTimezone(config('app.timezone'));

        Spread::query()
            ->where('started_at', $startedAt)
            ->get()
            ->each(fn (Spread $spread) => $this->spreads->delete($spread));

        $spread = Spread::query()->create([
            'date' => $entry['date'],
            'started_at' => $startedAt,
            'significator_card_id' => $entry['significator'] === null ? null : $cardIds[$entry['significator']],
            'question' => $entry['question'],
            'reflection' => $entry['reflection'],
        ]);

        foreach ($entry['cards'] as $placed) {
            SpreadCard::query()->create([
                'spread_id' => $spread->id,
                'position' => CelticCrossPosition::from($placed['position']),
                'card_id' => $cardIds[$placed['card']],
                'rings_true' => $placed['rings_true'],
            ]);
        }

        if (count($entry['cards']) === count(CelticCrossPosition::cases())) {
            $spread->update([
                'completed_at' => $startedAt,
                'interpretation' => $this->spreads->interpretationOf($spread),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $backup
     * @param  array<string, int>  $cardIds
     */
    private function ensureEveryCardExists(array $backup, array $cardIds): void
    {
        $slugs = [];

        foreach ($backup['days'] as $entry) {
            if ($entry['reading'] !== null) {
                $slugs[] = $entry['reading']['card'];
                array_push($slugs, ...$entry['reading']['jumpers'], ...$entry['reading']['clarifiers']);
            }
        }

        foreach ($backup['card_notes'] as $entry) {
            $slugs[] = $entry['card'];
        }

        foreach ($backup['spreads'] as $entry) {
            if ($entry['significator'] !== null) {
                $slugs[] = $entry['significator'];
            }

            array_push($slugs, ...array_column($entry['cards'], 'card'));
        }

        $missing = array_values(array_unique(array_filter(
            $slugs,
            fn (string $slug): bool => ! array_key_exists($slug, $cardIds),
        )));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'backup' => 'This backup names cards this deck does not have: '.implode(', ', $missing).'.',
            ]);
        }
    }
}
