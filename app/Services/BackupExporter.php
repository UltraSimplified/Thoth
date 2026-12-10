<?php

namespace App\Services;

use App\Models\Day;
use App\Models\ReadingCard;
use App\Models\Spread;
use App\Models\SpreadCard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the signed-in member's backup and their two CSV exports (spec 4.10): days with their readings,
 * jumpers, clarifiers and themes, card notes, and Celtic Cross spreads, all in readable form. Card slugs identify
 * cards, so a backup restores onto any copy of the same deck, for any member. A spread's interpretation is left
 * out: restoring rebuilds it.
 */
final class BackupExporter
{
    /**
     * Version 2 added `spreads`. RestoreBackupRequest still accepts version 1 files, which have none.
     */
    public const VERSION = 2;

    public function __construct(
        private readonly MemberDeck $deck,
    ) {}

    /**
     * The backup as JSON text, ready to download or write to disk.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'app' => config('app.name'),
            'version' => self::VERSION,
            'exported_at' => CarbonImmutable::now()->toIso8601String(),
            'days' => $this->days()->map(fn (Day $day): array => $this->dayToArray($day))->values()->all(),
            'card_notes' => array_map(
                fn (array $entry): array => ['card' => $entry['card']->slug, 'note' => $entry['note']],
                $this->deck->notes(),
            ),
            'spreads' => $this->spreads()->map(fn (Spread $spread): array => $this->spreadToArray($spread))->values()->all(),
        ];
    }

    /**
     * One row per day, with the card, the notes, the jumpers and clarifiers joined by "|", and the themes joined by "; ".
     */
    public function daysCsv(): string
    {
        $rows = [[
            'date', 'event_note', 'outcome_note', 'resonated', 'card', 'question',
            'interpretation_notes', 'jumpers', 'clarifiers', 'themes',
        ]];

        foreach ($this->days() as $day) {
            $reading = $day->reading;

            $rows[] = [
                $day->date->toDateString(),
                $day->event_note,
                $day->outcome_note,
                $day->resonated === null ? '' : ($day->resonated ? 'yes' : 'no'),
                $reading?->card->slug,
                $reading?->question,
                $reading?->interpretation_notes,
                $reading === null ? '' : $reading->jumpers->map(fn (ReadingCard $entry): string => $entry->card->slug)->implode('|'),
                $reading === null ? '' : $reading->clarifiers->map(fn (ReadingCard $entry): string => $entry->card->slug)->implode('|'),
                $day->themes->pluck('name')->sort()->implode('; '),
            ];
        }

        return $this->csv($rows);
    }

    public function cardNotesCsv(): string
    {
        $rows = [['card', 'name', 'note']];

        foreach ($this->deck->notes() as $entry) {
            $rows[] = [$entry['card']->slug, $entry['card']->name, $entry['note']];
        }

        return $this->csv($rows);
    }

    /**
     * @return Collection<int, Day>
     */
    private function days(): Collection
    {
        return Day::query()
            ->with(['reading.card', 'reading.jumpers.card', 'reading.clarifiers.card', 'themes'])
            ->orderBy('date')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function dayToArray(Day $day): array
    {
        $reading = $day->reading;

        return [
            'date' => $day->date->toDateString(),
            'event_note' => $day->event_note,
            'outcome_note' => $day->outcome_note,
            'resonated' => $day->resonated,
            'themes' => $day->themes->pluck('name')->sort()->values()->all(),
            'reading' => $reading === null ? null : [
                'card' => $reading->card->slug,
                'question' => $reading->question,
                'interpretation_notes' => $reading->interpretation_notes,
                'jumpers' => $reading->jumpers->map(fn (ReadingCard $entry): string => $entry->card->slug)->values()->all(),
                'clarifiers' => $reading->clarifiers->map(fn (ReadingCard $entry): string => $entry->card->slug)->values()->all(),
            ],
        ];
    }

    /**
     * @return Collection<int, Spread>
     */
    private function spreads(): Collection
    {
        return Spread::query()
            ->with(['significator', 'cards.card'])
            ->orderBy('started_at')
            ->get();
    }

    /**
     * @return array{date: string, started_at: string, significator: ?string, question: ?string, reflection: ?string, cards: list<array{position: int, card: string, rings_true: ?bool}>}
     */
    private function spreadToArray(Spread $spread): array
    {
        return [
            'date' => $spread->date->toDateString(),
            'started_at' => $spread->started_at->toIso8601String(),
            'significator' => $spread->significator?->slug,
            'question' => $spread->question,
            'reflection' => $spread->reflection,
            'cards' => array_values($spread->cards->map(fn (SpreadCard $placed): array => [
                'position' => $placed->position->value,
                'card' => $placed->card->slug,
                'rings_true' => $placed->rings_true,
            ])->all()),
        ];
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Could not open a temporary stream for the CSV export.');
        }

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn (mixed $value): string => (string) $value, $row), ',', '"', '\\');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
