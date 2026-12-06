<script setup lang="ts">
import BirthBadge from '@/components/cards/BirthBadge.vue';
import DrawBadge from '@/components/cards/DrawBadge.vue';
import InterpretationPopover from '@/components/cards/InterpretationPopover.vue';
import EmptyStatePanel from '@/components/EmptyStatePanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import { drawsLabel } from '@/lib/cards';
import AppLayout from '@/layouts/AppLayout.vue';
import type { CardDraws, Suit } from '@/types/deck';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    NotebookPen,
    Sparkles,
} from 'lucide-vue-next';
import { computed, onMounted, reactive } from 'vue';

/** The main card of a day, as the grid and the list show it. */
interface DayCard {
    name: string;
    thumbnailUrl: string;
    suit: Suit | null;
    draws: CardDraws;
    birthRoles: string[];
}

interface GridCell {
    date: string;
    dayNumber: number;
    inMonth: boolean;
    isToday: boolean;
    /** After today: an empty future tile shows the card-back. */
    isFuture: boolean;
    url: string;
    noteOnly: boolean;
    card: DayCard | null;
    /** The start of the reading's interpretation notes, shown when the card is hovered. */
    interpretation: string | null;
    jumpers: number;
    clarifiers: number;
}

interface ListRow {
    date: string;
    dateLabel: string;
    url: string;
    journalUrl: string;
    card: DayCard | null;
    interpretation: string | null;
    question: string | null;
    eventNote: string | null;
    resonated: boolean | null;
    themes: string[];
}

interface Filters {
    q?: string;
    from?: string;
    to?: string;
    suit?: string;
    arcana?: string;
    element?: string;
    planet?: string;
    sign?: string;
    theme?: string;
    resonance?: string;
}

