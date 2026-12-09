<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { computed, onUnmounted, ref } from 'vue';

// Fields shared by the add and edit prize pages.
const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    // URL of the prize's current photo (edit page).
    currentPhotoUrl: {
        type: String,
        default: null,
    },
    submitLabel: {
        type: String,
        default: 'Save',
    },
});

defineEmits(['submit']);

const newPhotoUrl = ref(null);
const fileInput = ref(null);

const choosePhoto = (event) => {
    const file = event.target.files[0] ?? null;

    props.form.photo = file;
    props.form.remove_photo = false;

    if (newPhotoUrl.value) {
        URL.revokeObjectURL(newPhotoUrl.value);
    }
    newPhotoUrl.value = file ? URL.createObjectURL(file) : null;
};

const clearNewPhoto = () => {
    props.form.photo = null;
    fileInput.value.value = '';
    URL.revokeObjectURL(newPhotoUrl.value);
    newPhotoUrl.value = null;
};

const shownPhotoUrl = computed(() => {
    if (newPhotoUrl.value) {
        return newPhotoUrl.value;
    }

    return props.form.remove_photo ? null : props.currentPhotoUrl;
});

onUnmounted(() => {
    if (newPhotoUrl.value) {
        URL.revokeObjectURL(newPhotoUrl.value);
    }
});
</script>

<template>
    <form class="space-y-6" @submit.prevent="$emit('submit')">
        <div>
            <InputLabel for="name" value="Prize name" />
            <TextInput
                id="name"
                v-model="form.name"
                type="text"
                class="mt-1 block w-full"
                required
                autofocus
            />
            <InputError class="mt-2" :message="form.errors.name" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <InputLabel for="quantity" value="Quantity (number of winners)" />
                <TextInput
                    id="quantity"
                    v-model="form.quantity"
                    type="number"
                    min="1"
                    max="1000"
                    class="mt-1 block w-full"
                    required
                />
                <InputError class="mt-2" :message="form.errors.quantity" />
            </div>

            <div>
                <InputLabel for="value" value="Value in ₱ (optional)" />
                <TextInput
                    id="value"
                    v-model="form.value"
                    type="number"
                    min="0"
                    step="0.01"
                    class="mt-1 block w-full"
                />
                <InputError class="mt-2" :message="form.errors.value" />
            </div>
        </div>

        <div>
            <InputLabel for="donor" value="Donor (optional)" />
            <TextInput
                id="donor"
                v-model="form.donor"
                type="text"
                class="mt-1 block w-full"
            />
            <InputError class="mt-2" :message="form.errors.donor" />
        </div>

        <div>
            <InputLabel for="photo" value="Photo (optional)" />
            <div class="mt-2 flex flex-wrap items-start gap-4">
                <div
                    class="flex h-32 w-32 shrink-0 items-center justify-center overflow-hidden rounded-md border border-gray-200 bg-gray-50"
                >
                    <img
                        v-if="shownPhotoUrl"
                        :src="shownPhotoUrl"
                        alt="Prize photo"
                        class="h-full w-full object-cover"
                    />
                    <span v-else class="text-xs text-gray-400">No photo</span>
                </div>

                <div class="space-y-2 text-sm">
                    <input
                        id="photo"
                        ref="fileInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-marian-50 file:px-3 file:py-2 file:font-medium file:text-marian-800 hover:file:bg-marian-100"
                        @change="choosePhoto"
                    />
                    <p class="text-gray-500">JPG, PNG or WebP, up to 5 MB.</p>
                    <button
                        v-if="form.photo"
                        type="button"
                        class="text-gray-600 underline hover:text-gray-900"
                        @click="clearNewPhoto"
                    >
                        Don't use this photo
                    </button>
                    <label
                        v-else-if="currentPhotoUrl"
                        class="flex items-center gap-2 text-gray-700"
                    >
                        <Checkbox v-model:checked="form.remove_photo" />
                        Remove the current photo
                    </label>
                    <div
                        v-if="form.progress"
                        class="h-2 w-48 overflow-hidden rounded bg-gray-200"
                    >
                        <div
                            class="h-full bg-marian-600"
                            :style="{ width: `${form.progress.percentage}%` }"
                        />
                    </div>
                </div>
            </div>
            <InputError class="mt-2" :message="form.errors.photo" />
        </div>

        <div class="flex items-center gap-4">
            <PrimaryButton :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
            <slot name="actions" />
        </div>
    </form>
</template>
