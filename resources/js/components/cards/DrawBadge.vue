<script setup lang="ts">
import { drawsLabel, totalDraws, type DrawRole } from '@/lib/cards';
import type { CardDraws, Suit } from '@/types/deck';
import { computed } from 'vue';

/**
 * A small disc counting how often a card has been drawn, all time. It counts the role the card is shown in
 * (a main card shows its main draws, a jumper its jumper draws), or every draw for the card index. Position
 * it over the card's corner with a class from the parent.
 */
const props = withDefaults(
    defineProps<{
        draws: CardDraws;
        role: DrawRole | 'all';
        suit?: Suit | null;
        size?: 'xs' | 'sm' | 'md';
    }>(),
    { suit: null, size: 'sm' },
);

const SIZES = {
    xs: 'size-4 text-[9px]',
    sm: 'size-5 text-[10px]',
    md: 'size-7 text-xs',
};

const count = computed(() =>
    props.role === 'all' ? totalDraws(props.draws) : props.draws[props.role],
);

const label = computed(() => drawsLabel(props.draws, props.role));

/** The disc takes the card's suit colour, faintly, so the count reads against any theme. Cards never drawn stay plain. */
const tint = computed((): Record<string, string> => {
    if (count.value === 0) {
        return {};
    }

    return {
        backgroundColor: `color-mix(in srgb, var(--${props.suit ?? 'majors'}) 45%, var(--surface))`,
    };
});
</script>

<template>
    <span
        role="img"
        :aria-label="label"
        :title="label"
        class="flex items-center justify-center rounded-full border border-line font-semibold shadow-sm"
        :class="[
            SIZES[size],
            count === 0 ? 'bg-surface text-muted' : 'text-ink',
        ]"
        :style="tint"
    >
        <span aria-hidden="true">{{ count }}</span>
    </span>
</template>
