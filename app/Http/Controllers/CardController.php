<?php

namespace App\Http\Controllers;

use App\CardImageSize;
use App\Models\Card;
use App\Models\Day;
use App\Models\Reading;
use App\Models\ReadingCard;
use App\Models\Scopes\MemberScope;
use App\Services\AppSettings;
use App\Services\CardCatalog;
use App\Services\CardImageStore;
use App\Services\MemberDeck;
use App\Services\TreePlacement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CardController extends Controller
{
    /**
     * The card index, grouped by suit on the page. Each card carries how often it has been drawn, all time and by role.
     */
    public function index(CardCatalog $catalog): Response
    {
        return Inertia::render('Cards', [
            'cards' => $catalog->all(),
        ]);
    }

    /**
     * A card's page: its attributions, its place on the Tree, its personal note and every day it appeared.
     */
    public function show(Card $card, CardCatalog $catalog, AppSettings $settings): Response
    {
        $placement = new TreePlacement($settings->treePlacement());

        return Inertia::render('CardShow', [
            'card' => $catalog->present($card),
            'position' => $this->position($card, $placement),
            'tree' => [
                'highlight' => $placement->highlightsFor([$card]),
                'birth' => $placement->highlightsFor(array_column($catalog->birthEntries(), 'card')),
                'elements' => [
                    $placement->elementFor($card, 'main', 'This card'),
                    ...$catalog->birthElements($placement),
                ],
                'positions' => $placement->cardsByPosition(Card::query()->get()),
            ],
            'appearances' => $this->appearances($card),
        ]);
    }

    /**
     * Save the member's note as they type. The change applies to every day the card appears on.
     */
    public function updateNote(Request $request, Card $card, MemberDeck $deck): HttpResponse
    {
        $validated = $request->validate([
            'personal_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $deck->saveNote($card, $validated['personal_note'] ?? null);

        return response()->noContent();
    }

    /**
     * The signed-in member's scan of a card. The member is never named in the URL, so it cannot ask for
     * anyone else's. Cached privately for a year: a new scan gets a new token, and so a new URL.
     */
    public function scan(Card $card, string $size, MemberDeck $deck): SymfonyResponse
    {
        if ($deck->scanToken($card) === null) {
            abort(404);
        }

        $disk = Storage::disk(CardImageStore::DISK);
        $path = CardImageStore::pathFor(MemberScope::currentMemberId($card), $card, CardImageSize::from($size));

        if (! $disk->exists($path)) {
            abort(404);
        }

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age=31536000, immutable']);
    }

    /**
     * Replace a card's image with an uploaded scan. The scan is cropped and resized the same way as an import,
     * so the new image shows on every day the card appears.
     */
    public function updateImage(Request $request, Card $card, CardImageStore $images): RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:20480'],
        ]);

        /** @var UploadedFile $upload */
        $upload = $request->file('image');

        if (! $images->storeScan($card, (string) file_get_contents($upload->getRealPath()))) {
            throw ValidationException::withMessages([
                'image' => 'We could not read that image. Try a JPEG, PNG or WebP scan.',
            ]);
        }

        return back();
    }

    /**
     * Where the card sits: a sephira, or a path with its number and Hebrew letter.
     *
     * @return array<string, mixed>
     */
    private function position(Card $card, TreePlacement $placement): array
    {
        $position = $placement->positionFor($card);

        if ($position['sephira'] !== null) {
            return [
                'kind' => 'sephira',
                'sephira' => $position['sephira']->value,
                'label' => $position['sephira']->label(),
                'number' => $position['sephira']->number(),
                'pillar' => $position['sephira']->pillar(),
                'triad' => $position['sephira']->triad(),
            ];
        }

        $path = TreePlacement::PATHS[$position['path']] ?? throw new \LogicException('Every card sits on a sephira or a path.');

        return [
            'kind' => 'path',
            'number' => $position['path'],
            'letter' => $path['letter'],
            'from' => $path['from']->label(),
            'to' => $path['to']->label(),
        ];
    }

    /**
     * Every day the card appeared on, as the main card, a jumper or a clarifier, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function appearances(Card $card): array
    {
        $asMainCard = Reading::query()
            ->where('card_id', $card->id)
            ->with('day')
            ->get()
            ->map(fn (Reading $reading): array => $this->appearance($reading->day, 'main', $reading->question, $reading->interpretationPreview()));

        $asOtherCards = ReadingCard::query()
            ->where('card_id', $card->id)
            ->with('reading.day')
            ->get()
            ->map(fn (ReadingCard $entry): array => $this->appearance($entry->reading->day, $entry->kind->value, $entry->reading->question));

        return $asMainCard->concat($asOtherCards)
            ->sortByDesc('date')
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function appearance(Day $day, string $role, ?string $question, ?string $interpretation = null): array
    {
        return [
            'date' => $day->date->toDateString(),
            'dateLabel' => $day->date->translatedFormat('j M Y'),
            'role' => $role,
            'question' => $question,
            'eventNote' => $day->event_note,
            'interpretation' => $interpretation,
            'url' => route('days.show', $day->date->toDateString()),
            'journalUrl' => Day::journalUrlFor($day->date),
        ];
    }
}
