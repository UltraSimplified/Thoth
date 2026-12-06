<script setup lang="ts">
import '@/lib/echarts';
import { useChartColors } from '@/composables/useChartColors';
import type { SuitCountsAnalysis } from '@/types/stats';
import type { EChartsOption } from 'echarts';
import VChart from 'vue-echarts';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Draws by suit, stacked month by month. Each suit keeps its own fill in a fixed order, checked for separation
 * in all three themes. Segments are separated by a gap in the card colour, the top segment of each column has a
 * rounded end, and nothing is printed on the bars: the tooltip and the table beneath carry the numbers.
 */
const props = defineProps<{ analysis: SuitCountsAnalysis }>();

const colors = useChartColors();

// Where colour fails (forced colours), the segments take patterns as well.
const forcedColors = ref(false);
let query: MediaQueryList | undefined;
const syncForcedColors = () => {
    forcedColors.value = query?.matches ?? false;
};

onMounted(() => {
    query = window.matchMedia('(forced-colors: active)');
    syncForcedColors();
    query.addEventListener('change', syncForcedColors);
});

onBeforeUnmount(() => query?.removeEventListener('change', syncForcedColors));

const GAP = 2;
const MAX_BAR_WIDTH = 24;
const END_RADIUS = 4;

function escapeHtml(value: string): string {
    return value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');
}

interface TooltipParam {
    seriesName: string;
    value: number;
    color: string;
    dataIndex: number;
}

/** The values lead and the names follow, each keyed by a short stroke of its colour. */
function tooltipFor(params: unknown): string {
    const rows = params as TooltipParam[];
    const month = props.analysis.months[rows[0]?.dataIndex ?? 0];

    if (month === undefined) {
        return '';
    }

    const lines = [...rows]
        .reverse()
        .map(
            (row) =>
                `<div style="display:flex;align-items:center;gap:8px;line-height:1.7">` +
                `<span style="display:inline-block;width:12px;height:3px;border-radius:2px;background:${escapeHtml(row.color)}"></span>` +
                `<strong style="font-weight:600;min-width:1.5em;text-align:right">${Number(row.value)}</strong>` +
                `<span style="color:${escapeHtml(colors.value.muted)}">${escapeHtml(row.seriesName)}</span></div>`,
        )
        .join('');

    const dominant = month.dominant.length
        ? `<div style="margin-top:4px;color:${escapeHtml(colors.value.muted)};font-size:12px">Dominant: ${escapeHtml(month.dominant.join(' and '))}</div>`
        : '';

    return (
        `<div style="margin-bottom:4px;font-size:12px;color:${escapeHtml(colors.value.muted)}">${escapeHtml(month.label)}, ${month.total} ${month.total === 1 ? 'draw' : 'draws'}</div>` +
        lines +
        dominant
    );
}

const option = computed<EChartsOption>(() => {
    const palette = colors.value;
    const { categories, months } = props.analysis;

    return {
        animationDuration: 300,
        aria: { enabled: true, decal: { show: forcedColors.value } },
        textStyle: {
            fontFamily: "'IBM Plex Sans', ui-sans-serif, system-ui, sans-serif",
        },
        grid: { left: 4, right: 8, top: 44, bottom: 4, containLabel: true },
        legend: {
            top: 0,
            left: 0,
            icon: 'roundRect',
            itemWidth: 12,
            itemHeight: 8,
            itemGap: 18,
            textStyle: { color: palette.ink, fontSize: 12 },
            data: categories.map((category) => category.label),
        },
        tooltip: {
            trigger: 'axis',
            confine: true,
            axisPointer: {
                type: 'shadow',
                shadowStyle: { color: palette.ink, opacity: 0.06 },
            },
            backgroundColor: palette.surface,
            borderColor: palette.line,
            borderWidth: 1,
            padding: 10,
            textStyle: { color: palette.ink, fontSize: 13 },
            formatter: tooltipFor,
        },
        xAxis: {
            type: 'category',
            data: months.map((month) => month.label),
            axisTick: { show: false },
            axisLine: { lineStyle: { color: palette.line, width: 1 } },
            axisLabel: { color: palette.muted, fontSize: 12 },
        },
        yAxis: {
            type: 'value',
            minInterval: 1,
            axisLabel: { color: palette.muted, fontSize: 12 },
            splitLine: {
                lineStyle: { color: palette.line, width: 1, type: 'solid' },
            },
        },
        series: categories.map((category) => ({
            name: category.label,
            type: 'bar',
            stack: 'draws',
            barMaxWidth: MAX_BAR_WIDTH,
            itemStyle: {
                color: palette.suits[category.key],
                borderColor: palette.surface,
                borderWidth: GAP,
            },
            emphasis: {
                itemStyle: { borderColor: palette.ink, borderWidth: GAP },
            },
            data: months.map((month) => {
                const count = month.counts[category.key] ?? 0;
                const topmost =
                    categories
                        .filter((other) => (month.counts[other.key] ?? 0) > 0)
                        .at(-1)?.key === category.key;

                return {
                    value: count,
                    itemStyle: {
                        borderWidth: count === 0 ? 0 : GAP,
                        borderRadius: topmost
                            ? [END_RADIUS, END_RADIUS, 0, 0]
                            : 0,
                    },
                };
            }),
        })),
    };
});
</script>

<template>
    <!-- vue-echarts sizes its element to 100% of its parent with a rule outside any CSS layer, which beats
         Tailwind's utilities, so the height has to be on this wrapper rather than on the chart. -->
    <div class="h-80 w-full">
        <VChart
            :option="option"
            :update-options="{ notMerge: true }"
            autoresize
        />
    </div>
</template>
