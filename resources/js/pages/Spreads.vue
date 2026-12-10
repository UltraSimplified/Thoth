<script setup lang="ts">
import { store as startSpread } from '@/actions/App/Http/Controllers/SpreadController';
import CardImage from '@/components/cards/CardImage.vue';
import EmptyStatePanel from '@/components/EmptyStatePanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SpreadListEntry } from '@/types/spreads';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ spreads: SpreadListEntry[] }>();

/**
 * Each spread with the card shown beside it: the card it was laid on, or for a spread laid without a starting
 * card, its first card once placed.
 */
const listed = computed(() =>
    props.spreads.map((spread) => ({
        ...spread,
        shownCard: spread.significator ?? spread.firstCard,
    })),
);

const form = useForm({ question: '' });

function start(): void {
    form.post(startSpread.url());
}
</script>

<template>
    <Head title="Celtic Cross" />

    <AppLayout>
        <PageHeader
            title="Celtic Cross"
            subtitle="A ten-card spread for the day, laid on the day's own card and drawn from your deck. It doesn't count towards your statistics."
        />

        <form
            class="mb-8 space-y-3 rounded-lg border border-line bg-surface p-4"
            @submit.prevent="start"
        >
            <label
                for="spread-question"
                class="block text-sm font-medium text-ink"
            >
                Question
                <span class="font-normal text-muted">(optional)</span>
            </label>
            <div class="flex flex-wrap items-start gap-2">
                <input
                    id="spread-question"
                    v-model="form.question"
                    type="text"
                    maxlength="255"
                    placeholder="What does today ask of me?"
                    class="min-h-11 min-w-0 flex-1 basis-64 rounded-md border border-line bg-bg px-3 text-sm text-ink placeholder:text-muted focus:border-accent focus:outline-none"
                />
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="min-h-11 rounded-md bg-accent px-5 text-sm font-medium text-accent-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:opacity-60"
                >
                    New reading
                </button>
            </div>
            <p class="text-xs text-muted">
                Take today's card out of the deck before you shuffle: the spread
                is laid on it.
            </p>
            <p
                v-if="form.errors.question"
                class="text-sm text-danger"
                role="alert"
            >
                {{ form.errors.question }}
            </p>
        </form>

        <EmptyStatePanel v-if="spreads.length === 0">
            No spreads yet. Start one above once you've logged today's card.
        </EmptyStatePanel>

        <ul
            v-else
            class="divide-y divide-line rounded-lg border border-line bg-surface"
        >
            <li v-for="spread in listed" :key="spread.id">
                <Link
                    :href="spread.url"
                    class="flex items-center gap-4 p-4 hover:bg-surface-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent"
                >
                    <div class="w-12 shrink-0">
                        <CardImage
                            v-if="spread.shownCard"
                            :card="spread.shownCard"
                            size="thumbnail"
                        />
                        <div
                            v-else
                            class="aspect-[3/5] w-full rounded-md border border-dashed border-line"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-muted">
                            {{ spread.dateLabel }}, {{ spread.startedAt }}
                        </p>
                        <p class="font-medium break-words text-ink">
                            {{ spread.question ?? 'No question' }}
                        </p>
                        <p class="text-sm text-muted">
                            {{
                                spread.significator
                                    ? `Laid on ${spread.significator.name}`
                                    : 'Laid without a starting card'
                            }}
                        </p>
                    </div>
                    <span
                        v-if="!spread.complete"
                        class="shrink-0 rounded-full border border-line bg-surface-2 px-2.5 py-0.5 text-xs text-ink"
                    >
                        Unfinished, {{ spread.placed }} of 10
                    </span>
                </Link>
            </li>
        </ul>
    </AppLayout>
</template>
