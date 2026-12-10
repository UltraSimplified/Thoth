<script setup lang="ts">
import { SEASON_INFO, inDays } from '@/lib/sky';
import type { SkyData } from '@/types/sky';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * A panel for the Today screen: the season today falls in under the definition chosen in settings, with its
 * image, what it is said to mean, how far into it today is and when the next one opens. On a wider screen the
 * image is a small square beside the text. On a phone it is a square in the panel's corner, as tall as the panel
 * when all the text fits beside it; on a narrower phone the line on when it runs moves under the image, and on
 * the narrowest the text wraps round it too. The image is never cropped.
 */
const props = defineProps<{ season: SkyData['season'] }>();

const info = computed(() => SEASON_INFO[props.season.name]);

/** Below Tailwind's sm breakpoint the image sits in the panel's corner. */
const phoneWidth = '(width < 40rem)';

/** The most of a phone panel's width the image takes, so the text beside it keeps room to read. */
const largestShare = 0.45;

/** The share it takes when even the text above the footer is too long to sit beside it, and wraps under it. */
const wrappedShare = 0.4;

const panel = ref<HTMLElement | null>(null);
const details = ref<HTMLElement | null>(null);
const footer = ref<HTMLElement | null>(null);
const imageSize = ref<number | null>(null);
const footerBelow = ref(false);

/**
 * How tall the text runs, its padding included, in a column of the given width beside the image, leaving out
 * the footer when it is passed.
 */
function textHeightIn(
    text: HTMLElement,
    columnWidth: number,
    leaveOut?: HTMLElement,
): number {
    const inlineStyles = [text.style.cssText, leaveOut?.style.cssText ?? ''];

    text.style.display = 'flow-root';
    text.style.width = `${columnWidth}px`;
    leaveOut?.style.setProperty('display', 'none');
    const height = text.offsetHeight;
    text.style.cssText = inlineStyles[0];

    if (leaveOut) {
        leaveOut.style.cssText = inlineStyles[1];
    }

    return height;
}

/**
 * The smallest square, from a third of the panel's width up, that is at least as tall as the text beside it, or
 * null when none within the largest share is. Widening the square narrows the text and makes it taller, so each
 * pass tries a square as tall as the text ran beside the last one; the sizes only grow, and the first that holds
 * its text is the smallest that fits.
 */
function smallestSquareBeside(
    width: number,
    textHeightBeside: (columnWidth: number) => number,
): number | null {
    const largest = Math.floor(width * largestShare);

    for (let size = Math.ceil(width / 3); size <= largest;) {
        const textHeight = textHeightBeside(width - size);

        if (textHeight <= size) {
            return size;
        }

        size = textHeight;
    }

    return null;
}

/**
 * Sizes the image on a phone: as tall as all the text beside it if that fits, otherwise as tall as the text
 * above the footer, with the footer under it, otherwise a fixed share with the text wrapping round it.
 */
function fitImage(): void {
    const section = panel.value;
    const text = details.value;

    if (!section || !text || !window.matchMedia(phoneWidth).matches) {
        imageSize.value = null;
        footerBelow.value = false;

        return;
    }

    const borders = section.offsetWidth - section.clientWidth;
    const width = Math.floor(section.getBoundingClientRect().width - borders);
    const besideAll = smallestSquareBeside(width, (columnWidth) =>
        textHeightIn(text, columnWidth),
    );

    if (besideAll !== null) {
        imageSize.value = besideAll;
        footerBelow.value = false;

        return;
    }

    const besideHead = smallestSquareBeside(width, (columnWidth) =>
        textHeightIn(text, columnWidth, footer.value ?? undefined),
    );

    imageSize.value = besideHead ?? Math.round(width * wrappedShare);
    footerBelow.value = true;
}

watch(() => props.season, fitImage, { flush: 'post' });

onMounted(() => {
    fitImage();
    window.addEventListener('resize', fitImage);
    void document.fonts?.ready.then(fitImage);
});

onBeforeUnmount(() => window.removeEventListener('resize', fitImage));
</script>

<template>
    <section
        ref="panel"
        class="flow-root overflow-hidden rounded-lg border border-line bg-surface sm:flex sm:gap-4 sm:p-4"
        aria-labelledby="season-heading"
    >
        <img
            :src="season.image"
            :alt="season.name"
            class="float-left mr-4 aspect-square w-[var(--season-image,40%)] object-cover sm:float-none sm:m-0 sm:size-24 sm:shrink-0 sm:rounded-md sm:border sm:border-line"
            :class="{ 'mb-3': footerBelow }"
            :style="
                imageSize ? { '--season-image': `${imageSize}px` } : undefined
            "
        />
        <div ref="details" class="min-w-0 space-y-1 p-4 sm:p-0">
            <h2 id="season-heading" class="font-heading text-lg text-ink">
                {{ season.label }}
            </h2>
            <p class="text-xs text-muted">
                Day {{ season.day }} of {{ season.length }},
                {{ season.definition }}
            </p>
            <p v-if="info" class="text-sm text-ink">
                {{ info.meaning }}
            </p>
            <p
                ref="footer"
                class="text-xs text-muted"
                :class="{ 'clear-left': footerBelow }"
            >
                Runs {{ season.start.label }} to {{ season.end.label }}.
                {{ season.next.name }} begins on {{ season.next.label }} ({{
                    inDays(season.next.days)
                }}).
            </p>
        </div>
    </section>
</template>
