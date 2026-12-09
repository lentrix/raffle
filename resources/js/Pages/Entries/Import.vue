<script setup>
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    raffle: {
        type: Object,
        required: true,
    },
    maxRows: {
        type: Number,
        required: true,
    },
});

const form = useForm({
    file: null,
});

const upload = () =>
    form.post(route('raffles.entry-imports.store', props.raffle.id));
</script>

<template>
    <Head title="Import entries" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Import entries from a CSV file
            </h2>
        </template>

        <div class="p-4 sm:p-6 lg:p-8">
            <div class="max-w-2xl space-y-6 rounded-lg bg-white p-6 shadow-sm">
                <div class="space-y-2 text-sm text-gray-700">
                    <p>
                        The first row must be a header row with these columns:
                    </p>
                    <ul class="list-inside list-disc space-y-1">
                        <li><strong>name</strong> (required)</li>
                        <li>
                            <strong>reference</strong> (optional): a ticket
                            number, employee ID or similar. Rows whose
                            reference is already in the raffle are skipped.
                        </li>
                        <li><strong>description</strong> (optional)</li>
                    </ul>
                    <p>
                        Up to {{ maxRows.toLocaleString() }} rows per file. You
                        can review the rows before anything is added.
                    </p>
                    <a
                        :href="route('raffles.entry-imports.template', raffle.id)"
                        class="inline-block font-medium text-marian-700 hover:text-marian-600"
                    >
                        Download the CSV template
                    </a>
                </div>

                <form class="space-y-4" @submit.prevent="upload">
                    <input
                        type="file"
                        accept=".csv,text/csv"
                        aria-label="CSV file"
                        class="block text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-marian-50 file:px-3 file:py-2 file:font-medium file:text-marian-800 hover:file:bg-marian-100"
                        @input="form.file = $event.target.files[0] ?? null"
                    />
                    <InputError :message="form.errors.file" />

                    <div class="flex items-center gap-4">
                        <PrimaryButton :disabled="form.processing || !form.file">
                            Upload and review
                        </PrimaryButton>
                        <Link
                            :href="route('raffles.entries.index', raffle.id)"
                            class="text-sm text-gray-600 hover:text-gray-900"
                        >
                            Cancel
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
