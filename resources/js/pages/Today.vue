<script setup lang="ts">
import { edit as editDay } from '@/actions/App/Http/Controllers/DayController';
import EveningSection from '@/components/day/EveningSection.vue';
import MorningForm from '@/components/day/MorningForm.vue';
import ReadingSummary from '@/components/day/ReadingSummary.vue';
import JournalReminder from '@/components/JournalReminder.vue';
import PageHeader from '@/components/PageHeader.vue';
import SeasonCard from '@/components/seasons/SeasonCard.vue';
import SkyCard from '@/components/sky/SkyCard.vue';
import DaySpreads from '@/components/spreads/DaySpreads.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { DayPageProps } from '@/types/deck';
import type { SkyData } from '@/types/sky';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<DayPageProps & { sky: SkyData }>();

const page = usePage();

/** A one-time notice, such as the reminder to log today's card before laying a spread. */
const notice = computed(() => page.flash.notice ?? null);
</script>

<template>
    <Head title="Today" />

    <AppLayout>
        <PageHeader title="Today" :subtitle="props.dateLabel" />

        <JournalReminder v-if="props.showJournalReminder" />

        <div class="space-y-10">
            <div class="space-y-4">
                <SeasonCard :season="props.sky.season" />
                <SkyCard :sky="props.sky" />
            </div>

            <section
                v-if="props.day?.reading"
                class="space-y-6"
                aria-label="Today's reading"
            >
                <div v-if="!props.locks.morning" class="flex justify-end">
                    <Link
                        :href="editDay.url(props.date)"
                        class="inline-flex min-h-11 items-center px-3 text-sm text-muted hover:text-ink"
                    >
                        Edit this day
                    </Link>
                </div>

                <ReadingSummary
                    :reading="props.day.reading"
                    :event-note="props.day.eventNote"
                    :tree="props.tree"
                    :journal-url="props.journalUrl"
                />
            </section>

            <section v-else aria-label="Log today's card" class="space-y-4">
                <p
                    v-if="notice"
                    role="status"
                    class="rounded-md border border-accent/50 bg-surface px-4 py-3 text-sm text-ink"
                >
                    {{ notice }}
                </p>
                <MorningForm
                    :date="props.date"
                    :day="props.day"
                    :cards="props.cards"
                    :disabled="props.locks.morning"
                />
            </section>

            <DaySpreads
                :spreads="props.spreads"
                :offer-new="Boolean(props.day?.reading)"
            />

            <EveningSection
                v-if="props.day"
                :date="props.date"
                :day="props.day"
                :theme-names="props.themeNames"
            />
        </div>
    </AppLayout>
</template>
