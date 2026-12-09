<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrizeForm from '@/Pages/Prizes/Partials/PrizeForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: '',
    quantity: '1',
    value: '',
    donor: '',
    photo: null,
});

const submit = () => form.post(route('raffles.prizes.store', props.raffle.id));
</script>

<template>
    <Head title="Add prize" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Add prize
            </h2>
        </template>

        <div class="p-4 sm:p-6 lg:p-8">
            <div class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <PrizeForm :form="form" submit-label="Add prize" @submit="submit">
                    <template #actions>
                        <Link
                            :href="route('raffles.prizes.index', raffle.id)"
                            class="text-sm text-gray-600 hover:text-gray-900"
                        >
                            Cancel
                        </Link>
                    </template>
                </PrizeForm>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
