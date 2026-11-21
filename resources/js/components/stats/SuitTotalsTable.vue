<script setup lang="ts">
import type { Comparison, ExpectedObservedResult } from '@/types/stats';
import { computed } from 'vue';

/**
 * The period's totals against what a random draw from the deck would give, and, when asked for, against the
 * period before.
 */
const props = defineProps<{
    test: ExpectedObservedResult;
    comparison: Comparison | null;
}>();

const previousByKey = computed(() =>
    Object.fromEntries(
        (props.comparison?.rows ?? []).map((row) => [row.key, row]),
    ),
);

/** "+4.2", "−1.5" or "0", with a true minus sign. */
function signed(value: number, digits = 1): string {
    if (value === 0) {
        return '0';
    }

    return `${value > 0 ? '+' : '−'}${Math.abs(value).toFixed(digits)}`;
}
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[32rem] text-sm tabular-nums">
            <caption class="sr-only">
                Draws in this period against the deck's composition{{
                    comparison ? ', and against the previous period' : ''
                }}
            </caption>
            <thead>
                <tr class="border-b border-line text-left text-xs text-muted">
                    <th scope="col" class="py-2 pr-3 font-medium">Suit</th>
                    <th scope="col" class="px-2 py-2 text-right font-medium">
                        Drawn
                    </th>
                    <th scope="col" class="px-2 py-2 text-right font-medium">
                        Expected
                    </th>
                    <th scope="col" class="px-2 py-2 text-right font-medium">
                        Difference
                    </th>
                    <template v-if="comparison">
                        <th
                            scope="col"
                            class="px-2 py-2 text-right font-medium"
                        >
                            {{ comparison.period.label }}
                        </th>
                        <th
                            scope="col"
                            class="py-2 pl-2 text-right font-medium"
                        >
                            Change in share
                        </th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="row in test.rows"
                    :key="row.key"
                    class="border-b border-line/60 text-ink"
                >
                    <th scope="row" class="py-2 pr-3 text-left font-normal">
                        <span class="inline-flex items-center gap-1.5">
                            <span
                                class="inline-block h-2 w-3 rounded-sm"
                                :style="{
                                    background: `var(--chart-${row.key})`,
                                }"
                                aria-hidden="true"
                            />
                            {{ row.label }}
                        </span>
                    </th>
                    <td class="px-2 py-2 text-right">
                        {{ row.observed }}
                        <span class="text-xs text-muted"
                            >{{ row.observedShare }}%</span
                        >
                    </td>
                    <td class="px-2 py-2 text-right">
                        {{ row.expected.toFixed(1) }}
                        <span class="text-xs text-muted"
                            >{{ row.expectedShare }}%</span
                        >
                    </td>
                    <td class="px-2 py-2 text-right">
                        {{ signed(row.difference) }}
                    </td>
                    <template v-if="comparison">
                        <td class="px-2 py-2 text-right">
                            {{ previousByKey[row.key]?.previous ?? 0 }}
                            <span class="text-xs text-muted"
                                >{{
                                    previousByKey[row.key]?.previousShare ?? 0
                                }}%</span
                            >
                        </td>
                        <td class="py-2 pl-2 text-right">
                            {{ signed(previousByKey[row.key]?.change ?? 0) }}
                            <span class="text-xs text-muted">pts</span>
                        </td>
                    </template>
                </tr>
            </tbody>
            <tfoot>
                <tr class="text-ink">
                    <th scope="row" class="py-2 pr-3 text-left font-medium">
                        All
                    </th>
                    <td class="px-2 py-2 text-right font-semibold">
                        {{ test.total }}
                    </td>
                    <td class="px-2 py-2 text-right text-muted">
                        {{ test.total }}
                    </td>
                    <td />
                    <template v-if="comparison">
                        <td class="px-2 py-2 text-right font-medium">
                            {{ comparison.total }}
                        </td>
                        <td />
                    </template>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
