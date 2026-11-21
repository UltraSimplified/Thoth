import { onBeforeUnmount, onMounted, ref } from 'vue';

/** The theme tokens a chart needs, resolved to colours, because a chart cannot read CSS variables itself. */
export interface ChartColors {
    ink: string;
    muted: string;
    line: string;
    surface: string;
    /** Fill for each suit, keyed "wands", "majors", "swords", "cups" and "disks". */
    suits: Record<string, string>;
}

const SUIT_KEYS = ['wands', 'majors', 'swords', 'cups', 'disks'];

function readColors(): ChartColors {
    const style = getComputedStyle(document.documentElement);
    const token = (name: string): string => style.getPropertyValue(name).trim();

    return {
        ink: token('--ink'),
        muted: token('--muted'),
        line: token('--line'),
        surface: token('--surface'),
        suits: Object.fromEntries(
            SUIT_KEYS.map((key) => [key, token(`--chart-${key}`)]),
        ),
    };
}

/**
 * The chart colours for the current theme. They refresh when the theme changes, so a chart repaints in the new
 * palette without a reload.
 */
export function useChartColors() {
    const colors = ref<ChartColors>(readColors());
    let observer: MutationObserver | undefined;

    onMounted(() => {
        colors.value = readColors();
        observer = new MutationObserver(() => {
            colors.value = readColors();
        });
        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-theme'],
        });
    });

    onBeforeUnmount(() => observer?.disconnect());

    return colors;
}
