<script setup lang="ts">
import CardImage from '@/components/cards/CardImage.vue';
import type { SpreadPosition } from '@/types/spreads';
import { computed } from 'vue';

/**
 * One position of the Celtic Cross layout: the card placed there, or an empty outline with the position's
 * number. Choosing a filled position changes its card; the lit position is the next to fill.
 */
const props = withDefaults(
    defineProps<{
        position: SpreadPosition;
        /** The next position to fill. */
        lit: boolean;
        /** The position the picker is filling now. */
        targeted: boolean;
        selectable: boolean;
        /** Laid across the card beneath it, as position 2 is. */
        crosswise?: boolean;
    }>(),
    { crosswise: false },
);

const emit = defineEmits<{ choose: [] }>();

const label = computed(() => {
    const name = `Position ${props.position.position}, ${props.position.label}`;

    if (props.position.card) {
        return `${name}: ${props.position.card.name}. Change this card`;
    }

    return props.lit ? `${name}: the next to fill` : `${name}: empty`;
});
</script>

<template>
    <button
        type="button"
        class="relative block w-full rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:cursor-default"
        :class="[
            props.targeted
                ? 'ring-2 ring-accent ring-offset-2 ring-offset-bg'
                : '',
            props.crosswise ? 'rotate-90' : '',
        ]"
        :disabled="!props.selectable"
        :aria-label="label"
        :aria-current="props.targeted ? 'step' : undefined"
        @click="emit('choose')"
    >
        <CardImage
            v-if="props.position.card"
            :card="props.position.card"
            size="thumbnail"
        />
        <span
            v-else
            class="flex aspect-[3/5] w-full items-center justify-center rounded-md border border-dashed text-sm"
            :class="
                props.lit
                    ? 'border-accent bg-surface/70 text-accent'
                    : 'border-line bg-surface/50 text-muted'
            "
        >
            <span :class="props.crosswise ? '-rotate-90' : ''">
                {{ props.position.position }}
            </span>
        </span>
        <span
            v-if="props.position.card"
            aria-hidden="true"
            class="absolute -top-1.5 -left-1.5 flex h-5 w-5 items-center justify-center rounded-full border border-line bg-surface text-[0.65rem] text-ink"
            :class="props.crosswise ? '-rotate-90' : ''"
        >
            {{ props.position.position }}
        </span>
    </button>
</template>
