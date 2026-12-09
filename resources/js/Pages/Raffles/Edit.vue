<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RaffleForm from '@/Pages/Raffles/Partials/RaffleForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    statuses: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    _method: 'put',
    title: props.raffle.title,
    date: props.raffle.date,
    venue: props.raffle.venue ?? '',
    description: props.raffle.description ?? '',
    status: props.raffle.status,
    logo: null,
    remove_logo: false,
});

// Sent as POST with _method=put, because files can only be uploaded with POST.
const submit = () =>
    form.post(route('raffles.update', props.raffle.id), { forceFormData: true });

const confirmingDeletion = ref(false);
const deleteForm = useForm({});

const deleteRaffle = () =>
    deleteForm.delete(route('raffles.destroy', props.raffle.id), {
        onFinish: () => (confirmingDeletion.value = false),
    });
</script>

<template>
    <Head :title="`Edit ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Raffle details
            </h2>
        </template>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <div class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <RaffleForm
                    :form="form"
                    :statuses="statuses"
                    :current-logo-url="raffle.logo_url"
                    submit-label="Save changes"
                    @submit="submit"
                >
                    <template #actions>
                        <Link
                            :href="route('raffles.show', raffle.id)"
                            class="text-sm text-gray-600 hover:text-gray-900"
                        >
                            Cancel
                        </Link>
                    </template>
                </RaffleForm>
            </div>

            <div class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-medium text-gray-900">
                    Delete raffle
                </h3>
                <p class="mt-1 text-sm text-gray-600">
                    This permanently deletes the raffle with all its prizes,
                    entries and draw results.
                </p>
                <DangerButton class="mt-4" @click="confirmingDeletion = true">
                    Delete raffle
                </DangerButton>
            </div>
        </div>

        <Modal :show="confirmingDeletion" @close="confirmingDeletion = false">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Delete "{{ raffle.title }}"?
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    All of its prizes, entries and draw results will be deleted.
                    This cannot be undone.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="confirmingDeletion = false">
                        Cancel
                    </SecondaryButton>
                    <DangerButton
                        :class="{ 'opacity-25': deleteForm.processing }"
                        :disabled="deleteForm.processing"
                        @click="deleteRaffle"
                    >
                        Delete raffle
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
