<script setup lang="ts">
import MoonPhaseImage from '@/components/sky/MoonPhaseImage.vue';
import { PHASE_INFO, SEASON_INFO, SIGN_INFO, inDays } from '@/lib/sky';
import type { SkyData } from '@/types/sky';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * A small card for the Today screen: the Moon's phase and what it is said to mean, the Moon's sign and the
 * Sun's, the season under the definition chosen in settings, when the next full and new moons fall, and the
 * Thoth cards the date's place in the zodiac calls up.
 */
const props = defineProps<{ sky: SkyData }>();

const phase = computed(() => PHASE_INFO[props.sky.phase.key]);
const sun = computed(() => SIGN_INFO[props.sky.sun.sign]);
const moon = computed(() => SIGN_INFO[props.sky.moon.sign]);
const season = computed(() => SEASON_INFO[props.sky.season.name]);

const imageLabel = computed(
    () => `${props.sky.phase.name} moon, ${props.sky.phase.illumination}% lit`,
);
</script>

<template>
    <section
        class="rounded-lg border border-line bg-surface p-4"
        aria-labelledby="sky-heading"
    >
        <h2 id="sky-heading" class="sr-only">The sky today</h2>

        <div class="flex gap-4">
            <MoonPhaseImage
                :elongation="sky.phase.elongation"
                :label="imageLabel"
                class="size-20 shrink-0"
            />
            <div class="min-w-0 space-y-1">
                <p class="font-heading text-lg text-ink">
                    {{ sky.phase.name }}
                </p>
                <p class="text-xs text-muted">
                    {{ sky.phase.illumination }}% lit,
                    {{ sky.phase.waxing ? 'waxing' : 'waning' }}, about day
                    {{ Math.round(sky.phase.age) }} of the cycle
                </p>
                <p v-if="phase" class="text-sm text-ink">
                    {{ phase.meaning }}
                </p>
            </div>
        </div>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div v-if="sun" class="space-y-0.5">
                <dt class="font-medium text-ink">
                    Sun in {{ sky.sun.sign }}, {{ sky.sun.degree }}°
                    <span class="font-normal text-muted"
                        >({{ sun.element }}, {{ sun.modality }})</span
                    >
                </dt>
                <dd class="text-ink">{{ sun.sun }}</dd>
                <dd class="text-xs text-muted">
                    Moves into {{ sky.sun.enters.sign }} on
                    {{ sky.sun.enters.label }} ({{
                        inDays(sky.sun.enters.days)
                    }}).
                </dd>
            </div>
            <div v-if="moon" class="space-y-0.5">
                <dt class="font-medium text-ink">
                    Moon in {{ sky.moon.sign }}, {{ sky.moon.degree }}°
                    <span class="font-normal text-muted"
                        >({{ moon.element }}, {{ moon.modality }})</span
                    >
                </dt>
                <dd class="text-ink">{{ moon.moon }}</dd>
            </div>
            <div class="space-y-0.5 sm:col-span-2">
                <dt class="font-medium text-ink">
                    {{ sky.season.label }}, day {{ sky.season.day }} of
                    {{ sky.season.length }}
                    <span class="font-normal text-muted"
                        >({{ sky.season.definition }})</span
                    >
                </dt>
                <dd v-if="season" class="text-ink">{{ season.meaning }}</dd>
                <dd class="text-xs text-muted">
                    Runs {{ sky.season.start.label }} to
                    {{ sky.season.end.label }}.
                    {{ sky.season.next.name }} begins on
                    {{ sky.season.next.label }} ({{
                        inDays(sky.season.next.days)
                    }}).
                </dd>
            </div>
        </dl>

        <p class="mt-3 text-xs text-muted">
            Next full moon {{ sky.next.fullMoon.label }} ({{
                inDays(sky.next.fullMoon.days)
            }}), next new moon {{ sky.next.newMoon.label }} ({{
                inDays(sky.next.newMoon.days)
            }}).
        </p>

        <div v-if="sky.cards.length" class="mt-3 space-y-1.5">
            <p class="text-xs text-muted">
                In the Thoth deck, the Sun's place today calls up:
            </p>
            <ul class="flex flex-wrap gap-2">
                <li v-for="card in sky.cards" :key="card.role">
                    <Link
                        :href="card.url"
                        class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-line px-3 text-xs text-ink transition-colors hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                    >
                        <span class="text-muted">{{ card.role }}</span>
                        {{ card.name }}
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>
