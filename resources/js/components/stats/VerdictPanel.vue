<script setup lang="ts">
import type { ExpectedObservedResult } from '@/types/stats';
import { CircleCheck, CircleHelp, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';

/**
 * The chi-square verdict in plain English (spec 6.4). The verdict is carried by an icon and a label, never
 * by colour alone.
 */
const props = defineProps<{ test: ExpectedObservedResult }>();

const VERDICTS = {
    too_few: { label: 'Too few draws to judge', icon: CircleHelp },
    consistent: { label: 'Consistent with chance', icon: CircleCheck },
    unusual: { label: 'Unusual', icon: TriangleAlert },
};

const verdict = computed(() => VERDICTS[props.test.verdict]);

const statistic = computed(() => {
    const { chiSquare, degreesOfFreedom, pValue } = props.test;

    if (chiSquare === null || pValue === null) {
        return null;
    }

    const p = pValue < 0.001 ? 'p < 0.001' : `p = ${pValue.toFixed(2)}`;

    return `χ² = ${chiSquare.toFixed(2)} on ${degreesOfFreedom} degrees of freedom, ${p}`;
});
</script>

<template>
    <div
        class="flex gap-3 rounded-md border border-line bg-surface-2 p-3 text-sm"
        role="status"
    >
        <component
            :is="verdict.icon"
            :size="18"
            class="mt-0.5 shrink-0 text-ink"
            aria-hidden="true"
        />
        <div class="space-y-1">
            <p class="font-medium text-ink">{{ verdict.label }}</p>
            <p class="text-ink">{{ test.message }}</p>
            <p v-if="statistic" class="text-xs text-muted tabular-nums">
                {{ statistic }}
            </p>
        </div>
    </div>
</template>
