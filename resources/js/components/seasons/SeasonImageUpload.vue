<script setup lang="ts">
import {
    destroy as removeImage,
    update as replaceImage,
} from '@/actions/App/Http/Controllers/SeasonImageController';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * One season's image on the settings page, for the season definition it belongs to: the member's own image, or
 * the standard one until they upload theirs, with buttons to upload, replace and remove their own.
 */
const props = defineProps<{
    season: {
        definition: string;
        key: string;
        name: string;
        image: string;
        uploaded: boolean;
    };
}>();

const imageRoute = computed(() => ({
    definition: props.season.definition,
    season: props.season.key,
}));

const input = ref<HTMLInputElement | null>(null);

const form = useForm<{ image: File | null }>({ image: null });

const removing = ref(false);

function choose(): void {
    input.value?.click();
}

function upload(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    if (file === null) {
        return;
    }

    form.clearErrors();
    form.image = file;
    form.post(replaceImage.url(imageRoute.value), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            form.image = null;

            // Clear the picker so choosing the same file again still fires a change.
            if (input.value !== null) {
                input.value.value = '';
            }
        },
    });
}

function remove(): void {
    router.delete(removeImage.url(imageRoute.value), {
        preserveScroll: true,
        onStart: () => (removing.value = true),
        onFinish: () => (removing.value = false),
    });
}
</script>

<template>
    <div class="space-y-2">
        <div class="relative">
            <img
                :src="season.image"
                :alt="season.name"
                class="aspect-square w-full rounded-md border border-line object-cover"
            />
            <span
                v-if="form.processing"
                class="absolute inset-0 flex items-center justify-center rounded-md bg-bg/70 text-sm text-ink"
                aria-live="polite"
            >
                Uploading…
            </span>
        </div>

        <div>
            <p class="text-sm font-medium text-ink">{{ season.name }}</p>
            <p class="text-xs text-muted">
                {{ season.uploaded ? 'Your image' : 'Standard image' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-x-3">
            <button
                type="button"
                class="min-h-11 text-sm text-accent hover:underline disabled:cursor-wait disabled:opacity-50"
                :disabled="form.processing || removing"
                :aria-label="`${season.uploaded ? 'Replace your' : 'Upload your own'} image for ${season.name}`"
                @click="choose"
            >
                {{ season.uploaded ? 'Replace' : 'Upload' }}
            </button>
            <button
                v-if="season.uploaded"
                type="button"
                class="min-h-11 text-sm text-muted hover:text-danger disabled:cursor-wait disabled:opacity-50"
                :disabled="form.processing || removing"
                :aria-label="`Remove your image for ${season.name} and go back to the standard one`"
                @click="remove"
            >
                Remove
            </button>
        </div>

        <input
            ref="input"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
            @change="upload"
        />

        <p v-if="form.errors.image" class="text-sm text-danger" role="alert">
            {{ form.errors.image }}
        </p>
    </div>
</template>
