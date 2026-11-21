<script setup lang="ts">
import type { SuitCountsAnalysis } from '@/types/stats';

/**
 * The chart's numbers as a table, month by month: each suit's count and share, the month's total and its
 * dominant suit. It is the chart's text alternative as well as the table the analysis asks for.
 */
defineProps<{ analysis: SuitCountsAnalysis }>();

function share(count: number, total: number): string {
    return total === 0 ? '' : `${Math.round((count / total) * 100)}%`;
}
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[36rem] text-sm tabular-nums">
            <caption class="sr-only">
                Draws by suit, month by month
            </caption>
            <thead>
                <tr class="border-b border-line text-left text-xs text-muted">
                    <th scope="col" class="py-2 pr-3 font-medium">Month</th>
                    <th
                        v-for="category in analysis.categories"
                        :key="category.key"
                        scope="col"
                        class="px-2 py-2 text-right font-medium"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <span
                                class="inline-block h-2 w-3 rounded-sm"
                                :style="{
                                    background: `var(--chart-${category.key})`,
                                }"
                                aria-hidden="true"
                            />
                            {{ category.label }}
                        </span>
                    </th>
                    <th scope="col" class="px-2 py-2 text-right font-medium">
                        Total
                    </th>
                    <th scope="col" class="py-2 pl-3 font-medium">
                        Dominant suit
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="month in analysis.months"
                    :key="month.label"
                    class="border-b border-line/60"
                >
                    <th
                        scope="row"
                        class="py-2 pr-3 text-left font-normal text-ink"
                    >
                        {{ month.label }}
                    </th>
                    <td
                        v-for="category in analysis.categories"
                        :key="category.key"
                        class="px-2 py-2 text-right text-ink"
                    >
                        {{ month.counts[category.key] ?? 0 }}
                        <span class="text-xs text-muted">{{
                            share(month.counts[category.key] ?? 0, month.total)
                        }}</span>
                    </td>
                    <td class="px-2 py-2 text-right font-medium text-ink">
                        {{ month.total }}
                    </td>
                    <td class="py-2 pl-3 text-ink">
                        {{ month.dominant.join(' and ') || '–' }}
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="text-ink">
                    <th scope="row" class="py-2 pr-3 text-left font-medium">
                        Period
                    </th>
                    <td
                        v-for="category in analysis.categories"
                        :key="category.key"
                        class="px-2 py-2 text-right font-medium"
                    >
                        {{ analysis.totals.counts[category.key] ?? 0 }}
                        <span class="text-xs font-normal text-muted"
                            >{{
                                analysis.totals.shares[category.key] ?? 0
                            }}%</span
                        >
                    </td>
                    <td class="px-2 py-2 text-right font-semibold">
                        {{ analysis.totals.total }}
                    </td>
                    <td />
                </tr>
            </tfoot>
        </table>
    </div>
</template>
