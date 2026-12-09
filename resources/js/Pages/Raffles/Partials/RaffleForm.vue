<script setup>
import ImageUpload from '@/Components/ImageUpload.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

// Fields shared by the create and edit raffle pages.
defineProps({
    form: {
        type: Object,
        required: true,
    },
    // Status options; the status field is shown only when given (edit page).
    statuses: {
        type: Array,
        default: null,
    },
    submitLabel: {
        type: String,
        default: 'Save',
    },
    // URL of the raffle's current logo (edit page).
    currentLogoUrl: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);
</script>

<template>
    <form class="space-y-6" @submit.prevent="$emit('submit')">
        <div>
            <InputLabel for="title" value="Title" />
            <TextInput
                id="title"
                v-model="form.title"
                type="text"
                class="mt-1 block w-full"
                required
                autofocus
            />
            <InputError class="mt-2" :message="form.errors.title" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <InputLabel for="date" value="Date" />
                <TextInput
                    id="date"
                    v-model="form.date"
                    type="date"
                    class="mt-1 block w-full"
                    required
                />
                <InputError class="mt-2" :message="form.errors.date" />
            </div>

            <div>
                <InputLabel for="venue" value="Venue (optional)" />
                <TextInput
                    id="venue"
                    v-model="form.venue"
                    type="text"
                    class="mt-1 block w-full"
                />
                <InputError class="mt-2" :message="form.errors.venue" />
            </div>
        </div>

        <div>
            <InputLabel for="description" value="Description (optional)" />
            <textarea
                id="description"
                v-model="form.description"
                rows="3"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-marian-500 focus:ring-marian-500"
            />
            <InputError class="mt-2" :message="form.errors.description" />
        </div>

        <div>
            <ImageUpload
                :form="form"
                field="logo"
                :remove-field="currentLogoUrl ? 'remove_logo' : null"
                label="Logo or banner (optional)"
                :current-url="currentLogoUrl"
            />
            <p class="mt-1 text-sm text-gray-500">Shown on the draw screen.</p>
        </div>

        <div v-if="statuses">
            <InputLabel for="status" value="Status" />
            <select
                id="status"
                v-model="form.status"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-marian-500 focus:ring-marian-500 sm:w-60"
            >
                <option
                    v-for="status in statuses"
                    :key="status.value"
                    :value="status.value"
                >
                    {{ status.label }}
                </option>
            </select>
            <InputError class="mt-2" :message="form.errors.status" />
        </div>

        <div class="flex items-center gap-4">
            <PrimaryButton :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
            <slot name="actions" />
        </div>
    </form>
</template>
