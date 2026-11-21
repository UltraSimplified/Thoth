<script setup lang="ts">
import { computed, useId } from 'vue';

/**
 * The Moon as it looks now, drawn from its angle ahead of the Sun. The lit part is a half disc on the side
 * facing the Sun, closed by the terminator, which is half an ellipse: straight at the quarters, curving
 * towards the lit side for a crescent and away from it for a gibbous Moon. Seen from the Northern Hemisphere,
 * a waxing Moon is lit on the right.
 */
const props = defineProps<{
    /** Degrees the Moon is ahead of the Sun: 0 new, 90 first quarter, 180 full, 270 last quarter. */
    elongation: number;
    /** What a screen reader says, such as "Waxing Crescent moon, 34% lit". */
    label: string;
}>();

const RADIUS = 44;
const CENTRE = 50;

const clipId = useId();

const litPath = computed(() => {
    const angle = ((props.elongation % 360) + 360) % 360;
    const waxing = angle < 180;
    const cosine = Math.cos((angle * Math.PI) / 180);
    const terminatorWidth = Math.abs(cosine) * RADIUS;
    const crescent = cosine > 0;

    // Sweep flags: the outer edge runs down the lit side, the terminator back up through the dark.
    const outerSweep = waxing ? 1 : 0;
    const terminatorSweep = waxing === crescent ? 0 : 1;

    return [
        `M ${CENTRE} ${CENTRE - RADIUS}`,
        `A ${RADIUS} ${RADIUS} 0 0 ${outerSweep} ${CENTRE} ${CENTRE + RADIUS}`,
        `A ${terminatorWidth} ${RADIUS} 0 0 ${terminatorSweep} ${CENTRE} ${CENTRE - RADIUS}`,
        'Z',
    ].join(' ');
});

/** Faint seas on the lit part, so it reads as the Moon and not a flat shape. */
const SEAS = [
    { x: 38, y: 36, r: 9 },
    { x: 60, y: 31, r: 5 },
    { x: 58, y: 56, r: 12 },
    { x: 40, y: 66, r: 6 },
    { x: 68, y: 72, r: 4 },
];
</script>

<template>
    <svg viewBox="0 0 100 100" role="img" :aria-label="label">
        <defs>
            <clipPath :id="clipId">
                <path :d="litPath" />
            </clipPath>
        </defs>
        <circle
            :cx="CENTRE"
            :cy="CENTRE"
            :r="RADIUS"
            fill="var(--moon-shadow)"
        />
        <path :d="litPath" fill="var(--moon-lit)" />
        <g
            :clip-path="`url(#${clipId})`"
            fill="var(--moon-shadow)"
            opacity="0.14"
        >
            <circle
                v-for="sea in SEAS"
                :key="`${sea.x}-${sea.y}`"
                :cx="sea.x"
                :cy="sea.y"
                :r="sea.r"
            />
        </g>
        <circle
            :cx="CENTRE"
            :cy="CENTRE"
            :r="RADIUS"
            fill="none"
            stroke="var(--line)"
            stroke-width="1"
        />
    </svg>
</template>
