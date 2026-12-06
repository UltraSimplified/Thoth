<script setup lang="ts">
import {
    destroy as deleteTheme,
    merge as mergeTheme,
    update as renameTheme,
} from '@/actions/App/Http/Controllers/ThemeController';
import EmptyStatePanel from '@/components/EmptyStatePanel.vue';
import PageHeader from '@/components/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

interface ThemeEntry {
    id: number;
    name: string;
    /** How many days carry the theme. */
    days: number;
    /** The latest day with the theme, such as "23 Oct 2026", or null when no day has it. */
    lastUsed: string | null;
    /** The calendar's list of days, filtered to this theme. */
    daysUrl: string;
}

type ThemeAction = 'rename' | 'merge' | 'delete';

const props = defineProps<{ themes: ThemeEntry[] }>();

/** The theme being changed, and how. Only one is open at a time. */
const active = ref<{ id: number; action: ThemeAction } | null>(null);

const renameForm = useForm({ name: '' });
const mergeForm = useForm({ into: null as number | null });
const deleteForm = useForm({});

async function open(theme: ThemeEntry, action: ThemeAction): Promise<void> {
    renameForm.clearErrors();
    mergeForm.clearErrors();
    renameForm.name = theme.name;
    mergeForm.into = null;
    active.value = { id: theme.id, action };

    await nextTick();
    document.getElementById(`theme-${theme.id}-${action}`)?.focus();
}

function close(): void {
    active.value = null;
}

function isOpen(theme: ThemeEntry, action: ThemeAction): boolean {
    return active.value?.id === theme.id && active.value.action === action;
}

function otherThemes(theme: ThemeEntry): ThemeEntry[] {
    return props.themes.filter((other) => other.id !== theme.id);
}

function nameOf(id: number | null): string {
    return props.themes.find((theme) => theme.id === id)?.name ?? '';
}

function daysLabel(count: number): string {
    return count === 1 ? '1 day' : `${count} days`;
}

const visitOptions = { preserveScroll: true, onSuccess: close };

function rename(theme: ThemeEntry): void {
    renameForm.patch(renameTheme.url(theme.id), visitOptions);
}

function merge(theme: ThemeEntry): void {
    mergeForm.post(mergeTheme.url(theme.id), visitOptions);
}

function remove(theme: ThemeEntry): void {
    deleteForm.delete(deleteTheme.url(theme.id), visitOptions);
}

const buttonClass =
    'inline-flex min-h-11 items-center rounded-md border border-line px-3 text-sm text-ink hover:border-accent hover:text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
const inputClass =
    'min-h-11 w-full rounded-md border border-line bg-bg px-3 text-sm text-ink focus:border-accent focus:outline-none';
const submitClass =
    'min-h-11 rounded-md bg-accent px-4 text-sm font-medium text-accent-ink disabled:opacity-60';
const cancelClass =
    'min-h-11 rounded-md border border-line px-4 text-sm text-muted hover:text-ink';
</script>

