<script setup lang="ts">
import BirthBadge from '@/components/cards/BirthBadge.vue';
import CardImage from '@/components/cards/CardImage.vue';
import DrawBadge from '@/components/cards/DrawBadge.vue';
import InterpretationPopover from '@/components/cards/InterpretationPopover.vue';
import EmptyStatePanel from '@/components/EmptyStatePanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { CardData } from '@/types/deck';
import { Head, Link } from '@inertiajs/vue3';
import { NotebookPen } from 'lucide-vue-next';

interface NoteEntry {
    date: string;
    dateLabel: string;
    url: string;
    journalUrl: string;
    eventNote: string;
    outcomeNote: string | null;
    resonated: boolean | null;
    themes: string[];
    /** The start of the reading's interpretation notes, shown when the card is hovered. */
    interpretation: string | null;
    card: CardData | null;
}

defineProps<{ notes: NoteEntry[] }>();

function resonanceLabel(resonated: boolean | null): string {
    if (resonated === null) {
        return 'Not recorded';
    }

    return resonated ? 'Resonated' : 'Did not resonate';
}
</script>

<template>
    <Head title="Notes" />

    <AppLayout>
        <PageHeader
            title="Notes"
            subtitle="Every event note, with its card, outcome and resonance."
        />

        <EmptyStatePanel v-if="notes.length === 0">
            No event notes yet. Notes appear here once an event to observe is
            saved on the Today screen.
        </EmptyStatePanel>

        <ol v-else class="space-y-4">
            <li
                v-for="note in notes"
                :key="note.date"
                class="grid gap-4 rounded-lg border border-line bg-surface p-4 sm:grid-cols-[88px_minmax(0,1fr)]"
            >
                <div v-if="note.card" class="relative w-20">
                    <InterpretationPopover :text="note.interpretation">
                        <CardImage :card="note.card" size="thumbnail" />
                    </InterpretationPopover>
                    <DrawBadge
                        :draws="note.card.draws"
                        :suit="note.card.suit"
                        role="main"
                        class="absolute -top-1.5 -right-1.5"
                    />
                </div>
                <div class="min-w-0 space-y-2">
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-2"
                    >
                        <Link
                            :href="note.url"
                            class="text-sm font-medium text-ink hover:text-accent hover:underline"
                        >
                            {{ note.dateLabel }}
                        </Link>
                        <span class="flex items-baseline gap-3">
                            <span class="text-xs text-muted">{{
                                resonanceLabel(note.resonated)
                            }}</span>
                            <a
                                :href="note.journalUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-xs text-muted underline-offset-2 hover:text-accent hover:underline"
                                :aria-label="`Open the 750words page for ${note.dateLabel}`"
                                >750words</a
                            >
                        </span>
                    </div>
                    <div
                        v-if="note.card"
                        class="flex flex-wrap items-center gap-2 text-sm text-muted"
                    >
                        <span>{{ note.card.name }}</span>
                        <NotebookPen
                            v-if="note.interpretation"
                            :size="12"
                            title="Has interpretation notes: hover the card to read them"
                            aria-label="Has interpretation notes"
                        />
                        <BirthBadge :roles="note.card.birthRoles" />
                    </div>
                    <p class="text-ink">{{ note.eventNote }}</p>
                    <p v-if="note.outcomeNote" class="text-sm text-muted">
                        Outcome: {{ note.outcomeNote }}
                    </p>
                    <ul
                        v-if="note.themes.length"
                        class="flex flex-wrap gap-1.5"
                    >
                        <li
                            v-for="theme in note.themes"
                            :key="theme"
                            class="rounded-full border border-line bg-surface-2 px-2.5 py-0.5 text-xs text-ink"
                        >
                            {{ theme }}
                        </li>
                    </ul>
                </div>
            </li>
        </ol>
    </AppLayout>
</template>
