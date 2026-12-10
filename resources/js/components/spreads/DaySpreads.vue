<script setup lang="ts">
import { spreads as spreadsIndex } from '@/routes';
import type { DaySpread } from '@/types/spreads';
import { Link } from '@inertiajs/vue3';

/**
 * The Celtic Cross spreads laid on a day, each opening its spread. On Today, once the day's card is logged, it
 * also offers a new spread.
 */
const props = withDefaults(
    defineProps<{
        spreads: DaySpread[];
        /** Offer "Lay a Celtic Cross", for Today once the day's card is logged. */
        offerNew?: boolean;
    }>(),
    { offerNew: false },
);
</script>

<template>
    <section
        v-if="props.spreads.length > 0 || props.offerNew"
        aria-labelledby="day-spreads-heading"
        class="space-y-3"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="day-spreads-heading" class="font-heading text-lg text-ink">
                Celtic Cross
            </h2>
            <Link
                v-if="props.offerNew"
                :href="spreadsIndex.url()"
                class="inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm text-ink hover:border-accent hover:text-accent"
            >
                Lay a Celtic Cross
            </Link>
        </div>

        <ul
            v-if="props.spreads.length > 0"
            class="divide-y divide-line rounded-lg border border-line bg-surface"
        >
            <li v-for="spread in props.spreads" :key="spread.id">
                <Link
                    :href="spread.url"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 p-4 hover:bg-surface-2 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent"
                >
                    <span class="text-sm text-muted tabular-nums">
                        {{ spread.startedAt }}
                    </span>
                    <span class="min-w-0 flex-1 break-words text-ink">
                        {{ spread.question ?? 'No question' }}
                        <span
                            v-if="spread.significatorName"
                            class="text-sm text-muted"
                        >
                            · laid on {{ spread.significatorName }}
                        </span>
                    </span>
                    <span
                        v-if="!spread.complete"
                        class="rounded-full border border-line bg-surface-2 px-2.5 py-0.5 text-xs text-ink"
                    >
                        Unfinished
                    </span>
                </Link>
            </li>
        </ul>
    </section>
</template>
