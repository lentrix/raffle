<script setup>
import Pagination from '@/Components/Pagination.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ResultsHeader from '@/Pages/Winners/Partials/ResultsHeader.vue';
import { formatDateTime } from '@/utils/format';
import { Head } from '@inertiajs/vue3';

defineProps({
    raffle: { type: Object, required: true },
    draws: { type: Object, required: true },
});
</script>

<template>
    <Head :title="`Draw history · ${raffle.title}`" />

    <AuthenticatedLayout :raffle="raffle">
        <template #header>
            <ResultsHeader :raffle="raffle" />
        </template>

        <div class="space-y-4 p-4 sm:p-6 lg:p-8">
            <p class="text-sm text-gray-600">
                Every draw, newest first, including winners who were disqualified.
            </p>

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Drawn</th>
                            <th class="px-4 py-3 font-medium">Round</th>
                            <th class="px-4 py-3 font-medium">Prize</th>
                            <th class="px-4 py-3 font-medium">Entry</th>
                            <th class="px-4 py-3 font-medium">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="draws.data.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                Nothing has been drawn yet.
                            </td>
                        </tr>
                        <tr v-for="draw in draws.data" :key="draw.id">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                {{ formatDateTime(draw.drawn_at) }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ draw.round }}</td>
                            <td class="px-4 py-3">{{ draw.prize.name }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-gray-900">{{ draw.entry.name }}</span>
                                <span v-if="draw.entry.reference" class="text-gray-500">
                                    · {{ draw.entry.reference }}</span
                                >
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span
                                    v-if="draw.status === 'disqualified'"
                                    class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800"
                                >
                                    Disqualified {{ formatDateTime(draw.disqualified_at) }}
                                    <template v-if="draw.reinstated_at">
                                        · reinstated {{ formatDateTime(draw.reinstated_at) }}
                                    </template>
                                </span>
                                <span
                                    v-else-if="draw.claimed_at"
                                    class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800"
                                >
                                    Won · claimed
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-marian-100 px-2.5 py-0.5 text-xs font-medium text-marian-800"
                                >
                                    Won
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="draws" />
        </div>
    </AuthenticatedLayout>
</template>
