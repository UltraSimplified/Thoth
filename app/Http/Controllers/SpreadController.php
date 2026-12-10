<?php

namespace App\Http\Controllers;

use App\CelticCrossPosition;
use App\Http\Requests\AnswerSpreadCardRequest;
use App\Http\Requests\PlaceSpreadCardRequest;
use App\Http\Requests\ReflectOnSpreadRequest;
use App\Http\Requests\StartSpreadRequest;
use App\Http\Resources\CardResource;
use App\Models\Spread;
use App\Models\SpreadCard;
use App\Services\CardCatalog;
use App\Services\SpreadWriter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SpreadController extends Controller
{
    /**
     * The notice Today shows when a spread is started before the day's card is logged.
     */
    public const NO_DAILY_CARD = "Log today's card first: a Celtic Cross is laid on it.";

    /**
     * The member's spreads, newest first.
     */
    public function index(): Response
    {
        $spreads = Spread::query()
            ->with(['significator', 'heart.card'])
            ->withCount('cards')
            ->orderByDesc('started_at')
            ->get()
            ->map(fn (Spread $spread): array => [
                'id' => $spread->id,
                'url' => route('spreads.show', $spread),
                'date' => $spread->date->toDateString(),
                'dateLabel' => $spread->date->translatedFormat('D j M Y'),
                'startedAt' => $spread->started_at->format('H:i'),
                'question' => $spread->question,
                'significator' => $spread->significator === null ? null : (new CardResource($spread->significator))->resolve(),
                'firstCard' => $spread->heart === null ? null : (new CardResource($spread->heart->card))->resolve(),
                'placed' => $spread->cards_count,
                'complete' => $spread->isComplete(),
            ]);

        return Inertia::render('Spreads', [
            'spreads' => $spreads,
        ]);
    }

    /**
     * Start a spread for today on today's card, or send the member to Today to log the card first.
     */
    public function store(StartSpreadRequest $request, SpreadWriter $writer): RedirectResponse
    {
        $spread = $writer->start($request->question());

        if ($spread === null) {
            Inertia::flash('notice', self::NO_DAILY_CARD);

            return to_route('today');
        }

        return to_route('spreads.show', $spread);
    }

    /**
     * The spread: the layout with the next position lit, the picker, and once complete the interpretation with
     * the rings-true answers and the paragraph.
     */
    public function show(Spread $spread, CardCatalog $cards): Response
    {
        $spread->load(['significator', 'cards.card']);
        $birthRoles = $cards->birthRoles();
        $placedByPosition = $spread->cards->keyBy(fn (SpreadCard $placed): int => $placed->position->value);

        return Inertia::render('SpreadShow', [
            'spread' => [
                'id' => $spread->id,
                'date' => $spread->date->toDateString(),
                'dateLabel' => $spread->date->translatedFormat('l j F Y'),
                'startedAt' => $spread->started_at->format('H:i'),
                'dayUrl' => route('days.show', $spread->date->toDateString()),
                'question' => $spread->question,
                'reflection' => $spread->reflection,
                'complete' => $spread->isComplete(),
                'nextPosition' => $spread->firstEmptyPosition()?->value,
                'significator' => $spread->significator === null ? null : $cards->present($spread->significator, $birthRoles),
                'positions' => array_map(function (CelticCrossPosition $position) use ($placedByPosition, $cards, $birthRoles): array {
                    /** @var SpreadCard|null $placed */
                    $placed = $placedByPosition->get($position->value);

                    return [
                        'position' => $position->value,
                        'label' => $position->label(),
                        'waiteName' => $position->waiteName(),
                        'card' => $placed === null ? null : $cards->present($placed->card, $birthRoles),
                        'ringsTrue' => $placed?->rings_true,
                    ];
                }, CelticCrossPosition::cases()),
                'interpretation' => $spread->isComplete() ? $spread->interpretation : null,
            ],
            'cards' => $cards->all(),
        ]);
    }

    /**
     * Place the card drawn for a position, or change the card already there.
     */
    public function place(PlaceSpreadCardRequest $request, Spread $spread, CelticCrossPosition $position, SpreadWriter $writer): RedirectResponse
    {
        $writer->place($spread, $position, $request->card());

        return to_route('spreads.show', $spread);
    }

    /**
     * Say whether a card rang true, or clear the answer.
     */
    public function answer(AnswerSpreadCardRequest $request, Spread $spread, CelticCrossPosition $position, SpreadWriter $writer): RedirectResponse
    {
        $writer->answer($spread, $position, $request->ringsTrue());

        return to_route('spreads.show', $spread);
    }

    /**
     * Save the paragraph written after reading the spread.
     */
    public function reflect(ReflectOnSpreadRequest $request, Spread $spread, SpreadWriter $writer): RedirectResponse
    {
        $writer->reflect($spread, $request->reflection());

        return to_route('spreads.show', $spread);
    }

    /**
     * Delete a spread. The day and its reading are left as they are.
     */
    public function destroy(Spread $spread, SpreadWriter $writer): RedirectResponse
    {
        $writer->delete($spread);

        return to_route('spreads');
    }
}
