<script setup lang="ts">
import {
    answer as answerCard,
    destroy as deleteSpread,
    place as placeCard,
    reflect as reflectOnSpread,
} from '@/actions/App/Http/Controllers/SpreadController';
import CardImage from '@/components/cards/CardImage.vue';
import CardPicker from '@/components/cards/CardPicker.vue';
import PageHeader from '@/components/PageHeader.vue';
import SpreadSlot from '@/components/spreads/SpreadSlot.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { spreads as spreadsIndex } from '@/routes';
import type { CardData } from '@/types/deck';
import type { SpreadData, SpreadPosition } from '@/types/spreads';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{ spread: SpreadData; cards: CardData[] }>();

/** The position the picker fills: the lit one, or a filled one being changed. */
const target = ref<number | null>(props.spread.nextPosition);

const targetPosition = computed(() =>
    target.value === null ? null : positionAt(target.value),
);

const isChanging = computed(
    () => targetPosition.value !== null && targetPosition.value.card !== null,
);

/**
 * While position 1 is the next to fill, it lies over the empty position 2 laid across it, so its outline and
 * number show. Once it holds a card, position 2 lies across it as usual.
 */
const heartOnTop = computed(() => props.spread.nextPosition === 1);

/** The significator and every card already placed: none can be placed again. */
const unavailableIds = computed(() => [
    ...(props.spread.significator ? [props.spread.significator.id] : []),
    ...props.spread.positions.flatMap((position) =>
        position.card ? [position.card.id] : [],
    ),
]);

function positionAt(number: number): SpreadPosition {
    return props.spread.positions[number - 1];
}

function cardAt(number: number): CardData | null {
    return positionAt(number).card;
}

function isSelectable(position: SpreadPosition): boolean {
    return (
        position.card !== null ||
        position.position === props.spread.nextPosition
    );
}

const placeForm = useForm({ card_id: null as number | null });