const props = defineProps<{
    view: 'grid' | 'list';
    month: {
        label: string;
        /** Set when the calendar is chosen in settings to head each month with its season. */
        season: {
            name: string;
            months: { label: string; current: boolean }[];
            turning: { name: string; date: string } | null;
        } | null;
        prevUrl: string;
        nextUrl: string;
        todayUrl: string;
        gridUrl: string;
        listUrl: string;
    };
    weekdays?: string[];
    weeks?: GridCell[][];
    /** The card-back placeholder, shown faded on tiles with no card. */
    cardBackUrl?: string;
    filters?: Filters;
    options?: {
        suits: { value: Suit; label: string }[];
        elements: string[];
        planets: string[];
        signs: string[];
        themes: string[];
    };
    days?: {
        data: ListRow[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

// Remember the last view on this device, so the calendar opens the way it was last used.
const VIEW_KEY = 'thoth.calendarView';

onMounted(() => {
    const requested = new URLSearchParams(window.location.search).get('view');

    try {
        const remembered = window.localStorage.getItem(VIEW_KEY);

        if (requested === null && remembered === 'list') {
            router.visit(props.month.listUrl, { replace: true });
        }

        window.localStorage.setItem(VIEW_KEY, props.view);
    } catch {
        // Storage can be unavailable in private windows; the calendar works without it.
    }
});

const weekRows = computed(() => props.weeks ?? []);

/** The season heading split around the month on show, so that month can be emphasised. */
const seasonHeading = computed(() => {
    const season = props.month.season;

    if (season === null) {
        return null;
    }

    const labels = season.months.map((seasonMonth) => seasonMonth.label);
    const currentIndex = season.months.findIndex(
        (seasonMonth) => seasonMonth.current,
    );

    return {
        name: season.name,
        before: labels
            .slice(0, currentIndex)
            .map((label) => `${label}, `)
            .join(''),
        current: labels[currentIndex],
        after: labels
            .slice(currentIndex + 1)
            .map((label) => `, ${label}`)
            .join(''),
        turning: season.turning,
    };
});

const suitBorder: Record<string, string> = {
    wands: 'border-t-wands',
    cups: 'border-t-cups',
    swords: 'border-t-swords',
    disks: 'border-t-disks',
    major: 'border-t-majors',
};

/** What a tile says to a screen reader, since the tile is one link. */
function tileLabel(cell: GridCell): string {
    return [
        cell.date,
        cell.card?.name,
        cell.card ? drawsLabel(cell.card.draws, 'main') : null,
        cell.card?.birthRoles.length ? 'birth card' : null,
        cell.interpretation ? 'has interpretation notes' : null,
        cell.noteOnly ? 'note only' : null,
    ]
        .filter((part) => part)
        .join(', ');
}

function borderFor(cell: GridCell): string {
    if (cell.card === null) {
        return 'border-t-line';
    }

    return suitBorder[cell.card.suit ?? 'major'] ?? 'border-t-line';
}

const filterState = reactive<Filters>({ ...props.filters });

const hasFilters = computed(() =>
    Object.values(filterState).some(
        (value) => value !== undefined && value !== '',
    ),
);

function applyFilters(): void {
    const query: Record<string, string> = { view: 'list' };

    for (const [key, value] of Object.entries(filterState)) {
        if (value !== undefined && value !== '') {
            query[key] = value;
        }
    }

    router.get(window.location.pathname, query, {
        preserveState: true,
        replace: true,
    });
}

function clearFilters(): void {
    for (const key of Object.keys(filterState) as (keyof Filters)[]) {
        filterState[key] = '';
    }

    applyFilters();
}

function resonanceLabel(resonated: boolean | null): string {
    if (resonated === null) {
        return '';
    }

    return resonated ? 'Resonated' : 'Did not resonate';
}
</script>

<template>
    <Head title="Calendar" />

    <AppLayout>
        <PageHeader title="Calendar" :subtitle="month.label">
            <template v-if="seasonHeading" #subtitle>
                {{ seasonHeading.name }} ({{ seasonHeading.before
                }}<em class="text-ink">{{ seasonHeading.current }}</em
                >{{ seasonHeading.after }})
                <template v-if="seasonHeading.turning">
                    · {{ seasonHeading.turning.name }} from
                    {{ seasonHeading.turning.date }}
                </template>
            </template>
            <template #actions>
                <nav
                    aria-label="Calendar view"
                    class="inline-flex rounded-full border border-line bg-surface-2 p-1"
                >
                    <Link
                        :href="month.gridUrl"
                        class="min-h-11 rounded-full px-4 text-sm leading-[2.75rem]"
                        :class="
                            view === 'grid'
                                ? 'bg-accent text-accent-ink'
                                : 'text-muted hover:text-ink'
                        "
                        :aria-current="view === 'grid' ? 'page' : undefined"
                    >
                        Grid
                    </Link>
                    <Link
                        :href="month.listUrl"
                        class="min-h-11 rounded-full px-4 text-sm leading-[2.75rem]"
                        :class="
                            view === 'list'
                                ? 'bg-accent text-accent-ink'
                                : 'text-muted hover:text-ink'
                        "
                        :aria-current="view === 'list' ? 'page' : undefined"
                    >
                        List
                    </Link>
                </nav>
            </template>
        </PageHeader>

        <!-- Grid view: one month, Monday first. -->
        <section
            v-if="view === 'grid'"
            class="space-y-4"
            aria-label="Month grid"
        >
            <div class="flex items-center justify-between gap-2">
                <Link
                    :href="month.prevUrl"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-line text-muted hover:text-ink"
                    aria-label="Previous month"
                >
                    <ChevronLeft :size="18" aria-hidden="true" />
                </Link>
                <Link
                    :href="month.todayUrl"
                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-line px-4 text-sm text-muted hover:text-ink"
                    >Today</Link
                >
                <Link
                    :href="month.nextUrl"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-line text-muted hover:text-ink"
                    aria-label="Next month"
                >
                    <ChevronRight :size="18" aria-hidden="true" />
                </Link>
            </div>

            <table class="w-full table-fixed border-separate border-spacing-1">
                <caption class="sr-only">
                    {{
                        month.label
                    }}
                </caption>
                <thead>
                    <tr>
                        <th
                            v-for="weekday in weekdays"
                            :key="weekday"
                            scope="col"
                            class="pb-1 text-center text-xs font-medium text-muted"
                        >
                            {{ weekday }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(week, weekIndex) in weekRows" :key="weekIndex">
                        <td
                            v-for="cell in week"
                            :key="cell.date"
                            class="align-top"
                        >
                            <Link
                                :href="cell.url"
                                :aria-label="tileLabel(cell)"
                                class="flex min-h-14 flex-col gap-1 rounded-md border border-t-4 border-line bg-surface p-1 text-left transition-colors hover:border-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent md:min-h-24"
                                :class="[
                                    borderFor(cell),
                                    {
                                        'opacity-40': !cell.inMonth,
                                        'ring-1 ring-accent': cell.isToday,
                                    },
                                ]"
                            >
                                <span
                                    class="text-xs"
                                    :class="
                                        cell.isToday
                                            ? 'font-semibold text-accent'
                                            : 'text-ink'
                                    "
                                    >{{ cell.dayNumber }}</span
                                >
                                <InterpretationPopover
                                    v-if="cell.card"
                                    :text="cell.interpretation"
                                >
                                    <span class="relative block">
                                        <img
                                            :src="cell.card.thumbnailUrl"
                                            :alt="cell.card.name"
                                            loading="lazy"
                                            class="aspect-[3/5] w-full rounded-sm object-cover"
                                        />
                                        <DrawBadge
                                            :draws="cell.card.draws"
                                            :suit="cell.card.suit"
                                            role="main"
                                            size="xs"
                                            class="absolute -top-1 -right-1"
                                        />
                                    </span>
                                </InterpretationPopover>
                                <img
                                    v-else-if="cell.isFuture"
                                    :src="cardBackUrl"
                                    alt=""
                                    aria-hidden="true"
                                    class="aspect-[3/5] w-full rounded-sm object-cover opacity-30"
                                />
                                <span
                                    class="mt-auto flex flex-wrap gap-0.5 text-[10px] leading-none text-muted"
                                    aria-hidden="true"
                                >
                                    <span
                                        v-for="n in cell.jumpers"
                                        :key="`j${n}`"
                                        >●</span
                                    >
                                    <span
                                        v-for="n in cell.clarifiers"
                                        :key="`c${n}`"
                                        >○</span
                                    >
                                    <span v-if="cell.noteOnly">·note</span>
                                    <NotebookPen
                                        v-if="cell.interpretation"
                                        :size="10"
                                        aria-hidden="true"
                                    />
                                    <Sparkles
                                        v-if="cell.card?.birthRoles.length"
                                        :size="10"
                                        class="text-accent"
                                        aria-hidden="true"
                                    />
                                </span>
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p class="text-xs text-muted">
                Tinted top border shows the suit. ● jumper, ○ clarifier. Empty
                days open the reading form.
            </p>
        </section>

        <!-- List view: every day, newest first, with filters. -->
        <section v-else class="space-y-6" aria-label="Days list">
            <form
                class="grid gap-3 rounded-lg border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4"
                @submit.prevent="applyFilters"
            >
                <label class="space-y-1 sm:col-span-2">
                    <span class="text-xs text-muted"
                        >Search questions, notes and outcomes</span
                    >
                    <input
                        v-model="filterState.q"
                        type="search"
                        maxlength="100"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    />
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">From</span>
                    <input
                        v-model="filterState.from"
                        type="date"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    />
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">To</span>
                    <input
                        v-model="filterState.to"
                        type="date"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    />
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Suit</span>
                    <select
                        v-model="filterState.suit"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any suit</option>
                        <option
                            v-for="suit in options?.suits"
                            :key="suit.value"
                            :value="suit.value"
                        >
                            {{ suit.label }}
                        </option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Arcana</span>
                    <select
                        v-model="filterState.arcana"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any</option>
                        <option value="major">Major</option>
                        <option value="minor">Minor</option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Element</span>
                    <select
                        v-model="filterState.element"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any element</option>
                        <option
                            v-for="element in options?.elements"
                            :key="element"
                            :value="element"
                        >
                            {{ element }}
                        </option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Planet</span>
                    <select
                        v-model="filterState.planet"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any planet</option>
                        <option
                            v-for="planet in options?.planets"
                            :key="planet"
                            :value="planet"
                        >
                            {{ planet }}
                        </option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Sign</span>
                    <select
                        v-model="filterState.sign"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any sign</option>
                        <option
                            v-for="sign in options?.signs"
                            :key="sign"
                            :value="sign"
                        >
                            {{ sign }}
                        </option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Theme</span>
                    <select
                        v-model="filterState.theme"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any theme</option>
                        <option
                            v-for="theme in options?.themes"
                            :key="theme"
                            :value="theme"
                        >
                            {{ theme }}
                        </option>
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-xs text-muted">Resonance</span>
                    <select
                        v-model="filterState.resonance"
                        class="min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none"
                    >
                        <option value="">Any</option>
                        <option value="yes">Resonated</option>
                        <option value="no">Did not resonate</option>
                    </select>
                </label>
                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                    <button
                        type="submit"
                        class="min-h-11 rounded-md bg-accent px-5 text-sm font-medium text-accent-ink"
                    >
                        Apply
                    </button>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="min-h-11 px-3 text-sm text-muted hover:text-ink"
                        @click="clearFilters"
                    >
                        Clear
                    </button>
                </div>
            </form>

            <EmptyStatePanel v-if="!days || days.data.length === 0">
                No days match these filters yet.
            </EmptyStatePanel>

            <ol v-else class="space-y-3">
                <li
                    v-for="row in days.data"
                    :key="row.date"
                    class="grid gap-3 rounded-lg border border-line bg-surface p-4 sm:grid-cols-[72px_minmax(0,1fr)]"
                >
                    <div v-if="row.card" class="relative w-16">
                        <InterpretationPopover :text="row.interpretation">
                            <img
                                :src="row.card.thumbnailUrl"
                                :alt="row.card.name"
                                loading="lazy"
                                class="aspect-[3/5] w-16 rounded-sm object-cover"
                            />
                        </InterpretationPopover>
                        <DrawBadge
                            :draws="row.card.draws"
                            :suit="row.card.suit"
                            role="main"
                            class="absolute -top-1.5 -right-1.5"
                        />
                    </div>
                    <div v-else class="hidden sm:block" aria-hidden="true" />
                    <div class="min-w-0 space-y-1.5">
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-2"
                        >
                            <Link
                                :href="row.url"
                                class="text-sm font-medium text-ink hover:text-accent hover:underline"
                                >{{ row.dateLabel }}</Link
                            >
                            <span class="flex items-baseline gap-3">
                                <span class="text-xs text-muted">{{
                                    resonanceLabel(row.resonated)
                                }}</span>
                                <a
                                    :href="row.journalUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs text-muted underline-offset-2 hover:text-accent hover:underline"
                                    :aria-label="`Open the 750words page for ${row.dateLabel}`"
                                    >750words</a
                                >
                            </span>
                        </div>
                        <div
                            v-if="row.card"
                            class="flex flex-wrap items-center gap-2 text-sm text-muted"
                        >
                            <span>{{ row.card.name }}</span>
                            <NotebookPen
                                v-if="row.interpretation"
                                :size="12"
                                title="Has interpretation notes: hover the card to read them"
                                aria-label="Has interpretation notes"
                            />
                            <BirthBadge :roles="row.card.birthRoles" />
                        </div>
                        <p v-if="row.question" class="text-sm text-ink">
                            {{ row.question }}
                        </p>
                        <p v-if="row.eventNote" class="text-sm text-ink">
                            {{ row.eventNote }}
                        </p>
                        <ul
                            v-if="row.themes.length"
                            class="flex flex-wrap gap-1.5"
                        >
                            <li
                                v-for="theme in row.themes"
                                :key="theme"
                                class="rounded-full border border-line bg-surface-2 px-2.5 py-0.5 text-xs text-ink"
                            >
                                {{ theme }}
                            </li>
                        </ul>
                    </div>
                </li>
            </ol>

            <nav
                v-if="days && (days.prev_page_url || days.next_page_url)"
                class="flex justify-between"
                aria-label="Pages of days"
            >
                <Link
                    v-if="days.prev_page_url"
                    :href="days.prev_page_url"
                    class="inline-flex min-h-11 items-center px-3 text-sm text-muted hover:text-ink"
                    >Newer</Link
                >
                <span v-else />
                <Link
                    v-if="days.next_page_url"
                    :href="days.next_page_url"
                    class="inline-flex min-h-11 items-center px-3 text-sm text-muted hover:text-ink"
                    >Older</Link
                >
            </nav>
        </section>
    </AppLayout>
</template>
