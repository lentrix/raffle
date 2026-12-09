<script setup>
import ImageUpload from '@/Components/ImageUpload.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

// Fields shared by the add and edit prize pages.
defineProps({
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

        <ImageUpload
            :form="form"
            field="photo"
            remove-field="remove_photo"
            label="Photo (optional)"
            :current-url="currentPhotoUrl"
        />

        <div class="flex items-center gap-4">
            <PrimaryButton :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>
            <slot name="actions" />
        </div>
    </form>
</template>
