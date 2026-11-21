<script setup lang="ts">
import { show as showSettings } from '@/actions/App/Http/Controllers/SettingsController';
import { stats } from '@/routes';
import type { StatsControls, StatsPeriod } from '@/types/stats';
import { Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/**
 * The one row of controls above every analysis on the page: the period, stepping through it, the main-card or
 * with-clarifiers switch and the previous-period comparison. Every change reloads the page's numbers together.
 */
const props = defineProps<{
    period: StatsPeriod;
    controls: StatsControls;
    season: { definition: string; current: string };
}>();

const from = ref(props.controls.from);
const to = ref(props.controls.to);

watch(
    () => [props.controls.from, props.controls.to],
    ([nextFrom, nextTo]) => {
        from.value = nextFrom ?? '';
        to.value = nextTo ?? '';
    },
);

interface Change {
    kind?: string;
    clarifiers?: boolean;
    compare?: boolean;
    from?: string;
    to?: string;
}

function go(change: Change): void {
    const kind = change.kind ?? props.controls.kind;
    const query: Record<string, string | number> = {
        period: kind,
        clarifiers: Number(change.clarifiers ?? props.controls.clarifiers),
        compare: Number(change.compare ?? props.controls.compare),
    };

    if (kind === 'custom') {
        query.from = change.from ?? props.controls.from;
        query.to = change.to ?? props.controls.to;
    } else if (change.kind === undefined && kind !== 'all') {
        // Changing a switch keeps the period that is showing; choosing a kind opens its current period.
        query.date = props.period.start;
    }

    router.get(stats.url(), query, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function applyRange(): void {
    if (from.value !== '' && to.value !== '') {
        go({ kind: 'custom', from: from.value, to: to.value });
    }
}

const formatter = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function day(iso: string): string {
    return formatter.format(new Date(`${iso}T12:00:00`));
}
</script>

<template>
    <div class="space-y-4 rounded-lg border border-line bg-surface p-4">
        <div role="group" aria-label="Period" class="flex flex-wrap gap-1.5">
            <button
                v-for="option in controls.kinds"
                :key="option.value"
                type="button"
                class="min-h-11 rounded-full border px-4 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                :class="
                    controls.kind === option.value
                        ? 'border-accent bg-accent text-accent-ink'
                        : 'border-line text-muted hover:text-ink'
                "
                :aria-pressed="controls.kind === option.value"
                @click="go({ kind: option.value })"
            >
                {{ option.label }}
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div
                v-if="controls.previousUrl || controls.currentUrl"
                class="flex items-center gap-1.5"
            >
                <Link
                    v-if="controls.previousUrl"
                    :href="controls.previousUrl"
                    preserve-scroll
                    preserve-state
                    class="inline-flex size-11 items-center justify-center rounded-md border border-line text-muted hover:text-ink"
                    aria-label="Previous period"
                >
                    <ChevronLeft :size="18" aria-hidden="true" />
                </Link>
                <span
                    v-else
                    class="inline-flex size-11 items-center justify-center rounded-md border border-line text-muted opacity-40"
                    aria-hidden="true"
                >
                    <ChevronLeft :size="18" />
                </span>
                <Link
                    v-if="controls.nextUrl"
                    :href="controls.nextUrl"
                    preserve-scroll
                    preserve-state
                    class="inline-flex size-11 items-center justify-center rounded-md border border-line text-muted hover:text-ink"
                    aria-label="Next period"
                >
                    <ChevronRight :size="18" aria-hidden="true" />
                </Link>
                <span
                    v-else
                    class="inline-flex size-11 items-center justify-center rounded-md border border-line text-muted opacity-40"
                    aria-hidden="true"
                >
                    <ChevronRight :size="18" />
                </span>
                <Link
                    v-if="controls.currentUrl"
                    :href="controls.currentUrl"
                    preserve-scroll
                    preserve-state
                    class="inline-flex min-h-11 items-center rounded-md border border-line px-4 text-sm text-muted hover:text-ink"
                    >Now</Link
                >
            </div>

            <p class="text-sm text-ink" aria-live="polite">
                <span class="font-medium">{{ period.label }}</span>
                <span class="text-muted">
                    · {{ day(period.start) }} to {{ day(period.end) }},
                    {{ period.days }}
                    {{ period.days === 1 ? 'day' : 'days' }}</span
                >
            </p>
        </div>

        <form
            v-if="controls.kind === 'custom'"
            class="flex flex-wrap items-end gap-3"
            @submit.prevent="applyRange"
        >
            <label class="space-y-1 text-sm text-ink">
                <span class="block text-xs text-muted">From</span>
                <input
                    v-model="from"
                    type="date"
                    class="min-h-11 rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                />
            </label>
            <label class="space-y-1 text-sm text-ink">
                <span class="block text-xs text-muted">To</span>
                <input
                    v-model="to"
                    type="date"
                    class="min-h-11 rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                />
            </label>
            <button
                type="submit"
                class="min-h-11 rounded-md bg-accent px-4 text-sm font-medium text-accent-ink"
            >
                Show
            </button>
        </form>

        <div class="flex flex-wrap gap-x-6 gap-y-1">
            <label class="flex min-h-11 items-center gap-2 text-sm text-ink">
                <input
                    type="checkbox"
                    class="size-4 accent-[var(--accent)]"
                    :checked="controls.clarifiers"
                    @change="
                        go({
                            clarifiers: ($event.target as HTMLInputElement)
                                .checked,
                        })
                    "
                />
                Include clarifiers
            </label>
            <label
                class="flex min-h-11 items-center gap-2 text-sm"
                :class="controls.canCompare ? 'text-ink' : 'text-muted'"
            >
                <input
                    type="checkbox"
                    class="size-4 accent-[var(--accent)]"
                    :checked="controls.compare && controls.canCompare"
                    :disabled="!controls.canCompare"
                    @change="
                        go({
                            compare: ($event.target as HTMLInputElement)
                                .checked,
                        })
                    "
                />
                Compare with the period before
            </label>
        </div>

        <p class="text-xs text-muted">
            Seasons follow the {{ season.definition }} definition, so it is
            {{ season.current }} now. Change it in
            <Link
                :href="showSettings.url()"
                class="text-accent underline-offset-2 hover:underline"
                >Settings</Link
            >. Jumpers never count here.
        </p>
    </div>
</template>
