<script setup>
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDate } from '@/utils/format';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    raffles: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head title="Raffles" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Raffles
                </h2>
                <Link
                    :href="route('raffles.create')"
                    class="inline-flex items-center rounded-md bg-marian-700 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-marian-600 focus:outline-none focus:ring-2 focus:ring-marian-500 focus:ring-offset-2"
                >
                    New raffle
                </Link>
            </div>
        </template>

        <div class="space-y-4 p-4 sm:p-6 lg:p-8">
            <div
                v-if="raffles.data.length === 0"
                class="rounded-lg bg-white p-10 text-center shadow-sm"
            >
                <p class="text-gray-600">You don't have any raffles yet.</p>
                <Link
                    :href="route('raffles.create')"
                    class="mt-3 inline-block font-medium text-marian-700 hover:text-marian-600"
                >
                    Create your first raffle
                </Link>
            </div>

            <div v-else class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Title</th>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 font-medium">Venue</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Prizes
                            </th>
                            <th class="px-4 py-3 text-right font-medium">
                                Entries
                            </th>
                            <th class="px-4 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="raffle in raffles.data"
                            :key="raffle.id"
                            class="hover:bg-marian-50"
                        >
                            <td class="px-4 py-3">
                                <Link
                                    :href="route('raffles.show', raffle.id)"
                                    class="font-medium text-marian-700 hover:text-marian-600"
                                >
                                    {{ raffle.title }}
                                </Link>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ formatDate(raffle.date) }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ raffle.venue || '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ raffle.prizes_count }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ raffle.entries_count }}
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="raffle.status" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination :paginator="raffles" />
        </div>
    </AuthenticatedLayout>
</template>