<template>
    <Head title="Themes" />

    <AppLayout>
        <PageHeader
            title="Themes"
            subtitle="The tags you've given your days. Rename, merge or delete them to keep them tidy."
        />

        <EmptyStatePanel v-if="themes.length === 0">
            No themes yet. Add them to a day under "How the day played out", and
            they'll be listed here.
        </EmptyStatePanel>

        <ul
            v-else
            class="divide-y divide-line rounded-lg border border-line bg-surface"
        >
            <li v-for="theme in themes" :key="theme.id" class="space-y-3 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium break-words text-ink">
                            {{ theme.name }}
                        </p>
                        <p class="text-sm text-muted">
                            <template v-if="theme.days">
                                {{ daysLabel(theme.days) }}, latest
                                {{ theme.lastUsed }}
                            </template>
                            <template v-else>Not on any day</template>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="theme.days"
                            :href="theme.daysUrl"
                            :class="buttonClass"
                            :aria-label="`Show the days tagged ${theme.name}`"
                        >
                            Show days
                        </Link>
                        <button
                            type="button"
                            :class="buttonClass"
                            :aria-expanded="isOpen(theme, 'rename')"
                            :aria-label="`Rename ${theme.name}`"
                            @click="open(theme, 'rename')"
                        >
                            Rename
                        </button>
                        <button
                            v-if="themes.length > 1"
                            type="button"
                            :class="buttonClass"
                            :aria-expanded="isOpen(theme, 'merge')"
                            :aria-label="`Merge ${theme.name} into another theme`"
                            @click="open(theme, 'merge')"
                        >
                            Merge
                        </button>
                        <button
                            type="button"
                            :class="buttonClass"
                            :aria-expanded="isOpen(theme, 'delete')"
                            :aria-label="`Delete ${theme.name}`"
                            @click="open(theme, 'delete')"
                        >
                            Delete
                        </button>
                    </div>
                </div>

                <form
                    v-if="isOpen(theme, 'rename')"
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="rename(theme)"
                    @keydown.escape="close"
                >
                    <label class="min-w-48 flex-1 space-y-1">
                        <span class="block text-xs text-muted">New name</span>
                        <input
                            :id="`theme-${theme.id}-rename`"
                            v-model="renameForm.name"
                            type="text"
                            maxlength="60"
                            required
                            :class="inputClass"
                        />
                    </label>
                    <button
                        type="submit"
                        :disabled="renameForm.processing"
                        :class="submitClass"
                    >
                        Save
                    </button>
                    <button type="button" :class="cancelClass" @click="close">
                        Cancel
                    </button>
                    <p class="w-full text-xs text-muted">
                        If another theme already has this name, the two become
                        one.
                    </p>
                    <p
                        v-if="renameForm.errors.name"
                        class="w-full text-sm text-danger"
                        role="alert"
                    >
                        {{ renameForm.errors.name }}
                    </p>
                </form>

                <form
                    v-if="isOpen(theme, 'merge')"
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="merge(theme)"
                    @keydown.escape="close"
                >
                    <label class="min-w-48 flex-1 space-y-1">
                        <span class="block text-xs text-muted">Merge into</span>
                        <select
                            :id="`theme-${theme.id}-merge`"
                            v-model="mergeForm.into"
                            required
                            :class="inputClass"
                        >
                            <option :value="null" disabled>
                                Choose a theme
                            </option>
                            <option
                                v-for="other in otherThemes(theme)"
                                :key="other.id"
                                :value="other.id"
                            >
                                {{ other.name }}
                            </option>
                        </select>
                    </label>
                    <button
                        type="submit"
                        :disabled="
                            mergeForm.into === null || mergeForm.processing
                        "
                        :class="submitClass"
                    >
                        Merge
                    </button>
                    <button type="button" :class="cancelClass" @click="close">
                        Cancel
                    </button>
                    <p class="w-full text-xs text-muted">
                        <template v-if="mergeForm.into !== null">
                            Days tagged “{{ theme.name }}” will be tagged “{{
                                nameOf(mergeForm.into)
                            }}” instead, and “{{ theme.name }}” will go.
                        </template>
                        <template v-else>
                            Its days take the theme you choose instead, and “{{
                                theme.name
                            }}” goes.
                        </template>
                    </p>
                    <p
                        v-if="mergeForm.errors.into"
                        class="w-full text-sm text-danger"
                        role="alert"
                    >
                        {{ mergeForm.errors.into }}
                    </p>
                </form>

                <div
                    v-if="isOpen(theme, 'delete')"
                    role="group"
                    :aria-label="`Delete ${theme.name}`"
                    class="flex flex-wrap items-center gap-2 rounded-md border border-danger/40 p-3"
                    @keydown.escape="close"
                >
                    <p class="w-full text-sm text-ink sm:w-auto sm:flex-1">
                        <template v-if="theme.days">
                            Take “{{ theme.name }}” off
                            {{ daysLabel(theme.days) }} and delete it? This
                            can't be undone.
                        </template>
                        <template v-else>
                            Delete “{{ theme.name }}”? This can't be undone.
                        </template>
                    </p>
                    <button
                        :id="`theme-${theme.id}-delete`"
                        type="button"
                        :disabled="deleteForm.processing"
                        class="min-h-11 rounded-md border border-danger px-4 text-sm font-medium text-danger hover:bg-danger/10 disabled:opacity-60"
                        @click="remove(theme)"
                    >
                        Delete
                    </button>
                    <button type="button" :class="cancelClass" @click="close">
                        Cancel
                    </button>
                </div>
            </li>
        </ul>
    </AppLayout>
</template>
