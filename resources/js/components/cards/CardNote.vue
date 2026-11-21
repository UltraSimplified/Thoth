<script setup lang="ts">
import { updateNote } from '@/actions/App/Http/Controllers/CardController';
import type { CardData } from '@/types/deck';
import { useHttp } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

/**
 * The owner's note on a card. A collapsible note, used for a day's jumpers and clarifiers, shows one line of
 * the note until it is tapped open. It is the same note as everywhere else the card appears.
 */
const props = defineProps<{
    card: CardData;
    /** Shows the note as one line until tapped. */
    collapsible?: boolean;
    /** The card's role on the day, named in the heading: "Jumper" or "Clarifier". */
    caption?: string;
}>();

const SAVE_DELAY_MS = 600;

const note = useHttp({ personal_note: props.card.personalNote ?? '' });
const status = ref<'idle' | 'pending' | 'saved' | 'failed'>('idle');
const expanded = ref(!props.collapsible);
let timer: ReturnType<typeof setTimeout> | undefined;

const heading = computed(() =>
    props.caption ? `${props.caption}: ${props.card.name}` : 'My notes',
);

const firstLine = computed(
    () =>
        note.personal_note.split('\n').find((line) => line.trim() !== '') ?? '',
);

async function save(): Promise<void> {
    clearTimeout(timer);
    timer = undefined;
    status.value = 'pending';

    try {
        await note.put(updateNote.url(props.card.slug));
        status.value = 'saved';
    } catch {
        status.value = 'failed';
    }
}

function scheduleSave(): void {
    status.value = 'pending';
    clearTimeout(timer);
    timer = setTimeout(save, SAVE_DELAY_MS);
}

// Save what was typed if the page changes before the pause ends.
onBeforeUnmount(() => {
    if (timer !== undefined) {
        void save();
    }
});
</script>

<template>
    <button
        v-if="!expanded"
        type="button"
        class="flex min-h-11 w-full items-center gap-2 rounded-md border border-line bg-surface px-3 text-left text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
        aria-expanded="false"
        :aria-label="`${heading}. ${firstLine || 'No note yet'}. Open the note`"
        @click="expanded = true"
    >
        <span class="shrink-0 font-medium text-ink">{{ heading }}</span>
        <span
            class="min-w-0 flex-1 truncate"
            :class="firstLine ? 'text-muted' : 'text-muted/70 italic'"
            >{{ firstLine || 'Add a note' }}</span
        >
        <ChevronDown
            :size="16"
            class="shrink-0 text-muted"
            aria-hidden="true"
        />
    </button>

    <div v-else class="space-y-2">
        <div class="flex items-baseline justify-between gap-2">
            <label
                :for="`note-${card.slug}`"
                class="text-sm font-medium text-ink"
                >{{ heading }}</label
            >
            <span class="flex items-center gap-2">
                <span class="text-xs text-muted" aria-live="polite">
                    <template v-if="status === 'pending'">Saving…</template>
                    <template v-else-if="status === 'saved'">Saved</template>
                    <template v-else-if="status === 'failed'"
                        >Not saved. Try again.</template
                    >
                </span>
                <button
                    v-if="collapsible"
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded-md text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    aria-label="Collapse the note"
                    aria-expanded="true"
                    @click="expanded = false"
                >
                    <ChevronUp :size="16" aria-hidden="true" />
                </button>
            </span>
        </div>
        <textarea
            :id="`note-${card.slug}`"
            v-model="note.personal_note"
            rows="3"
            placeholder="What this card means to you"
            class="w-full resize-y rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink placeholder:text-muted focus:border-accent focus:outline-none"
            @input="scheduleSave"
        />
    </div>
</template>
