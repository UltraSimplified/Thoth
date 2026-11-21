<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId } from 'vue';

/**
 * Wraps a card so its interpretation notes pop up beside it. The popover opens when the pointer rests on the
 * card or keyboard focus reaches it, and on a tap where there is no pointer to hover (unless the tap follows a
 * link, which takes the visit to the day page where the notes are shown in full). With no text it renders the
 * card as it is.
 */
const props = defineProps<{ text?: string | null }>();

const SHOW_DELAY_MS = 150;
const GAP = 8;
const MARGIN = 8;
const MAX_WIDTH = 320;

const id = useId();
const trigger = ref<HTMLElement | null>(null);
const popover = ref<HTMLElement | null>(null);
const open = ref(false);
const placement = ref({ top: 0, left: 0, width: MAX_WIDTH, ready: false });
let timer: ReturnType<typeof setTimeout> | undefined;

function listen(listening: boolean): void {
    const method = listening ? 'addEventListener' : 'removeEventListener';

    document[method]('pointerdown', closeOnOutsidePress);
    window[method]('scroll', hide, true);
    window[method]('resize', hide);
}

function closeOnOutsidePress(event: Event): void {
    const target = event.target as Node;

    if (!trigger.value?.contains(target) && !popover.value?.contains(target)) {
        hide();
    }
}

async function show(): Promise<void> {
    if (!props.text || trigger.value === null || open.value) {
        return;
    }

    placement.value = {
        ...placement.value,
        width: Math.min(MAX_WIDTH, window.innerWidth - 2 * MARGIN),
        ready: false,
    };
    open.value = true;
    listen(true);

    await nextTick();
    place();
}

/** Below the card, or above it when there is no room, and kept inside the window. */
function place(): void {
    const anchor = trigger.value?.getBoundingClientRect();

    if (anchor === undefined) {
        return;
    }

    const { width } = placement.value;
    const height = popover.value?.offsetHeight ?? 0;
    const centred = anchor.left + anchor.width / 2 - width / 2;
    const left = Math.min(
        Math.max(centred, MARGIN),
        window.innerWidth - width - MARGIN,
    );
    const below = anchor.bottom + GAP;
    const fitsBelow = below + height <= window.innerHeight - MARGIN;

    placement.value = {
        top: fitsBelow ? below : Math.max(MARGIN, anchor.top - GAP - height),
        left,
        width,
        ready: true,
    };
}

function hide(): void {
    clearTimeout(timer);
    timer = undefined;

    if (open.value) {
        open.value = false;
        listen(false);
    }
}

function schedule(): void {
    if (props.text) {
        clearTimeout(timer);
        timer = setTimeout(show, SHOW_DELAY_MS);
    }
}

function onPointerEnter(event: PointerEvent): void {
    if (event.pointerType === 'mouse') {
        schedule();
    }
}

function onPointerLeave(event: PointerEvent): void {
    if (event.pointerType === 'mouse') {
        hide();
    }
}

function onClick(event: MouseEvent): void {
    const pointerType = (event as PointerEvent).pointerType;
    const touched = pointerType === 'touch' || pointerType === 'pen';

    if (!props.text || !touched || (event.target as Element).closest('a')) {
        return;
    }

    if (open.value) {
        hide();
    } else {
        void show();
    }
}

onBeforeUnmount(hide);
</script>

<template>
    <span
        ref="trigger"
        :class="text ? 'block' : 'contents'"
        :aria-describedby="open ? id : undefined"
        @pointerenter="onPointerEnter"
        @pointerleave="onPointerLeave"
        @focusin="schedule"
        @focusout="hide"
        @keydown.esc="hide"
        @click="onClick"
    >
        <slot />
        <Teleport to="body">
            <span
                v-if="open && text"
                :id="id"
                ref="popover"
                role="tooltip"
                class="pointer-events-none fixed z-50 block rounded-lg border border-line bg-surface p-3 text-sm whitespace-pre-line text-ink shadow-lg"
                :class="placement.ready ? 'opacity-100' : 'opacity-0'"
                :style="{
                    top: `${placement.top}px`,
                    left: `${placement.left}px`,
                    width: `${placement.width}px`,
                }"
                >{{ text }}</span
            >
        </Teleport>
    </span>
</template>
