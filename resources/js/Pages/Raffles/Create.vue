<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RaffleForm from '@/Pages/Raffles/Partials/RaffleForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    title: '',
    date: '',
    venue: '',
    description: '',
    logo: null,
});

const submit = () => form.post(route('raffles.store'));
</script>

<template>
    <Head title="New raffle" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                New raffle
            </h2>
        </template>

        <div class="p-4 sm:p-6 lg:p-8">
            <div class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <RaffleForm
                    :form="form"
                    submit-label="Create raffle"
                    @submit="submit"
                >
                    <template #actions>
                        <Link
                            :href="route('raffles.index')"
                            class="text-sm text-gray-600 hover:text-gray-900"
                        >
                            Cancel
                        </Link>
                    </template>
                </RaffleForm>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
