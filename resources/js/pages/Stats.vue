<script setup lang="ts">
import EmptyStatePanel from '@/components/EmptyStatePanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import PeriodControls from '@/components/stats/PeriodControls.vue';
import SuitCountsChart from '@/components/stats/SuitCountsChart.vue';
import SuitMonthsTable from '@/components/stats/SuitMonthsTable.vue';
import SuitTotalsTable from '@/components/stats/SuitTotalsTable.vue';
import VerdictPanel from '@/components/stats/VerdictPanel.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { StatsPageProps } from '@/types/stats';
import { Head, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<StatsPageProps>();

// While new numbers load, the previous ones stay in place, faded, so nothing jumps.
const loading = ref(false);
const stopListening: (() => void)[] = [];

onMounted(() => {
    stopListening.push(
        router.on('start', () => {
            loading.value = true;
        }),
        router.on('finish', () => {
            loading.value = false;
        }),
    );
});

onBeforeUnmount(() => stopListening.forEach((stop) => stop()));
</script>

<template>
    <Head title="Stats" />

    <AppLayout>
        <PageHeader
            title="Stats"
            subtitle="Your draws against what a random draw from the deck would give."
        />

        <div class="space-y-8">
            <PeriodControls
                :period="props.period"
                :controls="props.controls"
                :season="props.season"
            />

            <div
                class="space-y-8 transition-opacity"
                :class="loading ? 'opacity-60' : ''"
                :aria-busy="loading"
            >
                <section class="space-y-4" aria-labelledby="suits-heading">
                    <div class="space-y-1">
                        <h2
                            id="suits-heading"
                            class="font-heading text-lg text-ink"
                        >
                            Suits and the Major Arcana
                        </h2>
                        <p class="text-sm text-muted">
                            {{ props.mode }}:
                            {{ props.suitCounts.totals.total }}
                            {{
                                props.suitCounts.totals.total === 1
                                    ? 'draw'
                                    : 'draws'
                            }}. The deck holds 22 Majors and 14 cards in each
                            suit, so a random draw is a Major about 28% of the
                            time and each suit about 18%.
                        </p>
                    </div>

                    <EmptyStatePanel v-if="props.suitCounts.totals.total === 0">
                        No draws in this period yet.
                    </EmptyStatePanel>

                    <template v-else>
                        <VerdictPanel :test="props.suitCounts.test" />

                        <div
                            class="rounded-lg border border-line bg-surface p-4"
                        >
                            <SuitCountsChart :analysis="props.suitCounts" />
                        </div>

                        <div class="space-y-2">
                            <h3 class="text-sm font-medium text-ink">
                                Against the deck{{
                                    props.comparison
                                        ? ' and the period before'
                                        : ''
                                }}
                            </h3>
                            <SuitTotalsTable
                                :test="props.suitCounts.test"
                                :comparison="props.comparison"
                            />
                        </div>

                        <div class="space-y-2">
                            <h3 class="text-sm font-medium text-ink">
                                Month by month
                            </h3>
                            <SuitMonthsTable :analysis="props.suitCounts" />
                        </div>
                    </template>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
