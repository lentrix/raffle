<script setup>
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { pluralize } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    raffle: { type: Object, required: true },
    importId: { type: String, required: true },
    error: { type: String, default: null },
    total: { type: Number, required: true },
    validCount: { type: Number, required: true },
    validSample: { type: Array, required: true },
    duplicates: { type: Array, required: true },
    duplicateCount: { type: Number, required: true },
    invalid: { type: Array, required: true },
    invalidCount: { type: Number, required: true },
});

const processing = ref(false);
const options = {
    onStart: () => (processing.value = true),
    onFinish: () => (processing.value = false),
};

const confirmImport = () =>
    router.post(
        route('raffles.entry-imports.confirm', [props.raffle.id, props.importId]),
        {},
        options,
    );

const cancel = () =>
    router.delete(
        route('raffles.entry-imports.destroy', [props.raffle.id, props.importId]),
        options,
    );
</script>

<template>
    <Head title="Review import" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Review import
            </h2>
        </template>

        <div class="space-y-6 p-4 sm:p-6 lg:p-8">
            <!-- The file couldn't be read -->
            <div v-if="error" class="max-w-2xl rounded-lg bg-white p-6 shadow-sm">
                <p class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ error }}
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <Link
                        :href="route('raffles.entry-imports.create', raffle.id)"
                        class="font-medium text-marian-700 hover:text-marian-600"
                    >
                        Choose another file
                    </Link>
                    <a
                        :href="route('raffles.entry-imports.template', raffle.id)"
                        class="font-medium text-marian-700 hover:text-marian-600"
                    >
                        Download the CSV template
                    </a>
                </div>
            </div>

            <template v-else>
                <!-- Summary -->
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">To be added</p>
                        <p class="mt-1 text-3xl font-semibold text-green-700">
                            {{ validCount.toLocaleString() }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Duplicates (skipped)
                        </p>
                        <p class="mt-1 text-3xl font-semibold text-amber-600">
                            {{ duplicateCount.toLocaleString() }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">
                            Invalid (skipped)
                        </p>
                        <p class="mt-1 text-3xl font-semibold text-red-600">
                            {{ invalidCount.toLocaleString() }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center gap-3 rounded-lg bg-white p-4 shadow-sm"
                >
                    <PrimaryButton
                        :disabled="processing || validCount === 0"
                        @click="confirmImport"
                    >
                        Import {{ pluralize(validCount, 'entry', 'entries') }}
                    </PrimaryButton>
                    <SecondaryButton :disabled="processing" @click="cancel">
                        Cancel
                    </SecondaryButton>
                    <p class="text-sm text-gray-600">
                        {{ pluralize(total, 'row') }} read from the file.
                    </p>
                </div>

                <!-- Rows to add (sample) -->
                <section v-if="validSample.length" class="space-y-2">
                    <h3 class="font-medium text-gray-900">
                        Rows to add
                        <span
                            v-if="validCount > validSample.length"
                            class="font-normal text-gray-500"
                        >
                            (first {{ validSample.length }} of
                            {{ validCount.toLocaleString() }})
                        </span>
                    </h3>
                    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-gray-600">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Line</th>
                                    <th class="px-4 py-2 font-medium">Name</th>
                                    <th class="px-4 py-2 font-medium">Reference</th>
                                    <th class="px-4 py-2 font-medium">Description</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in validSample" :key="row.line">
                                    <td class="px-4 py-2 text-gray-500">{{ row.line }}</td>
                                    <td class="px-4 py-2">{{ row.name }}</td>
                                    <td class="px-4 py-2 text-gray-600">{{ row.reference || '—' }}</td>
                                    <td class="px-4 py-2 text-gray-600">{{ row.description || '' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Duplicates -->
                <section v-if="duplicates.length" class="space-y-2">
                    <h3 class="font-medium text-gray-900">
                        Duplicates
                        <span
                            v-if="duplicateCount > duplicates.length"
                            class="font-normal text-gray-500"
                        >
                            (first {{ duplicates.length }} of
                            {{ duplicateCount.toLocaleString() }})
                        </span>
                    </h3>
                    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-gray-600">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Line</th>
                                    <th class="px-4 py-2 font-medium">Name</th>
                                    <th class="px-4 py-2 font-medium">Reference</th>
                                    <th class="px-4 py-2 font-medium">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in duplicates" :key="row.line">
                                    <td class="px-4 py-2 text-gray-500">{{ row.line }}</td>
                                    <td class="px-4 py-2">{{ row.name }}</td>
                                    <td class="px-4 py-2">{{ row.reference }}</td>
                                    <td class="px-4 py-2 text-amber-700">{{ row.reason }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Invalid rows -->
                <section v-if="invalid.length" class="space-y-2">
                    <h3 class="font-medium text-gray-900">
                        Invalid rows
                        <span
                            v-if="invalidCount > invalid.length"
                            class="font-normal text-gray-500"
                        >
                            (first {{ invalid.length }} of
                            {{ invalidCount.toLocaleString() }})
                        </span>
                    </h3>
                    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-gray-600">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Line</th>
                                    <th class="px-4 py-2 font-medium">Name</th>
                                    <th class="px-4 py-2 font-medium">Problem</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="row in invalid" :key="row.line">
                                    <td class="px-4 py-2 text-gray-500">{{ row.line }}</td>
                                    <td class="px-4 py-2">{{ row.name || '—' }}</td>
                                    <td class="px-4 py-2 text-red-700">
                                        {{ row.errors.join(' ') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