async function choose(position: SpreadPosition): Promise<void> {
    if (!isSelectable(position)) {
        return;
    }

    placeForm.clearErrors();
    target.value = position.position;

    await nextTick();
    document
        .getElementById('spread-picker')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function stopChanging(): void {
    placeForm.clearErrors();
    target.value = props.spread.nextPosition;
}

function pick(card: CardData): void {
    if (target.value === null) {
        return;
    }

    placeForm.card_id = card.id;
    placeForm.put(placeCard.url([props.spread.id, target.value]), {
        preserveScroll: true,
        onSuccess: () => {
            placeForm.reset();
            target.value = props.spread.nextPosition;
        },
    });
}

function answer(position: SpreadPosition, ringsTrue: boolean): void {
    const value = position.ringsTrue === ringsTrue ? null : ringsTrue;

    router
        .optimistic<{ spread: SpreadData }>((current) => ({
            spread: {
                ...current.spread,
                positions: current.spread.positions.map((entry) =>
                    entry.position === position.position
                        ? { ...entry, ringsTrue: value }
                        : entry,
                ),
            },
        }))
        .patch(
            answerCard.url([props.spread.id, position.position]),
            { rings_true: value },
            { preserveScroll: true },
        );
}

const reflectionForm = useForm({ reflection: props.spread.reflection ?? '' });

function saveReflection(): void {
    reflectionForm.patch(reflectOnSpread.url(props.spread.id), {
        preserveScroll: true,
        onSuccess: () => reflectionForm.defaults(),
    });
}

const confirmingDelete = ref(false);
const deleteForm = useForm({});

async function askToDelete(): Promise<void> {
    confirmingDelete.value = true;

    await nextTick();
    document.getElementById('spread-delete')?.focus();
}

function remove(): void {
    deleteForm.delete(deleteSpread.url(props.spread.id));
}

const answerClass =
    'min-h-11 rounded-md border px-4 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
const slotWidth = 'w-16 sm:w-20 lg:w-24';
</script>

<template>
    <Head :title="`Celtic Cross, ${props.spread.dateLabel}`" />

    <AppLayout>
        <PageHeader title="Celtic Cross">
            <template #subtitle>
                <Link
                    :href="props.spread.dayUrl"
                    class="text-accent underline-offset-2 hover:underline"
                >
                    {{ props.spread.dateLabel }}</Link
                >, started {{ props.spread.startedAt }}.
                <template v-if="props.spread.significator">
                    Laid on {{ props.spread.significator.name }}.
                </template>
                <template v-else>Laid without a starting card.</template>
            </template>
            <template #actions>
                <Link
                    :href="spreadsIndex.url()"
                    class="inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm text-ink hover:border-accent hover:text-accent"
                >
                    All spreads
                </Link>
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm text-ink hover:border-danger hover:text-danger"
                    :aria-expanded="confirmingDelete"
                    @click="askToDelete"
                >
                    Delete
                </button>
            </template>
        </PageHeader>

        <div
            v-if="confirmingDelete"
            role="group"
            aria-label="Delete this spread"
            class="mb-6 flex flex-wrap items-center gap-2 rounded-md border border-danger/40 p-3"
            @keydown.escape="confirmingDelete = false"
        >
            <p class="w-full text-sm text-ink sm:w-auto sm:flex-1">
                Delete this spread with its cards, answers and paragraph? The
                day and its reading stay as they are. This can't be undone.
            </p>
            <button
                id="spread-delete"
                type="button"
                :disabled="deleteForm.processing"
                class="min-h-11 rounded-md border border-danger px-4 text-sm font-medium text-danger hover:bg-danger/10 disabled:opacity-60"
                @click="remove"
            >
                Delete
            </button>
            <button
                type="button"
                class="min-h-11 rounded-md border border-line px-4 text-sm text-muted hover:text-ink"
                @click="confirmingDelete = false"
            >
                Cancel
            </button>
        </div>

        <div class="space-y-10">
            <p
                v-if="props.spread.question"
                class="font-heading text-lg break-words text-ink"
            >
                “{{ props.spread.question }}”
            </p>

            <section aria-label="The layout" class="space-y-6">
                <div
                    class="flex flex-col items-center gap-8 sm:flex-row sm:justify-center sm:gap-14"
                >
                    <div
                        class="grid grid-cols-3 place-items-center gap-x-9 gap-y-3"
                    >
                        <div :class="[slotWidth, 'col-start-2 row-start-1']">
                            <SpreadSlot
                                :position="positionAt(3)"
                                :lit="props.spread.nextPosition === 3"
                                :targeted="target === 3"
                                :selectable="isSelectable(positionAt(3))"
                                @choose="choose(positionAt(3))"
                            />
                        </div>
                        <div :class="[slotWidth, 'col-start-1 row-start-2']">
                            <SpreadSlot
                                :position="positionAt(5)"
                                :lit="props.spread.nextPosition === 5"
                                :targeted="target === 5"
                                :selectable="isSelectable(positionAt(5))"
                                @choose="choose(positionAt(5))"
                            />
                        </div>
                        <div
                            :class="[
                                slotWidth,
                                'relative col-start-2 row-start-2',
                            ]"
                        >
                            <div
                                v-if="props.spread.significator"
                                class="absolute inset-0 -translate-x-2.5 -translate-y-2.5"
                                aria-hidden="true"
                            >
                                <CardImage
                                    :card="props.spread.significator"
                                    size="thumbnail"
                                    class="opacity-80"
                                />
                            </div>
                            <div
                                class="relative"
                                :class="heartOnTop ? 'z-30' : 'z-10'"
                            >
                                <SpreadSlot
                                    :position="positionAt(1)"
                                    :lit="props.spread.nextPosition === 1"
                                    :targeted="target === 1"
                                    :selectable="isSelectable(positionAt(1))"
                                    @choose="choose(positionAt(1))"
                                />
                            </div>
                            <div
                                class="absolute inset-x-0 top-1/2 z-20 -translate-y-1/2"
                            >
                                <SpreadSlot
                                    :position="positionAt(2)"
                                    :lit="props.spread.nextPosition === 2"
                                    :targeted="target === 2"
                                    :selectable="isSelectable(positionAt(2))"
                                    crosswise
                                    @choose="choose(positionAt(2))"
                                />
                            </div>
                        </div>
                        <div :class="[slotWidth, 'col-start-3 row-start-2']">
                            <SpreadSlot
                                :position="positionAt(6)"
                                :lit="props.spread.nextPosition === 6"
                                :targeted="target === 6"
                                :selectable="isSelectable(positionAt(6))"
                                @choose="choose(positionAt(6))"
                            />
                        </div>
                        <div :class="[slotWidth, 'col-start-2 row-start-3']">
                            <SpreadSlot
                                :position="positionAt(4)"
                                :lit="props.spread.nextPosition === 4"
                                :targeted="target === 4"
                                :selectable="isSelectable(positionAt(4))"
                                @choose="choose(positionAt(4))"
                            />
                        </div>
                    </div>

                    <div class="flex gap-3 sm:flex-col-reverse">
                        <div
                            v-for="number in [7, 8, 9, 10]"
                            :key="number"
                            :class="slotWidth"
                        >
                            <SpreadSlot
                                :position="positionAt(number)"
                                :lit="props.spread.nextPosition === number"
                                :targeted="target === number"
                                :selectable="isSelectable(positionAt(number))"
                                @choose="choose(positionAt(number))"
                            />
                        </div>
                    </div>
                </div>

                <ol
                    v-if="!props.spread.interpretation"
                    class="mx-auto grid max-w-2xl gap-x-6 gap-y-1 text-sm sm:grid-cols-2"
                >
                    <li
                        v-for="position in props.spread.positions"
                        :key="position.position"
                        class="flex gap-2"
                        :class="
                            position.position === props.spread.nextPosition
                                ? 'text-accent'
                                : 'text-muted'
                        "
                    >
                        <span class="w-5 shrink-0 text-right tabular-nums">
                            {{ position.position }}
                        </span>
                        <span>
                            {{ position.label
                            }}<template v-if="position.card"
                                >:
                                <span class="text-ink">{{
                                    position.card.name
                                }}</span></template
                            >
                        </span>
                    </li>
                </ol>
            </section>

            <section
                v-if="targetPosition"
                id="spread-picker"
                class="scroll-mt-6 space-y-4 rounded-lg border border-line bg-surface p-4"
                aria-live="polite"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-medium text-ink">
                            <template v-if="isChanging">Change</template>
                            Position {{ targetPosition.position }}:
                            {{ targetPosition.label }}
                        </h2>
                        <p class="text-sm text-muted">
                            <template v-if="isChanging">
                                Pick the card that belongs here instead of
                                {{ targetPosition.card?.name }}. Its answer will
                                be cleared.
                            </template>
                            <template v-else>Pick the card you drew.</template>
                        </p>
                    </div>
                    <button
                        v-if="isChanging"
                        type="button"
                        class="min-h-11 px-3 text-sm text-muted hover:text-ink"
                        @click="stopChanging"
                    >
                        Cancel
                    </button>
                </div>
                <p
                    v-if="placeForm.errors.card_id"
                    class="text-sm text-danger"
                    role="alert"
                >
                    {{ placeForm.errors.card_id }}
                </p>
                <CardPicker
                    :cards="props.cards"
                    :unavailable-ids="unavailableIds"
                    @pick="pick"
                />
            </section>

            <section
                v-if="props.spread.interpretation"
                aria-labelledby="spread-reading-heading"
                class="space-y-6"
            >
                <h2
                    id="spread-reading-heading"
                    class="font-heading text-xl text-ink"
                >
                    The reading
                </h2>

                <ol class="space-y-3">
                    <li
                        v-for="line in props.spread.interpretation.lines"
                        :key="line.position"
                        class="flex gap-4 rounded-lg border border-line bg-surface p-4"
                    >
                        <div class="w-12 shrink-0">
                            <CardImage
                                v-if="cardAt(line.position)"
                                :card="cardAt(line.position)!"
                                size="thumbnail"
                            />
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <p
                                class="text-xs tracking-wide text-muted uppercase"
                            >
                                {{ line.position }}. {{ line.label }}
                            </p>
                            <p class="font-medium text-ink">
                                {{ line.opening }}
                            </p>
                            <p v-if="line.meaning" class="text-ink">
                                {{ line.meaning }}
                                <span class="text-xs text-muted">
                                    ({{
                                        line.meaningSource === 'note'
                                            ? 'your note'
                                            : 'drafted meaning'
                                    }})
                                </span>
                            </p>
                            <p
                                v-if="line.dignityNote"
                                class="text-sm text-muted"
                            >
                                {{ line.dignityNote }}
                            </p>
                            <div
                                role="group"
                                :aria-label="`Does ${line.card.name} ring true?`"
                                class="flex flex-wrap gap-2 pt-2"
                            >
                                <button
                                    type="button"
                                    :class="[
                                        answerClass,
                                        positionAt(line.position).ringsTrue ===
                                        true
                                            ? 'border-accent bg-accent text-accent-ink'
                                            : 'border-line text-ink hover:border-accent',
                                    ]"
                                    :aria-pressed="
                                        positionAt(line.position).ringsTrue ===
                                        true
                                    "
                                    @click="
                                        answer(positionAt(line.position), true)
                                    "
                                >
                                    Rings true
                                </button>
                                <button
                                    type="button"
                                    :class="[
                                        answerClass,
                                        positionAt(line.position).ringsTrue ===
                                        false
                                            ? 'border-ink bg-ink text-bg'
                                            : 'border-line text-ink hover:border-accent',
                                    ]"
                                    :aria-pressed="
                                        positionAt(line.position).ringsTrue ===
                                        false
                                    "
                                    @click="
                                        answer(positionAt(line.position), false)
                                    "
                                >
                                    Doesn't
                                </button>
                            </div>
                        </div>
                    </li>
                </ol>

                <div
                    class="space-y-2 rounded-lg border border-line bg-surface-2 p-4 text-ink"
                >
                    <h3 class="text-sm font-medium text-muted">In sum</h3>
                    <p v-if="props.spread.interpretation.summary.opening">
                        {{ props.spread.interpretation.summary.opening }}
                    </p>
                    <p v-if="props.spread.interpretation.summary.lean">
                        {{ props.spread.interpretation.summary.lean }}
                    </p>
                    <p
                        v-for="sentence in props.spread.interpretation.summary
                            .balance"
                        :key="sentence"
                        class="font-medium"
                    >
                        {{ sentence }}
                    </p>
                </div>

                <form class="space-y-3" @submit.prevent="saveReflection">
                    <label
                        for="spread-reflection"
                        class="block text-sm font-medium text-ink"
                    >
                        Your reflection
                        <span class="font-normal text-muted">(optional)</span>
                    </label>
                    <textarea
                        id="spread-reflection"
                        v-model="reflectionForm.reflection"
                        rows="5"
                        maxlength="5000"
                        placeholder="What rang true, what didn't, and what you'll watch for today."
                        class="w-full rounded-md border border-line bg-bg px-3 py-2 text-sm text-ink placeholder:text-muted focus:border-accent focus:outline-none"
                    />
                    <p
                        v-if="reflectionForm.errors.reflection"
                        class="text-sm text-danger"
                        role="alert"
                    >
                        {{ reflectionForm.errors.reflection }}
                    </p>
                    <div class="flex items-center gap-3">
                        <button
                            type="submit"
                            :disabled="reflectionForm.processing"
                            class="min-h-11 rounded-md bg-accent px-5 text-sm font-medium text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:opacity-60"
                        >
                            Save reflection
                        </button>
                        <p class="text-sm text-muted" aria-live="polite">
                            <template v-if="reflectionForm.isDirty">
                                Not saved yet.
                            </template>
                            <template
                                v-else-if="reflectionForm.recentlySuccessful"
                            >
                                Saved.
                            </template>
                        </p>
                    </div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
